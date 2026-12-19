<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="ltr">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0, interactive-widget=resizes-content" />
    <script>
        // Applique l'état replié de la sidebar avant le rendu (évite le clignotement)
        try {
            if (localStorage.getItem('habiba-sidebar-collapsed') === '1') {
                document.documentElement.classList.add('sidebar-collapsed');
            }
        } catch (e) {}
    </script>
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? 'Admin Dashboard' }} - {{ config('app.name', 'Habiba School') }}</title>

    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        :root {
            --lumina-primary: #2D8C5E;
            --lumina-primary-dark: #034C3C;
            --lumina-bg-main: #F3F8F5;
            --lumina-sidebar-bg: #BDD9CE;
            --lumina-card-bg: #FFFFFF;
            --lumina-border: #E2E8F0;
            --lumina-text-primary: #181D19;
            --lumina-text-secondary: #3F4941;
            --lumina-text-muted: #64748B;
            --lumina-accent-red: #BA1A1A;
            --lumina-danger: #BA1A1A;
        }

        .btn-press:active {
            transform: scale(0.98);
        }
    </style>
</head>
<body class="min-h-screen font-inter" style="background-color: var(--lumina-bg-main);">
    <div class="flex min-h-screen">
        @if(!($hideSidebar ?? false))
            <x-admin.sidebar :current-route="$currentRoute ?? 'admin.dashboard'" />
        @endif

        <div class="admin-main-col flex min-h-screen flex-1 flex-col {{ !($hideSidebar ?? false) ? 'lg:ml-64' : '' }}">
            @if(!($hideHeader ?? false))
                <x-admin.header :user="$user ?? auth()->user()" />
            @endif

            <main class="admin-main flex-1 p-4 md:p-8" style="background-color: var(--lumina-bg-main);">
                {{ $slot }}
            </main>
        </div>
    </div>

    @if(!($hideSidebar ?? false))
    <div id="admin-sidebar-overlay" class="fixed inset-0 z-40 hidden bg-black/40 lg:hidden" onclick="toggleAdminSidebar()"></div>
    @endif

    <x-live-notifications />

    @if(session('excel_backup') || session('excel_backup_error'))
        @php($excelBackup = session('excel_backup'))
        <div id="excel-backup-panel" class="fixed bottom-5 right-5 z-[60] w-[min(26rem,calc(100vw-2.5rem))] rounded-2xl border bg-white p-5 shadow-2xl" style="border-color: {{ $excelBackup ? '#A7F3D0' : '#FECACA' }};" role="status">
            <div class="flex items-start justify-between gap-3">
                <h2 class="text-base font-extrabold" style="color: {{ $excelBackup ? '#065F46' : '#991B1B' }};">
                    {{ $excelBackup ? '✓ '.__('Sauvegarde Excel créée') : '⚠ '.__('Sauvegarde Excel impossible') }}
                </h2>
                <button type="button" onclick="document.getElementById('excel-backup-panel').remove()" class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-zinc-500 hover:bg-zinc-100" aria-label="{{ __('Fermer') }}">✕</button>
            </div>

            @if($excelBackup)
                <p class="mt-1 text-sm text-zinc-600">{{ __('Dossier') }} : <span class="font-mono text-xs break-all">{{ $excelBackup['directory'] }}</span></p>
                <ul class="mt-3 flex flex-col gap-1.5">
                    @foreach($excelBackup['files'] as $excelFile)
                        <li>
                            <a href="{{ route('admin.backups.excel.download', ['month' => $excelBackup['month'], 'file' => $excelFile]) }}" class="flex min-h-[44px] items-center gap-2 rounded-xl border border-emerald-100 bg-emerald-50/60 px-3 text-sm font-semibold text-emerald-900 hover:bg-emerald-100">
                                <span aria-hidden="true">⬇</span>
                                <span class="break-all">{{ $excelFile }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="mt-2 text-sm text-red-700">{{ session('excel_backup_error') }}</p>
            @endif
        </div>
    @endif

    <script>
        function toggleAdminSidebar() {
            const sidebar = document.getElementById('admin-sidebar');
            const overlay = document.getElementById('admin-sidebar-overlay');

            if (!sidebar || !overlay) {
                return;
            }

            sidebar.classList.toggle('-translate-x-full');
            overlay.classList.toggle('hidden');
        }

        // Replier / déplier la sidebar sur grand écran (choix mémorisé)
        function toggleAdminSidebarCollapse() {
            const collapsed = document.documentElement.classList.toggle('sidebar-collapsed');

            try {
                localStorage.setItem('habiba-sidebar-collapsed', collapsed ? '1' : '0');
            } catch (e) {}
        }

        // Protection globale anti-fermeture accidentelle des modales :
        // un clic sur le fond sombre ne ferme une modale QUE si l'appui initial (pointerdown)
        // a bien eu lieu directement sur ce fond sombre (et jamais sur un champ interne).
        let modalBackdropDownTarget = null;
        document.addEventListener('pointerdown', function (event) {
            modalBackdropDownTarget = event.target;
        }, true);

        document.addEventListener('click', function (event) {
            const target = event.target;
            if (
                target &&
                target.classList &&
                target.classList.contains('fixed') &&
                target.classList.contains('inset-0') &&
                modalBackdropDownTarget !== target
            ) {
                event.stopImmediatePropagation();
                event.preventDefault();
            }
            modalBackdropDownTarget = null;
        }, true);

        // Écran tactile : ne faire défiler le champ actif QUE s'il est masqué par le clavier virtuel
        if (window.matchMedia('(any-pointer: coarse)').matches) {
            document.addEventListener('focusin', function (event) {
                const field = event.target;

                if (!field.matches || !field.matches('input:not([type=checkbox]):not([type=radio]):not([type=hidden]), textarea, select')) {
                    return;
                }

                setTimeout(function () {
                    const rect = field.getBoundingClientRect();
                    const visibleHeight = window.visualViewport ? window.visualViewport.height : window.innerHeight;
                    if (rect.top < 64 || rect.bottom > visibleHeight - 16) {
                        field.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
                    }
                }, 350);
            });
        }

        // Toast global discret et non bloquant (succès / avertissement / erreur)
        let habibaToastTimer = null;
        window.showHabibaToast = function (message, type) {
            const kind = type || 'success';
            let container = document.getElementById('habiba-global-toast');
            if (!container) {
                container = document.createElement('div');
                container.id = 'habiba-global-toast';
                container.setAttribute('role', 'status');
                container.setAttribute('aria-live', 'polite');
                container.style.cssText = 'position:fixed;top:18px;right:18px;z-index:9999;max-width:min(28rem,calc(100vw - 2rem));transition:opacity .18s ease,transform .18s ease;';
                document.body.appendChild(container);
            }

            const styles = {
                success: 'background:#065F46;color:#FFFFFF;border:2px solid #34D399;',
                warning: 'background:#92400E;color:#FFFFFF;border:2px solid #FBBF24;',
                error:   'background:#991B1B;color:#FFFFFF;border:2px solid #F87171;',
            };

            container.innerHTML = '';
            const pill = document.createElement('div');
            pill.style.cssText = (styles[kind] || styles.success) + 'padding:12px 16px;border-radius:14px;font-weight:800;font-size:14px;line-height:1.35;box-shadow:0 16px 32px -8px rgba(0,0,0,0.28);display:flex;align-items:center;gap:10px;';
            pill.textContent = String(message || '');
            container.appendChild(pill);

            container.style.opacity = '1';
            container.style.transform = 'translateY(0)';
            container.style.pointerEvents = 'auto';

            if (habibaToastTimer) {
                clearTimeout(habibaToastTimer);
            }
            habibaToastTimer = setTimeout(function () {
                container.style.opacity = '0';
                container.style.transform = 'translateY(-8px)';
                container.style.pointerEvents = 'none';
            }, kind === 'warning' || kind === 'error' ? 4200 : 2800);
        };

        // Impression directe des reçus thermiques 80mm (Xprinter XP-80C) via iframe caché :
        // - Aucun nouvel onglet ni fenêtre Chrome orpheline
        // - Fonctionne en silencieux avec --kiosk-printing, ou aperçu intégré sans --kiosk-printing
        // - Zéro double impression (autoprint=0 forcé) et gestion d'erreur non bloquante
        let habibaPrintLock = false;
        let habibaPrintResetTimer = null;
        window.printThermalReceipt = function (rawUrl) {
            if (!rawUrl || typeof rawUrl !== 'string') {
                window.showHabibaToast(@json(__('Aucun reçu disponible à imprimer.')), 'warning');
                return false;
            }

            if (habibaPrintLock) {
                return false;
            }

            let targetUrl = rawUrl;
            try {
                const parsed = new URL(rawUrl, window.location.origin);
                parsed.searchParams.delete('auto_print');
                parsed.searchParams.set('autoprint', '0');
                parsed.searchParams.set('_pt', String(Date.now()));
                targetUrl = parsed.toString();
            } catch (err) {
                const sep = rawUrl.indexOf('?') === -1 ? '?' : '&';
                targetUrl = rawUrl + sep + 'autoprint=0&_pt=' + Date.now();
            }

            let iframe = document.getElementById('habiba-thermal-print-frame');
            if (!iframe) {
                iframe = document.createElement('iframe');
                iframe.id = 'habiba-thermal-print-frame';
                iframe.setAttribute('aria-hidden', 'true');
                iframe.setAttribute('tabindex', '-1');
                iframe.style.cssText = 'position:fixed;left:-9999px;top:-9999px;width:0;height:0;border:0;opacity:0;visibility:hidden;pointer-events:none;';
                document.body.appendChild(iframe);
            }

            habibaPrintLock = true;
            const releaseLock = function () {
                habibaPrintLock = false;
                if (habibaPrintResetTimer) {
                    clearTimeout(habibaPrintResetTimer);
                    habibaPrintResetTimer = null;
                }
            };

            // Sécurité anti-blocage si l'imprimante est débranchée ou l'événement afterprint ne se déclenche pas
            habibaPrintResetTimer = setTimeout(releaseLock, 4500);

            iframe.onload = function () {
                try {
                    const frameWin = iframe.contentWindow;
                    if (!frameWin) {
                        releaseLock();
                        window.showHabibaToast(@json(__('Impossible de charger le reçu pour l\'impression.')), 'error');
                        return;
                    }

                    const doPrint = function () {
                        try {
                            frameWin.onafterprint = function () {
                                releaseLock();
                            };
                            frameWin.focus();
                            frameWin.print();
                        } catch (printErr) {
                            console.error(printErr);
                            window.showHabibaToast(@json(__('Erreur d\'impression : vérifiez que l\'imprimante est connectée.')), 'error');
                        } finally {
                            setTimeout(releaseLock, 900);
                        }
                    };

                    // Laisse le temps au logo (logo.jpg) de se charger avant impression (max 250ms)
                    setTimeout(doPrint, 140);
                } catch (err) {
                    console.error(err);
                    releaseLock();
                    window.showHabibaToast(@json(__('Erreur d\'impression : vérifiez que l\'imprimante est connectée.')), 'error');
                }
            };

            iframe.onerror = function () {
                releaseLock();
                window.showHabibaToast(@json(__('Impossible de charger le reçu pour l\'impression.')), 'error');
            };

            iframe.src = targetUrl;
            return true;
        };

        document.addEventListener('keydown', function (event) {
            if (event.key !== 'Escape') {
                return;
            }

            const sidebar = document.getElementById('admin-sidebar');
            const overlay = document.getElementById('admin-sidebar-overlay');

            if (!sidebar || !overlay) {
                return;
            }

            if (!sidebar.classList.contains('-translate-x-full')) {
                sidebar.classList.add('-translate-x-full');
                overlay.classList.add('hidden');
            }
        });
    </script>
</body>
</html>
