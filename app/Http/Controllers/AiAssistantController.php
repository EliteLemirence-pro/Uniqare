<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\DailyVital;
use App\Models\HealthRecord;
use App\Models\Medication;
use App\Models\PharmacyOrder;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

class AiAssistantController extends Controller
{
    public function history(Request $request): JsonResponse
    {
        $user = $request->user();
        $isAdmin = $user->role === 'admin';
        $sessionKey = (string) config('ai_assistant.session_key', 'uq_ai_chat_history');
        $messages = array_values((array) $request->session()->get($sessionKey, []));

        return response()->json([
            'messages' => $messages,
            'quick_prompts' => config('ai_assistant.quick_prompts.' . ($isAdmin ? 'admin' : 'patient'), []),
            'mode' => $this->activeProviderMode(),
            'role' => $isAdmin ? 'admin' : 'patient',
        ]);
    }

    public function chat(Request $request): JsonResponse
    {
        $maxLen = (int) config('ai_assistant.max_message_length', 600);
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:' . $maxLen],
        ]);

        $user = $request->user();
        $isAdmin = $user->role === 'admin';
        $message = trim($validated['message']);
        $tz = (string) config('ai_assistant.timezone', 'Asia/Kuala_Lumpur');
        $nowTime = Carbon::now($tz)->format('g:i A');

        // 1. Always intercept urgent medical red flags immediately
        $isEmergency = $this->looksLikeEmergency($message);
        $actions = [];
        $mode = 'local';
        $reply = '';

        if ($isEmergency) {
            $reply = $isAdmin
                ? "If this is an active medical emergency at the clinic or with a patient, call 999 immediately and escalate via the Clinic Emergency Response Desk for patient contacts and hospital ER links."
                : "Your message mentions possible urgent warning signs. Please call 999 (Malaysia MERS) immediately or go to the nearest emergency department—do not wait for a chat reply. You can also tap Open Emergency SOS below to view your Medical ID, get your GPS location link, and alert your emergency contact.";
            $actions = $isAdmin
                ? [['label' => 'Open ER Desk', 'action' => 'sos', 'tone' => 'amber']]
                : [
                    ['label' => 'Call 999', 'url' => 'tel:999', 'tone' => 'rose'],
                    ['label' => 'Open Emergency SOS', 'action' => 'sos', 'tone' => 'rose'],
                ];
            $mode = 'safety';
        } else {
            $context = $isAdmin
                ? $this->buildAdminContext()
                : $this->buildPatientContext($user);

            // 2. Try live AI provider if configured; otherwise fall back smoothly to local mode
            $provider = $this->activeProviderMode();
            $history = array_values((array) $request->session()->get(
                (string) config('ai_assistant.session_key', 'uq_ai_chat_history'),
                []
            ));

            if (in_array($provider, ['gemini', 'openai'], true)) {
                $liveReply = $this->callLiveProvider($provider, $message, $history, $context, $isAdmin);
                if ($liveReply !== null && trim($liveReply) !== '') {
                    $reply = trim($liveReply);
                    $mode = $provider;
                    $actions = $this->suggestActions($message, $isAdmin);
                }
            }

            if ($reply === '') {
                $local = $this->localReply($message, $user, $context, $isAdmin);
                $reply = $local['reply'];
                $actions = $local['actions'];
                $mode = 'local';
            }
        }

        // 3. Persist bounded history inside the user's Laravel session (no DB table required)
        $sessionKey = (string) config('ai_assistant.session_key', 'uq_ai_chat_history');
        $maxHistory = max(4, (int) config('ai_assistant.max_history', 16));
        $history = array_values((array) $request->session()->get($sessionKey, []));

        $history[] = [
            'role' => 'user',
            'text' => $message,
            'time' => $nowTime,
        ];
        $history[] = [
            'role' => 'assistant',
            'text' => $reply,
            'actions' => $actions,
            'mode' => $mode,
            'is_emergency' => $isEmergency,
            'time' => $nowTime,
        ];

        if (count($history) > $maxHistory) {
            $history = array_slice($history, -$maxHistory);
        }

        $request->session()->put($sessionKey, $history);

        return response()->json([
            'reply' => $reply,
            'actions' => $actions,
            'mode' => $mode,
            'is_emergency' => $isEmergency,
            'time' => $nowTime,
            'history_count' => count($history),
        ]);
    }

    public function clear(Request $request): JsonResponse
    {
        $sessionKey = (string) config('ai_assistant.session_key', 'uq_ai_chat_history');
        $request->session()->forget($sessionKey);

        return response()->json(['cleared' => true]);
    }

    private function activeProviderMode(): string
    {
        $configured = strtolower((string) config('ai_assistant.provider', 'auto'));
        $geminiReady = $this->providerIsReady('gemini');
        $openaiReady = $this->providerIsReady('openai');

        return match ($configured) {
            'gemini' => $geminiReady ? 'gemini' : 'local',
            'openai' => $openaiReady ? 'openai' : 'local',
            'local' => 'local',
            default => $geminiReady ? 'gemini' : ($openaiReady ? 'openai' : 'local'),
        };
    }

    private function providerIsReady(string $provider): bool
    {
        return trim((string) config("ai_assistant.{$provider}.api_key", '')) !== ''
            && trim((string) config("ai_assistant.{$provider}.model", '')) !== '';
    }

    private function looksLikeEmergency(string $text): bool
    {
        $q = mb_strtolower($text);

        // Allow "how does SOS work?" style questions to get feature guidance instead of distress alert
        if (preg_match('/\b(how|what|where)\b.*\b(sos|emergency button|er desk)\b/', $q)) {
            return false;
        }

        $redFlags = [
            'chest pain',
            'chest tightness',
            'pressure in chest',
            "can't breathe",
            'cant breathe',
            'cannot breathe',
            'difficulty breathing',
            'shortness of breath',
            'trouble breathing',
            'stroke',
            'slurred speech',
            'face drooping',
            'severe bleeding',
            'coughing blood',
            'unconscious',
            'passed out',
            'fainted',
            'seizure',
            'anaphylaxis',
            'throat swelling',
            'swollen throat',
            'facial swelling',
            'overdose',
            'suicidal',
            'suicide',
            'kill myself',
            'end my life',
            'self-harm',
            'self harm',
            'heart attack',
        ];

        foreach ($redFlags as $flag) {
            if (str_contains($q, $flag)) {
                return true;
            }
        }

        return false;
    }

    private function buildPatientContext(User $user): array
    {
        $ctx = [
            'blood_type' => $user->blood_type ?: 'Not set',
            'allergies_raw' => trim((string) ($user->allergies ?? '')),
            'has_allergies' => false,
            'emergency_phone_set' => trim((string) ($user->emergency_contact_phone ?? '')) !== '',
            'wellness_points' => (int) ($user->wellness_points ?? 0),
            'cart_count' => array_sum((array) session('pharmacy_cart', [])),
            'latest_bp' => null,
            'latest_bp_label' => null,
            'latest_bp_flagged' => false,
            'latest_bmi' => null,
            'next_apt' => null,
            'active_order' => null,
            'records_count' => null,
        ];

        $allergyLower = strtolower($ctx['allergies_raw']);
        $ctx['has_allergies'] = $ctx['allergies_raw'] !== ''
            && ! in_array($allergyLower, ['none', 'nil', 'n/a', 'no', 'none recorded', 'no known allergies'], true);

        try {
            $todayMyt = Carbon::now(Appointment::TIMEZONE)->format('Y-m-d');
            $apt = Appointment::with('specialist')
                ->where('patient_id', $user->id)
                ->where('status', '!=', 'cancelled')
                ->whereDate('appointment_date', '>=', $todayMyt)
                ->orderBy('appointment_date')
                ->orderBy('appointment_time')
                ->first();

            if ($apt) {
                $ctx['next_apt'] = [
                    'date' => Carbon::parse($apt->appointment_date)->format('d M Y'),
                    'time' => Appointment::slotLabel($apt->appointment_time),
                    'specialist' => $apt->specialist?->name ?? 'Specialist',
                    'specialty' => $apt->specialist?->specialty ?? 'Consultation',
                    'hospital' => $apt->specialist?->hospital_name ?? 'Partner Hospital',
                    'status' => ucfirst((string) $apt->status),
                ];
            }
        } catch (\Throwable) {
        }

        try {
            $vital = DailyVital::where('user_id', $user->id)
                ->orderByDesc('recorded_at')
                ->orderByDesc('id')
                ->first();

            if ($vital) {
                if ($vital->systolic_bp !== null) {
                    $bpCheck = DailyVital::classifyBp($vital->systolic_bp, $vital->diastolic_bp);
                    $ctx['latest_bp'] = "{$vital->systolic_bp}/" . ($vital->diastolic_bp ?? '—') . ' mmHg';
                    $ctx['latest_bp_label'] = $bpCheck['label'] ?? 'Recorded';
                    $ctx['latest_bp_flagged'] = ! empty($bpCheck['flagged']);
                }
                if (isset($vital->bmi) && $vital->bmi !== null) {
                    $ctx['latest_bmi'] = number_format((float) $vital->bmi, 1);
                }
            }
        } catch (\Throwable) {
        }

        try {
            $activeOrder = PharmacyOrder::where('user_id', $user->id)
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->get()
                ->first(function ($o) {
                    $stage = PharmacyOrder::statusMeta($o->status)['stage'] ?? 0;
                    return $stage >= 1 && $stage <= 3;
                });

            if ($activeOrder) {
                $ctx['active_order'] = [
                    'ref' => $activeOrder->referenceNumber(),
                    'status' => PharmacyOrder::statusMeta($activeOrder->status)['label'] ?? ucfirst((string) $activeOrder->status),
                ];
            }
        } catch (\Throwable) {
        }

        try {
            if (Schema::hasTable('health_records')) {
                $ownerCol = Schema::hasColumn('health_records', 'user_id')
                    ? 'user_id'
                    : (Schema::hasColumn('health_records', 'patient_id') ? 'patient_id' : null);
                if ($ownerCol) {
                    $ctx['records_count'] = HealthRecord::where($ownerCol, $user->id)->count();
                }
            }
        } catch (\Throwable) {
        }

        return $ctx;
    }

    private function buildAdminContext(): array
    {
        $ctx = [
            'out_of_stock' => 0,
            'low_stock' => 0,
            'active_orders' => 0,
            'flagged_records' => 0,
            'flagged_bp' => 0,
            'today_appointments' => 0,
            'patients_total' => 0,
            'contacts_ready' => 0,
        ];

        try {
            $ctx['out_of_stock'] = Medication::where('stock_qty', '<=', 0)->count();
            $ctx['low_stock'] = Medication::where('stock_qty', '>', 0)
                ->where('stock_qty', '<=', Medication::LOW_STOCK_THRESHOLD)
                ->count();
        } catch (\Throwable) {
        }

        try {
            $ctx['active_orders'] = PharmacyOrder::all()
                ->filter(fn ($o) => in_array(PharmacyOrder::statusMeta($o->status)['stage'] ?? 0, [1, 2], true))
                ->count();
        } catch (\Throwable) {
        }

        try {
            $ctx['flagged_records'] = HealthRecord::all()
                ->filter(fn ($r) => ! empty(HealthRecord::classifyStatus($r->result_status)['flagged']))
                ->count();
        } catch (\Throwable) {
        }

        try {
            $todayMyt = Carbon::now(Appointment::TIMEZONE)->format('Y-m-d');
            $ctx['today_appointments'] = Appointment::whereDate('appointment_date', $todayMyt)
                ->where('status', '!=', 'cancelled')
                ->count();
        } catch (\Throwable) {
        }

        try {
            $patients = User::where('role', 'patient')->get();
            $ctx['patients_total'] = $patients->count();
            $ctx['contacts_ready'] = $patients->filter(fn ($p) => trim((string) ($p->emergency_contact_phone ?? '')) !== '')->count();

            $latestByUser = DailyVital::orderByDesc('recorded_at')
                ->orderByDesc('id')
                ->get()
                ->groupBy('user_id')
                ->map(fn ($g) => $g->first());

            $flaggedBp = 0;
            foreach ($patients as $p) {
                $lv = $latestByUser->get($p->id);
                if ($lv && $lv->systolic_bp !== null) {
                    $check = DailyVital::classifyBp($lv->systolic_bp, $lv->diastolic_bp);
                    if (! empty($check['flagged'])) {
                        $flaggedBp++;
                    }
                }
            }
            $ctx['flagged_bp'] = $flaggedBp;
        } catch (\Throwable) {
        }

        return $ctx;
    }

    private function buildSystemPrompt(array $ctx, bool $isAdmin): string
    {
        if ($isAdmin) {
            $summary = json_encode($ctx, JSON_UNESCAPED_SLASHES);

            return "You are Uniqare Assistant, an operations helper for clinic administrators at Uniqare (Shah Alam, Malaysia). "
                . "Answer concisely in plain text (no markdown tables), under 120 words. "
                . "Only use these aggregated clinic counts (do not invent patient names): {$summary}. "
                . "Modules available: Manage Bookings (/appointments), Patient Monitoring (/vitals), Health Records (/records), Pharmacy Console (/pharmacy), and Clinic ER Desk. "
                . "Do not diagnose conditions; remind staff to follow clinical triage and call 999 for active emergencies.";
        }

        // Send only de-identified clinical summary to external LLM providers (no full name, email, or phone)
        $safeContext = [
            'blood_type' => $ctx['blood_type'],
            'has_recorded_allergies' => $ctx['has_allergies'],
            'allergies_summary' => $ctx['has_allergies'] ? $ctx['allergies_raw'] : 'None recorded',
            'emergency_contact_configured' => $ctx['emergency_phone_set'],
            'latest_bp' => $ctx['latest_bp'],
            'latest_bp_label' => $ctx['latest_bp_label'],
            'latest_bmi' => $ctx['latest_bmi'],
            'next_appointment' => $ctx['next_apt'],
            'active_pharmacy_order' => $ctx['active_order'],
            'cart_items' => $ctx['cart_count'],
            'wellness_points' => $ctx['wellness_points'],
            'health_records_count' => $ctx['records_count'],
        ];
        $summary = json_encode($safeContext, JSON_UNESCAPED_SLASHES);

        return "You are Uniqare Assistant, a friendly digital health portal helper for patients in Shah Alam, Malaysia. "
            . "Answer concisely in plain text (2-4 short sentences or brief bullets), under 120 words. "
            . "Use Malaysian context where relevant (MERS 999 for emergencies, Malaysian MOH CPG Asian BMI cutoffs 23.0 overweight / 27.5 obese, 140 mmHg BP threshold). "
            . "De-identified account snapshot: {$summary}. "
            . "Never give a definitive medical diagnosis or prescribe dosages; include a brief reminder to consult a doctor for medical advice.";
    }

    private function callLiveProvider(string $provider, string $message, array $history, array $ctx, bool $isAdmin): ?string
    {
        $apiKey = trim((string) config("ai_assistant.{$provider}.api_key", ''));
        $model = trim((string) config("ai_assistant.{$provider}.model", ''));
        $baseUrl = rtrim((string) config("ai_assistant.{$provider}.base_url", ''), '/');
        $timeout = (int) config("ai_assistant.{$provider}.timeout", 15);
        $systemPrompt = $this->buildSystemPrompt($ctx, $isAdmin);

        $recent = array_slice($history, -8);

        try {
            if ($provider === 'gemini') {
                $contents = [];
                foreach ($recent as $item) {
                    if (! isset($item['role'], $item['text'])) {
                        continue;
                    }
                    $role = $item['role'] === 'assistant' ? 'model' : 'user';
                    if (empty($contents) && $role === 'model') {
                        continue;
                    }
                    $contents[] = [
                        'role' => $role,
                        'parts' => [['text' => (string) $item['text']]],
                    ];
                }
                $contents[] = [
                    'role' => 'user',
                    'parts' => [['text' => $message]],
                ];

                $endpoint = "{$baseUrl}/models/" . urlencode($model) . ':generateContent';
                $res = Http::timeout($timeout)
                    ->withHeaders(['x-goog-api-key' => $apiKey])
                    ->post($endpoint, [
                        'system_instruction' => [
                            'parts' => [['text' => $systemPrompt]],
                        ],
                        'contents' => $contents,
                        'generationConfig' => [
                            'maxOutputTokens' => 2048,
                        ],
                    ]);

                if (! $res->successful()) {
                    Log::warning('Uniqare AI Gemini error', [
                        'status' => $res->status(),
                        'body' => $res->body(),
                    ]);
                    return null;
                }

                $parts = (array) data_get($res->json(), 'candidates.0.content.parts', []);
                $visibleText = collect($parts)
                    ->filter(fn ($p) => is_array($p) && empty($p['thought']) && isset($p['text']))
                    ->pluck('text')
                    ->implode('');

                if (trim($visibleText) === '') {
                    Log::warning('Uniqare AI Gemini empty reply', [
                        'finishReason' => data_get($res->json(), 'candidates.0.finishReason'),
                        'thoughtsTokenCount' => data_get($res->json(), 'usageMetadata.thoughtsTokenCount'),
                    ]);
                    return null;
                }

                return trim($visibleText);
            }

            if ($provider === 'openai') {
                $messages = [['role' => 'system', 'content' => $systemPrompt]];
                foreach ($recent as $item) {
                    if (! isset($item['role'], $item['text'])) {
                        continue;
                    }
                    $messages[] = [
                        'role' => $item['role'] === 'assistant' ? 'assistant' : 'user',
                        'content' => (string) $item['text'],
                    ];
                }
                $messages[] = ['role' => 'user', 'content' => $message];

                $res = Http::timeout($timeout)
                    ->withToken($apiKey)
                    ->post("{$baseUrl}/chat/completions", [
                        'model' => $model,
                        'messages' => $messages,
                        'temperature' => 0.4,
                        'max_tokens' => 300,
                    ]);

                if (! $res->successful()) {
                    Log::warning('Uniqare AI OpenAI error', ['status' => $res->status()]);
                    return null;
                }

                return data_get($res->json(), 'choices.0.message.content');
            }
        } catch (\Throwable $e) {
            Log::warning('Uniqare AI request failed', ['provider' => $provider, 'error' => $e->getMessage()]);
        }

        return null;
    }

    private function localReply(string $message, User $user, array $ctx, bool $isAdmin): array
    {
        $q = mb_strtolower($message);
        $firstName = explode(' ', trim((string) $user->full_name))[0] ?: 'there';

        if ($isAdmin) {
            if (preg_match('/\b(hi|hello|hey|salam|help|what can you)\b/', $q)) {
                return [
                    'reply' => "Hi {$firstName}! I can summarize active clinical escalations, pharmacy inventory and order queues, today's bookings, and patient emergency contact readiness—all pulled live from Uniqare.",
                    'actions' => [
                        ['label' => 'Open ER Desk', 'action' => 'sos', 'tone' => 'amber'],
                        ['label' => 'Pharmacy Console', 'url' => route('pharmacy.index'), 'tone' => 'slate'],
                    ],
                ];
            }

            if (preg_match('/\b(escalation|er desk|flagged|alert|bp|blood pressure|critical|risk)\b/', $q)) {
                $total = $ctx['flagged_bp'] + $ctx['flagged_records'];
                return [
                    'reply' => "Right now there are {$total} active escalation(s): {$ctx['flagged_bp']} patient(s) with flagged latest blood pressure readings and {$ctx['flagged_records']} flagged health record(s). Open the Clinic ER Desk to review contacts and hospital transfer links.",
                    'actions' => [
                        ['label' => 'Open ER Desk', 'action' => 'sos', 'tone' => 'amber'],
                        ['label' => 'Flagged Records', 'url' => route('records.index', ['status_group' => 'flagged']), 'tone' => 'rose'],
                    ],
                ];
            }

            if (preg_match('/\b(pharmacy|stock|inventory|medicine|medication|order|restock)\b/', $q)) {
                return [
                    'reply' => "Pharmacy snapshot: {$ctx['out_of_stock']} medicine(s) out of stock, {$ctx['low_stock']} low-stock item(s) (at or below threshold), and {$ctx['active_orders']} active order(s) awaiting packing, dispatch, or pickup.",
                    'actions' => [
                        ['label' => 'Open Inventory', 'url' => route('pharmacy.index', ['tab' => 'inventory']), 'tone' => 'slate'],
                        ['label' => 'View Orders', 'url' => route('pharmacy.index', ['tab' => 'orders']), 'tone' => 'teal'],
                    ],
                ];
            }

            if (preg_match('/\b(appointment|booking|visit|today|schedule|slot)\b/', $q)) {
                return [
                    'reply' => "There are {$ctx['today_appointments']} non-cancelled appointment(s) scheduled for today. You can update booking statuses or create a new slot from Manage Bookings.",
                    'actions' => [
                        ['label' => 'Manage Bookings', 'url' => route('appointments.index'), 'tone' => 'slate'],
                        ['label' => '+ New Booking', 'url' => route('appointments.create'), 'tone' => 'teal'],
                    ],
                ];
            }

            if (preg_match('/\b(patient|contact|emergency|ready|medical id)\b/', $q)) {
                return [
                    'reply' => "{$ctx['contacts_ready']} out of {$ctx['patients_total']} registered patient(s) currently have an emergency contact phone number saved for the Clinic ER Desk.",
                    'actions' => [
                        ['label' => 'Open ER Desk', 'action' => 'sos', 'tone' => 'amber'],
                        ['label' => 'Patient Monitoring', 'url' => route('vitals.index'), 'tone' => 'slate'],
                    ],
                ];
            }

            return [
                'reply' => "Live Admin Ops snapshot: {$ctx['today_appointments']} booking(s) today, {$ctx['flagged_bp']} flagged BP reading(s), {$ctx['flagged_records']} flagged record(s), {$ctx['out_of_stock']} out-of-stock med(s), and {$ctx['active_orders']} active order(s). Ask about escalations, stock, bookings, or contacts anytime.",
                'actions' => [
                    ['label' => 'Open ER Desk', 'action' => 'sos', 'tone' => 'amber'],
                    ['label' => 'Manage Bookings', 'url' => route('appointments.index'), 'tone' => 'slate'],
                ],
            ];
        }

        // Patient intents
        if (preg_match('/\b(hi|hello|hey|salam|good morning|good evening|help|what can you)\b/', $q)) {
            return [
                'reply' => "Hi {$firstName}! I'm your Uniqare Assistant. I can check your latest vitals, next specialist appointment, Medical ID, pharmacy orders, and Wellness Points, or guide you around the app. (For diagnosis or treatment, always consult a licensed doctor.)",
                'actions' => [
                    ['label' => 'Vitals & BMI', 'url' => route('vitals.index'), 'tone' => 'teal'],
                    ['label' => 'Book Specialist', 'url' => route('appointments.create'), 'tone' => 'slate'],
                ],
            ];
        }

        if (preg_match('/\b(bp|blood pressure|vital|bmi|weight|height|reading|hypertension|threshold)\b/', $q)) {
            if ($ctx['latest_bp']) {
                $status = $ctx['latest_bp_flagged']
                    ? "flagged as {$ctx['latest_bp_label']}—consider checking in with a doctor or booking a consultation."
                    : "classified as {$ctx['latest_bp_label']}.";
                $bmiLine = $ctx['latest_bmi'] ? " Your latest BMI is {$ctx['latest_bmi']} (MY CPG Asian cutoffs: 23.0 overweight, 27.5 obese)." : '';
                return [
                    'reply' => "Your latest blood pressure reading is {$ctx['latest_bp']}, {$status}{$bmiLine} Uniqare flags systolic readings at or above 140 mmHg. This is general guidance, not a medical diagnosis.",
                    'actions' => [
                        ['label' => 'Open Vitals & BMI', 'url' => route('vitals.index'), 'tone' => 'teal'],
                        ['label' => 'Book Specialist', 'url' => route('appointments.create'), 'tone' => 'slate'],
                    ],
                ];
            }

            return [
                'reply' => "I don't see a blood pressure reading logged yet. You can record your vitals to unlock Chart.js trend lines calibrated to Malaysian MOH CPG BMI ranges (23.0 / 27.5) and the 140 mmHg BP threshold.",
                'actions' => [
                    ['label' => 'Log Vitals', 'url' => route('vitals.index'), 'tone' => 'teal'],
                ],
            ];
        }

        if (preg_match('/\b(appointment|visit|book|booking|doctor|specialist|slot|schedule)\b/', $q)) {
            if ($ctx['next_apt']) {
                $a = $ctx['next_apt'];
                return [
                    'reply' => "Your next visit is on {$a['date']} ({$a['time']}) with {$a['specialist']} ({$a['specialty']}) at {$a['hospital']}. Status: {$a['status']}.",
                    'actions' => [
                        ['label' => 'My Visits', 'url' => route('appointments.index'), 'tone' => 'teal'],
                        ['label' => '+ Book Another', 'url' => route('appointments.create'), 'tone' => 'slate'],
                    ],
                ];
            }

            return [
                'reply' => "You have no upcoming appointments scheduled right now. You can pick a 2-hour face-to-face or online slot with any Uniqare partner specialist—double bookings are blocked automatically.",
                'actions' => [
                    ['label' => '+ Book Specialist', 'url' => route('appointments.create'), 'tone' => 'teal'],
                ],
            ];
        }

        if (preg_match('/\b(pharmacy|medicine|medication|order|refill|cart|allergy check|drug|prescription)\b/', $q)) {
            $orderText = $ctx['active_order']
                ? "Active order: {$ctx['active_order']['ref']} ({$ctx['active_order']['status']})."
                : 'You have no active pharmacy orders in transit right now.';
            $allergyText = $ctx['has_allergies']
                ? " Checkout automatically cross-checks against your saved allergies ({$ctx['allergies_raw']})."
                : ' Add any medication allergies in your profile so checkout can screen for conflicts.';
            $cartText = $ctx['cart_count'] > 0 ? " You have {$ctx['cart_count']} item(s) in your cart." : '';

            return [
                'reply' => "{$orderText}{$cartText}{$allergyText}",
                'actions' => [
                    ['label' => 'Open E-Pharmacy', 'url' => route('pharmacy.index'), 'tone' => 'teal'],
                    ['label' => 'My Orders', 'url' => route('pharmacy.orders'), 'tone' => 'slate'],
                ],
            ];
        }

        if (preg_match('/\b(medical id|blood type|allerg|profile|password|emergency contact)\b/', $q)) {
            $allergy = $ctx['has_allergies'] ? $ctx['allergies_raw'] : 'None recorded';
            $phone = $ctx['emergency_phone_set'] ? 'Saved' : 'Not set yet';
            return [
                'reply' => "Your Medical ID summary: Blood type {$ctx['blood_type']}, Allergies: {$allergy}, Emergency contact: {$phone}. Keep these up to date so both E-Pharmacy safety checks and Emergency SOS show accurate details.",
                'actions' => [
                    ['label' => 'Edit Medical ID', 'url' => route('profile.edit'), 'tone' => 'teal'],
                    ['label' => 'Preview SOS', 'action' => 'sos', 'tone' => 'rose'],
                ],
            ];
        }

        if (preg_match('/\b(record|lab|pdf|vaccin|rtk|screening|report|result)\b/', $q)) {
            $countLine = $ctx['records_count'] !== null
                ? "You currently have {$ctx['records_count']} health record(s) saved. "
                : '';
            return [
                'reply' => "{$countLine}Your Digital Health Records wallet stores screenings, lab panels, vaccinations, and RTK self-tests. You can download a PDF slip for any single record or export your full summary.",
                'actions' => [
                    ['label' => 'My Records', 'url' => route('records.index'), 'tone' => 'teal'],
                    ['label' => 'Download Summary PDF', 'url' => route('records.summary-pdf'), 'tone' => 'slate'],
                ],
            ];
        }

        if (preg_match('/\b(point|reward|game|mission|gift|voucher|avatar|outfit|shop|streak)\b/', $q)) {
            $pts = number_format($ctx['wellness_points']);
            $actions = [];
            if (Route::has('rewards.index')) {
                $actions[] = ['label' => 'Rewards Hub', 'url' => route('rewards.index'), 'tone' => 'teal'];
            }
            if (Route::has('avatar.studio')) {
                $actions[] = ['label' => 'Avatar Studio', 'url' => route('avatar.studio'), 'tone' => 'slate'];
            }
            if (empty($actions)) {
                $actions[] = ['label' => 'Log Vitals', 'url' => route('vitals.index'), 'tone' => 'teal'];
            }

            return [
                'reply' => "You currently have {$pts} Wellness Points! Earn more through daily vitals check-ins, Rewards missions, and mini-games (Garden Match, Trail Sequence, Wellness Quiz), then spend them on demo gift vouchers or Avatar Studio items.",
                'actions' => $actions,
            ];
        }

        if (preg_match('/\b(sos|emergency|er desk|999)\b/', $q)) {
            return [
                'reply' => "Tap the red SOS button anytime to view your saved Medical ID, fetch your live GPS map link on demand, dial 999 directly, or send pre-filled WhatsApp/SMS alerts to your emergency contact. For life-threatening emergencies, always call 999 first.",
                'actions' => [
                    ['label' => 'Open Emergency SOS', 'action' => 'sos', 'tone' => 'rose'],
                ],
            ];
        }

        if (preg_match('/\b(dark mode|theme|install|pwa|app|mobile|phone)\b/', $q)) {
            return [
                'reply' => "Use the moon/sun icon in the top bar to switch between Light and Dark mode. To install Uniqare as an app, click the install icon in Chrome/Edge on desktop, or use Add to Home Screen on Android Chrome / Safari iOS.",
                'actions' => [
                    ['label' => 'About Uniqare', 'url' => route('about'), 'tone' => 'slate'],
                ],
            ];
        }

        if (preg_match('/\b(fever\w*|temp|temperature|feels?\s+hot|feeling\s+hot|body\s+(?:is\s+)?hot|hot\s+body|burning\s+up|chills|shivering|sweating|headache|migraine|cough\w*|flu|cold|runny\s+nose|sore\s+throat|stomach|vomit\w*|diarrh\w*|dizz\w*|lightheaded|pain|ache\w*|stiff\w*|neck|rash|itch\w*|tired|fatigue|weak|unwell|sick|not\s+feeling\s+well|sleep|insomnia|dehydrat\w*|nausea|demam|badan\s+panas|pening|batuk|selsema|sakit)\b/', $q)) {
            return [
                'reply' => "For mild everyday symptoms, rest, stay hydrated, and track your temperature or blood pressure over time. If symptoms worsen, last more than a couple of days, or feel unusual, please book a doctor consultation. Seek 999 care immediately for severe symptoms like chest pain or trouble breathing. (General info only—not a medical diagnosis.)",
                'actions' => [
                    ['label' => 'Book Specialist', 'url' => route('appointments.create'), 'tone' => 'teal'],
                    ['label' => 'Log Vitals', 'url' => route('vitals.index'), 'tone' => 'slate'],
                ],
            ];
        }

        return [
            'reply' => "I can help you check your latest vitals/BMI, upcoming visits, Medical ID, pharmacy orders, PDF records, Wellness Points, or SOS tools. Try asking \"Check my latest vitals\" or \"Next appointment?\". (Not a substitute for medical advice.)",
            'actions' => [
                ['label' => 'Vitals & BMI', 'url' => route('vitals.index'), 'tone' => 'teal'],
                ['label' => 'My Visits', 'url' => route('appointments.index'), 'tone' => 'slate'],
            ],
        ];
    }

    private function suggestActions(string $message, bool $isAdmin): array
    {
        $q = mb_strtolower($message);

        if ($isAdmin) {
            if (preg_match('/\b(escalation|er|flagged|bp|alert)\b/', $q)) {
                return [['label' => 'Open ER Desk', 'action' => 'sos', 'tone' => 'amber']];
            }
            if (preg_match('/\b(pharmacy|stock|order|med)\b/', $q)) {
                return [['label' => 'Pharmacy Console', 'url' => route('pharmacy.index'), 'tone' => 'slate']];
            }
            if (preg_match('/\b(appointment|booking|today)\b/', $q)) {
                return [['label' => 'Manage Bookings', 'url' => route('appointments.index'), 'tone' => 'slate']];
            }
            return [];
        }

        if (preg_match('/\b(bp|blood pressure|vital|bmi|weight)\b/', $q)) {
            return [['label' => 'Vitals & BMI', 'url' => route('vitals.index'), 'tone' => 'teal']];
        }
        if (preg_match('/\b(appointment|visit|book|doctor|specialist)\b/', $q)) {
            return [['label' => 'Book Specialist', 'url' => route('appointments.create'), 'tone' => 'teal']];
        }
        if (preg_match('/\b(pharmacy|med|order|refill|allergy)\b/', $q)) {
            return [['label' => 'E-Pharmacy', 'url' => route('pharmacy.index'), 'tone' => 'teal']];
        }
        if (preg_match('/\b(record|lab|pdf|rtk)\b/', $q)) {
            return [['label' => 'My Records', 'url' => route('records.index'), 'tone' => 'teal']];
        }
        if (preg_match('/\b(point|reward|game|avatar)\b/', $q) && Route::has('rewards.index')) {
            return [['label' => 'Rewards Hub', 'url' => route('rewards.index'), 'tone' => 'teal']];
        }

        return [];
    }
}