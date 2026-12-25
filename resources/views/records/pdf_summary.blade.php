<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Health Summary — {{ $patient->full_name }}</title>
    <style>
        @page {
            margin: 28px 32px 46px 32px;
        }
        body {
            font-family: "DejaVu Sans", sans-serif;
            font-size: 10px;
            color: #1e293b;
            line-height: 1.4;
        }
        .footer {
            position: fixed;
            bottom: -28px;
            left: 0;
            right: 0;
            height: 20px;
            border-top: 1px solid #cbd5e1;
            padding-top: 5px;
            font-size: 8.5px;
            color: #64748b;
        }
        .footer-right::after {
            content: "Page " counter(page);
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        .header {
            background-color: #0f172a;
            color: #ffffff;
            padding: 15px 18px;
            margin-bottom: 14px;
        }
        .header-title {
            font-size: 18px;
            font-weight: bold;
        }
        .header-sub {
            font-size: 9.5px;
            color: #cbd5e1;
            margin-top: 2px;
        }
        .section-title {
            font-size: 10px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.7px;
            color: #0f766e;
            border-bottom: 1.5px solid #0f766e;
            padding-bottom: 3px;
            margin: 14px 0 7px 0;
        }
        .profile-grid td {
            border: 1px solid #e2e8f0;
            padding: 7px 9px;
            vertical-align: top;
            width: 25%;
        }
        .kpi-label {
            font-size: 8px;
            font-weight: bold;
            text-transform: uppercase;
            color: #64748b;
            margin-bottom: 2px;
        }
        .kpi-value {
            font-size: 11px;
            font-weight: bold;
            color: #0f172a;
        }
        .data-table th {
            background-color: #f1f5f9;
            border: 1px solid #cbd5e1;
            padding: 6px 8px;
            font-size: 8.5px;
            text-transform: uppercase;
            color: #334155;
            text-align: left;
        }
        .data-table td {
            border: 1px solid #e2e8f0;
            padding: 6px 8px;
            font-size: 9.5px;
            vertical-align: top;
        }
        .badge {
            display: inline-block;
            padding: 2px 7px;
            font-size: 8.5px;
            font-weight: bold;
            border: 1px solid #cbd5e1;
        }
        .record-card {
            border: 1px solid #cbd5e1;
            margin-bottom: 9px;
            page-break-inside: avoid;
        }
        .record-head {
            background-color: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            padding: 7px 10px;
        }
        .record-body {
            padding: 8px 10px;
            font-size: 9.5px;
            word-wrap: break-word;
        }
        .muted {
            color: #64748b;
            font-size: 8.5px;
        }
    </style>
</head>
<body>
    <div class="footer">
        <table>
            <tr>
                <td>Uniqare Comprehensive Health Summary &bull; Confidential &bull; {{ $reportId }}</td>
                <td style="text-align: right;" class="footer-right"></td>
            </tr>
        </table>
    </div>

    <!-- Header Banner -->
    <div class="header">
        <table>
            <tr>
                <td style="vertical-align: middle;">
                    <div class="header-title">Uniqare &mdash; Comprehensive Health Summary</div>
                    <div class="header-sub">Digital Health Wallet Export &bull; Malaysian MOH CPG Clinical Reference Thresholds</div>
                </td>
                <td style="text-align: right; vertical-align: middle; font-size: 9px; color: #e2e8f0;">
                    <div style="font-weight: bold; font-size: 11px;">{{ $reportId }}</div>
                    <div>Generated: {{ $generatedAt }}</div>
                </td>
            </tr>
        </table>
    </div>

    <!-- Section 1: Patient Profile -->
    <div class="section-title">1. Patient Profile</div>
    <table class="profile-grid">
        <tr>
            <td>
                <div class="kpi-label">Full Name</div>
                <div class="kpi-value">{{ $patient->full_name }}</div>
                <div class="muted">{{ $patient->email }}</div>
            </td>
            <td>
                <div class="kpi-label">Blood Type</div>
                <div class="kpi-value">{{ $patient->blood_type ?? 'Not set' }}</div>
            </td>
            <td>
                <div class="kpi-label">Allergies</div>
                <div class="kpi-value">{{ $patient->allergies ?? 'None recorded' }}</div>
            </td>
            <td>
                <div class="kpi-label">Emergency Contact</div>
                <div class="kpi-value">{{ $patient->emergency_contact_phone ?? 'Not set' }}</div>
            </td>
        </tr>
    </table>

    <!-- Section 2: Latest Vitals & Malaysian BMI -->
    <div class="section-title">2. Latest Daily Vitals &amp; Malaysian BMI Snapshot</div>
    @if ($latestVital)
        <table class="profile-grid" style="margin-bottom: 8px;">
            <tr>
                <td>
                    <div class="kpi-label">Latest Blood Pressure</div>
                    <div class="kpi-value">
                        {{ $latestVital->systolic_bp !== null ? $latestVital->systolic_bp . '/' . $latestVital->diastolic_bp . ' mmHg' : '—' }}
                    </div>
                    <div class="muted">{{ $bpStatus['label'] }}</div>
                </td>
                <td>
                    <div class="kpi-label">Latest BMI (MY CPG)</div>
                    <div class="kpi-value">
                        {{ $latestVital->bmi_value !== null ? number_format($latestVital->bmi_value, 1) . ' kg/m²' : '—' }}
                    </div>
                    <div class="muted">{{ $bmiStatus['label'] }}</div>
                </td>
                <td>
                    <div class="kpi-label">Weight / Height</div>
                    <div class="kpi-value">
                        {{ $latestVital->weight_kg !== null ? number_format($latestVital->weight_kg, 1) . ' kg' : '—' }}
                    </div>
                    <div class="muted">
                        Height: {{ $latestVital->height_cm !== null ? number_format($latestVital->height_cm, 1) . ' cm' : '—' }}
                        @if ($healthyRange)
                            &bull; Ideal: {{ $healthyRange['min'] }}–{{ $healthyRange['max'] }} kg
                        @endif
                    </div>
                </td>
                <td>
                    <div class="kpi-label">Last Checked</div>
                    <div class="kpi-value">{{ $latestVital->recorded_at->format('d M Y') }}</div>
                    <div class="muted">{{ $latestVital->recorded_at->format('h:i A') }}</div>
                </td>
            </tr>
        </table>

        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 22%;">Recorded At</th>
                    <th style="width: 18%;">Blood Pressure</th>
                    <th style="width: 15%;">Weight / Height</th>
                    <th style="width: 14%;">BMI (kg/m²)</th>
                    <th style="width: 31%;">Symptoms / Notes</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($recentVitals as $v)
                    <tr>
                        <td>{{ $v->recorded_at->format('d M Y, h:i A') }}</td>
                        <td>{{ $v->systolic_bp !== null ? $v->systolic_bp . '/' . $v->diastolic_bp . ' mmHg' : '—' }}</td>
                        <td>
                            {{ $v->weight_kg !== null ? number_format($v->weight_kg, 1) . ' kg' : '—' }} /
                            {{ $v->height_cm !== null ? number_format($v->height_cm, 0) . ' cm' : '—' }}
                        </td>
                        <td>{{ $v->bmi_value !== null ? number_format($v->bmi_value, 1) : '—' }}</td>
                        <td>{{ $v->symptoms_feeling ?? 'No symptoms' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @else
        <p class="muted" style="padding: 8px 0;">No daily vitals readings logged for this patient yet.</p>
    @endif

    <!-- Section 3: Upcoming Appointments -->
    @if ($upcomingAppointments->isNotEmpty())
        <div class="section-title">3. Upcoming Confirmed Appointments</div>
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 24%;">Date &amp; 2-Hour Slot</th>
                    <th style="width: 30%;">Specialist</th>
                    <th style="width: 28%;">Hospital / Wing</th>
                    <th style="width: 18%;">Mode</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($upcomingAppointments as $apt)
                    <tr>
                        <td>
                            <strong>{{ \Carbon\Carbon::parse($apt->appointment_date)->format('d M Y') }}</strong><br>
                            <span class="muted">{{ \App\Models\Appointment::slotLabel($apt->appointment_time) }}</span>
                        </td>
                        <td>
                            <strong>{{ $apt->specialist->name }}</strong><br>
                            <span class="muted">{{ $apt->specialist->specialty }}</span>
                        </td>
                        <td>{{ $apt->specialist->hospital_name }}</td>
                        <td>{{ $apt->consultation_type === 'online_consult' ? 'Online Consult' : 'Face-to-Face' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <!-- Section 4: Complete Health Records -->
    <div class="section-title">
        {{ $upcomingAppointments->isNotEmpty() ? '4' : '3' }}. Health Records Archive ({{ $records->count() }})
    </div>

    @if ($records->isEmpty())
        <p class="muted" style="padding: 8px 0;">No health records on file.</p>
    @else
        @foreach ($records as $rec)
            @php
                $tMeta = \App\Models\HealthRecord::typeMeta($rec->record_type);
                $sMeta = \App\Models\HealthRecord::classifyStatus($rec->result_status);
            @endphp
            <div class="record-card">
                <div class="record-head">
                    <table>
                        <tr>
                            <td style="vertical-align: middle;">
                                <span class="badge" style="background-color: {{ $tMeta['pdf_bg'] }}; color: {{ $tMeta['pdf_color'] }}; border-color: {{ $tMeta['pdf_border'] }};">
                                    {{ strtoupper($tMeta['label']) }}
                                </span>
                                <strong style="font-size: 11px; color: #0f172a; margin-left: 6px;">{{ $rec->title }}</strong>
                            </td>
                            <td style="text-align: right; vertical-align: middle; width: 150px;">
                                <span class="badge" style="background-color: {{ $sMeta['pdf_bg'] }}; color: {{ $sMeta['pdf_color'] }}; border-color: {{ $sMeta['pdf_border'] }};">
                                    {{ $sMeta['label'] }}
                                </span>
                            </td>
                        </tr>
                    </table>
                    <div class="muted" style="margin-top: 3px;">
                        Ref: {{ $rec->referenceNumber() }} &bull;
                        Date: {{ $rec->record_date?->format('d M Y') }} &bull;
                        Provider: {{ $rec->specialist ? $rec->specialist->name . ' (' . $rec->specialist->hospital_name . ')' : 'Self-Reported / Clinic Admin' }}
                    </div>
                </div>
                <div class="record-body">
                    @if ($rec->summary_notes)
                        {!! nl2br(e($rec->summary_notes)) !!}
                    @else
                        <span class="muted" style="font-style: italic;">No summary notes recorded.</span>
                    @endif
                </div>
            </div>
        @endforeach
    @endif

    <div style="margin-top: 16px; border-top: 1px dashed #94a3b8; padding-top: 8px; font-size: 8.5px; color: #64748b;">
        Disclaimer: This summary compiles clinic-verified documentation alongside self-logged patient entries from the Uniqare Personal Care Hub. Reference BMI and BP classifications follow Malaysian Ministry of Health (MOH) CPG guidelines. Generated {{ $generatedAt }}.
    </div>
</body>
</html>