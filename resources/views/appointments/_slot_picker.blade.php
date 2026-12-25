@php
    $accentSelected = $isAdmin
        ? 'has-[:checked]:border-slate-900 has-[:checked]:bg-slate-900/5'
        : 'has-[:checked]:border-teal-600 has-[:checked]:bg-teal-50';
    $radioAccent = $isAdmin ? 'accent-slate-900' : 'accent-teal-700';
    $availableCount = collect($initialSlots)->where('available', true)->count();
@endphp

<div id="slot-picker"
    data-slots-url="{{ route('appointments.slots') }}"
    data-ignore-id="{{ $ignoreAppointmentId ?? '' }}"
    data-selected-time="{{ $selectedSlot ?? '' }}"
    data-is-admin="{{ $isAdmin ? '1' : '0' }}"
    class="space-y-2.5">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <label class="block text-sm font-semibold text-slate-700">{{ $stepLabel }}</label>
        <span id="slot-count-badge" class="text-xs font-semibold text-slate-500">
            @if (count($initialSlots) > 0)
                {{ $availableCount }} of {{ count($initialSlots) }} slots available
            @else
                5 daily slots • Break: 01:00 PM – 02:00 PM
            @endif
        </span>
    </div>

    <div id="slot-grid" class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
        @if (empty($initialSlots))
            <div class="sm:col-span-2 rounded-2xl border border-dashed border-slate-300 bg-slate-50 px-4 py-6 text-center text-sm text-slate-500">
                Select a specialist and date to view available 2-hour time slots.
            </div>
        @else
            @foreach ($initialSlots as $slot)
                @php
                    $isChecked = $slot['available'] && ($selectedSlot ?? '') === $slot['time'];
                    $cardClass = match ($slot['status']) {
                        'booked', 'passed' => 'border-slate-200 bg-slate-100/80 text-slate-400 cursor-not-allowed',
                        'current' => "border-teal-300 bg-teal-50/40 cursor-pointer hover:border-teal-600 {$accentSelected}",
                        default => "border-slate-200 bg-white cursor-pointer hover:border-teal-500 {$accentSelected}",
                    };
                    $badgeClass = match ($slot['status']) {
                        'booked' => 'bg-rose-50 text-rose-700 border-rose-200',
                        'passed' => 'bg-slate-200 text-slate-600 border-slate-300',
                        'current' => 'bg-teal-100 text-teal-800 border-teal-200',
                        default => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                    };
                    $badgeText = match ($slot['status']) {
                        'booked' => 'Booked',
                        'passed' => 'Passed',
                        'current' => 'Current',
                        default => 'Available',
                    };
                @endphp
                <label class="flex items-start gap-3 p-3.5 rounded-2xl border transition {{ $cardClass }}">
                    <input type="radio" name="appointment_time" value="{{ $slot['time'] }}"
                        @checked($isChecked)
                        @disabled(! $slot['available'])
                        required
                        class="mt-0.5 {{ $radioAccent }}">
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-sm font-semibold {{ $slot['available'] ? 'text-slate-900' : 'text-slate-500 line-through' }}">
                                {{ $slot['label'] }}
                            </span>
                            <span class="shrink-0 inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold border {{ $badgeClass }}">
                                {{ $badgeText }}
                            </span>
                        </div>
                        @if ($isAdmin && $slot['status'] === 'booked' && $slot['booked_by'])
                            <p class="text-[11px] text-slate-500 mt-1 truncate">
                                Held by {{ $slot['booked_by'] }} ({{ $slot['booked_mode'] }})
                            </p>
                        @elseif ($slot['status'] === 'current')
                            <p class="text-[11px] text-teal-700 mt-1">
                                Your current reservation
                            </p>
                        @elseif ($slot['status'] === 'available')
                            <p class="text-[11px] text-slate-500 mt-1">
                                2-hour consultation block
                            </p>
                        @endif
                    </div>
                </label>
            @endforeach
        @endif
    </div>

    <p id="slot-empty-msg" class="{{ (!empty($initialSlots) && $availableCount === 0) ? '' : 'hidden' }} text-xs font-medium text-rose-600">
        No available slots on this date. Please choose another date or specialist.
    </p>
    <p class="text-xs text-slate-400">
        Shared across Online Consult and Face-to-Face • Cancelled bookings reopen automatically • Break: 01:00 PM – 02:00 PM.
    </p>
</div>

@push('scripts')
<script>
    (function () {
        const picker = document.getElementById('slot-picker');
        const grid = document.getElementById('slot-grid');
        const countBadge = document.getElementById('slot-count-badge');
        const emptyMsg = document.getElementById('slot-empty-msg');
        const dateInput = document.querySelector('input[name="appointment_date"]');
        const isAdmin = picker.dataset.isAdmin === '1';
        const slotsUrl = picker.dataset.slotsUrl;
        const ignoreId = picker.dataset.ignoreId;

        let initialSelected = picker.dataset.selectedTime || '';
        let requestToken = 0;

        function getSpecialistId() {
            const checkedRadio = document.querySelector('input[name="specialist_id"]:checked');
            if (checkedRadio) return checkedRadio.value;
            const selectEl = document.querySelector('select[name="specialist_id"]');
            return selectEl ? selectEl.value : '';
        }

        function showMessage(text, isError = false) {
            grid.textContent = '';
            const box = document.createElement('div');
            box.className = 'sm:col-span-2 rounded-2xl border border-dashed px-4 py-6 text-center text-sm ' +
                (isError
                    ? 'border-rose-300 bg-rose-50 text-rose-700'
                    : 'border-slate-300 bg-slate-50 text-slate-500');
            box.textContent = text;
            grid.appendChild(box);
            emptyMsg.classList.add('hidden');
        }

        function renderSlots(slots, preferredTime) {
            grid.textContent = '';

            const availableCount = slots.filter(s => s.available).length;
            countBadge.textContent = `${availableCount} of ${slots.length} slots available`;
            emptyMsg.classList.toggle('hidden', availableCount > 0);

            const accentSelected = isAdmin
                ? 'has-[:checked]:border-slate-900 has-[:checked]:bg-slate-900/5'
                : 'has-[:checked]:border-teal-600 has-[:checked]:bg-teal-50';
            const radioAccent = isAdmin ? 'accent-slate-900' : 'accent-teal-700';

            slots.forEach((slot) => {
                const label = document.createElement('label');
                let cardClass = 'border-slate-200 bg-white cursor-pointer hover:border-teal-500 ' + accentSelected;
                let badgeClass = 'bg-emerald-50 text-emerald-700 border-emerald-200';
                let badgeText = 'Available';

                if (slot.status === 'booked') {
                    cardClass = 'border-slate-200 bg-slate-100/80 text-slate-400 cursor-not-allowed';
                    badgeClass = 'bg-rose-50 text-rose-700 border-rose-200';
                    badgeText = 'Booked';
                } else if (slot.status === 'passed') {
                    cardClass = 'border-slate-200 bg-slate-100/80 text-slate-400 cursor-not-allowed';
                    badgeClass = 'bg-slate-200 text-slate-600 border-slate-300';
                    badgeText = 'Passed';
                } else if (slot.status === 'current') {
                    cardClass = 'border-teal-300 bg-teal-50/40 cursor-pointer hover:border-teal-600 ' + accentSelected;
                    badgeClass = 'bg-teal-100 text-teal-800 border-teal-200';
                    badgeText = 'Current';
                }

                label.className = 'flex items-start gap-3 p-3.5 rounded-2xl border transition ' + cardClass;

                const radio = document.createElement('input');
                radio.type = 'radio';
                radio.name = 'appointment_time';
                radio.value = slot.time;
                radio.required = true;
                radio.disabled = !slot.available;
                radio.checked = slot.available && preferredTime === slot.time;
                radio.className = 'mt-0.5 ' + radioAccent;

                const body = document.createElement('div');
                body.className = 'flex-1 min-w-0';

                const topRow = document.createElement('div');
                topRow.className = 'flex items-center justify-between gap-2';

                const timeText = document.createElement('span');
                timeText.className = 'text-sm font-semibold ' +
                    (slot.available ? 'text-slate-900' : 'text-slate-500 line-through');
                timeText.textContent = slot.label;

                const badge = document.createElement('span');
                badge.className = 'shrink-0 inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold border ' + badgeClass;
                badge.textContent = badgeText;

                topRow.appendChild(timeText);
                topRow.appendChild(badge);
                body.appendChild(topRow);

                if (isAdmin && slot.status === 'booked' && slot.booked_by) {
                    const note = document.createElement('p');
                    note.className = 'text-[11px] text-slate-500 mt-1 truncate';
                    note.textContent = `Held by ${slot.booked_by} (${slot.booked_mode})`;
                    body.appendChild(note);
                } else if (slot.status === 'current') {
                    const note = document.createElement('p');
                    note.className = 'text-[11px] text-teal-700 mt-1';
                    note.textContent = 'Your current reservation';
                    body.appendChild(note);
                } else if (slot.status === 'available') {
                    const note = document.createElement('p');
                    note.className = 'text-[11px] text-slate-500 mt-1';
                    note.textContent = '2-hour consultation block';
                    body.appendChild(note);
                }

                label.appendChild(radio);
                label.appendChild(body);
                grid.appendChild(label);
            });
        }

        async function refreshSlots() {
            const specialistId = getSpecialistId();
            const date = dateInput ? dateInput.value : '';

            if (!specialistId || !date) {
                countBadge.textContent = '5 daily slots • Break: 01:00 PM – 02:00 PM';
                showMessage('Select a specialist and date to view available 2-hour time slots.');
                return;
            }

            const checkedBefore = grid.querySelector('input[name="appointment_time"]:checked');
            const preferredTime = checkedBefore ? checkedBefore.value : initialSelected;
            initialSelected = '';

            const currentToken = ++requestToken;
            countBadge.textContent = 'Checking availability...';
            showMessage('Loading doctor slots...');

            const params = new URLSearchParams({
                specialist_id: specialistId,
                date: date,
            });
            if (ignoreId) {
                params.set('ignore_id', ignoreId);
            }

            try {
                const res = await fetch(`${slotsUrl}?${params.toString()}`, {
                    headers: { 'Accept': 'application/json' },
                });
                if (currentToken !== requestToken) return;
                if (!res.ok) throw new Error('Failed to load slots');
                const data = await res.json();
                renderSlots(data.slots || [], preferredTime);
            } catch (err) {
                if (currentToken !== requestToken) return;
                countBadge.textContent = 'Unavailable';
                showMessage('Could not load slots right now. Please try changing the date again.', true);
            }
        }

        document.querySelectorAll('input[name="specialist_id"], select[name="specialist_id"]').forEach((el) => {
            el.addEventListener('change', refreshSlots);
        });
        if (dateInput) {
            dateInput.addEventListener('change', refreshSlots);
        }
    })();
</script>
@endpush