<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reçu Excursion #{{ $participant->id }}</title>
    <style>
        @page {
            size: 80mm auto;
            margin: 0;
        }
        html, body {
            margin: 0;
            padding: 0;
            background: #fff;
        }
        @media print {
            html, body {
                width: 80mm;
            }
            .no-print { display: none !important; }
        }
        body {
            font-family: system-ui, -apple-system, sans-serif;
            font-size: 13px;
            font-weight: 600;
            color: #000;
            line-height: 1.25;
            box-sizing: border-box;
        }
        .ticket-container {
            width: 78mm;
            margin: 0 auto;
            padding: 0 0 4mm 0;
            box-sizing: border-box;
            overflow: visible;
            page-break-inside: avoid;
            break-inside: avoid;
        }
        .text-center { text-align: center; }
        .bold { font-weight: 900; }
        .header {
            text-align: center;
            margin-bottom: 6px;
        }
        .header img {
            max-width: 35mm;
            height: auto;
            margin: 0 auto 4px auto;
            filter: grayscale(100%) contrast(200%);
        }
        .header h1 {
            font-size: 18px;
            font-weight: 900;
            margin: 0;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .header p {
            font-size: 12px;
            margin: 2px 0 0 0;
        }
        .divider {
            border-top: 1.5px dashed #000;
            margin: 6px 0;
            width: 100%;
        }
        .row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin: 4px 0;
        }
        .badge-title {
            color: #000;
            background: transparent;
            padding: 4px 8px;
            font-size: 15px;
            font-weight: 900;
            border: 2px solid #000;
            border-radius: 4px;
            display: inline-block;
            margin-bottom: 6px;
            text-transform: uppercase;
        }
        .btn-print {
            background: #000;
            color: #fff;
            border: none;
            padding: 10px 16px;
            font-size: 14px;
            font-weight: bold;
            cursor: pointer;
            border-radius: 4px;
            margin-bottom: 12px;
            width: 100%;
        }
        .val-large { font-size: 15px; }
        .val-xl { font-size: 18px; font-weight: 900; }
        .footer-text { margin-top: 8px; font-size: 11px; line-height: 1.3; }
        .btn-touch-bar { display: flex; gap: 8px; margin-bottom: 12px; }
        .btn-touch-bar .btn-print { margin-bottom: 0; flex: 1; min-height: 48px; font-size: 16px; border-radius: 8px; touch-action: manipulation; }
        .btn-touch-bar .btn-back { min-height: 48px; padding: 0 14px; font-size: 15px; font-weight: bold; background: #fff; color: #000; border: 2px solid #000; border-radius: 8px; cursor: pointer; touch-action: manipulation; }
    </style>
</head>
<body>
    <div class="no-print" style="padding: 10px; width: 78mm; margin: 0 auto;">
        <div class="btn-touch-bar">
            <button type="button" onclick="history.length > 1 ? history.back() : window.location.href='{{ route('admin.excursions.index') }}'" class="btn-back">&larr; {{ __('Retour') }}</button>
            <button onclick="window.print()" class="btn-print">🖨️ Imprimer Reçu</button>
        </div>
    </div>

    <div class="ticket-container">
        <div class="header">
            <img src="/images/logo.jpg" alt="Habiba School Logo" onerror="this.style.display='none'">
            <h1>Habiba School</h1>
            <p>École de Langues & Cours de Soutien</p>
            <p>Tél: 0555 12 34 56 / 0770 12 34 56</p>
        </div>

        <div class="divider"></div>

        <div class="text-center">
            <span class="badge-title">BILLET D'EXCURSION</span>
        </div>

        <div class="row">
            <span>N° Billet :</span>
            <span class="bold">EXC-{{ str_pad($participant->id, 5, '0', STR_PAD_LEFT) }}</span>
        </div>
        <div class="row">
            <span>Date Paiement :</span>
            <span class="bold">{{ $participant->paid_at ? $participant->paid_at->format('d/m/Y H:i') : now()->format('d/m/Y H:i') }}</span>
        </div>
        
        <div class="divider"></div>
        
        <div class="row">
            <span>Participant :</span>
            <span class="bold val-large">{{ $participant->last_name }} {{ $participant->first_name }}</span>
        </div>
        <div class="row">
            <span>Excursion :</span>
            <span class="bold">{{ $participant->excursion->name }}</span>
        </div>
        <div class="row">
            <span>Destination :</span>
            <span class="bold">{{ $participant->excursion->destination }}</span>
        </div>
        <div class="row">
            <span>Date Excursion :</span>
            <span class="bold">{{ $participant->excursion->date->format('d/m/Y') }}</span>
        </div>

        <div class="divider"></div>

        <div class="row" style="margin: 6px 0;">
            <span class="bold val-large">PRIX PAYÉ :</span>
            <span class="bold val-xl">{{ number_format($participant->effective_paid_amount) }} DA</span>
        </div>
        
        <div class="divider"></div>

        <div class="text-center footer-text">
            <strong>Bon voyage !</strong><br>
            Habiba School – Imprimé le {{ date('d/m/Y H:i') }}
        </div>
    </div>

    @if(request()->query('autoprint') !== '0')
        <script>
            window.onload = function() {
                if (window.self === window.top) {
                    window.print();
                }
            };
        </script>
    @endif
</body>
</html>
