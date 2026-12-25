@props([
    'layers' => [],
    'mode' => 'full', // 'full' | 'portrait'
    'class' => 'w-24 h-28',
])

@php
    $outfit = $layers['outfit'] ?? 'classic-teal';
    $headwear = $layers['headwear'] ?? null;
    $eyewear = $layers['eyewear'] ?? null;
    $back = $layers['back'] ?? null;
    $skin = $layers['skin_tone'] ?? '#e2b491';
    $skinShade = '#c99672';
    $skinHighlight = '#ecc4a5';

    // Outfit palettes
    $palettes = [
        'classic-teal' => [
            'top' => '#0f766e',
            'topShade' => '#115e59',
            'sleeve' => '#0f766e',
            'pants' => '#334155',
            'pantsShade' => '#1e293b',
            'shoe' => '#f8fafc',
            'sole' => '#0d9488',
        ],
        'street-hoodie' => [
            'top' => '#1e3a8a',
            'topShade' => '#172554',
            'sleeve' => '#1e3a8a',
            'pants' => '#1f2937',
            'pantsShade' => '#111827',
            'shoe' => '#334155',
            'sole' => '#e2e8f0',
        ],
        'peach-bloom' => [
            'top' => '#fb923c',
            'topShade' => '#ea580c',
            'sleeve' => '#fdba74',
            'pants' => '#9d174d',
            'pantsShade' => '#831843',
            'shoe' => '#fce7f3',
            'sole' => '#9d174d',
        ],
        'starlight-orbit' => [
            'top' => '#5b21b6',
            'topShade' => '#4c1d95',
            'sleeve' => '#6d28d9',
            'pants' => '#4c1d95',
            'pantsShade' => '#3b0764',
            'shoe' => '#ddd6fe',
            'sole' => '#7c3aed',
        ],
        'midnight-aurora' => [
            'top' => '#0f172a',
            'topShade' => '#020617',
            'sleeve' => '#0f172a',
            'pants' => '#0f172a',
            'pantsShade' => '#020617',
            'shoe' => '#1e293b',
            'sole' => '#2dd4bf',
        ],
    ];

    $p = $palettes[$outfit] ?? $palettes['classic-teal'];
    $viewBox = $mode === 'portrait' ? '48 10 84 84' : '0 0 180 218';
@endphp

<svg viewBox="{{ $viewBox }}" class="{{ $class }}" role="img" aria-label="Uniqare Roblox-style avatar" xmlns="http://www.w3.org/2000/svg">
    @if ($mode === 'full')
        {{-- Floor Shadow --}}
        <ellipse cx="90" cy="204" rx="40" ry="7.5" fill="#020617" fill-opacity="0.32" />
    @endif

    {{-- ======================== BACK ITEMS (BEHIND BODY) ======================== --}}
    @if ($back === 'pixel-wings')
        {{-- Left Stepped Ice-Blue Pixel Wing --}}
        <g>
            <rect x="20" y="76" width="14" height="10" rx="2" fill="#e0f2fe" />
            <rect x="26" y="84" width="22" height="12" rx="2" fill="#bae6fd" />
            <rect x="34" y="94" width="24" height="12" rx="2" fill="#7dd3fc" />
            <rect x="42" y="104" width="22" height="12" rx="2" fill="#38bdf8" />
            <rect x="48" y="114" width="18" height="11" rx="2" fill="#0284c7" />
            <rect x="22" y="78" width="6" height="4" rx="1" fill="#ffffff" />
            {{-- Right Stepped Ice-Blue Pixel Wing --}}
            <rect x="146" y="76" width="14" height="10" rx="2" fill="#e0f2fe" />
            <rect x="132" y="84" width="22" height="12" rx="2" fill="#bae6fd" />
            <rect x="122" y="94" width="24" height="12" rx="2" fill="#7dd3fc" />
            <rect x="116" y="104" width="22" height="12" rx="2" fill="#38bdf8" />
            <rect x="114" y="114" width="18" height="11" rx="2" fill="#0284c7" />
            <rect x="152" y="78" width="6" height="4" rx="1" fill="#ffffff" />
        </g>
    @elseif ($back === 'daypack')
        {{-- Golden Backpack Body peeking behind torso --}}
        <rect x="57" y="84" width="66" height="54" rx="9" fill="#d97706" />
        <rect x="61" y="88" width="58" height="46" rx="7" fill="#f59e0b" />
        <rect x="57" y="104" width="7" height="14" rx="2" fill="#b45309" />
        <rect x="116" y="104" width="7" height="14" rx="2" fill="#b45309" />
    @endif

    {{-- ======================== LEGS & SNEAKERS ======================== --}}
    <g>
        {{-- Left & Right Legs --}}
        <rect x="66" y="140" width="22" height="46" rx="3" fill="{{ $p['pants'] }}" />
        <rect x="83" y="140" width="5" height="46" rx="1" fill="{{ $p['pantsShade'] }}" />
        <rect x="92" y="140" width="22" height="46" rx="3" fill="{{ $p['pants'] }}" />
        <rect x="109" y="140" width="5" height="46" rx="1" fill="{{ $p['pantsShade'] }}" />
        {{-- Waistband --}}
        <rect x="66" y="138" width="48" height="8" rx="1" fill="{{ $p['pantsShade'] }}" />

        {{-- Outfit-specific leg details --}}
        @if ($outfit === 'peach-bloom')
            {{-- Berry cargo pockets --}}
            <rect x="67" y="154" width="10" height="14" rx="2" fill="#be185d" />
            <rect x="103" y="154" width="10" height="14" rx="2" fill="#be185d" />
        @elseif ($outfit === 'midnight-aurora')
            {{-- Mint outer piping stripes --}}
            <rect x="67" y="142" width="3" height="42" rx="1" fill="#2dd4bf" />
            <rect x="110" y="142" width="3" height="42" rx="1" fill="#2dd4bf" />
        @elseif ($outfit === 'starlight-orbit')
            <circle cx="75" cy="154" r="1.8" fill="#fef08a" />
            <circle cx="102" cy="166" r="1.8" fill="#e9d5ff" />
            <circle cx="80" cy="175" r="1.3" fill="#e9d5ff" />
        @elseif ($outfit === 'street-hoodie')
            {{-- Jogger ankle cuffs --}}
            <rect x="66" y="180" width="22" height="5" rx="1" fill="#0f172a" />
            <rect x="92" y="180" width="22" height="5" rx="1" fill="#0f172a" />
        @endif

        {{-- Sneakers --}}
        <rect x="64" y="185" width="25" height="13" rx="4" fill="{{ $p['shoe'] }}" />
        <rect x="64" y="194" width="25" height="4.5" rx="2" fill="{{ $p['sole'] }}" />
        <rect x="91" y="185" width="25" height="13" rx="4" fill="{{ $p['shoe'] }}" />
        <rect x="91" y="194" width="25" height="4.5" rx="2" fill="{{ $p['sole'] }}" />
    </g>

    {{-- ======================== ARMS & HANDS ======================== --}}
    <g>
        {{-- Left Arm --}}
        <rect x="44" y="84" width="20" height="44" rx="4" fill="{{ $p['sleeve'] }}" />
        <rect x="59" y="84" width="5" height="44" rx="1" fill="{{ $p['topShade'] }}" />
        {{-- Left Hand --}}
        <rect x="44" y="124" width="20" height="16" rx="4" fill="{{ $skin }}" />
        <rect x="59" y="124" width="5" height="16" rx="1" fill="{{ $skinShade }}" />

        {{-- Right Arm --}}
        <rect x="116" y="84" width="20" height="44" rx="4" fill="{{ $p['sleeve'] }}" />
        <rect x="131" y="84" width="5" height="44" rx="1" fill="{{ $p['topShade'] }}" />
        {{-- Right Hand --}}
        <rect x="116" y="124" width="20" height="16" rx="4" fill="{{ $skin }}" />
        <rect x="131" y="124" width="5" height="16" rx="1" fill="{{ $skinShade }}" />

        @if ($outfit === 'classic-teal')
            {{-- Short tee sleeves show lower forearms --}}
            <rect x="44" y="108" width="20" height="20" rx="2" fill="{{ $skin }}" />
            <rect x="59" y="108" width="5" height="20" rx="1" fill="{{ $skinShade }}" />
            <rect x="116" y="108" width="20" height="20" rx="2" fill="{{ $skin }}" />
            <rect x="131" y="108" width="5" height="20" rx="1" fill="{{ $skinShade }}" />
        @elseif ($outfit === 'midnight-aurora')
            <rect x="46" y="86" width="2.5" height="38" rx="1" fill="#2dd4bf" />
            <rect x="131.5" y="86" width="2.5" height="38" rx="1" fill="#2dd4bf" />
        @elseif ($outfit === 'peach-bloom')
            <rect x="44" y="120" width="20" height="5" rx="1" fill="#fff7ed" />
            <rect x="116" y="120" width="20" height="5" rx="1" fill="#fff7ed" />
        @endif
    </g>

    {{-- ======================== TORSO ======================== --}}
    <g>
        <rect x="66" y="84" width="48" height="56" rx="4" fill="{{ $p['top'] }}" />
        <rect x="108" y="84" width="6" height="56" rx="2" fill="{{ $p['topShade'] }}" />

        {{-- Neck --}}
        <rect x="82" y="75" width="16" height="12" rx="3" fill="{{ $skinShade }}" />

        {{-- Outfit-specific torso design --}}
        @if ($outfit === 'classic-teal')
            {{-- Crew collar + subtle heart-pulse line --}}
            <path d="M79 84 Q90 93 101 84" fill="none" stroke="#99f6e4" stroke-width="3" stroke-linecap="round" />
            <path d="M76 112 L84 112 L87 104 L91 119 L95 109 L98 112 L104 112" fill="none" stroke="#ccfbf1" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" />
        @elseif ($outfit === 'street-hoodie')
            {{-- Hood rim, drawstrings & front kangaroo pocket --}}
            <path d="M74 84 Q90 96 106 84" fill="none" stroke="#3b82f6" stroke-width="4" stroke-linecap="round" />
            <line x1="85" y1="88" x2="85" y2="103" stroke="#e2e8f0" stroke-width="2" stroke-linecap="round" />
            <line x1="95" y1="88" x2="95" y2="103" stroke="#e2e8f0" stroke-width="2" stroke-linecap="round" />
            <rect x="74" y="114" width="32" height="18" rx="4" fill="#172554" />
        @elseif ($outfit === 'peach-bloom')
            {{-- Cream inner tee + central zipper + varsity stripes --}}
            <rect x="84" y="84" width="12" height="56" fill="#fff7ed" />
            <line x1="90" y1="84" x2="90" y2="138" stroke="#9d174d" stroke-width="1.6" />
            <rect x="66" y="133" width="48" height="6" rx="1" fill="#fff7ed" />
            <rect x="66" y="84" width="48" height="4" rx="1" fill="#9d174d" />
        @elseif ($outfit === 'starlight-orbit')
            {{-- Star-print constellation --}}
            <polygon points="79,98 81,103 86,104 82,107 83,112 79,109 75,112 76,107 72,104 77,103" fill="#fef08a" />
            <circle cx="101" cy="96" r="2.2" fill="#e9d5ff" />
            <circle cx="96" cy="122" r="2.5" fill="#fef08a" />
            <circle cx="77" cy="124" r="1.6" fill="#e9d5ff" />
            <path d="M90 100 L92 106 L98 108 L92 110 L90 116 L88 110 L82 108 L88 106 Z" fill="#ffffff" fill-opacity="0.9" />
        @elseif ($outfit === 'midnight-aurora')
            {{-- Glowing mint center zip & chest accent --}}
            <line x1="90" y1="84" x2="90" y2="140" stroke="#2dd4bf" stroke-width="2.5" />
            <path d="M68 104 L90 112 L112 104" fill="none" stroke="#2dd4bf" stroke-width="2.5" stroke-linecap="round" />
            <rect x="74" y="92" width="10" height="4" rx="1" fill="#5eead4" />
        @endif

        {{-- Backpack Front Shoulder Straps (rendered over torso!) --}}
        @if ($back === 'daypack')
            <rect x="69" y="84" width="7.5" height="46" rx="3" fill="#f59e0b" stroke="#b45309" stroke-width="1.2" />
            <rect x="103.5" y="84" width="7.5" height="46" rx="3" fill="#f59e0b" stroke="#b45309" stroke-width="1.2" />
            <rect x="69" y="114" width="7.5" height="4" fill="#78350f" />
            <rect x="103.5" y="114" width="7.5" height="4" fill="#78350f" />
        @endif
    </g>

    {{-- ======================== HEAD & FACE ======================== --}}
    <g>
        <rect x="66" y="32" width="48" height="46" rx="10" fill="{{ $skin }}" />
        <rect x="66" y="32" width="9" height="46" rx="6" fill="{{ $skinHighlight }}" fill-opacity="0.35" />
        <rect x="106" y="32" width="8" height="46" rx="6" fill="{{ $skinShade }}" fill-opacity="0.45" />

        {{-- Default short dark hair (stays neat underneath headphones) --}}
        @if ($headwear !== 'field-cap' && $headwear !== 'sunset-beanie')
            <path d="M65 48 C65 30 74 26 90 26 C106 26 115 30 115 48 L112 43 C106 36 98 39 90 36 C82 39 74 36 68 43 Z" fill="#1e293b" />
        @endif

        {{-- Brows --}}
        <line x1="75" y1="49" x2="85" y2="48.5" stroke="#1e293b" stroke-width="2" stroke-linecap="round" />
        <line x1="95" y1="48.5" x2="105" y2="49" stroke="#1e293b" stroke-width="2" stroke-linecap="round" />

        {{-- Eyes --}}
        <circle cx="80" cy="56" r="3" fill="#0f172a" />
        <circle cx="100" cy="56" r="3" fill="#0f172a" />
        <circle cx="79" cy="55" r="1" fill="#ffffff" />
        <circle cx="99" cy="55" r="1" fill="#ffffff" />

        {{-- Friendly Smile --}}
        <path d="M83 66 Q90 71 97 66" fill="none" stroke="#7c2d12" stroke-width="2.2" stroke-linecap="round" />
    </g>

    {{-- ======================== EYEWEAR ======================== --}}
    @if ($eyewear === 'round-glasses')
        <g>
            <circle cx="80" cy="56" r="8.2" fill="#bae6fd" fill-opacity="0.32" stroke="#334155" stroke-width="2.2" />
            <circle cx="100" cy="56" r="8.2" fill="#bae6fd" fill-opacity="0.32" stroke="#334155" stroke-width="2.2" />
            <line x1="88.2" y1="56" x2="91.8" y2="56" stroke="#334155" stroke-width="2.2" />
            <line x1="66" y1="54" x2="71.8" y2="55" stroke="#334155" stroke-width="2" />
            <line x1="108.2" y1="55" x2="114" y2="54" stroke="#334155" stroke-width="2" />
        </g>
    @elseif ($eyewear === 'neon-visor')
        <g>
            <rect x="64" y="48" width="52" height="15" rx="5" fill="#10b981" fill-opacity="0.58" stroke="#0f172a" stroke-width="2" />
            <line x1="68" y1="51" x2="112" y2="51" stroke="#a7f3d0" stroke-width="2" stroke-linecap="round" />
            <path d="M74 60 L82 51 L87 51 L79 60 Z" fill="#ecfdf5" fill-opacity="0.55" />
        </g>
    @endif

    {{-- ======================== HEADWEAR ======================== --}}
    @if ($headwear === 'field-cap')
        <g>
            {{-- Evergreen cap dome + flat brim --}}
            <path d="M64 41 C64 23 75 19 90 19 C105 19 116 23 116 41 Z" fill="#15803d" />
            <path d="M90 19 C105 19 116 23 116 41 L98 41 C98 28 95 22 90 19 Z" fill="#166534" />
            <circle cx="90" cy="19" r="3" fill="#14532d" />
            <rect x="58" y="36" width="64" height="8" rx="3.5" fill="#14532d" />
            <rect x="62" y="37" width="56" height="2" rx="1" fill="#4ade80" fill-opacity="0.5" />
        </g>
    @elseif ($headwear === 'sunset-beanie')
        <g>
            {{-- Pom-pom --}}
            <circle cx="90" cy="15" r="7.5" fill="#fb923c" />
            <circle cx="88" cy="13" r="2.5" fill="#fed7aa" />
            {{-- Knit dome --}}
            <path d="M64 42 C64 22 75 19 90 19 C105 19 116 22 116 42 Z" fill="#ea580c" />
            <path d="M90 19 C105 19 116 22 116 42 L98 42 C98 28 95 22 90 19 Z" fill="#c2410c" />
            {{-- Ribbed cuff --}}
            <rect x="63" y="34" width="54" height="11" rx="4" fill="#c2410c" />
            <line x1="72" y1="35" x2="72" y2="44" stroke="#9a3412" stroke-width="2" />
            <line x1="81" y1="35" x2="81" y2="44" stroke="#9a3412" stroke-width="2" />
            <line x1="90" y1="35" x2="90" y2="44" stroke="#9a3412" stroke-width="2" />
            <line x1="99" y1="35" x2="99" y2="44" stroke="#9a3412" stroke-width="2" />
            <line x1="108" y1="35" x2="108" y2="44" stroke="#9a3412" stroke-width="2" />
        </g>
    @elseif ($headwear === 'orbit-headphones')
        <g>
            {{-- Headband arch --}}
            <path d="M61 52 C61 18 119 18 119 52" fill="none" stroke="#5b21b6" stroke-width="6.5" stroke-linecap="round" />
            <path d="M72 26 Q90 18 108 26" fill="none" stroke="#a78bfa" stroke-width="3" stroke-linecap="round" />
            {{-- Left ear cup --}}
            <rect x="54" y="45" width="14" height="24" rx="6" fill="#6d28d9" stroke="#3b0764" stroke-width="1.5" />
            <rect x="57" y="50" width="6" height="14" rx="3" fill="#c4b5fd" />
            {{-- Right ear cup --}}
            <rect x="112" y="45" width="14" height="24" rx="6" fill="#6d28d9" stroke="#3b0764" stroke-width="1.5" />
            <rect x="117" y="50" width="6" height="14" rx="3" fill="#c4b5fd" />
        </g>
    @endif
</svg>
