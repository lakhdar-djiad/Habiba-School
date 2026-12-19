<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reçu #REC-STU-{{ str_pad($payment->id, 5, '0', STR_PAD_LEFT) }}</title>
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
            font-size: 13px; /* Agrandissement global */
            font-weight: 600; /* Plus lisible pour imprimante thermique */
            color: #000;
            line-height: 1.25;
            box-sizing: border-box;
        }
        .ticket-container {
            width: 78mm; /* Agrandissement pour réduire les marges blanches latérales */
            margin: 0 auto;
            padding: 0 0 4mm 0; /* Plus de padding en haut pour coller le logo au max */
            box-sizing: border-box;
            overflow: visible;
            page-break-inside: avoid;
            break-inside: avoid;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .bold { font-weight: 900; }
        .header {
            text-align: center;
            margin-bottom: 6px;
        }
        .header img {
            max-width: 35mm; /* Logo plus petit */
            height: auto;
            margin: 0 auto 4px auto;
            filter: grayscale(100%) contrast(200%); /* Filtre Noir et Blanc contrasté */
        }
        .header h1 {
            font-size: 18px; /* Plus grand */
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
            font-size: 15px; /* Plus grand */
            font-weight: 900;
            border: 2px solid #000;
            border-radius: 4px;
            display: inline-block;
            margin-bottom: 6px;
            text-transform: uppercase;
        }
        .btn-print {
            background: #000; /* Assorti Noir et Blanc */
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
        .section-title { margin-bottom: 4px; font-size: 13px; text-transform: uppercase; font-weight: 900; }
        .footer-text { margin-top: 8px; font-size: 11px; line-height: 1.3; }
        .btn-touch-bar { display: flex; gap: 8px; margin-bottom: 12px; }
        .btn-touch-bar .btn-print { margin-bottom: 0; flex: 1; min-height: 48px; font-size: 16px; border-radius: 8px; touch-action: manipulation; }
        .btn-touch-bar .btn-back { min-height: 48px; padding: 0 14px; font-size: 15px; font-weight: bold; background: #fff; color: #000; border: 2px solid #000; border-radius: 8px; cursor: pointer; touch-action: manipulation; }
    </style>
</head>
<body>
    <div class="no-print" style="padding: 10px; width: 78mm; margin: 0 auto;">
        <div class="btn-touch-bar">
            <button type="button" onclick="history.length > 1 ? history.back() : window.location.href='{{ route('admin.payments') }}'" class="btn-back">&larr; {{ __('Retour') }}</button>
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
            <span class="badge-title">REÇU DE PAIEMENT ÉLÈVE</span>
        </div>

        <div class="row">
            <span>N° Reçu :</span>
            <span class="bold">REC-STU-{{ str_pad($payment->id, 5, '0', STR_PAD_LEFT) }}</span>
        </div>
        <div class="row">
            <span>Date :</span>
            <span class="bold">{{ $payment->paid_on ? $payment->paid_on->format('d/m/Y') : ($payment->created_at ? $payment->created_at->format('d/m/Y H:i') : now()->format('d/m/Y')) }}</span>
        </div>
        <div class="row">
            <span>{{ __('Élève :') }}</span>
            <span class="bold val-large">{{ $payment->student?->name }}</span>
        </div>
        <div class="row">
            <span>Groupe :</span>
            <span class="bold">{{ $payment->courseClass?->display_name ?? __('Général') }}</span>
        </div>
        @if($payment->courseClass?->teacher)
        <div class="row">
            <span>Professeur :</span>
            <span class="bold">{{ $payment->courseClass->teacher->name }}</span>
        </div>
        @endif

        <div class="divider"></div>

        <div class="row" style="margin: 6px 0;">
            <span class="bold val-large">MONTANT REÇU :</span>
            <span class="bold val-xl">{{ number_format($payment->amount) }} DA</span>
        </div>
        <div class="row">
            <span>Séances Achetées :</span>
            <span class="bold val-large">+{{ $payment->sessions_purchased }} séance(s)</span>
        </div>
        <div class="row">
            <span>Mode :</span>
            <span class="bold">{{ ['cash' => __('Espèces'), 'bank_transfer' => __('Baridi Mob'), 'card' => __('Carte')][$payment->method] ?? ucfirst((string) $payment->method) }}</span>
        </div>
        @if($payment->reference)
            <div class="row">
                <span>Référence :</span>
                <span class="bold">{{ $payment->reference }}</span>
            </div>
        @endif

        <div class="divider"></div>

        <div class="section-title">SITUATION COMPTE ÉLÈVE :</div>
        <div class="row">
            <span>Séances Assistées :</span>
            <span class="bold">{{ $financials['attended_sessions'] }}</span>
        </div>
        <div class="row">
            <span>Séances Payées :</span>
            <span class="bold">{{ $financials['paid_sessions'] }}</span>
        </div>
        <div class="row">
            <span>Séances Impayées :</span>
            <span class="bold val-large">{{ $financials['unpaid_sessions'] }}</span>
        </div>
        <div class="row" style="margin-top: 6px;">
            <span class="bold val-large">SOLDE RESTANT DÛ :</span>
            <span class="bold val-xl">{{ number_format($financials['remaining_due_amount']) }} DA</span>
        </div>

        <div class="divider"></div>

        <div class="text-center footer-text">
            <strong>Merci pour votre confiance !</strong><br>
            Habiba School • Imprimé le {{ date('d/m/Y H:i') }}
        </div>
    </div>

    @if(request()->query('auto_print') && request()->query('autoprint') !== '0')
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
