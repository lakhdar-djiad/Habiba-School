<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __("Feuille d'émargement") }} - {{ $selectedClass->display_name }} - {{ \Carbon\Carbon::parse($date)->format('d/m/Y') }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 12mm;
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
            background: #f9fafb;
        }
        .container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            padding: 20px;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 2px solid #006A41;
            padding-bottom: 12px;
            margin-bottom: 15px;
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
        .sheet-title {
            font-size: 14pt;
            font-weight: bold;
            text-align: right;
            color: #1f2937;
        }
        .info-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
            background: #f3f4f6;
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 20px;
            font-size: 10pt;
        }
        .info-item {
            display: flex;
            flex-direction: column;
        }
        .info-label {
            font-size: 8pt;
            text-transform: uppercase;
            color: #6b7280;
            font-weight: bold;
        }
        .info-value {
            font-weight: bold;
            color: #111827;
            margin-top: 2px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
            font-size: 10pt;
        }
        th, td {
            border: 1px solid #d1d5db;
            padding: 8px 10px;
            text-align: left;
        }
        th {
            background-color: #e5e7eb;
            font-weight: bold;
            color: #374151;
            text-transform: uppercase;
            font-size: 8pt;
        }
        .status-badge {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 4px;
            font-weight: bold;
            font-size: 9pt;
        }
        .status-present {
            background-color: #d1fae5;
            color: #065f46;
        }
        .status-absent {
            background-color: #fee2e2;
            color: #991b1b;
        }
        .footer-signatures {
            display: flex;
            justify-content: space-between;
            margin-top: 30px;
            padding-top: 15px;
            font-size: 10pt;
        }
        .signature-box {
            width: 45%;
            border-top: 1px dashed #9ca3af;
            padding-top: 5px;
            text-align: center;
            color: #4b5563;
        }
        .btn-print {
            display: inline-block;
            background: #006A41;
            color: white;
            padding: 8px 16px;
            border-radius: 6px;
            text-decoration: none;
            font-weight: bold;
            font-size: 10pt;
            cursor: pointer;
            border: none;
            margin-bottom: 15px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="no-print" style="text-align: right;">
            <button onclick="window.print()" class="btn-print">🖨️ Imprimer la Feuille A4</button>
        </div>

        <div class="header">
            <div>
                <h1 class="school-title">Habiba School</h1>
                <p class="school-subtitle">Langues • Cours de soutien • Formations | Tél: 0555 12 34 56</p>
            </div>
            <div>
                <div class="sheet-title">Feuille d'Émargement</div>
                <div style="font-size: 9pt; color: #6b7280; text-align: right;">Format Officiel A4</div>
            </div>
        </div>

        <div class="info-grid">
            <div class="info-item">
                <span class="info-label">{{ __('Date de la séance') }}</span>
                <span class="info-value">
                    {{ \Carbon\Carbon::parse($date)->format('d/m/Y') }}
                    @if(($session['status'] ?? null) === 'extra')
                        ({{ __('Séance supplémentaire') }})
                    @elseif(($session['status'] ?? null) === 'moved_in')
                        ({{ __('Séance déplacée') }})
                    @elseif(($session['status'] ?? null) === 'cancelled')
                        ({{ __('Annulée') }})
                    @elseif(($session['status'] ?? null) === 'moved_out')
                        ({{ __('Déplacée') }})
                    @endif
                </span>
            </div>
            <div class="info-item">
                <span class="info-label">{{ __('Cours / Groupe') }}</span>
                <span class="info-value">{{ $selectedClass->display_name }}</span>
            </div>
            <div class="info-item">
                <span class="info-label">{{ __('Enseignant Responsable') }}</span>
                <span class="info-value">{{ $selectedClass->teacher_display_name }}</span>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th style="width: 40px; text-align: center;">N°</th>
                    <th>Nom et Prénom de l'Élève</th>
                    <th style="width: 130px;">{{ __('Téléphone') }}</th>
                    <th style="width: 100px; text-align: center;">{{ __('Statut') }}</th>
                    <th style="width: 150px; text-align: center;">Signature / Émargement</th>
                </tr>
            </thead>
            <tbody>
                @forelse($students as $index => $student)
                    <tr @if($student->is_stopped_in_class ?? false) style="background: #fafafa; color: #52525b;" @endif>
                        <td style="text-align: center; font-weight: bold;">{{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}</td>
                        <td style="font-weight: bold;">
                            {{ $student->name }}
                            @if($student->is_stopped_in_class ?? false)
                                <span style="display: inline-block; margin-left: 6px; padding: 1px 6px; border-radius: 4px; font-size: 8pt; background: #fef3c7; color: #92400e; border: 1px solid #fcd34d;">{{ __('Arrêté') }}</span>
                            @endif
                        </td>
                        <td>{{ $student->phone ?? '-' }}</td>
                        <td style="text-align: center;">
                            @if($student->attendance_status === 'present')
                                <span class="status-badge status-present">+ {{ __('Présent') }}</span>
                            @elseif($student->attendance_status === 'absent')
                                <span class="status-badge status-absent">− {{ __('Absent') }}</span>
                            @else
                                <span class="status-badge" style="background: #ffffff; color: #9ca3af; border: 1px solid #e5e7eb;">&nbsp;</span>
                            @endif
                        </td>
                        <td></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" style="text-align: center; color: #6b7280; padding: 20px;">{{ __('Aucun élève inscrit dans ce groupe.') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <div class="footer-signatures">
            <div class="signature-box">
                Signature de l'Enseignant
            </div>
            <div class="signature-box">
                Cachet & Signature Directrice
            </div>
        </div>
    </div>
</body>
</html>
