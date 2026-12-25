@extends('layouts.app')

@section('title', 'Pharmacy Console')

@section('content')
    @php
        $medSortLink = function (string $column, string $defaultDir = 'asc') use ($medSort, $medDir): string {
            $nextDir = $medSort === $column
                ? ($medDir === 'asc' ? 'desc' : 'asc')
                : $defaultDir;

            return route('pharmacy.index', array_merge(
                request()->only(['search', 'stock', 'order_sort', 'order_dir']),
                ['tab' => 'inventory', 'med_sort' => $column, 'med_dir' => $nextDir]
            ));
        };

        $medSortColumns = [
            ['key' => 'name', 'label' => 'Medicine', 'default_dir' => 'asc'],
            ['key' => 'category', 'label' => 'Category', 'default_dir' => 'asc'],
            ['key' => 'price', 'label' => 'Price', 'default_dir' => 'desc'],
            ['key' => 'stock', 'label' => 'Stock', 'default_dir' => 'asc'],
            ['key' => 'rx', 'label' => 'Type', 'default_dir' => 'desc'],
        ];

        $orderSortLink = function (string $column, string $defaultDir = 'desc') use ($orderSort, $orderDir): string {
            $nextDir = $orderSort === $column
                ? ($orderDir === 'asc' ? 'desc' : 'asc')
                : $defaultDir;

            return route('pharmacy.index', array_merge(
                request()->only(['search', 'stock', 'med_sort', 'med_dir']),
                ['tab' => 'orders', 'order_sort' => $column, 'order_dir' => $nextDir]
            ));
        };

        $orderSortColumns = [
            ['key' => 'date', 'label' => 'Order', 'default_dir' => 'desc'],
            ['key' => 'patient', 'label' => 'Patient', 'default_dir' => 'asc'],
            ['key' => 'delivery', 'label' => 'Delivery', 'default_dir' => 'asc'],
            ['key' => 'total', 'label' => 'Total', 'default_dir' => 'desc'],
            ['key' => 'status', 'label' => 'Status', 'default_dir' => 'asc'],
        ];
    @endphp

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Inventory, Orders &amp; Automation</p>
            <h1 class="text-2xl font-bold text-slate-900 mt-0.5">Pharmacy Console</h1>
            <p class="text-sm text-slate-500 mt-1">Manage catalog stock &amp; photos, fulfill customer orders, and run pharmacy automations live.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <form method="POST" action="{{ route('pharmacy.admin.automation.run') }}">
                @csrf
                <button type="submit"
                    class="px-4 py-2.5 rounded-xl text-xs font-semibold bg-indigo-600 hover:bg-indigo-700 text-white transition">
                    ▶ Run Automation Now
                </button>
            </form>
            <a href="{{ route('pharmacy.admin.medications.create') }}"
                class="px-4 py-2.5 rounded-xl text-xs font-semibold bg-slate-900 hover:bg-slate-800 text-white transition">
                + Add Medicine
            </a>
        </div>
    </div>

    <!-- Admin KPI Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-5 gap-3">
        <div class="bg-white rounded-2xl border border-slate-200 border-t-4 border-t-slate-900 p-4 shadow-sm">
            <p class="text-[11px] font-semibold uppercase text-slate-500">Catalog Items</p>
            <p class="text-2xl font-bold text-slate-900 mt-1">{{ $kpis['total_meds'] }}</p>
        </div>
        <a href="{{ route('pharmacy.index', ['tab' => 'inventory', 'stock' => 'low']) }}"
            class="bg-white rounded-2xl border border-slate-200 border-t-4 border-t-amber-500 p-4 shadow-sm hover:shadow transition">
            <p class="text-[11px] font-semibold uppercase text-slate-500">Low Stock (≤10)</p>
            <p class="text-2xl font-bold text-amber-700 mt-1">{{ $kpis['low_stock'] }}</p>
        </a>
        <a href="{{ route('pharmacy.index', ['tab' => 'inventory', 'stock' => 'out']) }}"
            class="bg-white rounded-2xl border border-slate-200 border-t-4 border-t-rose-500 p-4 shadow-sm hover:shadow transition">
            <p class="text-[11px] font-semibold uppercase text-slate-500">Out of Stock</p>
            <p class="text-2xl font-bold text-rose-700 mt-1">{{ $kpis['out_of_stock'] }}</p>
        </a>
        <a href="{{ route('pharmacy.index', ['tab' => 'orders']) }}"
            class="bg-white rounded-2xl border border-slate-200 border-t-4 border-t-indigo-500 p-4 shadow-sm hover:shadow transition">
            <p class="text-[11px] font-semibold uppercase text-slate-500">Total Orders</p>
            <p class="text-2xl font-bold text-indigo-700 mt-1">{{ $kpis['total_orders'] }}</p>
        </a>
        <div class="bg-white rounded-2xl border border-slate-200 border-t-4 border-t-emerald-500 p-4 shadow-sm col-span-2 lg:col-span-1">
            <p class="text-[11px] font-semibold uppercase text-slate-500">Active Revenue</p>
            <p class="text-xl font-bold text-emerald-700 mt-1">RM {{ number_format($kpis['revenue'], 2) }}</p>
        </div>
    </div>

    <!-- Console Tabs -->
    <div class="flex flex-wrap gap-2 border-b border-slate-200 pb-3">
        @foreach (['inventory' => 'Inventory', 'orders' => 'Customer Orders', 'automation' => 'Automation Center'] as $key => $label)
            <a href="{{ route('pharmacy.index', ['tab' => $key]) }}"
                class="px-4 py-2 rounded-xl text-xs font-semibold transition {{ $tab === $key ? 'bg-slate-900 text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-100' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>

    @if ($tab === 'inventory')
        <div class="flex flex-wrap items-center justify-between gap-3">
            <form method="GET" action="{{ route('pharmacy.index') }}" class="flex flex-wrap items-center gap-2">
                <input type="hidden" name="tab" value="inventory">
                <input type="hidden" name="med_sort" value="{{ $medSort }}">
                <input type="hidden" name="med_dir" value="{{ $medDir }}">
                <input type="text" name="search" value="{{ $search }}" placeholder="Search medicine..."
                    class="rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs">
                <select name="stock" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
                    <option value="">All Items</option>
                    <option value="low" @selected($stockFilter === 'low')>Low Stock</option>
                    <option value="out" @selected($stockFilter === 'out')>Out of Stock</option>
                    <option value="rx" @selected($stockFilter === 'rx')>Rx Only</option>
                    <option value="no_image" @selected($stockFilter === 'no_image')>Missing Photo ({{ $missingImages }})</option>
                </select>
                <button type="submit" class="px-4 py-2 rounded-xl text-xs font-semibold bg-slate-900 text-white">Filter</button>
            </form>

            @if ($kpis['low_stock'] > 0 || $kpis['out_of_stock'] > 0)
                <form method="POST" action="{{ route('pharmacy.admin.automation.restock-low') }}">
                    @csrf
                    <button type="submit"
                        class="px-4 py-2 rounded-xl text-xs font-semibold bg-emerald-600 hover:bg-emerald-700 text-white transition">
                        Auto-Restock Low Items (to 50)
                    </button>
                </form>
            @endif
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-sm">
                    <thead class="bg-slate-900 text-slate-100 text-[11px] font-semibold uppercase tracking-wider">
                        <tr>
                            @foreach ($medSortColumns as $col)
                                @php $isActive = $medSort === $col['key']; @endphp
                                <th class="px-4 py-3"
                                    aria-sort="{{ $isActive ? ($medDir === 'asc' ? 'ascending' : 'descending') : 'none' }}">
                                    <a href="{{ $medSortLink($col['key'], $col['default_dir']) }}"
                                        class="group inline-flex items-center gap-1 whitespace-nowrap transition hover:text-teal-200 {{ $isActive ? 'text-teal-300' : 'text-slate-100' }}">
                                        <span>{{ $col['label'] }}</span>
                                        @if ($isActive && $medDir === 'asc')
                                            <svg class="w-3.5 h-3.5 shrink-0 text-teal-300" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7" />
                                            </svg>
                                        @elseif ($isActive && $medDir === 'desc')
                                            <svg class="w-3.5 h-3.5 shrink-0 text-teal-300" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                            </svg>
                                        @else
                                            <svg class="w-3.5 h-3.5 shrink-0 text-slate-400/70 group-hover:text-slate-200" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M8 9l4-4 4 4m0 6l-4 4-4-4" />
                                            </svg>
                                        @endif
                                    </a>
                                </th>
                            @endforeach
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($medications as $med)
                            @php $sMeta = $med->stockMeta(); @endphp
                            <tr class="hover:bg-slate-50 transition">
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-3">
                                        @include('pharmacy._med_image', [
                                            'medication' => $med,
                                            'wrapperClass' => 'w-10 h-10 rounded-xl',
                                            'iconClass' => 'w-5 h-5',
                                        ])
                                        <span class="font-semibold text-slate-900">{{ $med->name }}</span>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-xs text-slate-600">{{ $med->category }}</td>
                                <td class="px-4 py-3 font-semibold">RM {{ number_format($med->price, 2) }}</td>
                                <td class="px-4 py-3">
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold border {{ $sMeta['badge_class'] }}">
                                        {{ $sMeta['label'] }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-xs">{{ $med->requires_prescription ? 'Rx' : 'OTC' }}</td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <form method="POST" action="{{ route('pharmacy.admin.medications.restock', $med) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit"
                                                class="px-2.5 py-1.5 rounded-lg text-xs font-semibold bg-emerald-50 text-emerald-700 hover:bg-emerald-100">
                                                +20
                                            </button>
                                        </form>
                                        <a href="{{ route('pharmacy.admin.medications.edit', $med) }}"
                                            class="px-2.5 py-1.5 rounded-lg text-xs font-semibold bg-amber-50 text-amber-700 hover:bg-amber-100">
                                            Edit
                                        </a>
                                        <form method="POST" action="{{ route('pharmacy.admin.medications.destroy', $med) }}"
                                            onsubmit="return confirm('Delete {{ addslashes($med->name) }}?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                class="px-2.5 py-1.5 rounded-lg text-xs font-semibold bg-rose-50 text-rose-700 hover:bg-rose-100">
                                                Delete
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @elseif ($tab === 'orders')
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            @if ($orders->isEmpty())
                <div class="p-10 text-center text-sm text-slate-500">No pharmacy orders placed yet.</div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-sm">
                        <thead class="bg-slate-900 text-slate-100 text-[11px] font-semibold uppercase tracking-wider">
                            <tr>
                                @foreach ($orderSortColumns as $col)
                                    @php $isActive = $orderSort === $col['key']; @endphp
                                    <th class="px-4 py-3"
                                        aria-sort="{{ $isActive ? ($orderDir === 'asc' ? 'ascending' : 'descending') : 'none' }}">
                                        <a href="{{ $orderSortLink($col['key'], $col['default_dir']) }}"
                                            class="group inline-flex items-center gap-1 whitespace-nowrap transition hover:text-teal-200 {{ $isActive ? 'text-teal-300' : 'text-slate-100' }}">
                                            <span>{{ $col['label'] }}</span>
                                            @if ($isActive && $orderDir === 'asc')
                                                <svg class="w-3.5 h-3.5 shrink-0 text-teal-300" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7" />
                                                </svg>
                                            @elseif ($isActive && $orderDir === 'desc')
                                                <svg class="w-3.5 h-3.5 shrink-0 text-teal-300" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                                </svg>
                                            @else
                                                <svg class="w-3.5 h-3.5 shrink-0 text-slate-400/70 group-hover:text-slate-200" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 9l4-4 4 4m0 6l-4 4-4-4" />
                                                </svg>
                                            @endif
                                        </a>
                                    </th>
                                @endforeach
                                <th class="px-4 py-3 text-right">Manage</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($orders as $order)
                                <tr class="hover:bg-slate-50 transition">
                                    <td class="px-4 py-3">
                                        <p class="font-mono text-xs font-bold">{{ $order->referenceNumber() }}</p>
                                        <p class="text-[11px] text-slate-400">{{ $order->created_at?->format('d M Y, h:i A') }}</p>
                                    </td>
                                    <td class="px-4 py-3">
                                        <p class="font-semibold text-slate-900">{{ $order->user->full_name }}</p>
                                        <p class="text-[11px] text-slate-500">{{ $order->paymentLabel() }}</p>
                                    </td>
                                    <td class="px-4 py-3 text-xs text-slate-600 max-w-[180px] truncate" title="{{ $order->delivery_address }}">
                                        {{ $order->deliveryLabel() }}
                                    </td>
                                    <td class="px-4 py-3 font-bold">RM {{ number_format($order->total_amount, 2) }}</td>
                                    <td class="px-4 py-3">
                                        <form method="POST" action="{{ route('pharmacy.admin.orders.status', $order) }}" class="flex items-center gap-1.5">
                                            @csrf
                                            @method('PATCH')
                                            <select name="status" onchange="this.form.submit()"
                                                class="rounded-lg border border-slate-300 bg-slate-50 px-2 py-1 text-xs font-semibold">
                                                @foreach ($allStatuses as $st)
                                                    <option value="{{ $st }}" @selected($order->status === $st)>
                                                        {{ \Illuminate\Support\Str::headline($st) }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </form>
                                    </td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap">
                                        <a href="{{ route('pharmacy.orders.show', $order) }}"
                                            class="px-2.5 py-1.5 rounded-lg text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-700">
                                            View
                                        </a>
                                        <a href="{{ route('pharmacy.orders.pdf', $order) }}"
                                            class="px-2.5 py-1.5 rounded-lg text-xs font-semibold bg-rose-50 hover:bg-rose-100 text-rose-700">
                                            PDF
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if ($orders->hasPages())
                    <div class="px-4 py-3 border-t border-slate-100">{{ $orders->links() }}</div>
                @endif
            @endif
        </div>
    @else
        <!-- Automation Center -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-2">
                <h2 class="text-sm font-bold text-slate-900">Active E-Pharmacy Automations</h2>
                <ul class="text-xs text-slate-600 space-y-1.5 list-disc list-inside">
                    <li>Atomic stock deduction on checkout (`lockForUpdate()`).</li>
                    <li>Auto stock &amp; wellness-points refund on order cancellation.</li>
                    <li>Auto-cancel unpaid/pending orders older than 24 hours.</li>
                    <li>Auto-cashback (`+1 pt per RM 5`) when orders complete.</li>
                    <li>Low-stock scanner (`≤ 10`) + one-click bulk restock to 50.</li>
                    <li>Cross-module wellness prompts &amp; allergy conflict checks.</li>
                    <li>Refill reminders for completed orders older than 25 days.</li>
                </ul>
                <p class="text-[11px] font-mono text-slate-500 pt-2">
                    CLI: php artisan pharmacy:auto-process (hourly via routes/console.php)
                </p>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-bold text-slate-900">Recent Automation Runs</h2>
                    <form method="POST" action="{{ route('pharmacy.admin.automation.run') }}">
                        @csrf
                        <button type="submit"
                            class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-indigo-600 text-white hover:bg-indigo-700">
                            Run Now
                        </button>
                    </form>
                </div>

                @if (empty($automationLogs))
                    <p class="text-xs text-slate-400">No runs recorded yet. Click <strong>Run Now</strong> to execute live.</p>
                @else
                    <div class="space-y-2 max-h-64 overflow-y-auto">
                        @foreach ($automationLogs as $log)
                            <div class="rounded-xl bg-slate-50 border border-slate-100 p-3 text-xs">
                                <div class="flex justify-between font-semibold text-slate-700">
                                    <span>{{ strtoupper($log['trigger']) }}</span>
                                    <span class="text-slate-400">{{ $log['timestamp'] }}</span>
                                </div>
                                @foreach ($log['notes'] as $note)
                                    <p class="text-slate-600 mt-0.5">• {{ $note }}</p>
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    @endif
@endsection