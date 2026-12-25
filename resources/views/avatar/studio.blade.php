@extends('layouts.app')

@section('title', 'Avatar Studio')

@section('content')
    <div class="max-w-4xl mx-auto space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <a href="{{ route('profile.edit') }}" class="text-xs font-semibold text-teal-700 hover:underline">
                &larr; Back to profile
            </a>
            <a href="{{ route('rewards.index') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-amber-50 border border-amber-200 text-amber-800 text-xs font-bold hover:bg-amber-100 transition">
                <span>&#9733; {{ number_format($points) }} pts</span>
            </a>
        </div>

        <div class="space-y-1">
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">Avatar Studio</h1>
            <p class="text-xs sm:text-sm text-slate-500">Dress your avatar and mix outfits with accessories.</p>
        </div>

        {{-- LIVE PREVIEW Dark Grid Stage (matching Figma) --}}
        <div class="rounded-3xl border border-slate-800 bg-gradient-to-b from-slate-900 via-[#0d2f33] to-slate-950 p-6 sm:p-8 text-white shadow-sm relative overflow-hidden">
            {{-- Subtle perspective floor grid --}}
            <div class="pointer-events-none absolute inset-x-0 bottom-0 h-32 opacity-30"
                 style="background-image: linear-gradient(to right, rgba(94,234,212,0.35) 1px, transparent 1px), linear-gradient(to top, rgba(94,234,212,0.35) 1px, transparent 1px); background-size: 28px 20px;">
            </div>

            <div class="relative flex flex-col sm:flex-row items-center gap-6">
                <div class="flex-1 flex flex-col items-center">
                    <span class="self-start sm:self-center mb-2 inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-white/10 border border-white/15 text-[10px] font-bold uppercase tracking-wider text-teal-200">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                        Live Preview
                    </span>
                    <x-avatar-character :layers="$layers" mode="full" class="w-44 h-52 sm:w-48 sm:h-56 drop-shadow-xl" />
                </div>

                <div class="w-full sm:w-72 space-y-4 bg-white/5 backdrop-blur border border-white/10 rounded-2xl p-5">
                    <div>
                        <p class="text-[10px] font-semibold uppercase tracking-wider text-teal-200">Currently Wearing</p>
                        <p class="text-lg font-extrabold text-white mt-0.5">{{ $equippedOutfit['name'] ?? 'Classic Teal' }}</p>
                        @if ($equippedAccessories->isEmpty())
                            <p class="text-xs text-slate-300 mt-1">No accessories equipped</p>
                        @else
                            <div class="flex flex-wrap gap-1.5 mt-2">
                                @foreach ($equippedAccessories as $acc)
                                    <form method="POST" action="{{ route('avatar.unequip') }}" class="inline">
                                        @csrf
                                        <input type="hidden" name="slot" value="{{ $acc['slot'] }}">
                                        <button type="submit" title="Click to remove"
                                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-teal-500/20 border border-teal-300/30 text-[11px] font-semibold text-teal-100 hover:bg-rose-500/30 hover:border-rose-300/40 transition">
                                            {{ $acc['name'] }} &times;
                                        </button>
                                    </form>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <div class="text-xs text-slate-300 flex items-center justify-between pt-3 border-t border-white/10">
                        <span>Wardrobe unlocked</span>
                        <span class="font-bold text-white">{{ $ownedCount }} / {{ $totalCount }}</span>
                    </div>

                    <a href="{{ route('avatar.shop') }}"
                        class="w-full inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl bg-lime-300 hover:bg-lime-200 text-slate-950 text-xs font-extrabold transition shadow-sm">
                        Browse Avatar Shop &rarr;
                    </a>
                </div>
            </div>
        </div>

        {{-- YOUR WARDROBE --}}
        <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-6 space-y-4">
            <div>
                <h2 class="text-lg font-bold text-slate-900">Your wardrobe</h2>
                <p class="text-xs text-slate-500 mt-0.5">Equip one item per slot and mix accessories with any outfit.</p>
            </div>

            {{-- Slot Filter Chips --}}
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('avatar.studio', ['slot' => 'all']) }}"
                    class="px-3.5 py-1.5 rounded-full text-xs font-semibold transition {{ $selectedSlot === 'all' ? 'bg-teal-900 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                    All items
                </a>
                @foreach ($slots as $slotKey => $slotLabel)
                    <a href="{{ route('avatar.studio', ['slot' => $slotKey]) }}"
                        class="px-3.5 py-1.5 rounded-full text-xs font-semibold transition {{ $selectedSlot === $slotKey ? 'bg-teal-900 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                        {{ $slotLabel }}
                    </a>
                @endforeach
            </div>

            @if ($wardrobeItems->isEmpty())
                <div class="rounded-2xl bg-slate-50 border border-slate-200 p-6 text-center space-y-2">
                    <p class="text-sm font-semibold text-slate-700">No unlocked items in this category yet.</p>
                    <a href="{{ route('avatar.shop', ['slot' => $selectedSlot]) }}" class="inline-block text-xs font-bold text-teal-700 hover:underline">
                        Visit the Avatar Shop &rarr;
                    </a>
                </div>
            @else
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    @foreach ($wardrobeItems as $item)
                        @php
                            $previewLayers = $layers;
                            $previewLayers[$item['slot']] = $item['slug'];
                            $isEquipped = ($layers[$item['slot']] ?? null) === $item['slug'];
                        @endphp
                        <div class="rounded-2xl border {{ $isEquipped ? 'border-teal-400 bg-teal-50/40' : 'border-slate-200 bg-slate-50' }} p-4 flex items-center gap-4">
                            <div class="w-16 h-16 rounded-2xl bg-white border border-slate-200 flex items-center justify-center shrink-0 overflow-hidden">
                                <x-avatar-character :layers="$previewLayers" mode="full" class="w-14 h-16" />
                            </div>

                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-bold text-slate-900 truncate">{{ $item['name'] }}</p>
                                <p class="text-[11px] text-slate-500">{{ $slots[$item['slot']] ?? ucfirst($item['slot']) }}</p>
                            </div>

                            <div class="shrink-0">
                                @if ($isEquipped)
                                    @if ($item['slot'] === 'outfit')
                                        <span class="inline-flex px-3 py-1.5 rounded-xl bg-teal-100 text-teal-900 text-xs font-bold">
                                            Equipped
                                        </span>
                                    @else
                                        <form method="POST" action="{{ route('avatar.unequip') }}">
                                            @csrf
                                            <input type="hidden" name="slot" value="{{ $item['slot'] }}">
                                            <button type="submit"
                                                class="px-3 py-1.5 rounded-xl bg-white border border-slate-300 text-slate-700 hover:bg-rose-50 hover:text-rose-700 hover:border-rose-200 text-xs font-bold transition">
                                                Remove
                                            </button>
                                        </form>
                                    @endif
                                @else
                                    <form method="POST" action="{{ route('avatar.equip') }}">
                                        @csrf
                                        <input type="hidden" name="slug" value="{{ $item['slug'] }}">
                                        <input type="hidden" name="return_slot" value="{{ $selectedSlot }}">
                                        <button type="submit"
                                            class="px-3.5 py-1.5 rounded-xl bg-teal-700 hover:bg-teal-800 text-white text-xs font-bold transition">
                                            Equip
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            <p class="text-[11px] text-slate-400 pt-2 border-t border-slate-100">
                Your avatar outfit and accessories are saved to your Uniqare account and appear across the patient portal.
            </p>
        </div>
    </div>
@endsection
