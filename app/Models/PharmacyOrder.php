<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PharmacyOrder extends Model
{
    protected $table = 'pharmacy_orders';
    public $timestamps = false;

    public const TIMEZONE = 'Asia/Kuala_Lumpur';
    public const DELIVERY_FEE = 6.00;
    public const FREE_DELIVERY_THRESHOLD = 80.00;
    public const POINTS_PER_BLOCK = 100;
    public const RM_PER_BLOCK = 5.00;
    public const CASHBACK_RM_STEP = 5.00; // 1 pt earned per RM 5 spent on completion
    public const STALE_PENDING_HOURS = 24;
    public const REFILL_REMINDER_DAYS = 25;

    private static array $columnEnumCache = [];

    protected $fillable = [
        'user_id',
        'total_amount',
        'delivery_method',
        'delivery_address',
        'payment_method',
        'status',
        'created_at',
    ];

    protected $casts = [
        'total_amount' => 'float',
        'created_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function items()
    {
        return $this->hasMany(PharmacyOrderItem::class, 'order_id');
    }

    public function referenceNumber(): string
    {
        return 'UQ-RX-' . str_pad((string) $this->id, 5, '0', STR_PAD_LEFT);
    }

    public function meta(): array
    {
        return Cache::store('file')->get("pharmacy_order_meta_{$this->id}", []);
    }

    public function saveMeta(array $data): void
    {
        $merged = array_merge($this->meta(), $data);
        Cache::store('file')->forever("pharmacy_order_meta_{$this->id}", $merged);
    }

    public static function enumValues(string $column, array $fallback): array
    {
        if (isset(self::$columnEnumCache[$column])) {
            return self::$columnEnumCache[$column];
        }

        try {
            $row = DB::selectOne("SHOW COLUMNS FROM pharmacy_orders WHERE Field = ?", [$column]);
            $typeDef = $row->Type ?? $row->type ?? '';

            if (is_string($typeDef) && str_starts_with(strtolower($typeDef), 'enum(')) {
                preg_match_all("/'((?:[^']|'')*)'/", $typeDef, $matches);
                if (! empty($matches[1])) {
                    self::$columnEnumCache[$column] = array_map(
                        fn (string $v) => str_replace("''", "'", $v),
                        $matches[1]
                    );

                    return self::$columnEnumCache[$column];
                }
            }
        } catch (\Throwable) {
            // Fall back safely if schema inspection fails
        }

        self::$columnEnumCache[$column] = $fallback;

        return $fallback;
    }

    public static function deliveryOptions(): array
    {
        $values = static::enumValues('delivery_method', ['delivery', 'self_pickup']);
        $options = [];

        foreach ($values as $val) {
            $lower = strtolower($val);
            $isDelivery = str_contains($lower, 'deliv') || str_contains($lower, 'courier') || str_contains($lower, 'ship');
            $options[$val] = [
                'value' => $val,
                'is_delivery' => $isDelivery,
                'label' => $isDelivery ? 'Home Delivery' : 'Self Pickup (Clinic Counter)',
                'sub' => $isDelivery
                    ? 'RM 6.00 flat fee (FREE on orders RM 80.00+)'
                    : 'FREE • Uniqare Pharmacy, Shah Alam (Mon–Sat, 9 AM – 8 PM)',
            ];
        }

        return $options;
    }

    public static function isDeliveryValue(string $val): bool
    {
        $options = static::deliveryOptions();

        return $options[$val]['is_delivery'] ?? str_contains(strtolower($val), 'deliv');
    }

    public static function paymentOptions(): array
    {
        $values = static::enumValues('payment_method', ['fpx', 'card', 'cod']);
        $options = [];

        foreach ($values as $val) {
            $lower = strtolower($val);

            if (str_contains($lower, 'fpx') || str_contains($lower, 'bank') || str_contains($lower, 'online')) {
                $options[$val] = [
                    'value' => $val,
                    'kind' => 'fpx',
                    'label' => 'FPX Online Banking',
                    'sub' => 'Instant verification (simulated Maybank2u, CIMB, Public Bank & more)',
                ];
            } elseif (str_contains($lower, 'card') || str_contains($lower, 'credit') || str_contains($lower, 'debit')) {
                $options[$val] = [
                    'value' => $val,
                    'kind' => 'card',
                    'label' => 'Credit / Debit Card',
                    'sub' => 'Visa / Mastercard (simulated safe demo payment)',
                ];
            } elseif (str_contains($lower, 'wallet') || str_contains($lower, 'tng') || str_contains($lower, 'ewallet')) {
                $options[$val] = [
                    'value' => $val,
                    'kind' => 'ewallet',
                    'label' => 'eWallet (Touch ’n Go / GrabPay)',
                    'sub' => 'Instant simulated eWallet payment',
                ];
            } elseif (str_contains($lower, 'cod') || str_contains($lower, 'cash') || str_contains($lower, 'counter') || str_contains($lower, 'pickup')) {
                $options[$val] = [
                    'value' => $val,
                    'kind' => 'cod',
                    'label' => 'Cash on Delivery / Pay at Clinic',
                    'sub' => 'Pay cash or DuitNow QR upon arrival or pickup',
                ];
            } else {
                $options[$val] = [
                    'value' => $val,
                    'kind' => 'other',
                    'label' => Str::headline($val),
                    'sub' => 'Standard checkout payment option',
                ];
            }
        }

        return $options;
    }

    public static function statusValues(): array
    {
        return static::enumValues('status', [
            'pending',
            'processing',
            'out_for_delivery',
            'ready_for_pickup',
            'completed',
            'cancelled',
        ]);
    }

    public static function findStatusByKeywords(array $keywords): ?string
    {
        $values = static::statusValues();
        foreach ($keywords as $kw) {
            foreach ($values as $val) {
                if (str_contains(strtolower($val), $kw)) {
                    return $val;
                }
            }
        }

        return null;
    }

    public static function initialStatusForPayment(string $paymentKind): string
    {
        $values = static::statusValues();

        if (in_array($paymentKind, ['fpx', 'card', 'ewallet'], true)) {
            $paid = static::findStatusByKeywords(['paid', 'process', 'prepar', 'pack', 'confirm']);
            if ($paid !== null) {
                return $paid;
            }
        }

        return static::findStatusByKeywords(['pending', 'unpaid']) ?? $values[0];
    }

    public static function cancelledStatus(): ?string
    {
        return static::findStatusByKeywords(['cancel']);
    }

    public static function completedStatus(): ?string
    {
        return static::findStatusByKeywords(['complet', 'deliver', 'done']);
    }

    public static function pendingStatus(): ?string
    {
        return static::findStatusByKeywords(['pending', 'unpaid']);
    }

    public static function statusMeta(string $status): array
    {
        $lower = strtolower($status);

        return match (true) {
            str_contains($lower, 'cancel') => [
                'label' => Str::headline($status),
                'stage' => -1,
                'badge_class' => 'bg-rose-50 text-rose-700 border-rose-200',
                'pdf_bg' => '#fff1f2',
                'pdf_color' => '#be123c',
                'pdf_border' => '#fecdd3',
            ],
            str_contains($lower, 'complet') || $lower === 'delivered' => [
                'label' => Str::headline($status),
                'stage' => 4,
                'badge_class' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                'pdf_bg' => '#ecfdf5',
                'pdf_color' => '#047857',
                'pdf_border' => '#a7f3d0',
            ],
            str_contains($lower, 'out_for') || str_contains($lower, 'ship') || str_contains($lower, 'ready') || str_contains($lower, 'dispatch') => [
                'label' => Str::headline($status),
                'stage' => 3,
                'badge_class' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
                'pdf_bg' => '#eef2ff',
                'pdf_color' => '#4338ca',
                'pdf_border' => '#c7d2fe',
            ],
            str_contains($lower, 'process') || str_contains($lower, 'paid') || str_contains($lower, 'pack') || str_contains($lower, 'prepar') || str_contains($lower, 'confirm') => [
                'label' => Str::headline($status),
                'stage' => 2,
                'badge_class' => 'bg-teal-50 text-teal-800 border-teal-200',
                'pdf_bg' => '#f0fdfa',
                'pdf_color' => '#115e59',
                'pdf_border' => '#99f6e4',
            ],
            default => [
                'label' => Str::headline($status),
                'stage' => 1,
                'badge_class' => 'bg-amber-50 text-amber-800 border-amber-200',
                'pdf_bg' => '#fffbeb',
                'pdf_color' => '#92400e',
                'pdf_border' => '#fde68a',
            ],
        };
    }

    public function canPatientCancel(): bool
    {
        $stage = static::statusMeta($this->status)['stage'];

        return $stage >= 1 && $stage <= 2 && static::cancelledStatus() !== null;
    }

    public function deliveryLabel(): string
    {
        $options = static::deliveryOptions();

        return $options[$this->delivery_method]['label'] ?? Str::headline($this->delivery_method);
    }

    public function paymentLabel(): string
    {
        $options = static::paymentOptions();

        return $options[$this->payment_method]['label'] ?? Str::headline($this->payment_method);
    }

    public static function malaysiaStates(): array
    {
        return [
            'Selangor',
            'Kuala Lumpur',
            'Putrajaya',
            'Johor',
            'Pulau Pinang',
            'Perak',
            'Negeri Sembilan',
            'Melaka',
            'Pahang',
            'Kedah',
            'Kelantan',
            'Terengganu',
            'Perlis',
            'Sabah',
            'Sarawak',
            'Labuan',
        ];
    }

    public static function fpxBanks(): array
    {
        return [
            'Maybank2u',
            'CIMB Clicks',
            'Public Bank',
            'RHB Now',
            'Hong Leong Connect',
            'AmBank',
            'Bank Islam',
            'BSN',
            'Alliance Bank',
            'Affin Bank',
        ];
    }
}