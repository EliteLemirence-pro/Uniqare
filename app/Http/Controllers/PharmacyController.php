<?php

namespace App\Http\Controllers;

use App\Models\DailyVital;
use App\Models\Dependent;
use App\Models\HealthRecord;
use App\Models\Medication;
use App\Models\PharmacyOrder;
use App\Models\PharmacyOrderItem;
use App\Models\User;
use App\Services\PharmacyAutomationService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PharmacyController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        if ($user->role === 'admin') {
            return $this->adminDashboard($request);
        }

        $activeDependent = $user->activeDependent();

        $search = trim((string) $request->input('search', ''));
        $category = (string) $request->input('category', '');
        $rxFilter = (string) $request->input('rx', '');
        $stockFilter = (string) $request->input('stock', '');
        $minPrice = $request->input('min_price', '');
        $maxPrice = $request->input('max_price', '');
        $sort = (string) $request->input('sort', 'default');

        $allowedSorts = [
            'default',
            'name_asc',
            'name_desc',
            'category_asc',
            'category_desc',
            'price_asc',
            'price_desc',
            'stock_desc',
            'stock_asc',
        ];
        if (! in_array($sort, $allowedSorts, true)) {
            $sort = 'default';
        }

        $query = Medication::query();

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%");
            });
        }

        if ($category !== '') {
            $query->where('category', $category);
        }

        if ($rxFilter === 'otc') {
            $query->where('requires_prescription', false);
        } elseif ($rxFilter === 'rx') {
            $query->where('requires_prescription', true);
        }

        if ($stockFilter === 'in_stock') {
            $query->where('stock_qty', '>', 0);
        } elseif ($stockFilter === 'low_stock') {
            $query->where('stock_qty', '>', 0)->where('stock_qty', '<=', Medication::LOW_STOCK_THRESHOLD);
        }

        if (is_numeric($minPrice)) {
            $query->where('price', '>=', (float) $minPrice);
        }

        if (is_numeric($maxPrice)) {
            $query->where('price', '<=', (float) $maxPrice);
        }

        match ($sort) {
            'price_asc' => $query->orderBy('price')->orderBy('name'),
            'price_desc' => $query->orderByDesc('price')->orderBy('name'),
            'name_asc' => $query->orderBy('name'),
            'name_desc' => $query->orderByDesc('name'),
            'category_asc' => $query->orderBy('category')->orderBy('name'),
            'category_desc' => $query->orderByDesc('category')->orderBy('name'),
            'stock_desc' => $query->orderByDesc('stock_qty')->orderBy('name'),
            'stock_asc' => $query->orderBy('stock_qty')->orderBy('name'),
            default => $query->orderBy('category')->orderBy('name'),
        };

        $medications = $query->paginate(12)->withQueryString();
        $categories = Medication::distinct()->orderBy('category')->pluck('category');

        $cartCount = array_sum(session('pharmacy_cart', []));
        $smartSuggestions = $this->buildSmartSuggestions($user, $activeDependent);
        $refillOrder = $this->findRefillCandidate($user);

        return view('pharmacy.index', compact(
            'medications',
            'categories',
            'search',
            'category',
            'rxFilter',
            'stockFilter',
            'minPrice',
            'maxPrice',
            'sort',
            'cartCount',
            'smartSuggestions',
            'refillOrder',
            'activeDependent'
        ));
    }

    public function addToCart(Request $request, Medication $medication)
    {
        abort_unless(Auth::user()->role === 'patient', 403);

        $validated = $request->validate([
            'quantity' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);
        $qtyToAdd = (int) ($validated['quantity'] ?? 1);

        if ($medication->stock_qty <= 0) {
            return back()->with('error', "{$medication->name} is currently out of stock.");
        }

        $cart = session('pharmacy_cart', []);
        $current = (int) ($cart[$medication->id] ?? 0);
        $newQty = $current + $qtyToAdd;

        if ($newQty > $medication->stock_qty) {
            $cart[$medication->id] = $medication->stock_qty;
            session(['pharmacy_cart' => $cart]);

            return back()->with('error', "Only {$medication->stock_qty} unit(s) of {$medication->name} available. Cart adjusted to max stock.");
        }

        $cart[$medication->id] = $newQty;
        session(['pharmacy_cart' => $cart]);

        return back()->with('success', "Added {$qtyToAdd}× {$medication->name} to your cart.");
    }

    public function cart()
    {
        $user = Auth::user();
        abort_unless($user->role === 'patient', 403);

        $activeDependent = $user->activeDependent();
        $summary = $this->buildCartSummary($user, $activeDependent);

        return view('pharmacy.cart', array_merge($summary, compact('activeDependent')));
    }

    public function updateCart(Request $request, Medication $medication)
    {
        abort_unless(Auth::user()->role === 'patient', 403);

        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:0', 'max:99'],
        ]);
        $qty = (int) $validated['quantity'];
        $cart = session('pharmacy_cart', []);

        if ($qty <= 0) {
            unset($cart[$medication->id]);
            session(['pharmacy_cart' => $cart]);

            return back()->with('success', "Removed {$medication->name} from your cart.");
        }

        if ($qty > $medication->stock_qty) {
            return back()->with('error', "Only {$medication->stock_qty} unit(s) of {$medication->name} left in stock.");
        }

        $cart[$medication->id] = $qty;
        session(['pharmacy_cart' => $cart]);

        return back()->with('success', "Updated quantity for {$medication->name}.");
    }

    public function removeFromCart(Medication $medication)
    {
        abort_unless(Auth::user()->role === 'patient', 403);

        $cart = session('pharmacy_cart', []);
        unset($cart[$medication->id]);
        session(['pharmacy_cart' => $cart]);

        return back()->with('success', "Removed {$medication->name} from your cart.");
    }

    public function clearCart()
    {
        abort_unless(Auth::user()->role === 'patient', 403);
        session()->forget('pharmacy_cart');

        return back()->with('success', 'Your cart has been cleared.');
    }

    public function checkout()
    {
        $user = Auth::user();
        abort_unless($user->role === 'patient', 403);

        $activeDependent = $user->activeDependent();
        $summary = $this->buildCartSummary($user, $activeDependent);
        if (empty($summary['items'])) {
            return redirect()->route('pharmacy.index')->with('error', 'Your cart is empty. Add medicines before checking out.');
        }

        if (! empty($summary['stockIssues'])) {
            return redirect()->route('pharmacy.cart')->with('error', 'Please resolve stock issues in your cart before checking out.');
        }

        $deliveryOptions = PharmacyOrder::deliveryOptions();
        $paymentOptions = PharmacyOrder::paymentOptions();
        $states = PharmacyOrder::malaysiaStates();
        $fpxBanks = PharmacyOrder::fpxBanks();

        $maxPointsByBalance = (int) (floor($user->wellness_points / PharmacyOrder::POINTS_PER_BLOCK) * PharmacyOrder::POINTS_PER_BLOCK);
        $maxPointsBySubtotal = (int) (floor(($summary['subtotal'] * 0.5) / PharmacyOrder::RM_PER_BLOCK) * PharmacyOrder::POINTS_PER_BLOCK);
        $maxRedeemablePoints = max(0, min($maxPointsByBalance, $maxPointsBySubtotal));

        $healthRecords = HealthRecord::where('user_id', $user->id)
            ->forProfile($activeDependent?->id)
            ->orderByDesc('record_date')
            ->take(10)
            ->get();

        return view('pharmacy.checkout', array_merge($summary, compact(
            'user',
            'activeDependent',
            'deliveryOptions',
            'paymentOptions',
            'states',
            'fpxBanks',
            'maxRedeemablePoints',
            'healthRecords'
        )));
    }

    public function placeOrder(Request $request)
    {
        $user = Auth::user();
        abort_unless($user->role === 'patient', 403);

        $deliveryOptions = PharmacyOrder::deliveryOptions();
        $paymentOptions = PharmacyOrder::paymentOptions();

        $cart = session('pharmacy_cart', []);
        if (empty($cart)) {
            return redirect()->route('pharmacy.index')->with('error', 'Your cart is empty.');
        }

        $validated = $request->validate([
            'delivery_method' => ['required', Rule::in(array_keys($deliveryOptions))],
            'payment_method' => ['required', Rule::in(array_keys($paymentOptions))],
            'address_line' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'postcode' => ['nullable', 'regex:/^\d{5}$/'],
            'phone' => ['nullable', 'string', 'max:30'],
            'delivery_notes' => ['nullable', 'string', 'max:255'],
            'fpx_bank' => ['nullable', 'string', 'max:80'],
            'card_name' => ['nullable', 'string', 'max:100'],
            'card_last4' => ['nullable', 'digits:4'],
            'redeem_points' => ['nullable', 'integer', 'min:0'],
            'rx_record_id' => ['nullable', 'integer'],
            'rx_note' => ['nullable', 'string', 'max:300'],
        ], [
            'postcode.regex' => 'Malaysian postcode must be 5 digits (e.g. 40150).',
            'card_last4.digits' => 'For this demo, enter only the last 4 digits of a sample card.',
        ]);

        $isDelivery = PharmacyOrder::isDeliveryValue($validated['delivery_method']);
        $paymentMeta = $paymentOptions[$validated['payment_method']];

        if ($isDelivery) {
            if (
                trim((string) ($validated['address_line'] ?? '')) === ''
                || trim((string) ($validated['city'] ?? '')) === ''
                || trim((string) ($validated['state'] ?? '')) === ''
                || trim((string) ($validated['postcode'] ?? '')) === ''
                || trim((string) ($validated['phone'] ?? '')) === ''
            ) {
                throw ValidationException::withMessages([
                    'address_line' => 'Please complete your full delivery address, postcode, city, state, and phone number.',
                ]);
            }
        }

        if ($paymentMeta['kind'] === 'fpx' && trim((string) ($validated['fpx_bank'] ?? '')) === '') {
            throw ValidationException::withMessages([
                'fpx_bank' => 'Please select a bank for FPX Online Banking.',
            ]);
        }

        $requestedPoints = (int) ($validated['redeem_points'] ?? 0);
        if ($requestedPoints > 0 && $requestedPoints % PharmacyOrder::POINTS_PER_BLOCK !== 0) {
            throw ValidationException::withMessages([
                'redeem_points' => 'Wellness points must be redeemed in multiples of ' . PharmacyOrder::POINTS_PER_BLOCK . ' pts.',
            ]);
        }

        $order = DB::transaction(function () use ($user, $cart, $validated, $isDelivery, $paymentMeta, $requestedPoints, $request) {
            $lockedUser = User::whereKey($user->id)->lockForUpdate()->first();
            $medIds = array_map('intval', array_keys($cart));
            $meds = Medication::whereIn('id', $medIds)->lockForUpdate()->get()->keyBy('id');

            $subtotal = 0.0;
            $hasRx = false;
            $lines = [];

            foreach ($cart as $medId => $qty) {
                $qty = (int) $qty;
                if ($qty <= 0) {
                    continue;
                }

                $med = $meds->get((int) $medId);
                if (! $med) {
                    throw ValidationException::withMessages([
                        'cart' => 'One of the items in your cart is no longer available.',
                    ]);
                }

                if ($med->stock_qty < $qty) {
                    throw ValidationException::withMessages([
                        'cart' => "Insufficient stock for {$med->name} ({$med->stock_qty} left).",
                    ]);
                }

                if ($med->requires_prescription) {
                    $hasRx = true;
                }

                $subtotal += round($med->price * $qty, 2);
                $lines[] = ['med' => $med, 'qty' => $qty, 'unit_price' => $med->price];
            }

            if (empty($lines)) {
                throw ValidationException::withMessages(['cart' => 'Your cart is empty.']);
            }

            if ($hasRx && ! $request->boolean('rx_confirm')) {
                throw ValidationException::withMessages([
                    'rx_confirm' => 'Your cart contains prescription (Rx) items. Please confirm pharmacist/prescription review.',
                ]);
            }

            $deliveryFee = ($isDelivery && $subtotal < PharmacyOrder::FREE_DELIVERY_THRESHOLD)
                ? PharmacyOrder::DELIVERY_FEE
                : 0.00;

            $maxPtsBalance = (int) (floor($lockedUser->wellness_points / PharmacyOrder::POINTS_PER_BLOCK) * PharmacyOrder::POINTS_PER_BLOCK);
            $maxPtsSubtotal = (int) (floor(($subtotal * 0.5) / PharmacyOrder::RM_PER_BLOCK) * PharmacyOrder::POINTS_PER_BLOCK);
            $actualPointsUsed = min($requestedPoints, max(0, min($maxPtsBalance, $maxPtsSubtotal)));
            $discount = round(($actualPointsUsed / PharmacyOrder::POINTS_PER_BLOCK) * PharmacyOrder::RM_PER_BLOCK, 2);

            $finalTotal = max(0.00, round($subtotal + $deliveryFee - $discount, 2));

            $fullAddress = $isDelivery
                ? trim($validated['address_line']) . ', ' . trim($validated['postcode']) . ' ' . trim($validated['city']) . ', ' . trim($validated['state'])
                    . ($validated['delivery_notes'] ? ' (Note: ' . trim($validated['delivery_notes']) . ')' : '')
                : 'Self Pickup — Uniqare Pharmacy, Shah Alam Clinic Counter';

            $initialStatus = PharmacyOrder::initialStatusForPayment($paymentMeta['kind']);

            $order = PharmacyOrder::create([
                'user_id' => $lockedUser->id,
                'total_amount' => $finalTotal,
                'delivery_method' => $validated['delivery_method'],
                'delivery_address' => $fullAddress,
                'payment_method' => $validated['payment_method'],
                'status' => $initialStatus,
                'created_at' => Carbon::now(PharmacyOrder::TIMEZONE)->format('Y-m-d H:i:s'),
            ]);

            foreach ($lines as $line) {
                PharmacyOrderItem::create([
                    'order_id' => $order->id,
                    'medication_id' => $line['med']->id,
                    'quantity' => $line['qty'],
                    'unit_price' => $line['unit_price'],
                ]);

                $line['med']->decrement('stock_qty', $line['qty']);
            }

            if ($actualPointsUsed > 0) {
                $lockedUser->decrement('wellness_points', $actualPointsUsed);
            }

            $paymentRef = match ($paymentMeta['kind']) {
                'fpx' => 'FPX-' . strtoupper(Str::random(10)),
                'card' => 'CRD-' . strtoupper(Str::random(10)),
                'ewallet' => 'EWL-' . strtoupper(Str::random(10)),
                default => 'COD-' . $order->id,
            };

            $rxRecordTitle = null;
            if (! empty($validated['rx_record_id'])) {
                $rec = HealthRecord::where('id', (int) $validated['rx_record_id'])
                    ->where('user_id', $lockedUser->id)
                    ->first();
                $rxRecordTitle = $rec ? ($rec->referenceNumber() . ' — ' . $rec->title) : null;
            }

            $order->saveMeta([
                'subtotal' => round($subtotal, 2),
                'delivery_fee' => $deliveryFee,
                'points_redeemed' => $actualPointsUsed,
                'discount_amount' => $discount,
                'phone' => $isDelivery ? trim((string) $validated['phone']) : null,
                'payment_ref' => $paymentRef,
                'payment_detail' => match ($paymentMeta['kind']) {
                    'fpx' => 'Bank: ' . ($validated['fpx_bank'] ?? 'FPX'),
                    'card' => 'Card ending •••• ' . ($validated['card_last4'] ?? '4242'),
                    'ewallet' => 'eWallet instant transfer',
                    default => $isDelivery ? 'Pay cash / DuitNow QR on delivery' : 'Pay at clinic pharmacy counter',
                },
                'has_rx' => $hasRx,
                'rx_record' => $rxRecordTitle,
                'rx_note' => trim((string) ($validated['rx_note'] ?? '')) ?: null,
                'cashback_awarded' => false,
                'cashback_points' => 0,
            ]);

            return $order;
        });

        session()->forget('pharmacy_cart');

        Log::info("[Uniqare E-Pharmacy Receipt] Order {$order->referenceNumber()} placed by {$user->email}. Total: RM " . number_format($order->total_amount, 2));

        return redirect()
            ->route('pharmacy.orders.show', $order)
            ->with('success', "Order {$order->referenceNumber()} placed successfully! Stock updated and digital receipt generated.");
    }

    public function orders(Request $request)
    {
        $user = Auth::user();
        abort_unless($user->role === 'patient', 403);

        $allowedSorts = ['id', 'date', 'total', 'delivery', 'payment', 'status'];
        $sort = (string) $request->input('sort', 'date');
        if (! in_array($sort, $allowedSorts, true)) {
            $sort = 'date';
        }

        $defaultDir = in_array($sort, ['delivery', 'payment', 'status'], true) ? 'asc' : 'desc';
        $dir = strtolower((string) $request->input('dir', $defaultDir));
        if (! in_array($dir, ['asc', 'desc'], true)) {
            $dir = $defaultDir;
        }

        $orderQuery = PharmacyOrder::with('items.medication')
            ->where('user_id', $user->id);

        switch ($sort) {
            case 'id':
                $orderQuery->orderBy('id', $dir);
                break;
            case 'total':
                $orderQuery->orderBy('total_amount', $dir)->orderByDesc('id');
                break;
            case 'delivery':
                $orderQuery->orderBy('delivery_method', $dir)->orderByDesc('created_at')->orderByDesc('id');
                break;
            case 'payment':
                $orderQuery->orderBy('payment_method', $dir)->orderByDesc('created_at')->orderByDesc('id');
                break;
            case 'status':
                $orderQuery->orderBy('status', $dir)->orderByDesc('created_at')->orderByDesc('id');
                break;
            case 'date':
            default:
                $orderQuery->orderBy('created_at', $dir)->orderBy('id', $dir);
                break;
        }

        $orders = $orderQuery
            ->paginate(10)
            ->withQueryString();

        return view('pharmacy.orders', compact('orders', 'sort', 'dir'));
    }

    public function showOrder(PharmacyOrder $order)
    {
        $this->authorizeOrder($order);
        $order->load(['user', 'items.medication']);
        $isAdmin = Auth::user()->role === 'admin';
        $meta = $order->meta();
        $statusMeta = PharmacyOrder::statusMeta($order->status);
        $allStatuses = PharmacyOrder::statusValues();

        return view('pharmacy.order_show', compact('order', 'isAdmin', 'meta', 'statusMeta', 'allStatuses'));
    }

    public function cancelOrder(PharmacyOrder $order, PharmacyAutomationService $automation)
    {
        $this->authorizeOrder($order);
        $user = Auth::user();
        $cancelledStatus = PharmacyOrder::cancelledStatus();

        if (! $cancelledStatus) {
            return back()->with('error', 'Cancellation status is not configured in the database.');
        }

        if ($user->role !== 'admin' && ! $order->canPatientCancel()) {
            return back()->with('error', 'This order can no longer be cancelled because it has already been dispatched or completed.');
        }

        $reason = $user->role === 'admin' ? 'Cancelled by administrator.' : 'Cancelled by patient.';
        $done = $automation->cancelAndRestore($order, $cancelledStatus, $reason);

        if (! $done) {
            return back()->with('error', 'Order is already cancelled.');
        }

        return back()->with('success', 'Order cancelled. Medicine stock and any redeemed wellness points have been automatically restored.');
    }

    public function reorder(PharmacyOrder $order)
    {
        $this->authorizeOrder($order);
        abort_unless(Auth::user()->role === 'patient', 403);

        $order->load('items.medication');
        $cart = session('pharmacy_cart', []);
        $added = 0;
        $skipped = [];

        foreach ($order->items as $item) {
            $med = $item->medication;
            if (! $med || $med->stock_qty <= 0) {
                $skipped[] = $med?->name ?? 'Removed item';
                continue;
            }

            $desired = (int) ($cart[$med->id] ?? 0) + $item->quantity;
            $cart[$med->id] = min($desired, $med->stock_qty);
            $added++;
        }

        session(['pharmacy_cart' => $cart]);

        if ($added === 0) {
            return redirect()->route('pharmacy.index')->with('error', 'None of the items from this order are currently in stock.');
        }

        $msg = "Added {$added} item(s) from {$order->referenceNumber()} back to your cart.";
        if (! empty($skipped)) {
            $msg .= ' Skipped out-of-stock: ' . implode(', ', $skipped) . '.';
        }

        return redirect()->route('pharmacy.cart')->with('success', $msg);
    }

    public function exportReceiptPdf(Request $request, PharmacyOrder $order)
    {
        $this->authorizeOrder($order);
        $order->load(['user', 'items.medication']);
        $meta = $order->meta();
        $statusMeta = PharmacyOrder::statusMeta($order->status);
        $generatedAt = Carbon::now(PharmacyOrder::TIMEZONE)->format('d M Y, h:i A') . ' MYT';

        $pdf = Pdf::loadView('pharmacy.pdf_receipt', compact(
            'order',
            'meta',
            'statusMeta',
            'generatedAt'
        ))->setPaper('a4', 'portrait');

        $filename = "uniqare-receipt-{$order->referenceNumber()}.pdf";

        return $request->boolean('preview')
            ? $pdf->stream($filename)
            : $pdf->download($filename);
    }

    // ==================== ADMIN CONSOLE ====================

    private function adminDashboard(Request $request)
    {
        $tab = (string) $request->input('tab', 'inventory');
        $search = trim((string) $request->input('search', ''));
        $stockFilter = (string) $request->input('stock', '');

        $allowedMedSorts = ['id', 'name', 'category', 'price', 'stock', 'rx'];
        $medSort = (string) $request->input('med_sort', 'stock');
        if (! in_array($medSort, $allowedMedSorts, true)) {
            $medSort = 'stock';
        }
        $defaultMedDir = in_array($medSort, ['price', 'rx', 'id'], true) ? 'desc' : 'asc';
        $medDir = strtolower((string) $request->input('med_dir', $defaultMedDir));
        if (! in_array($medDir, ['asc', 'desc'], true)) {
            $medDir = $defaultMedDir;
        }

        $allowedOrderSorts = ['id', 'patient', 'total', 'delivery', 'payment', 'status', 'date'];
        $orderSort = (string) $request->input('order_sort', 'date');
        if (! in_array($orderSort, $allowedOrderSorts, true)) {
            $orderSort = 'date';
        }
        $defaultOrderDir = in_array($orderSort, ['patient', 'delivery', 'payment', 'status'], true) ? 'asc' : 'desc';
        $orderDir = strtolower((string) $request->input('order_dir', $defaultOrderDir));
        if (! in_array($orderDir, ['asc', 'desc'], true)) {
            $orderDir = $defaultOrderDir;
        }

        $medQuery = Medication::query();
        if ($search !== '' && $tab === 'inventory') {
            $medQuery->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%");
            });
        }
        if ($stockFilter === 'low') {
            $medQuery->where('stock_qty', '>', 0)->where('stock_qty', '<=', Medication::LOW_STOCK_THRESHOLD);
        } elseif ($stockFilter === 'out') {
            $medQuery->where('stock_qty', '<=', 0);
        } elseif ($stockFilter === 'rx') {
            $medQuery->where('requires_prescription', true);
        } elseif ($stockFilter === 'no_image') {
            $medQuery->where(function ($q) {
                $q->whereNull('image_path')->orWhere('image_path', '');
            });
        }

        switch ($medSort) {
            case 'id':
                $medQuery->orderBy('id', $medDir);
                break;
            case 'name':
                $medQuery->orderBy('name', $medDir);
                break;
            case 'category':
                $medQuery->orderBy('category', $medDir)->orderBy('name');
                break;
            case 'price':
                $medQuery->orderBy('price', $medDir)->orderBy('name');
                break;
            case 'rx':
                $medQuery->orderBy('requires_prescription', $medDir)->orderBy('name');
                break;
            case 'stock':
            default:
                $medQuery->orderBy('stock_qty', $medDir)->orderBy('name');
                break;
        }
        $medications = $medQuery->get();

        $missingImages = Medication::where(function ($q) {
            $q->whereNull('image_path')->orWhere('image_path', '');
        })->count();

        $orderQuery = PharmacyOrder::with(['user', 'items.medication']);
        switch ($orderSort) {
            case 'id':
                $orderQuery->orderBy('id', $orderDir);
                break;
            case 'patient':
                $orderTable = $orderQuery->getModel()->getTable();
                $orderQuery->orderBy(
                    User::select('full_name')
                        ->whereColumn('users.id', "{$orderTable}.user_id")
                        ->limit(1),
                    $orderDir
                )->orderByDesc('id');
                break;
            case 'total':
                $orderQuery->orderBy('total_amount', $orderDir)->orderByDesc('id');
                break;
            case 'delivery':
                $orderQuery->orderBy('delivery_method', $orderDir)->orderByDesc('created_at')->orderByDesc('id');
                break;
            case 'payment':
                $orderQuery->orderBy('payment_method', $orderDir)->orderByDesc('created_at')->orderByDesc('id');
                break;
            case 'status':
                $orderQuery->orderBy('status', $orderDir)->orderByDesc('created_at')->orderByDesc('id');
                break;
            case 'date':
            default:
                $orderQuery->orderBy('created_at', $orderDir)->orderBy('id', $orderDir);
                break;
        }
        $orders = $orderQuery
            ->paginate(12)
            ->withQueryString();

        $cancelled = PharmacyOrder::cancelledStatus();
        $revenue = $cancelled
            ? PharmacyOrder::where('status', '!=', $cancelled)->sum('total_amount')
            : PharmacyOrder::sum('total_amount');

        $kpis = [
            'total_meds' => Medication::count(),
            'low_stock' => Medication::where('stock_qty', '>', 0)->where('stock_qty', '<=', Medication::LOW_STOCK_THRESHOLD)->count(),
            'out_of_stock' => Medication::where('stock_qty', '<=', 0)->count(),
            'total_orders' => PharmacyOrder::count(),
            'revenue' => (float) $revenue,
        ];

        $allStatuses = PharmacyOrder::statusValues();
        $automationLogs = PharmacyAutomationService::recentLogs();

        return view('pharmacy.admin_index', compact(
            'tab',
            'search',
            'stockFilter',
            'medications',
            'missingImages',
            'orders',
            'kpis',
            'allStatuses',
            'automationLogs',
            'medSort',
            'medDir',
            'orderSort',
            'orderDir'
        ));
    }

    public function createMedication()
    {
        $this->requireAdmin();
        $categories = Medication::distinct()->orderBy('category')->pluck('category');

        return view('pharmacy.admin_med_form', [
            'medication' => new Medication(['stock_qty' => 25, 'requires_prescription' => false]),
            'categories' => $categories,
            'isEdit' => false,
        ]);
    }

    public function storeMedication(Request $request)
    {
        $this->requireAdmin();
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'category' => ['required', 'string', 'max:100'],
            'price' => ['required', 'numeric', 'min:0.10', 'max:9999'],
            'stock_qty' => ['required', 'integer', 'min:0', 'max:10000'],
            'requires_prescription' => ['nullable', 'boolean'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'image.image' => 'Please upload a valid image file.',
            'image.mimes' => 'Only JPG, PNG, or WEBP images are allowed.',
            'image.max' => 'Image size must not exceed 2 MB.',
        ]);

        $imagePath = $request->hasFile('image')
            ? $this->uploadMedicationImage($request->file('image'), $validated['name'])
            : null;

        Medication::create([
            'name' => trim($validated['name']),
            'category' => trim($validated['category']),
            'price' => round((float) $validated['price'], 2),
            'stock_qty' => (int) $validated['stock_qty'],
            'requires_prescription' => $request->boolean('requires_prescription'),
            'image_path' => $imagePath,
        ]);

        return redirect()->route('pharmacy.index', ['tab' => 'inventory'])
            ->with('success', 'Medicine added to catalog.');
    }

    public function editMedication(Medication $medication)
    {
        $this->requireAdmin();
        $categories = Medication::distinct()->orderBy('category')->pluck('category');

        return view('pharmacy.admin_med_form', [
            'medication' => $medication,
            'categories' => $categories,
            'isEdit' => true,
        ]);
    }

    public function updateMedication(Request $request, Medication $medication)
    {
        $this->requireAdmin();
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'category' => ['required', 'string', 'max:100'],
            'price' => ['required', 'numeric', 'min:0.10', 'max:9999'],
            'stock_qty' => ['required', 'integer', 'min:0', 'max:10000'],
            'requires_prescription' => ['nullable', 'boolean'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_image' => ['nullable', 'boolean'],
        ], [
            'image.image' => 'Please upload a valid image file.',
            'image.mimes' => 'Only JPG, PNG, or WEBP images are allowed.',
            'image.max' => 'Image size must not exceed 2 MB.',
        ]);

        $oldImage = $medication->image_path;
        $imagePath = $oldImage;

        if ($request->hasFile('image')) {
            $imagePath = $this->uploadMedicationImage($request->file('image'), $validated['name']);
            $this->deleteMedicationImage($oldImage);
        } elseif ($request->boolean('remove_image')) {
            $this->deleteMedicationImage($oldImage);
            $imagePath = null;
        }

        $medication->update([
            'name' => trim($validated['name']),
            'category' => trim($validated['category']),
            'price' => round((float) $validated['price'], 2),
            'stock_qty' => (int) $validated['stock_qty'],
            'requires_prescription' => $request->boolean('requires_prescription'),
            'image_path' => $imagePath,
        ]);

        return redirect()->route('pharmacy.index', ['tab' => 'inventory'])
            ->with('success', "Updated {$medication->name}.");
    }

    public function restockMedication(Request $request, Medication $medication)
    {
        $this->requireAdmin();
        $validated = $request->validate([
            'amount' => ['nullable', 'integer', 'min:1', 'max:500'],
        ]);
        $amount = (int) ($validated['amount'] ?? 20);
        $medication->increment('stock_qty', $amount);

        return back()->with('success', "Restocked +{$amount} units of {$medication->name}.");
    }

    public function destroyMedication(Medication $medication)
    {
        $this->requireAdmin();
        $oldImage = $medication->image_path;

        try {
            $medication->delete();
        } catch (QueryException) {
            return back()->with('error', "Cannot delete {$medication->name} because it appears in existing orders. Set its stock to 0 instead.");
        }

        $this->deleteMedicationImage($oldImage);

        return back()->with('success', "Deleted {$medication->name} from catalog.");
    }

    public function updateOrderStatus(Request $request, PharmacyOrder $order, PharmacyAutomationService $automation)
    {
        $this->requireAdmin();
        $allowed = PharmacyOrder::statusValues();
        $validated = $request->validate([
            'status' => ['required', Rule::in($allowed)],
        ]);

        $newStatus = $validated['status'];
        $cancelledStatus = PharmacyOrder::cancelledStatus();
        $completedStatus = PharmacyOrder::completedStatus();

        if ($cancelledStatus && $newStatus === $cancelledStatus) {
            $automation->cancelAndRestore($order, $cancelledStatus, 'Cancelled by administrator.');

            return back()->with('success', "Order {$order->referenceNumber()} cancelled (stock & points restored).");
        }

        $order->update(['status' => $newStatus]);
        $extra = '';

        if ($completedStatus && $newStatus === $completedStatus) {
            $pts = $automation->awardCashbackIfEligible($order);
            if ($pts > 0) {
                $extra = " Auto-credited +{$pts} cashback wellness pts to patient.";
            }
        }

        return back()->with('success', "Order {$order->referenceNumber()} updated to " . Str::headline($newStatus) . ".{$extra}");
    }

    public function runAutomation(PharmacyAutomationService $automation)
    {
        $this->requireAdmin();
        $result = $automation->run('admin_manual');

        return redirect()->route('pharmacy.index', ['tab' => 'automation'])
            ->with('success', 'Automation executed: ' . implode(' ', $result['notes']));
    }

    public function autoRestockLow(PharmacyAutomationService $automation)
    {
        $this->requireAdmin();
        $res = $automation->autoRestockLowStock(50);

        return redirect()->route('pharmacy.index', ['tab' => 'inventory'])
            ->with(
                'success',
                $res['restocked'] > 0
                    ? "Auto-restocked {$res['restocked']} low/out-of-stock item(s) (+{$res['units']} units to reach 50 each)."
                    : 'All items are already above the low-stock threshold.'
            );
    }

    // ==================== HELPERS ====================

    private function uploadMedicationImage(UploadedFile $file, string $name): string
    {
        $directory = public_path('images/medications');
        File::ensureDirectoryExists($directory);

        $ext = strtolower($file->extension() ?: $file->getClientOriginalExtension() ?: 'jpg');
        if ($ext === 'jpeg') {
            $ext = 'jpg';
        }
        if (! in_array($ext, ['jpg', 'png', 'webp'], true)) {
            $ext = 'jpg';
        }

        $slug = Str::slug(Str::limit($name, 40, '')) ?: 'medication';
        $filename = $slug . '-' . strtolower(Str::random(8)) . '.' . $ext;

        $file->move($directory, $filename);

        return 'images/medications/' . $filename;
    }

    private function deleteMedicationImage(?string $relativePath): void
    {
        if (! $relativePath) {
            return;
        }

        $normalized = str_replace('\\', '/', ltrim($relativePath, '/'));
        if (! str_starts_with($normalized, 'images/medications/') || str_contains($normalized, '..')) {
            return;
        }

        $fullPath = public_path($normalized);
        if (File::isFile($fullPath)) {
            File::delete($fullPath);
        }
    }

    private function buildCartSummary(User $user, ?Dependent $activeDependent = null): array
    {
        $cart = session('pharmacy_cart', []);
        $medIds = array_map('intval', array_keys($cart));
        $meds = $medIds ? Medication::whereIn('id', $medIds)->get()->keyBy('id') : collect();
        $allergiesToCheck = $activeDependent ? $activeDependent->allergies : $user->allergies;

        $items = [];
        $subtotal = 0.0;
        $hasRx = false;
        $allergyAlerts = [];
        $stockIssues = [];

        foreach ($cart as $medId => $qty) {
            $med = $meds->get((int) $medId);
            $qty = (int) $qty;
            if (! $med || $qty <= 0) {
                continue;
            }

            $lineTotal = round($med->price * $qty, 2);
            $subtotal += $lineTotal;
            if ($med->requires_prescription) {
                $hasRx = true;
            }

            $allergy = $med->allergyWarningFor($allergiesToCheck);
            if ($allergy) {
                $allergyAlerts[] = "{$med->name}: {$allergy}";
            }

            if ($med->stock_qty < $qty) {
                $stockIssues[] = "{$med->name} only has {$med->stock_qty} unit(s) left.";
            }

            $items[] = [
                'medication' => $med,
                'quantity' => $qty,
                'line_total' => $lineTotal,
                'allergy' => $allergy,
            ];
        }

        $deliveryFee = ($subtotal > 0 && $subtotal < PharmacyOrder::FREE_DELIVERY_THRESHOLD)
            ? PharmacyOrder::DELIVERY_FEE
            : 0.00;

        return compact('items', 'subtotal', 'deliveryFee', 'hasRx', 'allergyAlerts', 'stockIssues');
    }

    private function buildSmartSuggestions(User $user, ?Dependent $activeDependent = null): array
    {
        $dependentId = $activeDependent?->id;
        $isPediatric = $activeDependent && $activeDependent->date_of_birth && Carbon::parse($activeDependent->date_of_birth)->age < 18;
        $reasons = [];
        $keywords = [];

        if (! $isPediatric) {
            $latestVital = DailyVital::where('user_id', $user->id)
                ->forProfile($dependentId)
                ->orderByDesc('recorded_at')
                ->orderByDesc('id')
                ->first();

            if ($latestVital) {
                if (DailyVital::classifyBp($latestVital->systolic_bp, $latestVital->diastolic_bp)['flagged']) {
                    $reasons[] = "Latest BP {$latestVital->systolic_bp}/{$latestVital->diastolic_bp} mmHg";
                    $keywords = array_merge($keywords, ['Blood Pressure Monitor', 'Omega-3']);
                }
                if (DailyVital::classifyBmi($latestVital->bmi_value)['flagged']) {
                    $reasons[] = 'Latest BMI ' . number_format($latestVital->bmi_value, 1);
                    $keywords = array_merge($keywords, ['Multivitamin', 'Vitamin D3']);
                }
            }
        }

        $recentPositiveRtk = HealthRecord::where('user_id', $user->id)
            ->forProfile($dependentId)
            ->where('record_type', 'like', '%rtk%')
            ->where('result_status', 'like', '%positive%')
            ->orderByDesc('record_date')
            ->first();

        if ($recentPositiveRtk) {
            $reasons[] = 'Recent positive RTK self-test';
            $keywords = array_merge($keywords, ['Paracetamol', 'ORS', 'Vitamin C', 'Lozenges']);
        }

        if (empty($keywords)) {
            return ['reasons' => [], 'medications' => collect()];
        }

        $meds = Medication::where('stock_qty', '>', 0)
            ->where(function ($q) use ($keywords) {
                foreach (array_unique($keywords) as $kw) {
                    $q->orWhere('name', 'like', "%{$kw}%");
                }
            })
            ->take(4)
            ->get();

        return [
            'reasons' => array_unique($reasons),
            'medications' => $meds,
        ];
    }

    private function findRefillCandidate(User $user): ?PharmacyOrder
    {
        $completed = PharmacyOrder::completedStatus();
        if (! $completed) {
            return null;
        }

        $cutoff = Carbon::now(PharmacyOrder::TIMEZONE)
            ->subDays(PharmacyOrder::REFILL_REMINDER_DAYS)
            ->format('Y-m-d H:i:s');

        return PharmacyOrder::with('items.medication')
            ->where('user_id', $user->id)
            ->where('status', $completed)
            ->where('created_at', '<=', $cutoff)
            ->orderByDesc('created_at')
            ->first();
    }

    private function authorizeOrder(PharmacyOrder $order): void
    {
        $user = Auth::user();
        abort_unless(
            $user->role === 'admin' || (int) $order->user_id === (int) $user->id,
            403,
            'You do not have permission to access this order.'
        );
    }

    private function requireAdmin(): void
    {
        abort_unless(
            Auth::user()->role === 'admin',
            403,
            'Only administrators can manage pharmacy inventory and automations.'
        );
    }
}