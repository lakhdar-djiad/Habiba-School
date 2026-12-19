<?php

namespace App\Http\Middleware;

use App\Support\MonthlyAutoBackupService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Déclenche silencieusement la sauvegarde Excel du mois précédent après l'envoi de la réponse HTTP
 * (phase terminate) uniquement au premier accès authentifié d'un nouveau mois.
 * Impact sur les requêtes quotidiennes : quasi nul (~0,05 ms, aucune requête SQL).
 */
class TriggerMonthlyAutoBackup
{
    public function __construct(
        private MonthlyAutoBackupService $autoBackupService,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        if (app()->runningUnitTests()) {
            return;
        }

        if (! $request->isMethod('GET') || $request->expectsJson() || $request->ajax()) {
            return;
        }

        if (! Auth::check()) {
            return;
        }

        if (! $this->autoBackupService->needsCheckForMonth()) {
            return;
        }

        $this->autoBackupService->runIfDue();
    }
}
