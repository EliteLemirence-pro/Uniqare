<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $record->referenceNumber() }} — {{ $record->title }}</title>
    <style>
        @page {
            margin: 30px 34px 48px 34px;
        }
        body {
            font-family: "DejaVu Sans", sans-serif;
            font-size: 11px;
            color: #1e293b;
            line-height: 1.45;
        }
        .footer {
            position: fixed;
            bottom: -30px;
            left: 0;
            right: 0;
            height: 22px;
            border-top: 1px solid #cbd5e1;
            padding-top: 6px;
            font-size: 9px;
            color: #64748b;
        }
        .footer-right::after {
            content: "Page " counter(page);
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        .brand-bar {
            background-color: #0f766e;
            color: #ffffff;
            padding: 16px 20px;
            margin-bottom: 18px;
        }
        .brand-logo {
            display: inline-block;
            width: 28px;
            height: 28px;
            line-height: 28px;
            text-align: center;
            background-color: #ffffff;
            color: #0f766e;
            font-weight: bold;
            font-size: 16px;
            margin-right: 8px;
        }
        .brand-title {
            font-size: 20px;
            font-weight: bold;
            letter-spacing: 0.3px;
        }
        .brand-sub {
            font-size: 10px;
            color: #ccfbf1;
            margin-top: 2px;
        }
        .ref-box {
            text-align: right;
            font-size: 10px;
            color: #e2e8f0;
        }
        .ref-code {
            font-size: 13px;
            font-weight: bold;
            color: #ffffff;
        }
        .pill {
            display: inline-block;
            padding: 3px 10px;
            font-size: 10px;
            font-weight: bold;
            border: 1px solid #cbd5e1;
        }
        .section-title {
            font-size: 10px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: #0f766e;
            border-bottom: 1px solid #cbd5e1;
            padding-bottom: 4px;
            margin: 18px 0 8px 0;
        }
        .meta-table td {
            padding: 8px 10px;
            border: 1px solid #e2e8f0;
            vertical-align: top;
            width: 50%;
        }
        .meta-label {
            font-size: 9px;
            font-weight: bold;
            text-transform: uppercase;
            color: #64748b;
            margin-bottom: 2px;
        }
        .meta-value {
            font-size: 11px;
            font-weight: bold;
            color: #0f172a;
        }
        .meta-sub {
            font-size: 9.5px;
            color: #475569;
        }
        .notes-box {
            border: 1px solid #cbd5e1;
            background-color: #f8fafc;
            padding: 14px 16px;
            font-size: 11px;
            color: #0f172a;
            word-wrap: break-word;
        }
        .verify-box {
            margin-top: 24px;
            border-top: 1px dashed #94a3b8;
            padding-top: 12px;
            font-size: 9.5px;
            color: #475569;
        }
    </style>
</head>
<body>
    <div class="footer">
        <table>
            <tr>
                <td>Uniqare Personal Care Hub &bull; Official Digital Health Slip &bull; Generated {{ $generatedAt }}</td>
                <td style="text-align: right;" class="footer-right"></td>
            </tr>
        </table>
    </div>

    <!-- Header -->
    <div class="brand-bar">
        <table>
            <tr>
                <td style="vertical-align: middle;">
                    <span class="brand-logo">U</span>
                    <span class="brand-title">Uniqare</span>
                    <div class="brand-sub">Personal Care Hub &bull; Clinical Health Record Summary Slip</div>
                </td>
                <td class="ref-box" style="vertical-align: middle;">
                    <div>DOCUMENT REFERENCE</div>
                    <div class="ref-code">{{ $record->referenceNumber() }}</div>
                    <div>Date: {{ $record->record_date?->format('d M Y') }}</div>
                </td>
            </tr>
        </table>
    </div>

    <!-- Title & Status -->
    <table style="margin-bottom: 14px;">
        <tr>
            <td style="vertical-align: middle;">
                <span class="pill" style="background-color: {{ $typeMeta['pdf_bg'] }}; color: {{ $typeMeta['pdf_color'] }}; border-color: {{ $typeMeta['pdf_border'] }};">
                    {{ strtoupper($typeMeta['label']) }}
                </span>
                <div style="font-size: 18px; font-weight: bold; color: #0f172a; margin-top: 6px;">
                    {{ $record->title }}
                </div>
            </td>
            <td style="text-align: right; vertical-align: middle; width: 170px;">
                <div style="font-size: 9px; color: #64748b; text-transform: uppercase; font-weight: bold; margin-bottom: 3px;">Result Status</div>
                <span class="pill" style="background-color: {{ $statusMeta['pdf_bg'] }}; color: {{ $statusMeta['pdf_color'] }}; border-color: {{ $statusMeta['pdf_border'] }}; font-size: 11px; padding: 5px 12px;">
                    {{ $statusMeta['label'] }}
                </span>
            </td>
        </tr>
    </table>

    <!-- Patient & Provider Metadata -->
    <div class="section-title">Patient &amp; Record Information</div>
    <table class="meta-table">
        <tr>
            <td>
                <div class="meta-label">Patient Name</div>
                <div class="meta-value">{{ $record->patient->full_name }}</div>
                <div class="meta-sub">{{ $record->patient->email }}</div>
            </td>
            <td>
                <div class="meta-label">Blood Type / Allergies</div>
                <div class="meta-value">{{ $record->patient->blood_type ?? 'Not set' }}</div>
                <div class="meta-sub">Allergies: {{ $record->patient->allergies ?? 'None recorded' }}</div>
            </td>
        </tr>
        <tr>
            <td>
                <div class="meta-label">Issuing Specialist</div>
                @if ($record->specialist)
                    <div class="meta-value">{{ $record->specialist->name }}</div>
                    <div class="meta-sub">{{ $record->specialist->specialty }} &bull; {{ $record->specialist->hospital_name }}</div>
                @else
                    <div class="meta-value">Self-Reported / Clinic Admin</div>
                    <div class="meta-sub">No individual specialist attached</div>
                @endif
            </td>
            <td>
                <div class="meta-label">Emergency Contact</div>
                <div class="meta-value">{{ $record->patient->emergency_contact_phone ?? 'Not set' }}</div>
                <div class="meta-sub">Record Logged: {{ $record->created_at ? $record->created_at->format('d M Y, h:i A') : '—' }}</div>
            </td>
        </tr>
    </table>

    <!-- Findings / Notes -->
    <div class="section-title">Clinical Summary &amp; Findings</div>
    <div class="notes-box">
        @if ($record->summary_notes)
            {!! nl2br(e($record->summary_notes)) !!}
        @else
            <span style="color: #64748b; font-style: italic;">No additional notes were provided for this record.</span>
        @endif
    </div>

    <!-- Verification Note -->
    <div class="verify-box">
        <table>
            <tr>
                <td style="width: 68%; vertical-align: top;">
                    <strong>Verification Notice:</strong>
                    @if (\App\Models\HealthRecord::isPatientEditable($record->record_type))
                        This record is a <strong>self-logged entry</strong> recorded by the patient in the Uniqare Health Wallet. It has not been independently verified by a clinician.
                    @else
                        This slip is generated electronically from the Uniqare Health Records system (<strong>Clinic Verified</strong> entry). No physical signature is required for informational copies.
                    @endif
                </td>
                <td style="width: 32%; text-align: right; vertical-align: top;">
                    <strong>Issued On:</strong><br>
                    {{ $generatedAt }}<br>
                    Ref: {{ $record->referenceNumber() }}
                </td>
            </tr>
        </table>
    </div>
</body>
</html>