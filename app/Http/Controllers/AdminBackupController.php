<?php

namespace App\Http\Controllers;

use App\Support\ExcelBackupExporter;
use Illuminate\Http\RedirectResponse;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class AdminBackupController extends Controller
{
    public function exportExcel(ExcelBackupExporter $exporter): RedirectResponse
    {
        try {
            $result = $exporter->export();
        } catch (Throwable $e) {
            report($e);

            return redirect()->back()->with('excel_backup_error', __('Échec de l\'export Excel : :message', ['message' => $e->getMessage()]));
        }

        return redirect()->back()->with('excel_backup', [
            'month' => $result['month'],
            'directory' => $result['directory'],
            'files' => array_column($result['files'], 'name'),
        ]);
    }

    public function download(string $month, string $file): BinaryFileResponse
    {
        // Les contraintes de route garantissent déjà le format ; on vérifie en plus le chemin réel.
        $base = realpath(ExcelBackupExporter::baseDirectory());
        $path = realpath(ExcelBackupExporter::baseDirectory().DIRECTORY_SEPARATOR.$month.DIRECTORY_SEPARATOR.$file);

        abort_if($base === false || $path === false || ! str_starts_with($path, $base.DIRECTORY_SEPARATOR), 404);

        return response()->download($path, $file, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
