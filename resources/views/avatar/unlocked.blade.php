@extends('layouts.app')

@section('title', 'Item Unlocked')

@section('content')
    <div class="max-w-lg mx-auto space-y-5">
        <a href="{{ route('avatar.shop') }}" class="inline-block text-xs font-semibold text-teal-700 hover:underline">
            &larr; Back to shop
        </a>

        <div>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Item unlocked</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">Your new item is ready to equip.</p>
        </div>

        @php
            $previewLayers = $layers;
            $previewLayers[$item['slot']] = $item['slug'];
        @endphp

        <div class="bg-white rounded-3xl border border-emerald-200 shadow-sm p-6 space-y-5">
            <div class="flex items-center gap-4">
                <div class="w-20 h-24 rounded-2xl bg-emerald-50 border border-emerald-100 flex items-center justify-center shrink-0">
                    <x-avatar-character :layers="$previewLayers" mode="full" class="w-16 h-20" />
                </div>
                <div class="space-y-1">
                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-bold">
                        &#10003; Unlocked
                    </span>
                    <h2 class="text-base font-bold text-slate-900">{{ $item['name'] }}</h2>
                    <p class="text-xs text-slate-500">Added to your wardrobe.</p>
                </div>
            </div>

            <div class="rounded-2xl bg-slate-50 border border-slate-100 p-4 space-y-2 text-xs">
                <div class="flex items-center justify-between text-slate-600">
                    <span>Points spent</span>
                    <span class="font-bold text-slate-900">{{ number_format($pointsSpent) }} pts</span>
                </div>
                <div class="flex items-center justify-between text-slate-600">
                    <span>Remaining balance</span>
                    <span class="font-extrabold text-teal-700">{{ number_format($remainingBalance) }} pts</span>
                </div>
            </div>

            <div class="rounded-2xl bg-teal-50/50 border border-teal-100 p-3.5 text-xs text-slate-600">
                <p class="font-bold text-slate-900">How to equip it</p>
                <p class="mt-0.5">Equip it now or switch to it later from your wardrobe.</p>
            </div>

            <div class="space-y-2.5">
                <form method="POST" action="{{ route('avatar.equip') }}">
                    @csrf
                    <input type="hidden" name="slug" value="{{ $item['slug'] }}">
                    <button type="submit"
                        class="w-full px-4 py-3 rounded-xl text-sm font-bold bg-teal-700 hover:bg-teal-800 text-white transition">
                        Equip item
                    </button>
                </form>

                <a href="{{ route('avatar.shop') }}"
                    class="block w-full text-center px-4 py-2.5 rounded-xl text-xs font-bold bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 transition">
                    Back to shop
                </a>
            </div>
        </div>
    </div>
@endsection
