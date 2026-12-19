<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Relevé de Compte - {{ $student->name }} - Habiba School</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 15mm;
        }
        @media print {
            .no-print { display: none !important; }
            body { background: white !important; font-size: 11pt; }
        }
        body {
            font-family: Arial, sans-serif;
            color: #111827;
            margin: 0;
            padding: 15px;
            background: #fff;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 2px solid #006A41;
            padding-bottom: 12px;
            margin-bottom: 20px;
        }
        .school-title {
            font-size: 20pt;
            font-weight: bold;
            color: #006A41;
            margin: 0;
        }
        .school-subtitle {
            font-size: 9pt;
            color: #4b5563;
            margin-top: 2px;
        }
        .doc-title {
            font-size: 14pt;
            font-weight: bold;
            text-align: right;
            color: #1f2937;
        }
        .student-box {
            background: #f3f4f6;
            padding: 12px 15px;
            border-radius: 6px;
            margin-bottom: 20px;
            font-size: 10pt;
        }
        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 10px;
            margin-bottom: 20px;
        }
        .kpi-card {
            border: 1px solid #d1d5db;
            padding: 10px;
            border-radius: 6px;
            text-align: center;
        }
        .kpi-title {
            font-size: 7.5pt;
            font-weight: bold;
            color: #6b7280;
            text-transform: uppercase;
        }
        .kpi-value {
            font-size: 12pt;
            font-weight: bold;
            margin-top: 4px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
            font-size: 9.5pt;
        }
        th, td {
            border: 1px solid #d1d5db;
            padding: 7px 9px;
            text-align: left;
        }
        th {
            background-color: #f3f4f6;
            font-weight: bold;
            color: #374151;
            text-transform: uppercase;
            font-size: 8pt;
        }
        .section-title {
            font-size: 11pt;
            font-weight: bold;
            color: #1f2937;
            margin-bottom: 8px;
            border-bottom: 1px solid #e5e7eb;
            padding-bottom: 4px;
        }
        .btn-print {
            background: #006A41;
            color: white;
            padding: 8px 16px;
            border-radius: 6px;
            border: none;
            font-weight: bold;
            cursor: pointer;
            margin-bottom: 15px;
        }
    </style>
</head>
<body>
    <div class="no-print" style="text-align: right;">
        <button onclick="window.print()" class="btn-print">🖨️ Imprimer Relevé A4</button>
    </div>

    <div class="header">
        <div>
            <h1 class="school-title">Habiba School</h1>
            <p class="school-subtitle">Langues • Cours de soutien • Formations | Tél: 0555 12 34 56</p>
        </div>
        <div>
            <div class="doc-title">Relevé de Compte Élève</div>
            <div style="font-size: 9pt; color: #6b7280; text-align: right;">Date: {{ date('d/m/Y') }}</div>
        </div>
    </div>

    <div class="student-box">
        <strong>Fiche Élève :</strong> {{ $student->name }} &nbsp;|&nbsp;
        <strong>Email :</strong> {{ $student->email }} &nbsp;|&nbsp;
        <strong>Téléphone :</strong> {{ $student->phone ?? '-' }} &nbsp;|&nbsp;
        <strong>Inscrit le :</strong> {{ $student->created_at ? $student->created_at->format('d/m/Y') : '-' }}
    </div>

    <div class="kpi-grid">
        <div class="kpi-card">
            <div class="kpi-title">{{ __('Séances Assistées') }}</div>
            <div class="kpi-value">{{ $financials['attended_sessions'] }}</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-title">{{ __('Séances Payées') }}</div>
            <div class="kpi-value" style="color: #059669;">{{ $financials['paid_sessions'] }}</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-title">{{ __('Séances Impayées') }}</div>
            <div class="kpi-value" style="color: #dc2626;">{{ $financials['unpaid_sessions'] }}</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-title">Montant Dû</div>
            <div class="kpi-value">{{ number_format($financials['total_due_amount']) }} DA</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-title">{{ __('Solde Restant Dû') }}</div>
            <div class="kpi-value" style="color: #d97706;">{{ number_format($financials['remaining_due_amount']) }} DA</div>
        </div>
    </div>

    <div class="section-title">Historique des Règlements Effectués</div>
    <table>
        <thead>
            <tr>
                <th>{{ __('Date & Heure') }}</th>
                <th>Montant Réglé (DA)</th>
                <th>Séances Achetées</th>
                <th>Mode de Paiement</th>
                <th>Référence / Notes</th>
            </tr>
        </thead>
        <tbody>
            @forelse($tuitionPayments as $pay)
                <tr>
                    <td>{{ $pay->created_at ? $pay->created_at->format('d/m/Y H:i') : \Carbon\Carbon::parse($pay->paid_on)->format('d/m/Y') }}</td>
                    <td style="font-weight: bold; color: #059669;">{{ number_format($pay->amount) }} DA</td>
                    <td>+{{ $pay->sessions_purchased }}</td>
                    <td>{{ ucfirst($pay->method) }}</td>
                    <td>{{ $pay->reference ?: ($pay->notes ?: '-') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" style="text-align: center; color: #6b7280;">Aucun versement enregistré.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="section-title">Historique des Présences en Cours</div>
    <table>
        <thead>
            <tr>
                <th>{{ __('Date') }}</th>
                <th>Groupe / Cours</th>
                <th>{{ __('Statut') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse($attendanceRecords as $rec)
                <tr>
                    <td>{{ \Carbon\Carbon::parse($rec->date)->format('d/m/Y') }}</td>
                    <td>{{ $rec->courseClass?->display_name ?? 'Groupe #'.$rec->class_id }}</td>
                    <td>
                        @if($rec->status === 'present')
                            <strong style="color: #059669;">{{ __('Présent') }}</strong>
                        @else
                            <strong style="color: #dc2626;">{{ __('Absent') }}</strong>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="3" style="text-align: center; color: #6b7280;">Aucune présence enregistrée.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div style="margin-top: 30px; text-align: right; font-size: 9pt; color: #6b7280;">
        Document édité par Habiba School le {{ date('d/m/Y H:i') }}
    </div>
</body>
</html>
