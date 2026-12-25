@php
    $imgUrl = $medication->imageUrl();
    $ph = $medication->placeholderMeta();
    $wrapperClass = $wrapperClass ?? 'h-40 w-full rounded-2xl';
    $iconClass = $iconClass ?? 'w-11 h-11';
    $showLabel = $showLabel ?? false;
@endphp

<div class="{{ $wrapperClass }} {{ $imgUrl ? 'bg-slate-50 border border-slate-100' : $ph['bg'] . ' border border-slate-100/80' }} overflow-hidden flex flex-col items-center justify-center shrink-0">
    @if ($imgUrl)
        <img src="{{ $imgUrl }}" alt="{{ $medication->name }}" loading="lazy"
            class="h-full w-full object-contain p-1.5">
    @else
        <svg class="{{ $iconClass }} {{ $ph['text'] }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            @switch($ph['kind'])
                @case('pill')
                    <path d="m10.5 20.5 10-10a4.95 4.95 0 1 0-7-7l-10 10a4.95 4.95 0 1 0 7 7Z"/>
                    <path d="m8.5 8.5 7 7"/>
                    @break
                @case('drop')
                    <path d="M12 2.69l5.66 5.66a8 8 0 1 1-11.31 0z"/>
                    @break
                @case('heart')
                    <path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/>
                    @break
                @case('device')
                    <path d="M22 12h-4l-3 9L9 3l-3 9H2"/>
                    @break
                @case('bottle')
                    <rect x="7" y="6" width="10" height="15" rx="2"/>
                    <path d="M9 6V3h6v3"/>
                    <path d="M10 13h4"/>
                    @break
                @case('capsule')
                    <rect x="3" y="8" width="18" height="8" rx="4"/>
                    <path d="M12 8v8"/>
                    @break
                @case('leaf')
                    <path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z"/>
                    <path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12"/>
                    @break
                @default
                    <rect x="3" y="3" width="18" height="18" rx="4"/>
                    <path d="M12 8v8M8 12h8"/>
            @endswitch
        </svg>
        @if ($showLabel)
            <span class="mt-1.5 text-[10px] font-semibold uppercase tracking-wide {{ $ph['text'] }} opacity-80">No Photo Yet</span>
        @endif
    @endif
</div>