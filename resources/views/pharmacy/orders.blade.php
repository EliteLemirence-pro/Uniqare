@extends('layouts.app')

@section('title', 'My Pharmacy Orders')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <a href="{{ route('pharmacy.index') }}" class="text-xs font-semibold text-slate-500 hover:text-slate-900">
                ← Back to E-Pharmacy
            </a>
            <h1 class="text-2xl font-bold text-slate-900 mt-1">My Pharmacy Orders</h1>
            <p class="text-sm text-slate-500">Track delivery or pickup status, reorder past medicines, and download receipts.</p>
        </div>
        <a href="{{ route('pharmacy.index') }}"
            class="px-4 py-2.5 rounded-2xl text-xs font-semibold bg-teal-700 hover:bg-teal-800 text-white transition">
            + Shop Medicines
        </a>
    </div>

    @if ($orders->isEmpty())
        <div class="bg-white rounded-3xl border border-slate-200 p-10 text-center space-y-2">
            <p class="text-base font-bold text-slate-800">No pharmacy orders yet</p>
            <p class="text-sm text-slate-500">Once you check out, your orders and PDF receipts will appear here.</p>
        </div>
    @else
        <div class="space-y-3">
            @foreach ($orders as $order)
                @php $sMeta = \App\Models\PharmacyOrder::statusMeta($order->status); @endphp
                <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-5 flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div class="space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-mono text-xs font-bold text-slate-900">{{ $order->referenceNumber() }}</span>
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold border {{ $sMeta['badge_class'] }}">
                                {{ $sMeta['label'] }}
                            </span>
                        </div>
                        <p class="text-xs text-slate-500">
                            {{ $order->created_at?->format('d M Y, h:i A') }}
                            • {{ $order->deliveryLabel() }}
                            • {{ $order->paymentLabel() }}
                            • {{ $order->items->sum('quantity') }} item(s)
                        </p>
                        <p class="text-base font-extrabold text-slate-900">
                            RM {{ number_format($order->total_amount, 2) }}
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <form method="POST" action="{{ route('pharmacy.orders.reorder', $order) }}">
                            @csrf
                            <button type="submit"
                                class="px-3 py-1.5 rounded-xl text-xs font-semibold bg-teal-50 text-teal-800 hover:bg-teal-100 transition">
                                Reorder
                            </button>
                        </form>
                        <a href="{{ route('pharmacy.orders.pdf', $order) }}"
                            class="px-3 py-1.5 rounded-xl text-xs font-semibold bg-rose-50 text-rose-700 hover:bg-rose-100 transition">
                            Receipt PDF ↓
                        </a>
                        <a href="{{ route('pharmacy.orders.show', $order) }}"
                            class="px-4 py-1.5 rounded-xl text-xs font-semibold bg-slate-900 text-white hover:bg-slate-800 transition">
                            Track Order →
                        </a>
                    </div>
                </div>
            @endforeach
        </div>

        @if ($orders->hasPages())
            <div class="pt-2">{{ $orders->links() }}</div>
        @endif
    @endif
@endsection