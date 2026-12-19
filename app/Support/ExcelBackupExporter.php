<?php

namespace App\Support;

use App\Models\AttendanceRecord;
use App\Models\Course;
use App\Models\CourseClass;
use App\Models\EmployeePayment;
use App\Models\Excursion;
use App\Models\Student;
use App\Models\TuitionPayment;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

/**
 * Sauvegarde « lisible en Excel » : fichiers CSV UTF-8 avec BOM, séparateur « ; »
 * (format attendu par Excel en français), rangés dans backups/excel/AAAA-MM/.
 */
class ExcelBackupExporter
{
    private const SEPARATOR = ';';

    private const BOM = "\xEF\xBB\xBF";

    private const DAYS = [
        'saturday' => 'Samedi',
        'sunday' => 'Dimanche',
        'monday' => 'Lundi',
        'tuesday' => 'Mardi',
        'wednesday' => 'Mercredi',
        'thursday' => 'Jeudi',
        'friday' => 'Vendredi',
    ];

    private const PAYMENT_METHODS = [
        'cash' => 'Espèces',
        'bank_transfer' => 'Baridi Mob',
        'card' => 'Carte',
    ];

    public static function baseDirectory(): string
    {
        return base_path('backups'.DIRECTORY_SEPARATOR.'excel');
    }

    /**
     * Génère tous les fichiers et retourne le dossier et la liste des fichiers créés.
     *
     * @return array{month: string, directory: string, files: array<int, array{name: string, rows: int}>}
     */
    public function export(?CarbonInterface $at = null): array
    {
        $at ??= now();
        $month = $at->format('Y-m');
        $stamp = $at->format('Y-m-d');
        $directory = self::baseDirectory().DIRECTORY_SEPARATOR.$month;

        if (! File::isDirectory($directory) && ! File::makeDirectory($directory, 0775, true)) {
            throw new RuntimeException("Impossible de créer le dossier {$directory}");
        }

        $exports = [
            "1_Etudiants_{$stamp}.csv" => fn () => $this->students(),
            "2_Paiements_Eleves_{$stamp}.csv" => fn () => $this->tuitionPayments(),
            "3_Paiements_Enseignants_{$stamp}.csv" => fn () => $this->employeePayments(),
            "4_Cours_et_Groupes_{$stamp}.csv" => fn () => $this->coursesAndGroups(),
            "5_Excursions_{$stamp}.csv" => fn () => $this->excursions(),
            "6_Presences_{$stamp}.csv" => fn () => $this->attendanceRecords(),
        ];

        $files = [];

        foreach ($exports as $fileName => $builder) {
            [$headers, $rows] = $builder();
            $this->writeCsv($directory.DIRECTORY_SEPARATOR.$fileName, $headers, $rows);
            $files[] = ['name' => $fileName, 'rows' => count($rows)];
        }

        return ['month' => $month, 'directory' => $directory, 'files' => $files];
    }

    /**
     * @return array{0: array<int, string>, 1: array<int, array<int, mixed>>}
     */
    private function students(): array
    {
        $headers = [
            'N° élève', 'Nom complet', 'Téléphone', 'Email', 'Date de naissance', 'Âge',
            'Groupes inscrits', 'Cours demandé', 'Séances restantes', 'Séances suivies',
            'Montant dû (DA)', 'Montant versé (DA)', 'Reste à payer (DA)', 'Avance (DA)', "Date d'inscription",
        ];

        $rows = [];

        Student::query()
            ->with(['enrolledClasses.course', 'enrolledClasses.teacher', 'requestedCourse'])
            ->orderBy('name')
            ->chunk(200, function ($students) use (&$rows): void {
                foreach ($students as $student) {
                    $financials = $student->calculateStudentFinancials();

                    $rows[] = [
                        $student->id,
                        $student->name,
                        $this->phone($student->phone),
                        $this->isPlaceholderEmail($student->email) ? '' : $student->email,
                        $student->date_of_birth?->format('d/m/Y'),
                        $student->student_age,
                        $student->enrolledClasses
                            ->map(function ($class) {
                                $label = $this->className($class);

                                return ($class->pivot?->status === CourseClass::ENROLLMENT_STOPPED)
                                    ? $label.' (Arrêté)'
                                    : $label;
                            })
                            ->implode(' | '),
                        $student->requestedCourse?->name,
                        (int) $student->sessions_left,
                        $financials['attended_sessions'],
                        $financials['total_due_amount'],
                        $financials['total_paid_amount'],
                        $financials['remaining_due_amount'],
                        $financials['advance_amount'],
                        $student->created_at?->format('d/m/Y'),
                    ];
                }
            });

        return [$headers, $rows];
    }

    /**
     * @return array{0: array<int, string>, 1: array<int, array<int, mixed>>}
     */
    private function tuitionPayments(): array
    {
        $headers = [
            'N° reçu', 'Date de paiement', 'N° élève', 'Élève', 'Groupe concerné', 'Cours',
            'Montant versé (DA)', 'Séances achetées', 'Mode de paiement', 'Référence', 'Remarques', 'Enregistré par',
        ];

        $rows = [];
        $total = 0;

        TuitionPayment::query()
            ->with(['student', 'courseClass.course', 'courseClass.teacher', 'recorder'])
            ->orderBy('paid_on')
            ->orderBy('id')
            ->chunk(500, function ($payments) use (&$rows, &$total): void {
                foreach ($payments as $payment) {
                    $total += (int) $payment->amount;

                    $rows[] = [
                        'REC-STU-'.str_pad((string) $payment->id, 5, '0', STR_PAD_LEFT),
                        $payment->paid_on?->format('d/m/Y'),
                        $payment->student_id,
                        $payment->student?->name ?? '(élève supprimé)',
                        $payment->courseClass ? $this->className($payment->courseClass) : '',
                        $payment->courseClass?->course?->name,
                        (int) $payment->amount,
                        (int) $payment->sessions_purchased,
                        self::PAYMENT_METHODS[$payment->method] ?? $payment->method,
                        $payment->reference,
                        $payment->notes,
                        $payment->recorder?->name,
                    ];
                }
            });

        if ($rows !== []) {
            $rows[] = [];
            $rows[] = ['TOTAL', '', '', '', '', '', $total, '', '', '', '', ''];
        }

        return [$headers, $rows];
    }

    /**
     * @return array{0: array<int, string>, 1: array<int, array<int, mixed>>}
     */
    private function employeePayments(): array
    {
        $headers = [
            'N° règlement', 'Date', 'Professeur', 'Séances assurées', 'Recette générée (DA)',
            'Commission (%)', 'Salaire attendu (DA)', 'Montant versé (DA)', 'Reste à verser (DA)', 'Remarques', 'Enregistré par',
        ];

        $rows = [];
        $totals = ['expected' => 0, 'paid' => 0, 'remaining' => 0];

        EmployeePayment::query()
            ->with(['teacher', 'recorder'])
            ->orderBy('created_at')
            ->orderBy('id')
            ->chunk(500, function ($payments) use (&$rows, &$totals): void {
                foreach ($payments as $payment) {
                    $expected = (int) $payment->expected_salary;
                    $paid = (int) $payment->amount_paid;
                    $remaining = max(0, $expected - $paid);
                    $totals['expected'] += $expected;
                    $totals['paid'] += $paid;
                    $totals['remaining'] += $remaining;

                    $rows[] = [
                        'REC-EMP-'.str_pad((string) $payment->id, 5, '0', STR_PAD_LEFT),
                        $payment->created_at?->format('d/m/Y'),
                        $payment->teacher?->name ?? '(enseignant supprimé)',
                        (int) $payment->total_sessions,
                        (int) $payment->total_revenue,
                        (int) $payment->commission_percentage,
                        $expected,
                        $paid,
                        $remaining,
                        $payment->notes,
                        $payment->recorder?->name,
                    ];
                }
            });

        if ($rows !== []) {
            $rows[] = [];
            $rows[] = ['TOTAL', '', '', '', '', '', $totals['expected'], $totals['paid'], $totals['remaining'], '', ''];
        }

        return [$headers, $rows];
    }

    /**
     * @return array{0: array<int, string>, 1: array<int, array<int, mixed>>}
     */
    private function coursesAndGroups(): array
    {
        $headers = [
            'Cours', 'Code cours', 'Prix par séance (DA)', 'Prix du cours (DA)',
            'N° groupe', 'Nom du groupe', 'Professeur', 'Capacité maximale', 'Élèves actifs', 'Élèves arrêtés', 'Places restantes',
            'Emploi du temps (jour, horaire, salle)',
        ];

        $rows = [];

        $courses = Course::query()
            ->with(['classes' => fn ($query) => $query->withCount(['activeStudents', 'stoppedStudents'])->with(['teacher', 'schedules.room'])->orderBy('name')])
            ->orderBy('name')
            ->get();

        foreach ($courses as $course) {
            $courseColumns = [$course->name, $course->code, (int) $course->price_per_session, (int) $course->price];

            if ($course->classes->isEmpty()) {
                $rows[] = [...$courseColumns, '', '(aucun groupe)', '', '', '', '', '', ''];

                continue;
            }

            foreach ($course->classes as $class) {
                $activeCount = (int) $class->active_students_count;
                $stoppedCount = (int) $class->stopped_students_count;

                $rows[] = [
                    ...$courseColumns,
                    $class->id,
                    $this->className($class, false),
                    $class->teacher?->name,
                    (int) $class->capacity,
                    $activeCount,
                    $stoppedCount,
                    max(0, (int) $class->capacity - $activeCount),
                    $class->schedules
                        ->sortBy(fn ($slot) => sprintf(
                            '%d_%s',
                            $slot->day_of_week ? (int) array_search($slot->day_of_week, array_keys(self::DAYS), true) : 9,
                            $this->time($slot->start_time)
                        ))
                        ->map(function ($slot): string {
                            $day = $slot->day_of_week ? (self::DAYS[$slot->day_of_week] ?? $slot->day_of_week) : '';
                            $start = $this->time($slot->start_time);
                            $end = $this->time($slot->end_time);
                            $timePart = $start !== '' && $end !== '' ? "{$start}-{$end}" : ($start ?: $end);
                            $room = $slot->room ? '('.$slot->room->name.')' : '';

                            return trim(implode(' ', array_filter([$day, $timePart, $room])));
                        })
                        ->filter()
                        ->implode(' | '),
                ];
            }
        }

        return [$headers, $rows];
    }

    /**
     * @return array{0: array<int, string>, 1: array<int, array<int, mixed>>}
     */
    private function excursions(): array
    {
        $headers = [
            'Excursion', 'Destination', 'Date de départ', 'Tarif billet (DA)',
            'Participant', 'Téléphone', 'Remise (DA)', 'Montant versé (DA)', 'Reste (DA)', 'Statut du paiement', 'Date de paiement',
        ];

        if (! Schema::hasTable('excursions')) {
            return [$headers, []];
        }

        $rows = [];

        Excursion::query()
            ->with(['participants' => fn ($query) => $query->orderBy('last_name')->orderBy('first_name')])
            ->orderBy('date')
            ->get()
            ->each(function (Excursion $excursion) use (&$rows): void {
                $base = [$excursion->name, $excursion->destination, $excursion->date?->format('d/m/Y'), (int) $excursion->price];

                if ($excursion->participants->isEmpty()) {
                    $rows[] = [...$base, '(aucun participant)', '', '', '', '', '', ''];

                    return;
                }

                foreach ($excursion->participants as $participant) {
                    $participant->setRelation('excursion', $excursion);
                    $statusLabel = match ($participant->payment_status) {
                        'paid' => 'Payé',
                        'partial' => 'Partiel',
                        default => 'Non payé',
                    };

                    $rows[] = [
                        ...$base,
                        trim($participant->last_name.' '.$participant->first_name),
                        $this->phone($participant->phone),
                        (int) ($participant->discount ?? 0),
                        $participant->effective_paid_amount,
                        $participant->remaining_amount,
                        $statusLabel,
                        $participant->paid_at?->format('d/m/Y H:i'),
                    ];
                }
            });

        return [$headers, $rows];
    }

    /**
     * @return array{0: array<int, string>, 1: array<int, array<int, mixed>>}
     */
    private function attendanceRecords(): array
    {
        $headers = [
            'Date', 'Groupe', 'Élève', 'Statut pointage',
        ];

        if (! Schema::hasTable('attendance_records')) {
            return [$headers, []];
        }

        $rows = [];

        AttendanceRecord::query()
            ->select('attendance_records.*')
            ->leftJoin('class_student', function ($join): void {
                $join->on('class_student.class_id', '=', 'attendance_records.class_id')
                    ->on('class_student.student_id', '=', 'attendance_records.student_id');
            })
            ->with(['student:id,name', 'courseClass.course:id,name', 'courseClass.teacher:id,name'])
            ->orderByDesc('attendance_records.date')
            ->orderBy('attendance_records.class_id')
            ->orderByRaw('COALESCE(class_student.id, 999999999) ASC')
            ->orderBy('attendance_records.id')
            ->chunk(500, function ($records) use (&$rows): void {
                foreach ($records as $record) {
                    $statusLabel = match ($record->status) {
                        'present' => 'Présent (+)',
                        'absent' => 'Absent (-)',
                        default => 'Vide',
                    };

                    $rows[] = [
                        $record->date?->format('d/m/Y'),
                        $record->courseClass ? $this->className($record->courseClass) : ('Groupe #'.$record->class_id),
                        $record->student?->name ?? '(élève supprimé)',
                        $statusLabel,
                    ];
                }
            });

        return [$headers, $rows];
    }

    /**
     * @param  array<int, string>  $headers
     * @param  array<int, array<int, mixed>>  $rows
     */
    private function writeCsv(string $path, array $headers, array $rows): void
    {
        $temporary = $path.'.tmp';
        $handle = fopen($temporary, 'wb');

        if ($handle === false) {
            throw new RuntimeException("Impossible d'écrire le fichier {$path}");
        }

        try {
            fwrite($handle, self::BOM);
            fputcsv($handle, $headers, self::SEPARATOR, '"', '', "\r\n");

            foreach ($rows as $row) {
                fputcsv($handle, array_map(fn ($value) => $this->cell($value), $row), self::SEPARATOR, '"', '', "\r\n");
            }
        } finally {
            fclose($handle);
        }

        if (File::exists($path)) {
            File::delete($path);
        }

        if (! rename($temporary, $path)) {
            throw new RuntimeException("Impossible de finaliser le fichier {$path} (est-il ouvert dans Excel ?)");
        }
    }

    private function cell(mixed $value): string|int|float
    {
        if ($value === null) {
            return '';
        }

        if (is_int($value) || is_float($value)) {
            return $value;
        }

        $value = str_replace(["\r\n", "\r", "\n"], ' ', (string) $value);

        // Protection contre l'injection de formules Excel (=, +, -, @ en début de cellule).
        // Seule exception : les téléphones formatés en ="0550…" par phone() (chiffres uniquement).
        $isSafePhoneFormula = preg_match('/^="\+?[0-9 .\-\/]+"$/', $value) === 1;

        if ($value !== '' && ! $isSafePhoneFormula && in_array($value[0], ['=', '+', '-', '@', "\t"], true)) {
            return "'".$value;
        }

        return $value;
    }

    /**
     * Force Excel à conserver le numéro en texte (sinon le 0 initial disparaît : 0550… → 550…).
     */
    private function phone(?string $phone): string
    {
        $phone = trim((string) $phone);

        if ($phone === '') {
            return '';
        }

        if (preg_match('/^\+?[0-9 .\-\/]+$/', $phone) === 1) {
            return '="'.$phone.'"';
        }

        return $phone;
    }

    private function time(mixed $value): string
    {
        if ($value instanceof CarbonInterface) {
            return $value->format('H:i');
        }

        return substr((string) $value, 0, 5);
    }

    private function className(CourseClass $class, bool $withCourse = true): string
    {
        return $class->display_name;
    }

    private function isPlaceholderEmail(?string $email): bool
    {
        // Emails techniques générés automatiquement (fiche élève sans email / import JSON)
        return $email === null
            || str_ends_with($email, '@habiba-school.local')
            || preg_match('/^eleve_\d+_[A-Za-z0-9]+@habibaschool\.com$/', $email) === 1;
    }
}
