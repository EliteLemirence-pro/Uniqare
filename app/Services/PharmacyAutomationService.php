<?php

namespace App\Services;

use App\Models\Medication;
use App\Models\PharmacyOrder;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PharmacyAutomationService
{
    public const LOG_CACHE_KEY = 'pharmacy_automation_logs';

    public function run(string $trigger = 'scheduler'): array
    {
        $now = Carbon::now(PharmacyOrder::TIMEZONE);
        $summary = [
            'timestamp' => $now->format('d M Y, h:i A') . ' MYT',
            'trigger' => $trigger,
            'low_stock_count' => 0,
            'out_of_stock_count' => 0,
            'stale_cancelled' => 0,
            'cashback_awarded_orders' => 0,
            'cashback_points_total' => 0,
            'refill_reminders_active' => 0,
            'notes' => [],
        ];

        // 1. Inventory low-stock & out-of-stock scan
        $outItems = Medication::where('stock_qty', '<=', 0)->get();
        $lowItems = Medication::where('stock_qty', '>', 0)
            ->where('stock_qty', '<=', Medication::LOW_STOCK_THRESHOLD)
            ->get();

        $summary['out_of_stock_count'] = $outItems->count();
        $summary['low_stock_count'] = $lowItems->count();
        if ($outItems->isNotEmpty() || $lowItems->isNotEmpty()) {
            $summary['notes'][] = "Flagged {$outItems->count()} out-of-stock and {$lowItems->count()} low-stock medicines.";
        }

        // 2. Auto-cancel stale pending orders older than 24h & restore stock + points
        $pendingStatus = PharmacyOrder::pendingStatus();
        $cancelledStatus = PharmacyOrder::cancelledStatus();

        if ($pendingStatus && $cancelledStatus && $pendingStatus !== $cancelledStatus) {
            $cutoff = $now->copy()->subHours(PharmacyOrder::STALE_PENDING_HOURS)->format('Y-m-d H:i:s');
            $staleOrders = PharmacyOrder::with('items')
                ->where('status', $pendingStatus)
                ->where('created_at', '<=', $cutoff)
                ->get();

            foreach ($staleOrders as $order) {
                $didCancel = $this->cancelAndRestore($order, $cancelledStatus, 'Auto-cancelled after 24h unpaid/unconfirmed.');
                if ($didCancel) {
                    $summary['stale_cancelled']++;
                }
            }

            if ($summary['stale_cancelled'] > 0) {
                $summary['notes'][] = "Auto-cancelled {$summary['stale_cancelled']} stale pending order(s) and returned stock.";
            }
        }

        // 3. Auto-award cashback points on completed orders (idempotent)
        $completedStatus = PharmacyOrder::completedStatus();
        if ($completedStatus) {
            $completedOrders = PharmacyOrder::where('status', $completedStatus)->get();
            foreach ($completedOrders as $order) {
                $awarded = $this->awardCashbackIfEligible($order);
                if ($awarded > 0) {
                    $summary['cashback_awarded_orders']++;
                    $summary['cashback_points_total'] += $awarded;
                }
            }

            if ($summary['cashback_awarded_orders'] > 0) {
                $summary['notes'][] = "Credited +{$summary['cashback_points_total']} cashback pts across {$summary['cashback_awarded_orders']} completed order(s).";
            }
        }

        // 4. Count active refill reminders (completed orders older than 25 days)
        if ($completedStatus) {
            $refillCutoff = $now->copy()->subDays(PharmacyOrder::REFILL_REMINDER_DAYS)->format('Y-m-d H:i:s');
            $summary['refill_reminders_active'] = PharmacyOrder::where('status', $completedStatus)
                ->where('created_at', '<=', $refillCutoff)
                ->distinct('user_id')
                ->count('user_id');
        }

        if (empty($summary['notes'])) {
            $summary['notes'][] = 'All inventory levels and orders are up to date.';
        }

        $logs = Cache::store('file')->get(self::LOG_CACHE_KEY, []);
        array_unshift($logs, $summary);
        Cache::store('file')->forever(self::LOG_CACHE_KEY, array_slice($logs, 0, 20));

        Log::info('[Uniqare Pharmacy Automation]', $summary);

        return $summary;
    }

    public function autoRestockLowStock(int $targetQty = 50): array
    {
        $restocked = 0;
        $addedUnits = 0;

        DB::transaction(function () use ($targetQty, &$restocked, &$addedUnits) {
            $items = Medication::where('stock_qty', '<=', Medication::LOW_STOCK_THRESHOLD)
                ->lockForUpdate()
                ->get();

            foreach ($items as $item) {
                $delta = max(0, $targetQty - $item->stock_qty);
                if ($delta > 0) {
                    $item->increment('stock_qty', $delta);
                    $restocked++;
                    $addedUnits += $delta;
                }
            }
        });

        $entry = [
            'timestamp' => Carbon::now(PharmacyOrder::TIMEZONE)->format('d M Y, h:i A') . ' MYT',
            'trigger' => 'auto_restock',
            'low_stock_count' => 0,
            'out_of_stock_count' => 0,
            'stale_cancelled' => 0,
            'cashback_awarded_orders' => 0,
            'cashback_points_total' => 0,
            'refill_reminders_active' => 0,
            'notes' => [
                $restocked > 0
                    ? "Auto-restocked {$restocked} low/out-of-stock medicine(s) (+{$addedUnits} units, target {$targetQty})."
                    : 'No medicines needed restocking.',
            ],
        ];

        $logs = Cache::store('file')->get(self::LOG_CACHE_KEY, []);
        array_unshift($logs, $entry);
        Cache::store('file')->forever(self::LOG_CACHE_KEY, array_slice($logs, 0, 20));

        return ['restocked' => $restocked, 'units' => $addedUnits];
    }

    public function cancelAndRestore(PharmacyOrder $order, string $cancelledStatus, string $reason): bool
    {
        return DB::transaction(function () use ($order, $cancelledStatus, $reason) {
            $locked = PharmacyOrder::with('items')->whereKey($order->id)->lockForUpdate()->first();
            if (! $locked || PharmacyOrder::statusMeta($locked->status)['stage'] === -1) {
                return false;
            }

            foreach ($locked->items as $item) {
                Medication::whereKey($item->medication_id)->lockForUpdate()->increment('stock_qty', $item->quantity);
            }

            $meta = $locked->meta();
            $pointsRefunded = 0;
            $pointsUsed = (int) ($meta['points_redeemed'] ?? 0);

            if ($pointsUsed > 0 && empty($meta['points_refunded'])) {
                User::whereKey($locked->user_id)->lockForUpdate()->increment('wellness_points', $pointsUsed);
                $pointsRefunded = $pointsUsed;
            }

            $locked->update(['status' => $cancelledStatus]);
            $locked->saveMeta([
                'cancel_reason' => $reason,
                'cancelled_at' => Carbon::now(PharmacyOrder::TIMEZONE)->format('d M Y, h:i A') . ' MYT',
                'points_refunded' => $pointsUsed > 0,
                'points_refunded_amount' => $pointsRefunded,
            ]);

            Log::info("[Uniqare Pharmacy] Order {$locked->referenceNumber()} cancelled. Stock restored. Points refunded: {$pointsRefunded}.");

            return true;
        });
    }

    public function awardCashbackIfEligible(PharmacyOrder $order): int
    {
        $meta = $order->meta();
        if (! empty($meta['cashback_awarded'])) {
            return 0;
        }

        $pts = (int) floor($order->total_amount / PharmacyOrder::CASHBACK_RM_STEP);
        if ($pts <= 0) {
            $order->saveMeta(['cashback_awarded' => true, 'cashback_points' => 0]);

            return 0;
        }

        DB::transaction(function () use ($order, $pts) {
            User::whereKey($order->user_id)->lockForUpdate()->increment('wellness_points', $pts);
        });

        $order->saveMeta([
            'cashback_awarded' => true,
            'cashback_points' => $pts,
            'completed_at' => Carbon::now(PharmacyOrder::TIMEZONE)->format('d M Y, h:i A') . ' MYT',
        ]);

        return $pts;
    }

    public static function recentLogs(): array
    {
        return Cache::store('file')->get(self::LOG_CACHE_KEY, []);
    }
}