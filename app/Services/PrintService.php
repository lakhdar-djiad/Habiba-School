<?php

namespace App\Services;

use Exception;
use Mike42\Escpos\PrintConnectors\WindowsPrintConnector;
use Mike42\Escpos\Printer;
use App\Models\TuitionPayment;
use App\Models\EmployeePayment;
use Carbon\Carbon;

class PrintService
{
    /**
     * @return Printer|null
     * @throws Exception
     */
    protected function getPrinter()
    {
        $printerName = env('THERMAL_PRINTER_NAME', 'XP-80C');
        
        if (empty($printerName)) {
            throw new Exception("Le nom de l'imprimante thermique n'est pas configuré.");
        }

        $connector = new WindowsPrintConnector($printerName);
        return new Printer($connector);
    }

    /**
     * Imprimer le reçu élève
     */
    public function printStudentReceipt(TuitionPayment $payment, array $financials)
    {
        $printer = $this->getPrinter();

        try {
            // Initialisation
            $printer->initialize();
            
            // En-tête avec Logo
            $printer->setJustification(Printer::JUSTIFY_CENTER);
            
            try {
                $logoPath = public_path('images/logo.jpg');
                if (file_exists($logoPath)) {
                    $logo = \Mike42\Escpos\EscposImage::load($logoPath, false);
                    $printer->bitImage($logo);
                }
            } catch (\Exception $e) {
                // Si l'image échoue, on continue l'impression sans logo
            }

            $printer->setEmphasis(true);
            $printer->setTextSize(2, 2);
            $printer->text("Habiba School\n");
            $printer->setTextSize(1, 1);
            $printer->setEmphasis(false);
            $printer->text("École de Langues & Cours de Soutien\n");
            $printer->text("Tél: 0555 12 34 56 / 0770 12 34 56\n");
            $printer->text("--------------------------------\n");

            // Titre du reçu
            $printer->setEmphasis(true);
            $printer->text("REÇU DE PAIEMENT ÉLÈVE\n");
            $printer->setEmphasis(false);
            $printer->text("--------------------------------\n");
            
            $printer->setJustification(Printer::JUSTIFY_LEFT);
            
            // Détails du reçu
            $date = $payment->created_at ? $payment->created_at->format('d/m/Y H:i') : Carbon::parse($payment->paid_on)->format('d/m/Y H:i');
            $this->printRow($printer, "N° Reçu :", "REC-STU-" . str_pad($payment->id, 5, '0', STR_PAD_LEFT));
            $this->printRow($printer, "Date :", $date);
            
            $printer->setEmphasis(true);
            $this->printRow($printer, "Élève :", substr($payment->student?->name, 0, 24));
            $printer->setEmphasis(false);

            $groups = $payment->student?->enrolledClasses->map(fn($c) => $c->course?->name)->filter()->implode(', ') ?: 'Général';
            $this->printRow($printer, "Groupe :", substr($groups, 0, 24));
            
            $printer->text("--------------------------------\n");

            // Paiement
            $printer->setEmphasis(true);
            $printer->setTextSize(1, 2);
            $this->printRow($printer, "MONTANT :", number_format($payment->amount) . " DA");
            $printer->setTextSize(1, 1);
            $printer->setEmphasis(false);
            
            $this->printRow($printer, "Séances Achetées :", "+" . $payment->sessions_purchased);
            $this->printRow($printer, "Mode :", ucfirst($payment->method));
            if ($payment->reference) {
                $this->printRow($printer, "Réf :", $payment->reference);
            }

            $printer->text("--------------------------------\n");

            // Bilan
            $printer->setEmphasis(true);
            $printer->text("SITUATION COMPTE ÉLÈVE :\n");
            $printer->setEmphasis(false);
            
            $this->printRow($printer, "Séances Assistées:", (string)$financials['attended_sessions']);
            $this->printRow($printer, "Séances Payées:", (string)$financials['paid_sessions']);
            $this->printRow($printer, "Séances Impayées:", (string)$financials['unpaid_sessions']);
            
            $printer->setEmphasis(true);
            $this->printRow($printer, "RESTE A PAYER:", number_format($financials['remaining_due_amount']) . " DA");
            $printer->setEmphasis(false);

            $printer->text("--------------------------------\n");
            
            $printer->setJustification(Printer::JUSTIFY_CENTER);
            $printer->text("Merci pour votre confiance !\n");
            $printer->text("Habiba School • Imprimé le " . date('d/m/Y H:i') . "\n");
            
            // Coupe du papier
            $printer->feed(3);
            $printer->cut();
        } finally {
            $printer->close();
        }
    }

    /**
     * Imprimer le reçu enseignant
     */
    public function printEmployeeReceipt(EmployeePayment $employeePayment, array $financials)
    {
        $printer = $this->getPrinter();

        try {
            // Initialisation
            $printer->initialize();
            
            // En-tête avec Logo
            $printer->setJustification(Printer::JUSTIFY_CENTER);
            
            try {
                $logoPath = public_path('images/logo.jpg');
                if (file_exists($logoPath)) {
                    $logo = \Mike42\Escpos\EscposImage::load($logoPath, false);
                    $printer->bitImage($logo);
                }
            } catch (\Exception $e) {
                // Ignore failure
            }

            $printer->setEmphasis(true);
            $printer->setTextSize(2, 2);
            $printer->text("Habiba School\n");
            $printer->setTextSize(1, 1);
            $printer->setEmphasis(false);
            $printer->text("Règlement d'Honoraires Enseignant\n");
            $printer->text("Tél: 0555 12 34 56 / 0770 12 34 56\n");
            $printer->text("--------------------------------\n");

            // Titre du reçu
            $printer->setEmphasis(true);
            $printer->text("RÈGLEMENT ENSEIGNANT\n");
            $printer->setEmphasis(false);
            $printer->text("--------------------------------\n");
            
            $printer->setJustification(Printer::JUSTIFY_LEFT);
            
            // Détails du reçu
            $date = $employeePayment->created_at ? $employeePayment->created_at->format('d/m/Y H:i') : date('d/m/Y H:i');
            $this->printRow($printer, "N° Reçu :", "REC-EMP-" . str_pad($employeePayment->id, 5, '0', STR_PAD_LEFT));
            $this->printRow($printer, "Date :", $date);
            
            $printer->setEmphasis(true);
            $this->printRow($printer, "Enseignant :", substr($employeePayment->teacher?->name, 0, 20));
            $printer->setEmphasis(false);
            
            $printer->text("--------------------------------\n");

            // Paiement
            $printer->setEmphasis(true);
            $printer->setTextSize(1, 2);
            $this->printRow($printer, "MONTANT VERSÉ :", number_format($employeePayment->amount_paid) . " DA");
            $printer->setTextSize(1, 1);
            $printer->setEmphasis(false);
            
            $this->printRow($printer, "Séances Couvertes:", (string)$employeePayment->total_sessions);
            $this->printRow($printer, "Revenu Généré:", number_format($employeePayment->total_revenue) . " DA");
            $this->printRow($printer, "Commission:", $employeePayment->commission_percentage . " %");
            
            if ($employeePayment->notes) {
                $this->printRow($printer, "Note:", substr($employeePayment->notes, 0, 24));
            }

            $printer->text("--------------------------------\n");

            // Bilan
            $printer->setEmphasis(true);
            $printer->text("BILAN HONORAIRES ENSEIGNANT :\n");
            $printer->setEmphasis(false);
            
            $this->printRow($printer, "Part Calculée:", number_format($employeePayment->expected_salary) . " DA");
            $this->printRow($printer, "Total Versé:", number_format($financials['amount_paid'] ?? $employeePayment->amount_paid) . " DA");
            
            $printer->setEmphasis(true);
            $this->printRow($printer, "RESTE A PAYER:", number_format($financials['remaining'] ?? 0) . " DA");
            $printer->setEmphasis(false);

            $printer->text("--------------------------------\n");
            
            $printer->setJustification(Printer::JUSTIFY_CENTER);
            $printer->text("Émargement Enseignant & Directrice\n");
            $printer->text("Habiba School • Imprimé le " . date('d/m/Y H:i') . "\n");
            
            // Coupe du papier
            $printer->feed(3);
            $printer->cut();
        } finally {
            $printer->close();
        }
    }

    /**
     * Aligne le texte à gauche et à droite sur la même ligne
     */
    private function printRow(Printer $printer, $left, $right, $width = 48)
    {
        // $width = 48 chars is typical for 80mm printers
        $leftLen = mb_strlen($left);
        $rightLen = mb_strlen($right);
        
        $spaces = $width - $leftLen - $rightLen;
        
        if ($spaces < 1) {
            $spaces = 1;
        }
        
        $printer->text($left . str_repeat(' ', $spaces) . $right . "\n");
    }
}
