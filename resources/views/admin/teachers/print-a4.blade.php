<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Récapitulatif Enseignant - {{ $teacher->name }} - Habiba School</title>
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
        .teacher-box {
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
        <button onclick="window.print()" class="btn-print">🖨️ Imprimer Récapitulatif Enseignant A4</button>
    </div>

    <div class="header">
        <div>
            <h1 class="school-title">Habiba School</h1>
            <p class="school-subtitle">Langues • Cours de soutien • Formations | Tél: 0555 12 34 56</p>
        </div>
        <div>
            <div class="doc-title">Récapitulatif Financier Enseignant</div>
            <div style="font-size: 9pt; color: #6b7280; text-align: right;">Date: {{ date('d/m/Y') }}</div>
        </div>
    </div>

    <div class="teacher-box">
        <strong>Fiche Enseignant :</strong> {{ $teacher->name }} &nbsp;|&nbsp;
        <strong>Email :</strong> {{ $teacher->email }} &nbsp;|&nbsp;
        <strong>Téléphone :</strong> {{ $teacher->phone ?? '-' }} &nbsp;|&nbsp;
        <strong>Taux de Commission :</strong> {{ $teacher->commission_percentage }} %
    </div>

    <div class="kpi-grid">
        <div class="kpi-card">
            <div class="kpi-title">{{ __('Séances Élèves') }}</div>
            <div class="kpi-value">{{ $financials['total_sessions'] }}</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-title">CA Généré</div>
            <div class="kpi-value">{{ number_format($financials['total_revenue']) }} DA</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-title">Part Enseignant</div>
            <div class="kpi-value" style="color: #006A41;">{{ number_format($financials['expected_salary']) }} DA</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-title">Total Versé</div>
            <div class="kpi-value" style="color: #059669;">{{ number_format($financials['amount_paid']) }} DA</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-title">{{ __('Solde Restant Dû') }}</div>
            <div class="kpi-value" style="color: #d97706;">{{ number_format($financials['remaining']) }} DA</div>
        </div>
    </div>

    <div class="section-title">Historique des Séances Dispensées</div>
    <table>
        <thead>
            <tr>
                <th>{{ __('Date') }}</th>
                <th>{{ __('Cours / Groupe') }}</th>
                <th style="text-align: center;">Élèves Présents</th>
                <th style="text-align: right;">Chiffre d'Affaires Généré</th>
            </tr>
        </thead>
        <tbody>
            @forelse($sessionHistory as $sess)
                <tr>
                    <td>{{ \Carbon\Carbon::parse($sess->date)->format('d/m/Y') }}</td>
                    <td>{{ $sess->course_name }} (Groupe #{{ $sess->class_id }})</td>
                    <td style="text-align: center; font-weight: bold;">{{ $sess->present_count }}</td>
                    <td style="text-align: right; font-weight: bold; color: #059669;">{{ number_format($sess->present_count * $sess->price_per_session) }} DA</td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" style="text-align: center; color: #6b7280;">Aucune séance effectuée.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="section-title">Historique des Règlements Perçus</div>
    <table>
        <thead>
            <tr>
                <th>{{ __('Date & Heure') }}</th>
                <th>Montant Versé (DA)</th>
                <th>Taux Commission</th>
                <th>Notes / Période</th>
            </tr>
        </thead>
        <tbody>
            @forelse($employeePayments as $payout)
                <tr>
                    <td>{{ $payout->created_at ? $payout->created_at->format('d/m/Y H:i') : '-' }}</td>
                    <td style="font-weight: bold; color: #059669;">{{ number_format($payout->amount_paid) }} DA</td>
                    <td>{{ $payout->commission_percentage }} %</td>
                    <td>{{ $payout->notes ?? '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" style="text-align: center; color: #6b7280;">Aucun versement enregistré.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div style="margin-top: 30px; text-align: right; font-size: 9pt; color: #6b7280;">
        Document édité par Habiba School le {{ date('d/m/Y H:i') }}
    </div>
</body>
</html>
