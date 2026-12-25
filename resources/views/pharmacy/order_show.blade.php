@extends('layouts.app')

@section('title', 'Order ' . $order->referenceNumber())

@section('content')
    @php
        $stage = $statusMeta['stage'];
        $steps = [
            1 => 'Placed',
            2 => 'Preparing / Paid',
            3 => \App\Models\PharmacyOrder::isDeliveryValue($order->delivery_method) ? 'Out for Delivery' : 'Ready for Pickup',
            4 => 'Completed',
        ];
    @endphp

    <div class="max-w-3xl mx-auto space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <a href="{{ $isAdmin ? route('pharmacy.index', ['tab' => 'orders']) : route('pharmacy.orders') }}"
                class="text-sm font-semibold text-slate-600 hover:text-slate-900">
                ← Back to {{ $isAdmin ? 'Orders Console' : 'My Orders' }}
            </a>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('pharmacy.orders.pdf', ['order' => $order->id, 'preview' => 1]) }}" target="_blank" rel="noopener noreferrer"
                    class="px-3.5 py-2 rounded-xl text-xs font-semibold border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 transition">
                    Preview Receipt ↗
                </a>
                <a href="{{ route('pharmacy.orders.pdf', $order) }}"
                    class="px-4 py-2 rounded-xl text-xs font-semibold bg-rose-600 hover:bg-rose-700 text-white shadow-sm transition">
                    ↓ Receipt PDF
                </a>
            </div>
        </div>

        <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-6 sm:p-8 space-y-6">
            <div class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-100 pb-5">
                <div>
                    <p class="text-xs font-mono uppercase text-slate-400">Official E-Pharmacy Order</p>
                    <h1 class="text-2xl font-bold text-slate-900 mt-0.5">{{ $order->referenceNumber() }}</h1>
                    <p class="text-xs text-slate-500 mt-1">
                        Placed {{ $order->created_at?->format('d M Y, h:i A') }} • {{ $order->user->full_name }}
                    </p>
                </div>
                <span class="px-3.5 py-1.5 rounded-full text-xs font-bold border {{ $statusMeta['badge_class'] }}">
                    {{ $statusMeta['label'] }}
                </span>
            </div>

            <!-- Visual Progress Tracker -->
            @if ($stage === -1)
                <div class="rounded-2xl bg-rose-50 border border-rose-200 p-4 text-xs text-rose-800">
                    <p class="font-bold">Order Cancelled</p>
                    <p class="mt-0.5">{{ $meta['cancel_reason'] ?? 'Stock and any redeemed wellness points have been restored automatically.' }}</p>
                </div>
            @else
                <div class="grid grid-cols-4 gap-2">
                    @foreach ($steps as $num => $label)
                        <div class="text-center space-y-1.5">
                            <div class="h-2 rounded-full {{ $stage >= $num ? 'bg-teal-600' : 'bg-slate-200' }}"></div>
                            <p class="text-[11px] font-semibold {{ $stage >= $num ? 'text-teal-800' : 'text-slate-400' }}">{{ $label }}</p>
                        </div>
                    @endforeach
                </div>
            @endif

            <!-- Details Grid -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                <div class="bg-slate-50 rounded-2xl p-4">
                    <p class="text-xs font-semibold text-slate-500">{{ $order->deliveryLabel() }}</p>
                    <p class="text-slate-900 font-medium mt-1 text-xs leading-relaxed">{{ $order->delivery_address }}</p>
                    @if (! empty($meta['phone']))
                        <p class="text-xs text-slate-500 mt-1">Phone: {{ $meta['phone'] }}</p>
                    @endif
                </div>
                <div class="bg-slate-50 rounded-2xl p-4">
                    <p class="text-xs font-semibold text-slate-500">Payment Details</p>
                    <p class="font-semibold text-slate-900 mt-1">{{ $order->paymentLabel() }}</p>
                    <p class="text-xs text-slate-500 mt-0.5">
                        {{ $meta['payment_detail'] ?? '' }}
                        @if (! empty($meta['payment_ref'])) • Ref: {{ $meta['payment_ref'] }} @endif
                    </p>
                </div>
            </div>

            @if (! empty($meta['has_rx']))
                <div class="rounded-2xl bg-indigo-50 border border-indigo-200 p-4 text-xs text-indigo-900">
                    <p class="font-bold">Prescription (Rx) Review Info</p>
                    @if (! empty($meta['rx_record'])) <p class="mt-1">Linked record: {{ $meta['rx_record'] }}</p> @endif
                    @if (! empty($meta['rx_note'])) <p class="mt-0.5">Note: {{ $meta['rx_note'] }}</p> @endif
                </div>
            @endif

            <!-- Line Items -->
            <div class="border border-slate-200 rounded-2xl overflow-hidden">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 border-b border-slate-200 text-[11px] font-semibold uppercase text-slate-500">
                        <tr>
                            <th class="px-4 py-2.5">Item</th>
                            <th class="px-4 py-2.5 text-center">Qty</th>
                            <th class="px-4 py-2.5 text-right">Unit</th>
                            <th class="px-4 py-2.5 text-right">Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($order->items as $item)
                            <tr>
                                <td class="px-4 py-3 font-medium text-slate-900">
                                    {{ $item->medication?->name ?? 'Medication #' . $item->medication_id }}
                                </td>
                                <td class="px-4 py-3 text-center">{{ $item->quantity }}</td>
                                <td class="px-4 py-3 text-right text-xs text-slate-600">RM {{ number_format($item->unit_price, 2) }}</td>
                                <td class="px-4 py-3 text-right font-semibold">RM {{ number_format($item->lineTotal(), 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Totals -->
            <div class="max-w-xs ml-auto space-y-1.5 text-sm">
                <div class="flex justify-between text-slate-600">
                    <span>Subtotal</span>
                    <span>RM {{ number_format($meta['subtotal'] ?? $order->total_amount, 2) }}</span>
                </div>
                @if (isset($meta['delivery_fee']))
                    <div class="flex justify-between text-slate-600">
                        <span>Delivery Fee</span>
                        <span>{{ $meta['delivery_fee'] == 0 ? 'FREE' : 'RM ' . number_format($meta['delivery_fee'], 2) }}</span>
                    </div>
                @endif
                @if (! empty($meta['discount_amount']) && $meta['discount_amount'] > 0)
                    <div class="flex justify-between text-emerald-700">
                        <span>Points ({{ $meta['points_redeemed'] ?? 0 }} pts)</span>
                        <span>− RM {{ number_format($meta['discount_amount'], 2) }}</span>
                    </div>
                @endif
                <div class="pt-2 border-t border-slate-200 flex justify-between text-lg font-extrabold text-slate-900">
                    <span>Total Paid / Due</span>
                    <span>RM {{ number_format($order->total_amount, 2) }}</span>
                </div>
                @if (! empty($meta['cashback_awarded']) && ! empty($meta['cashback_points']))
                    <p class="text-[11px] text-emerald-700 text-right">
                        +{{ $meta['cashback_points'] }} cashback wellness pts credited!
                    </p>
                @endif
            </div>

            <!-- Actions -->
            <div class="pt-4 border-t border-slate-100 flex flex-wrap items-center justify-between gap-3">
                @if ($isAdmin)
                    <form method="POST" action="{{ route('pharmacy.admin.orders.status', $order) }}" class="flex items-center gap-2">
                        @csrf
                        @method('PATCH')
                        <select name="status" class="rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 text-xs font-semibold">
                            @foreach ($allStatuses as $st)
                                <option value="{{ $st }}" @selected($order->status === $st)>
                                    {{ \Illuminate\Support\Str::headline($st) }}
                                </option>
                            @endforeach
                        </select>
                        <button type="submit" class="px-4 py-2 rounded-xl text-xs font-semibold bg-slate-900 text-white hover:bg-slate-800 transition">
                            Update Status
                        </button>
                    </form>
                @else
                    <div class="flex flex-wrap gap-2">
                        @if ($order->canPatientCancel())
                            <form method="POST" action="{{ route('pharmacy.orders.cancel', $order) }}"
                                onsubmit="return confirm('Cancel this order? Stock and any redeemed points will be restored automatically.');">
                                @csrf
                                @method('PATCH')
                                <button type="submit"
                                    class="px-4 py-2 rounded-xl text-xs font-semibold bg-rose-50 text-rose-700 hover:bg-rose-100 transition">
                                    Cancel Order
                                </button>
                            </form>
                        @endif
                        <form method="POST" action="{{ route('pharmacy.orders.reorder', $order) }}">
                            @csrf
                            <button type="submit"
                                class="px-4 py-2 rounded-xl text-xs font-semibold bg-teal-700 text-white hover:bg-teal-800 transition">
                                Reorder All Items
                            </button>
                        </form>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection