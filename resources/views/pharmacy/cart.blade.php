@extends('layouts.app')

@section('title', 'Shopping Cart')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <a href="{{ route('pharmacy.index') }}" class="text-xs font-semibold text-slate-500 hover:text-slate-900">
                ← Continue Shopping
            </a>
            <h1 class="text-2xl font-bold text-slate-900 mt-1">Your Pharmacy Cart</h1>
        </div>
        @if (! empty($items))
            <form method="POST" action="{{ route('pharmacy.cart.clear') }}"
                onsubmit="return confirm('Clear all items from your cart?');">
                @csrf
                @method('DELETE')
                <button type="submit" class="px-3.5 py-2 rounded-xl text-xs font-semibold bg-rose-50 text-rose-700 hover:bg-rose-100 transition">
                    Clear Cart
                </button>
            </form>
        @endif
    </div>

    @if (! empty($allergyAlerts))
        <div class="rounded-2xl bg-rose-50 border border-rose-200 px-4 py-3 text-xs text-rose-800 space-y-1">
            <p class="font-bold">⚠ Allergy Cross-Check Alert</p>
            @foreach ($allergyAlerts as $alert)
                <p>• {{ $alert }}</p>
            @endforeach
        </div>
    @endif

    @if (! empty($stockIssues))
        <div class="rounded-2xl bg-amber-50 border border-amber-300 px-4 py-3 text-xs text-amber-900 space-y-1">
            <p class="font-bold">Stock Adjustment Needed</p>
            @foreach ($stockIssues as $issue)
                <p>• {{ $issue }}</p>
            @endforeach
        </div>
    @endif

    @if (empty($items))
        <div class="bg-white rounded-3xl border border-slate-200 p-12 text-center space-y-3">
            <p class="text-base font-bold text-slate-800">Your cart is empty</p>
            <p class="text-sm text-slate-500">Browse over 30 medicines, supplements, and health kits.</p>
            <a href="{{ route('pharmacy.index') }}"
                class="inline-block px-5 py-2.5 rounded-2xl text-sm font-semibold bg-teal-700 hover:bg-teal-800 text-white transition">
                Browse E-Pharmacy
            </a>
        </div>
    @else
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
            <!-- Cart Items -->
            <div class="lg:col-span-2 space-y-3">
                @foreach ($items as $item)
                    @php $med = $item['medication']; @endphp
                    <div class="bg-white rounded-2xl border {{ $item['allergy'] ? 'border-rose-300' : 'border-slate-200' }} p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="flex items-center gap-3 min-w-0 flex-1">
                            @include('pharmacy._med_image', [
                                'medication' => $med,
                                'wrapperClass' => 'w-14 h-14 rounded-xl',
                                'iconClass' => 'w-6 h-6',
                            ])
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-1.5 mb-1">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-600">{{ $med->category }}</span>
                                    @if ($med->requires_prescription)
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-indigo-50 text-indigo-700">Rx Required</span>
                                    @endif
                                </div>
                                <p class="font-bold text-slate-900">{{ $med->name }}</p>
                                <p class="text-xs text-slate-500">
                                    RM {{ number_format($med->price, 2) }} each • {{ $med->stock_qty }} available
                                </p>
                            </div>
                        </div>

                        <div class="flex items-center justify-between sm:justify-end gap-3 shrink-0">
                            <form method="POST" action="{{ route('pharmacy.cart.update', $med) }}" class="flex items-center gap-1.5">
                                @csrf
                                @method('PATCH')
                                <input type="number" name="quantity" value="{{ $item['quantity'] }}" min="1" max="{{ max(1, $med->stock_qty) }}"
                                    class="w-16 rounded-xl border border-slate-200 bg-slate-50 px-2 py-1.5 text-center text-sm font-semibold">
                                <button type="submit"
                                    class="px-2.5 py-1.5 rounded-xl text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-700 transition">
                                    Update
                                </button>
                            </form>

                            <p class="w-24 text-right font-bold text-slate-900 text-sm">
                                RM {{ number_format($item['line_total'], 2) }}
                            </p>

                            <form method="POST" action="{{ route('pharmacy.cart.remove', $med) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-xs font-semibold text-rose-600 hover:underline">Remove</button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- Order Summary Sidebar -->
            <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-5 h-fit space-y-4">
                <h2 class="text-base font-bold text-slate-900">Order Summary</h2>
                <div class="space-y-2 text-sm">
                    <div class="flex justify-between text-slate-600">
                        <span>Subtotal</span>
                        <span class="font-semibold text-slate-900">RM {{ number_format($subtotal, 2) }}</span>
                    </div>
                    <div class="flex justify-between text-slate-600">
                        <span>Est. Home Delivery</span>
                        <span class="font-semibold {{ $deliveryFee == 0 ? 'text-emerald-700' : 'text-slate-900' }}">
                            {{ $deliveryFee == 0 ? 'FREE' : 'RM ' . number_format($deliveryFee, 2) }}
                        </span>
                    </div>
                    @if ($subtotal < \App\Models\PharmacyOrder::FREE_DELIVERY_THRESHOLD)
                        <p class="text-[11px] text-teal-700 bg-teal-50 rounded-xl px-3 py-2">
                            Add RM {{ number_format(\App\Models\PharmacyOrder::FREE_DELIVERY_THRESHOLD - $subtotal, 2) }} more for free home delivery (or choose free Self Pickup at checkout).
                        </p>
                    @endif
                    <div class="pt-3 border-t border-slate-100 flex justify-between text-base font-extrabold text-slate-900">
                        <span>Est. Total</span>
                        <span>RM {{ number_format($subtotal + $deliveryFee, 2) }}</span>
                    </div>
                </div>

                @if ($hasRx)
                    <div class="rounded-xl bg-indigo-50 border border-indigo-200 px-3 py-2 text-[11px] text-indigo-800">
                        Includes Rx medicine(s). You’ll provide a prescription/consultation note during checkout.
                    </div>
                @endif

                <a href="{{ route('pharmacy.checkout') }}"
                    class="block w-full text-center py-3 rounded-2xl text-sm font-bold bg-teal-700 hover:bg-teal-800 text-white shadow-sm transition">
                    Proceed to Checkout →
                </a>
            </div>
        </div>
    @endif
@endsection