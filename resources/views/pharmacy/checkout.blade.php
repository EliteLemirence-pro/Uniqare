@extends('layouts.app')

@section('title', 'Checkout')

@section('content')
    @php
        $firstDeliveryKey = array_key_first($deliveryOptions);
        $selectedDelivery = old('delivery_method', $firstDeliveryKey);
        $selectedPayment = old('payment_method', array_key_first($paymentOptions));
    @endphp

    <div class="space-y-2">
        <a href="{{ route('pharmacy.cart') }}" class="text-xs font-semibold text-slate-500 hover:text-slate-900">
            ← Back to Cart
        </a>
        <h1 class="text-2xl font-bold text-slate-900">Checkout</h1>
        <p class="text-sm text-slate-500">Choose delivery or self pickup, select your payment method, and confirm your order.</p>
    </div>

    @if (! empty($allergyAlerts))
        <div class="rounded-2xl bg-rose-50 border border-rose-200 px-4 py-3 text-xs text-rose-800">
            <p class="font-bold mb-1">⚠ Allergy Notice — Please verify before placing order:</p>
            @foreach ($allergyAlerts as $alert)
                <p>• {{ $alert }}</p>
            @endforeach
        </div>
    @endif

    <form method="POST" action="{{ route('pharmacy.checkout.submit') }}" class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        @csrf

        <!-- Left: Checkout Steps -->
        <div class="lg:col-span-2 space-y-5">
            <!-- Step 1: Delivery Method -->
            <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-5 sm:p-6 space-y-4">
                <h2 class="text-base font-bold text-slate-900">1. Delivery Option</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    @foreach ($deliveryOptions as $opt)
                        <label class="flex items-start gap-3 p-4 rounded-2xl border border-slate-200 cursor-pointer has-[:checked]:border-teal-600 has-[:checked]:bg-teal-50/50 transition">
                            <input type="radio" name="delivery_method" value="{{ $opt['value'] }}"
                                data-is-delivery="{{ $opt['is_delivery'] ? '1' : '0' }}"
                                @checked($selectedDelivery === $opt['value']) required
                                class="mt-1 accent-teal-700">
                            <div>
                                <p class="text-sm font-bold text-slate-900">{{ $opt['label'] }}</p>
                                <p class="text-xs text-slate-500 mt-0.5">{{ $opt['sub'] }}</p>
                            </div>
                        </label>
                    @endforeach
                </div>

                <!-- Conditional Delivery Address Fields -->
                <div id="delivery-address-box" class="space-y-3 pt-2 border-t border-slate-100">
                    <p class="text-xs font-bold uppercase tracking-wide text-teal-800">Delivery Address (Required)</p>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Street Address / Unit No.</label>
                        <input type="text" name="address_line" id="address_line" value="{{ old('address_line') }}"
                            placeholder="e.g. No. 18, Jalan Kristal 7/67, Seksyen 7"
                            class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-teal-600">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Postcode (5 digits)</label>
                            <input type="text" name="postcode" id="postcode" maxlength="5" value="{{ old('postcode') }}"
                                placeholder="40000"
                                class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-teal-600">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">City</label>
                            <input type="text" name="city" id="city" value="{{ old('city') }}"
                                placeholder="Shah Alam"
                                class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-teal-600">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">State</label>
                            <select name="state" id="state"
                                class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-teal-600">
                                <option value="">Select state...</option>
                                @foreach ($states as $st)
                                    <option value="{{ $st }}" @selected(old('state', 'Selangor') === $st)>{{ $st }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Recipient Phone</label>
                            <input type="text" name="phone" id="phone" value="{{ old('phone') }}"
                                placeholder="e.g. 012-3456789"
                                class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-teal-600">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Delivery Notes (optional)</label>
                            <input type="text" name="delivery_notes" value="{{ old('delivery_notes') }}"
                                placeholder="Leave with guardhouse / call on arrival"
                                class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-teal-600">
                        </div>
                    </div>
                </div>

                <!-- Pickup Info Box -->
                <div id="pickup-info-box" class="hidden rounded-2xl bg-slate-50 border border-slate-200 p-4 text-xs text-slate-700">
                    <p class="font-bold text-slate-900">Uniqare Clinic Pharmacy — Shah Alam (FREE Self Pickup)</p>
                    <p class="mt-1">Ground Floor Counter, Persiaran Kayangan, Seksyen 7, 40000 Shah Alam, Selangor.</p>
                    <p class="mt-0.5 text-slate-500">Pickup Hours: Mon–Sat, 09:00 AM – 08:00 PM (Break 01:00 PM – 02:00 PM).</p>
                </div>
            </div>

            <!-- Step 2: Payment Method -->
            <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-5 sm:p-6 space-y-4">
                <h2 class="text-base font-bold text-slate-900">2. Payment Method</h2>
                <div class="space-y-2.5">
                    @foreach ($paymentOptions as $opt)
                        <label class="flex items-start gap-3 p-4 rounded-2xl border border-slate-200 cursor-pointer has-[:checked]:border-teal-600 has-[:checked]:bg-teal-50/50 transition">
                            <input type="radio" name="payment_method" value="{{ $opt['value'] }}"
                                data-kind="{{ $opt['kind'] }}"
                                @checked($selectedPayment === $opt['value']) required
                                class="mt-1 accent-teal-700">
                            <div>
                                <p class="text-sm font-bold text-slate-900">{{ $opt['label'] }}</p>
                                <p class="text-xs text-slate-500 mt-0.5">{{ $opt['sub'] }}</p>
                            </div>
                        </label>
                    @endforeach
                </div>

                <div id="fpx-box" class="hidden pt-2 border-t border-slate-100">
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Select FPX Bank (Demo)</label>
                    <select name="fpx_bank"
                        class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-teal-600">
                        <option value="">Choose your bank...</option>
                        @foreach ($fpxBanks as $bank)
                            <option value="{{ $bank }}" @selected(old('fpx_bank', 'Maybank2u') === $bank)>{{ $bank }}</option>
                        @endforeach
                    </select>
                </div>

                <div id="card-box" class="hidden pt-2 border-t border-slate-100 grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Name on Card (Demo)</label>
                        <input type="text" name="card_name" value="{{ old('card_name', $user->full_name) }}"
                            class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Last 4 Digits Only (Demo Safe)</label>
                        <input type="text" name="card_last4" maxlength="4" value="{{ old('card_last4', '4242') }}"
                            placeholder="4242"
                            class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm">
                    </div>
                </div>
            </div>

            <!-- Step 3: Prescription Verification (Only if Rx item in cart) -->
            @if ($hasRx)
                <div class="bg-indigo-50/60 rounded-3xl border border-indigo-200 p-5 sm:p-6 space-y-3">
                    <h2 class="text-base font-bold text-indigo-950">3. Prescription (Rx) Review Required</h2>
                    <p class="text-xs text-indigo-800">
                        Your cart includes prescription-only medication(s). Link an existing Uniqare health record or add your doctor/prescription reference for pharmacist review.
                    </p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-indigo-900 mb-1">Link Health Record (optional)</label>
                            <select name="rx_record_id"
                                class="w-full rounded-xl border border-indigo-200 bg-white px-3 py-2 text-sm">
                                <option value="">None selected</option>
                                @foreach ($healthRecords as $rec)
                                    <option value="{{ $rec->id }}" @selected(old('rx_record_id') == $rec->id)>
                                        {{ $rec->referenceNumber() }} — {{ $rec->title }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-indigo-900 mb-1">Prescription / Doctor Note</label>
                            <input type="text" name="rx_note" value="{{ old('rx_note') }}"
                                placeholder="e.g. Prescribed by Dr. Elena Rostova"
                                class="w-full rounded-xl border border-indigo-200 bg-white px-3 py-2 text-sm">
                        </div>
                    </div>
                    <label class="flex items-start gap-2.5 text-xs text-indigo-950 cursor-pointer pt-1">
                        <input type="checkbox" name="rx_confirm" value="1" required class="mt-0.5 accent-indigo-700">
                        <span>I confirm I hold a valid prescription / consultation record for the Rx items above and agree to pharmacist verification before dispensing.</span>
                    </label>
                </div>
            @endif
        </div>

        <!-- Right: Summary + Points Redemption -->
        <div class="space-y-4">
            <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-5 space-y-4">
                <h2 class="text-base font-bold text-slate-900">Order Summary</h2>
                <div class="space-y-2.5 text-xs">
                    @foreach ($items as $item)
                        <div class="flex justify-between gap-2">
                            <span class="text-slate-700">
                                <strong>{{ $item['quantity'] }}×</strong> {{ $item['medication']->name }}
                            </span>
                            <span class="font-semibold text-slate-900 whitespace-nowrap">
                                RM {{ number_format($item['line_total'], 2) }}
                            </span>
                        </div>
                    @endforeach
                </div>

                @if ($maxRedeemablePoints >= 100)
                    <div class="rounded-2xl bg-amber-50 border border-amber-200 p-3 space-y-2">
                        <div class="flex items-center justify-between text-xs">
                            <span class="font-bold text-amber-900">Redeem Wellness Points</span>
                            <span class="text-amber-700">Balance: {{ $user->wellness_points }} pts</span>
                        </div>
                        <select name="redeem_points" id="redeem_points"
                            class="w-full rounded-xl border border-amber-300 bg-white px-3 py-2 text-xs font-semibold text-slate-800">
                            <option value="0">Do not redeem points</option>
                            @for ($pts = 100; $pts <= $maxRedeemablePoints; $pts += 100)
                                <option value="{{ $pts }}" @selected(old('redeem_points', 0) == $pts)>
                                    Redeem {{ $pts }} pts (− RM {{ number_format(($pts / 100) * 5, 2) }})
                                </option>
                            @endfor
                        </select>
                    </div>
                @endif

                <div class="pt-3 border-t border-slate-100 space-y-1.5 text-sm">
                    <div class="flex justify-between text-slate-600">
                        <span>Subtotal</span>
                        <span class="font-semibold text-slate-900">RM {{ number_format($subtotal, 2) }}</span>
                    </div>
                    <div class="flex justify-between text-slate-600">
                        <span>Delivery Fee</span>
                        <span id="summary-delivery" class="font-semibold text-slate-900">RM 0.00</span>
                    </div>
                    <div id="discount-row" class="hidden flex justify-between text-emerald-700">
                        <span>Points Discount</span>
                        <span id="summary-discount" class="font-semibold">− RM 0.00</span>
                    </div>
                    <div class="pt-2.5 border-t border-slate-200 flex justify-between text-lg font-extrabold text-slate-900">
                        <span>Total Payable</span>
                        <span id="summary-total">RM {{ number_format($subtotal, 2) }}</span>
                    </div>
                </div>

                <button type="submit"
                    class="w-full py-3 rounded-2xl text-sm font-bold bg-teal-700 hover:bg-teal-800 text-white shadow-sm transition">
                    Place Order &amp; Generate Receipt
                </button>
                <p class="text-[11px] text-center text-slate-400">
                    Demo checkout: stock deducts atomically via MySQL transaction. No real payment is charged.
                </p>
            </div>
        </div>
    </form>
@endsection

@push('scripts')
<script>
    (function () {
        const subtotal = {{ json_encode((float) $subtotal) }};
        const feeRule = {{ json_encode((float) \App\Models\PharmacyOrder::DELIVERY_FEE) }};
        const freeThreshold = {{ json_encode((float) \App\Models\PharmacyOrder::FREE_DELIVERY_THRESHOLD) }};

        const addrBox = document.getElementById('delivery-address-box');
        const pickupBox = document.getElementById('pickup-info-box');
        const requiredAddrIds = ['address_line', 'postcode', 'city', 'state', 'phone'];
        const fpxBox = document.getElementById('fpx-box');
        const cardBox = document.getElementById('card-box');
        const pointsSelect = document.getElementById('redeem_points');
        const delivEl = document.getElementById('summary-delivery');
        const discRow = document.getElementById('discount-row');
        const discEl = document.getElementById('summary-discount');
        const totalEl = document.getElementById('summary-total');

        function updateCheckoutUi() {
            const delivRadio = document.querySelector('input[name="delivery_method"]:checked');
            const isDelivery = delivRadio && delivRadio.dataset.isDelivery === '1';

            addrBox.classList.toggle('hidden', !isDelivery);
            pickupBox.classList.toggle('hidden', isDelivery);
            requiredAddrIds.forEach(id => {
                const el = document.getElementById(id);
                if (el) el.required = isDelivery;
            });

            const payRadio = document.querySelector('input[name="payment_method"]:checked');
            const kind = payRadio ? payRadio.dataset.kind : '';
            fpxBox.classList.toggle('hidden', kind !== 'fpx');
            cardBox.classList.toggle('hidden', kind !== 'card');

            const deliveryFee = (isDelivery && subtotal < freeThreshold) ? feeRule : 0;
            const pts = pointsSelect ? parseInt(pointsSelect.value || '0', 10) : 0;
            const discount = (pts / 100) * 5;
            const total = Math.max(0, subtotal + deliveryFee - discount);

            delivEl.textContent = deliveryFee === 0 ? 'FREE' : `RM ${deliveryFee.toFixed(2)}`;
            delivEl.className = 'font-semibold ' + (deliveryFee === 0 ? 'text-emerald-700' : 'text-slate-900');
            discRow.classList.toggle('hidden', discount <= 0);
            discEl.textContent = `− RM ${discount.toFixed(2)}`;
            totalEl.textContent = `RM ${total.toFixed(2)}`;
        }

        document.querySelectorAll('input[name="delivery_method"], input[name="payment_method"]').forEach(r => {
            r.addEventListener('change', updateCheckoutUi);
        });
        if (pointsSelect) pointsSelect.addEventListener('change', updateCheckoutUi);
        updateCheckoutUi();
    })();
</script>
@endpush