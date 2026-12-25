@php
    $cgUser = auth()->user();
    $cgSwitchId = $switchId ?? 'cg-profile-switch';
    $cgDotId = $cgSwitchId . '-dot';
    $cgIsMobile = ($variant ?? 'navbar') === 'mobile';

    $cgMissing = [];
    if (!$cgUser) {
        $cgMissing[] = 'auth user';
    } else {
        if (!\Illuminate\Support\Facades\Route::has('caregiver.switch')) {
            $cgMissing[] = 'route caregiver.switch';
        }
        if (!\Illuminate\Support\Facades\Route::has('caregiver.index')) {
            $cgMissing[] = 'route caregiver.index';
        }
        if (!method_exists($cgUser, 'dependents')) {
            $cgMissing[] = 'User::dependents()';
        }
        if (!\Illuminate\Support\Facades\Schema::hasTable('dependents')) {
            $cgMissing[] = 'table dependents';
        }
        if (!\Illuminate\Support\Facades\Schema::hasTable('caregiver_dependent')) {
            $cgMissing[] = 'table caregiver_dependent';
        }
    }

    $cgReady = empty($cgMissing);
    $cgDependents = $cgReady
        ? ($cgUser->relationLoaded('dependents') ? $cgUser->dependents : $cgUser->dependents()->get())
        : collect();

    $cgActiveId = (int) session('active_dependent_id', 0);
    $cgActiveDep = $cgActiveId ? $cgDependents->firstWhere('id', $cgActiveId) : null;
    $cgDotColor = $cgActiveDep
        ? (preg_match('/^#[0-9a-fA-F]{3,8}$/', (string) $cgActiveDep->badge_color) ? $cgActiveDep->badge_color : '#0d9488')
        : '#94a3b8';
    $cgFullName = trim((string) ($cgUser?->full_name ?? $cgUser?->name ?? 'Me'));
@endphp

@if ($cgReady)
    @if ($cgDependents->isEmpty())
        <a href="{{ route('caregiver.index') }}"
           title="Add a child, newborn, or twins"
           class="{{ $cgIsMobile
               ? 'block w-full px-3 py-2.5 rounded-xl text-sm font-semibold text-center bg-teal-700 hover:bg-teal-800 text-white shadow-sm transition'
               : 'px-2.5 py-2 rounded-xl text-xs font-semibold whitespace-nowrap bg-teal-700 hover:bg-teal-800 text-white shadow-sm transition' }}">
            {{ $cgIsMobile ? '+ Add Child / Twins' : '+ Child' }}
        </a>
    @else
        <div class="{{ $cgIsMobile ? 'flex items-center gap-2 w-full' : 'inline-flex items-center gap-1.5 pl-2 border-l border-slate-200' }}">
            <form method="POST"
                  action="{{ route('caregiver.switch') }}"
                  data-no-loading
                  data-cg-switch-form
                  class="{{ $cgIsMobile ? 'flex-1 min-w-0 flex items-center gap-1.5' : 'inline-flex items-center gap-1.5' }}">
                @csrf
                <span id="{{ $cgDotId }}"
                      class="h-2.5 w-2.5 shrink-0 rounded-full ring-2 ring-white transition-colors"
                      style="background-color: {{ $cgDotColor }};"
                      aria-hidden="true"></span>
                <label for="{{ $cgSwitchId }}" class="sr-only">Viewing profile</label>
                <select id="{{ $cgSwitchId }}"
                        name="dependent_id"
                        title="Switch active profile ({{ $cgFullName }})"
                        onchange="var o=this.options[this.selectedIndex];var d=document.getElementById('{{ $cgDotId }}');if(d&&o&&o.dataset.color){d.style.backgroundColor=o.dataset.color;}this.form.classList.add('opacity-60','pointer-events-none','transition-opacity');this.form.submit();"
                        class="{{ $cgIsMobile
                            ? 'w-full min-w-0 truncate rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm font-semibold text-slate-800 focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/30'
                            : 'w-[150px] shrink-0 truncate rounded-xl border border-slate-200 bg-slate-50 px-2 py-1.5 text-xs font-semibold text-slate-800 focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/30' }}">
                    <option value="self" data-color="#94a3b8" @selected(!$cgActiveDep)>Myself</option>
                    @foreach ($cgDependents as $dep)
                        @php
                            $depOptColor = preg_match('/^#[0-9a-fA-F]{3,8}$/', (string) $dep->badge_color)
                                ? $dep->badge_color
                                : '#0d9488';
                        @endphp
                        <option value="{{ $dep->id }}"
                                data-color="{{ $depOptColor }}"
                                @selected($cgActiveDep && $cgActiveDep->id === $dep->id)>
                            {{ $dep->twin_tag ? "[{$dep->twin_tag}] " : '' }}{{ $dep->display_name }}
                        </option>
                    @endforeach
                </select>
            </form>

            <a href="{{ route('caregiver.index') }}"
               title="Manage children & care logs"
               class="{{ $cgIsMobile
                   ? 'px-3 py-2.5 rounded-xl text-sm font-semibold whitespace-nowrap shrink-0 bg-teal-700 hover:bg-teal-800 text-white shadow-sm transition'
                   : 'px-2.5 py-1.5 rounded-xl text-xs font-semibold whitespace-nowrap shrink-0 bg-teal-700 hover:bg-teal-800 text-white shadow-sm transition' }}">
                {{ $cgIsMobile ? 'Manage' : 'Care' }}
            </a>
        </div>

        @once
            @push('scripts')
                <script>
                    window.addEventListener('pageshow', () => {
                        document.querySelectorAll('form[data-cg-switch-form]').forEach((f) => {
                            f.classList.remove('opacity-60', 'pointer-events-none');
                        });
                    });
                </script>
            @endpush
        @endonce
    @endif
@elseif (config('app.debug'))
    <!-- caregiver_switcher hidden: missing {{ implode(', ', $cgMissing) }} -->
@endif