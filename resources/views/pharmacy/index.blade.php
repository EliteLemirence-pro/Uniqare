@extends('layouts.app')

@section('title', 'E-Pharmacy')

@section('content')
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-teal-700">Licensed Digital Dispensary</p>
            <h1 class="text-2xl font-bold text-slate-900 mt-0.5">Uniqare E-Pharmacy</h1>
            <p class="text-sm text-slate-500 mt-1">Transparent RM pricing • Free delivery on orders RM 80+ • Earn wellness cashback pts.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('pharmacy.orders') }}"
                class="px-4 py-2.5 rounded-2xl text-xs font-semibold border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 transition">
                My Orders
            </a>
            <a href="{{ route('pharmacy.cart') }}"
                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-2xl text-xs font-semibold bg-teal-700 hover:bg-teal-800 text-white shadow-sm transition">
                Cart
                <span class="px-2 py-0.5 rounded-full bg-white text-teal-800 font-bold text-[11px]">{{ $cartCount }}</span>
            </a>
        </div>
    </div>

    <!-- Automation Banner 1: Refill Reminder -->
    @if ($refillOrder)
        <div class="rounded-3xl border border-amber-300 bg-amber-50 p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-amber-800">Auto Refill Reminder</p>
                <p class="text-sm font-semibold text-amber-950 mt-0.5">
                    Your order {{ $refillOrder->referenceNumber() }} from {{ $refillOrder->created_at->format('d M Y') }} may be ready for a refill.
                </p>
            </div>
            <form method="POST" action="{{ route('pharmacy.orders.reorder', $refillOrder) }}">
                @csrf
                <button type="submit"
                    class="px-4 py-2 rounded-xl text-xs font-bold bg-amber-600 hover:bg-amber-700 text-white transition">
                    Reorder All Items →
                </button>
            </form>
        </div>
    @endif

    <!-- Automation Banner 2: Smart Cross-Module Suggestions -->
    @if ($smartSuggestions['medications']->isNotEmpty())
        <div class="rounded-3xl border border-teal-200 bg-teal-50/70 p-4 sm:p-5 space-y-3">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-teal-800">Smart Wellness Suggestions</p>
                <p class="text-xs text-teal-900 mt-0.5">
                    Based on: <strong>{{ implode(' • ', $smartSuggestions['reasons']) }}</strong>
                    <span class="text-teal-700">(general wellness items, not a prescription)</span>
                </p>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5">
                @foreach ($smartSuggestions['medications'] as $sug)
                    <div class="bg-white rounded-2xl border border-teal-100 p-3 flex flex-col justify-between gap-2.5">
                        <div class="flex items-center gap-2.5">
                            @include('pharmacy._med_image', [
                                'medication' => $sug,
                                'wrapperClass' => 'w-11 h-11 rounded-xl',
                                'iconClass' => 'w-5 h-5',
                            ])
                            <div class="min-w-0">
                                <p class="text-xs font-bold text-slate-900 leading-snug line-clamp-2">{{ $sug->name }}</p>
                                <p class="text-xs font-semibold text-teal-700 mt-0.5">RM {{ number_format($sug->price, 2) }}</p>
                            </div>
                        </div>
                        <form method="POST" action="{{ route('pharmacy.cart.add', $sug) }}">
                            @csrf
                            <input type="hidden" name="quantity" value="1">
                            <button type="submit"
                                class="w-full py-1.5 rounded-xl text-[11px] font-semibold bg-teal-700 hover:bg-teal-800 text-white transition">
                                + Add to Cart
                            </button>
                        </form>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <!-- Search & Multi-Filter Bar -->
    <form method="GET" action="{{ route('pharmacy.index') }}"
        class="bg-white rounded-3xl border border-slate-200 shadow-sm p-4 space-y-3">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
            <div class="lg:col-span-2">
                <label class="block text-xs font-semibold text-slate-500 mb-1">Search Medicine</label>
                <input type="text" name="search" value="{{ $search }}"
                    placeholder="e.g. Paracetamol, Vitamin, Monitor..."
                    class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-teal-600">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">Category</label>
                <select name="category"
                    class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-teal-600">
                    <option value="">All Categories</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat }}" @selected($category === $cat)>{{ $cat }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">Type</label>
                <select name="rx"
                    class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-teal-600">
                    <option value="">OTC &amp; Rx</option>
                    <option value="otc" @selected($rxFilter === 'otc')>OTC Only</option>
                    <option value="rx" @selected($rxFilter === 'rx')>Rx Required Only</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">Availability</label>
                <select name="stock"
                    class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-teal-600">
                    <option value="">All Items</option>
                    <option value="in_stock" @selected($stockFilter === 'in_stock')>In Stock Only</option>
                    <option value="low_stock" @selected($stockFilter === 'low_stock')>Low Stock</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">Sort By</label>
                <select name="sort" onchange="this.form.submit()"
                    class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-teal-600">
                    <option value="default" @selected($sort === 'default')>Default</option>
                    <option value="name_asc" @selected($sort === 'name_asc')>Name: A–Z</option>
                    <option value="name_desc" @selected($sort === 'name_desc')>Name: Z–A</option>
                    <option value="category_asc" @selected($sort === 'category_asc')>Category: A–Z</option>
                    <option value="category_desc" @selected($sort === 'category_desc')>Category: Z–A</option>
                    <option value="price_asc" @selected($sort === 'price_asc')>Price: Low → High</option>
                    <option value="price_desc" @selected($sort === 'price_desc')>Price: High → Low</option>
                    <option value="stock_desc" @selected($sort === 'stock_desc')>Stock: High → Low</option>
                    <option value="stock_asc" @selected($sort === 'stock_asc')>Stock: Low → High</option>
                </select>
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
            <div class="flex items-center gap-2 text-xs">
                <span class="font-semibold text-slate-500">Price (RM):</span>
                <input type="number" step="0.1" min="0" name="min_price" value="{{ $minPrice }}" placeholder="Min"
                    class="w-20 rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-xs focus:outline-none focus:ring-2 focus:ring-teal-600">
                <span class="text-slate-400">–</span>
                <input type="number" step="0.1" min="0" name="max_price" value="{{ $maxPrice }}" placeholder="Max"
                    class="w-20 rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-xs focus:outline-none focus:ring-2 focus:ring-teal-600">
            </div>

            <div class="flex items-center gap-2">
                <a href="{{ route('pharmacy.index') }}"
                    class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-100 transition">
                    Reset
                </a>
                <button type="submit"
                    class="px-5 py-2 rounded-xl text-xs font-semibold bg-teal-700 hover:bg-teal-800 text-white transition">
                    Apply Filters
                </button>
            </div>
        </div>
    </form>

    <!-- Category Pills -->
    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('pharmacy.index', request()->except(['category', 'page'])) }}"
            class="px-3.5 py-1.5 rounded-full text-xs font-semibold border transition {{ $category === '' ? 'bg-teal-700 text-white border-teal-700' : 'bg-white text-slate-600 border-slate-200 hover:border-teal-400' }}">
            All
        </a>
        @foreach ($categories as $cat)
            <a href="{{ route('pharmacy.index', array_merge(request()->except('page'), ['category' => $cat])) }}"
                class="px-3.5 py-1.5 rounded-full text-xs font-semibold border transition {{ $category === $cat ? 'bg-teal-700 text-white border-teal-700' : 'bg-white text-slate-600 border-slate-200 hover:border-teal-400' }}">
                {{ $cat }}
            </a>
        @endforeach
    </div>

    <!-- Product Grid -->
    @if ($medications->isEmpty())
        <div class="bg-white rounded-3xl border border-slate-200 p-10 text-center">
            <p class="text-base font-semibold text-slate-800">No medicines match your filters</p>
            <p class="text-sm text-slate-500 mt-1">Try clearing your search or widening the price range.</p>
        </div>
    @else
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach ($medications as $med)
                @php
                    $stockMeta = $med->stockMeta();
                    $allergyWarning = $med->allergyWarningFor(auth()->user()->allergies);
                @endphp
                <div class="bg-white rounded-3xl border {{ $allergyWarning ? 'border-rose-300' : 'border-slate-200' }} shadow-sm p-5 flex flex-col justify-between gap-4 hover:border-teal-300 transition">
                    <div class="space-y-3">
                        @include('pharmacy._med_image', [
                            'medication' => $med,
                            'wrapperClass' => 'h-40 w-full rounded-2xl',
                            'iconClass' => 'w-11 h-11',
                            'showLabel' => true,
                        ])

                        <div class="flex flex-wrap items-center justify-between gap-1.5">
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-600">
                                {{ $med->category }}
                            </span>
                            @if ($med->requires_prescription)
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">
                                    Rx Required
                                </span>
                            @else
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-teal-50 text-teal-800 border border-teal-200">
                                    OTC
                                </span>
                            @endif
                        </div>

                        <div>
                            <h2 class="text-base font-bold text-slate-900 leading-snug min-h-[2.75rem] line-clamp-2">{{ $med->name }}</h2>
                            <p class="text-[11px] font-mono text-slate-400 mt-0.5">{{ $med->shortCode() }}</p>
                        </div>

                        <div class="flex items-end justify-between gap-2 pt-1">
                            <p class="text-xl font-extrabold text-slate-900">
                                RM {{ number_format($med->price, 2) }}
                            </p>
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold border {{ $stockMeta['badge_class'] }}">
                                {{ $stockMeta['label'] }}
                            </span>
                        </div>

                        @if ($allergyWarning)
                            <div class="rounded-xl bg-rose-50 border border-rose-200 px-3 py-1.5 text-[11px] font-medium text-rose-700">
                                ⚠ {{ $allergyWarning }}
                            </div>
                        @elseif ($med->requires_prescription)
                            <p class="text-[11px] text-indigo-700">
                                Pharmacist prescription confirmation required at checkout.
                            </p>
                        @endif
                    </div>

                    @if ($med->stock_qty > 0)
                        <form method="POST" action="{{ route('pharmacy.cart.add', $med) }}" class="flex items-center gap-2 pt-2 border-t border-slate-100">
                            @csrf
                            <input type="number" name="quantity" value="1" min="1" max="{{ $med->stock_qty }}"
                                class="w-16 rounded-xl border border-slate-200 bg-slate-50 px-2.5 py-2 text-center text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-teal-600">
                            <button type="submit"
                                class="flex-1 py-2 rounded-xl text-xs font-semibold bg-teal-700 hover:bg-teal-800 text-white transition">
                                + Add to Cart
                            </button>
                        </form>
                    @else
                        <div class="pt-2 border-t border-slate-100">
                            <button type="button" disabled
                                class="w-full py-2 rounded-xl text-xs font-semibold bg-slate-100 text-slate-400 cursor-not-allowed">
                                Out of Stock
                            </button>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>

        @if ($medications->hasPages())
            <div class="pt-2">
                {{ $medications->links() }}
            </div>
        @endif
    @endif
@endsection