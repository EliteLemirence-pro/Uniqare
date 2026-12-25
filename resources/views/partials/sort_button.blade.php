@php
    $sortParam = $sortParam ?? 'sort';
    $dirParam = $dirParam ?? 'dir';
    $currentSort = $sort ?? request($sortParam, array_key_first($options));
    $currentDir = strtolower((string) ($dir ?? request($dirParam, 'desc'))) === 'asc' ? 'asc' : 'desc';
    $nextDir = $currentDir === 'asc' ? 'desc' : 'asc';
    $preserved = collect(request()->except([$sortParam, $dirParam, 'page']))
        ->reject(fn ($v) => is_array($v) || $v === null || $v === '');
@endphp

<form method="GET" action="{{ url()->current() }}" data-no-loading class="inline-flex items-center gap-1.5">
    @foreach ($preserved as $key => $val)
        <input type="hidden" name="{{ $key }}" value="{{ $val }}">
    @endforeach
    <input type="hidden" name="{{ $dirParam }}" value="{{ $currentDir }}">

    <label class="sr-only">Sort by</label>
    <select name="{{ $sortParam }}"
            onchange="this.form.submit()"
            class="rounded-xl border border-slate-200 bg-white px-2.5 py-2 text-xs font-semibold text-slate-700 shadow-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/30">
        @foreach ($options as $key => $label)
            <option value="{{ $key }}" @selected($currentSort === $key)>Sort: {{ $label }}</option>
        @endforeach
    </select>

    <button type="button"
            title="Toggle {{ $nextDir === 'asc' ? 'Ascending' : 'Descending' }} order"
            onclick="this.form.elements['{{ $dirParam }}'].value='{{ $nextDir }}';this.form.submit();"
            class="inline-flex items-center gap-1 rounded-xl border border-slate-200 bg-white px-2.5 py-2 text-xs font-semibold text-slate-700 shadow-sm hover:bg-slate-50 transition">
        @if ($currentDir === 'asc')
            <span>&uarr;</span><span class="hidden sm:inline">Asc</span>
        @else
            <span>&darr;</span><span class="hidden sm:inline">Desc</span>
        @endif
    </button>
</form>