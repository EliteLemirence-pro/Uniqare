@extends('layouts.app')

@section('title', 'Confirm Redemption')

@section('content')
    <div class="max-w-lg mx-auto space-y-5">
        <a href="{{ route('avatar.shop') }}" class="inline-block text-xs font-semibold text-teal-700 hover:underline">
            &larr; Back to shop
        </a>

        <div>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Confirm redemption</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">Review the item and your points before confirming.</p>
        </div>

        @php
            $previewLayers = $layers;
            $previewLayers[$item['slot']] = $item['slug'];
        @endphp

        <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-6 space-y-5">
            <div class="flex items-center gap-4">
                <div class="w-20 h-24 rounded-2xl bg-slate-50 border border-slate-100 flex items-center justify-center shrink-0">
                    <x-avatar-character :layers="$previewLayers" mode="full" class="w-16 h-20" />
                </div>
                <div class="space-y-1">
                    <h2 class="text-base font-bold text-slate-900">{{ $item['name'] }}</h2>
                    <p class="text-xs text-slate-500 leading-relaxed">{{ $item['description'] }}</p>
                </div>
            </div>

            <div class="rounded-2xl bg-slate-50 border border-slate-100 p-4 space-y-2.5 text-xs">
                <div class="flex items-center justify-between text-slate-600">
                    <span>Available points</span>
                    <span class="font-bold text-slate-900">{{ number_format($balance) }} pts</span>
                </div>
                <div class="flex items-center justify-between text-slate-600">
                    <span>Reward cost</span>
                    <span class="font-bold text-rose-600">-{{ number_format((int) $item['price']) }} pts</span>
                </div>
                <div class="flex items-center justify-between pt-2.5 border-t border-slate-200 text-sm">
                    <span class="font-bold text-slate-900">Balance after redemption</span>
                    <span class="font-extrabold {{ $canAfford ? 'text-teal-700' : 'text-rose-600' }}">
                        {{ number_format($afterBalance) }} pts
                    </span>
                </div>
            </div>

            <div class="space-y-2.5">
                @if ($canAfford)
                    <form method="POST" action="{{ route('avatar.redeem', $item['slug']) }}">
                        @csrf
                        <button type="submit"
                            class="w-full px-4 py-3 rounded-xl text-sm font-bold bg-teal-700 hover:bg-teal-800 text-white transition">
                            Confirm redemption
                        </button>
                    </form>
                @else
                    <button type="button" disabled
                        class="w-full px-4 py-3 rounded-xl text-sm font-semibold bg-slate-100 text-slate-400 cursor-not-allowed">
                        Not enough points
                    </button>
                @endif

                <a href="{{ route('avatar.shop') }}"
                    class="block w-full text-center px-4 py-2.5 rounded-xl text-xs font-bold bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 transition">
                    Cancel
                </a>
            </div>
        </div>

        <div class="rounded-2xl bg-slate-50 border border-slate-200 p-4 text-xs text-slate-600">
            <p class="font-bold text-slate-900">Where to use it</p>
            <p class="mt-0.5">Once unlocked, the item appears in your wardrobe and can be equipped on your profile avatar.</p>
        </div>
    </div>
@endsection
