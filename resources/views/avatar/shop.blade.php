@extends('layouts.app')

@section('title', 'Avatar Shop')

@section('content')
    <div class="max-w-4xl mx-auto space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <a href="{{ route('avatar.studio') }}" class="text-xs font-semibold text-teal-700 hover:underline">
                &larr; Back to wardrobe
            </a>
            <a href="{{ route('rewards.index') }}" class="text-xs font-semibold text-slate-600 hover:text-teal-700 hover:underline">
                Earn more points &rarr;
            </a>
        </div>

        <div class="space-y-1">
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">Avatar Shop</h1>
            <p class="text-xs sm:text-sm text-slate-500">Use Wellness Rewards points to unlock outfits and accessories.</p>
        </div>

        {{-- Points Balance Banner --}}
        <div class="rounded-2xl bg-white border border-slate-200 shadow-sm p-4 sm:p-5 flex items-center justify-between gap-3">
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Available points</p>
                <p class="text-2xl sm:text-3xl font-extrabold text-teal-900">{{ number_format($points) }} pts</p>
            </div>
            <a href="{{ route('rewards.index', ['tab' => 'games']) }}"
                title="Earn points via Wellness Rewards"
                class="w-10 h-10 rounded-full bg-teal-50 hover:bg-teal-100 border border-teal-200 text-teal-800 flex items-center justify-center font-bold text-lg transition">
                +
            </a>
        </div>

        {{-- Filter Tabs --}}
        <div class="space-y-3">
            <p class="text-xs font-bold text-slate-700">Shop outfits &amp; accessories</p>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('avatar.shop', ['slot' => 'all']) }}"
                    class="px-3.5 py-1.5 rounded-full text-xs font-semibold transition {{ $selectedSlot === 'all' ? 'bg-teal-900 text-white' : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-100' }}">
                    All items
                </a>
                @foreach ($slots as $slotKey => $slotLabel)
                    <a href="{{ route('avatar.shop', ['slot' => $slotKey]) }}"
                        class="px-3.5 py-1.5 rounded-full text-xs font-semibold transition {{ $selectedSlot === $slotKey ? 'bg-teal-900 text-white' : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-100' }}">
                        {{ $slotLabel }}
                    </a>
                @endforeach
            </div>
        </div>

        {{-- Catalog Grid (12 Items) --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach ($items as $item)
                @php
                    $isOwned = in_array($item['slug'], $ownedSlugs, true);
                    $isEquipped = ($layers[$item['slot']] ?? null) === $item['slug'];
                    $price = (int) $item['price'];
                    $missing = max(0, $price - $points);
                    $previewLayers = $layers;
                    $previewLayers[$item['slot']] = $item['slug'];
                @endphp
                <div class="rounded-3xl bg-white border {{ $isEquipped ? 'border-teal-400 ring-1 ring-teal-200' : 'border-slate-200' }} shadow-sm p-5 flex flex-col justify-between gap-4">
                    <div class="flex items-start gap-3.5">
                        <div class="w-16 h-20 rounded-2xl bg-slate-50 border border-slate-100 flex items-center justify-center shrink-0 overflow-hidden">
                            <x-avatar-character :layers="$previewLayers" mode="full" class="w-14 h-[72px]" />
                        </div>

                        <div class="min-w-0 space-y-1">
                            <h3 class="text-sm font-bold text-slate-900 leading-snug">{{ $item['name'] }}</h3>
                            <p class="text-[11px] text-slate-500 leading-relaxed">{{ $item['description'] }}</p>

                            @if ($isOwned)
                                <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">
                                    Owned
                                </span>
                            @else
                                <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">
                                    {{ $price }} pts
                                </span>
                            @endif
                        </div>
                    </div>

                    @if ($isEquipped)
                        <span class="w-full text-center px-4 py-2.5 rounded-xl text-xs font-bold bg-slate-100 text-slate-600">
                            Equipped
                        </span>
                    @elseif ($isOwned)
                        <form method="POST" action="{{ route('avatar.equip') }}">
                            @csrf
                            <input type="hidden" name="slug" value="{{ $item['slug'] }}">
                            <button type="submit"
                                class="w-full px-4 py-2.5 rounded-xl text-xs font-bold bg-white border border-teal-700 text-teal-800 hover:bg-teal-50 transition">
                                Equip item
                            </button>
                        </form>
                    @elseif ($points >= $price)
                        <a href="{{ route('avatar.confirm', $item['slug']) }}"
                            class="w-full text-center px-4 py-2.5 rounded-xl text-xs font-bold bg-teal-700 hover:bg-teal-800 text-white transition">
                            Redeem
                        </a>
                    @else
                        <button type="button" disabled
                            class="w-full px-4 py-2.5 rounded-xl text-xs font-semibold bg-slate-100 text-slate-400 cursor-not-allowed">
                            Need {{ $missing }} more points
                        </button>
                    @endif
                </div>
            @endforeach
        </div>

        {{-- Before you redeem footer box --}}
        <div class="rounded-2xl bg-slate-50 border border-slate-200 p-4 text-xs text-slate-600">
            <p class="font-bold text-slate-900">Before you redeem</p>
            <p class="mt-0.5">You only pay points once per item. Equip, remove, or switch owned items for free.</p>
        </div>
    </div>
@endsection
