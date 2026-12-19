<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\CourseClass;
use App\Models\EmployeePayment;
use App\Models\Room;
use App\Models\Schedule;
use App\Models\Student;
use App\Models\StudentTuition;
use App\Models\Teacher;
use App\Models\TuitionPayment;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Seed Unique Admin User
        $admin = User::updateOrCreate([
            'email' => 'admin@habibaschool.com',
        ], [
            'name' => 'Habiba Directrice',
            'password' => Hash::make('password'),
        ]);

        // 3. Seed Courses
        $anglais = Course::create([
            'name' => 'Anglais Général',
            'code' => 'ANG-GEN',
            'price' => 1000,
            'price_per_session' => 1000,
            'description' => 'Cours d\'anglais général pour tous les niveaux.',
        ]);

        $francais = Course::create([
            'name' => 'Français Professionnel',
            'code' => 'FRA-PRO',
            'price' => 1200,
            'price_per_session' => 1200,
            'description' => 'Maîtrise du français en contexte d\'entreprise.',
        ]);

        $maths = Course::create([
            'name' => 'Mathématiques Bac',
            'code' => 'MAT-BAC',
            'price' => 1500,
            'price_per_session' => 1500,
            'description' => 'Préparation intensive aux épreuves de mathématiques du baccalauréat.',
        ]);

        $webDev = Course::create([
            'name' => 'Développement Web Fullstack',
            'code' => 'DEV-WEB',
            'price' => 2000,
            'price_per_session' => 2000,
            'description' => 'Devenez développeur web fullstack en 6 mois.',
        ]);

        // 4. Seed Teachers
        $lakhdar = Teacher::create([
            'name' => 'Mr. Lakhdar Djiad',
            'email' => 'lakhdar@teacher.com',
            'phone' => '0555123456',
            'bio' => 'Enseignant expérimenté de Mathématiques.',
            'preferred_language' => 'fr',
            'commission_percentage' => 50,
            'status' => 'active',
        ]);

        $fatima = Teacher::create([
            'name' => 'Mme. Fatima Zahra',
            'email' => 'fatima@teacher.com',
            'phone' => '0555654321',
            'bio' => 'Professeur certifié d\'Anglais et de communication.',
            'preferred_language' => 'ar',
            'commission_percentage' => 60,
            'status' => 'active',
        ]);

        // 5. Seed Students
        $amine = Student::create([
            'name' => 'Amine Meziane',
            'email' => 'amine@student.com',
            'phone' => '0777112233',
            'date_of_birth' => '2005-06-15',
            'requested_course_id' => $anglais->id,
            'sessions_left' => 12,
        ]);

        $sarah = Student::create([
            'name' => 'Sarah Bouhmidi',
            'email' => 'sarah@student.com',
            'phone' => '0777445566',
            'date_of_birth' => '2006-11-20',
            'requested_course_id' => $maths->id,
            'sessions_left' => 15,
        ]);

        $rayane = Student::create([
            'name' => 'Rayane Belkacem',
            'email' => 'rayane@student.com',
            'phone' => '0777889900',
            'date_of_birth' => '2004-03-10',
            'requested_course_id' => $webDev->id,
            'sessions_left' => 0,
        ]);

        $sofia = Student::create([
            'name' => 'Sofia Khelifi',
            'email' => 'sofia@student.com',
            'phone' => '0777999888',
            'date_of_birth' => '2005-09-05',
            'requested_course_id' => $francais->id,
            'sessions_left' => 0,
        ]);

        // 6. Seed Rooms
        $room1 = Room::create([
            'name' => 'Salle A1',
            'capacity' => 25,
            'location' => 'Premier étage',
        ]);

        $room2 = Room::create([
            'name' => 'Salle A2',
            'capacity' => 30,
            'location' => 'Premier étage',
        ]);

        // 7. Seed Classes (Groups)
        $group1 = CourseClass::create([
            'course_id' => $anglais->id,
            'teacher_id' => $fatima->id,
            'capacity' => 25,
        ]);

        $group2 = CourseClass::create([
            'course_id' => $maths->id,
            'teacher_id' => $lakhdar->id,
            'capacity' => 30,
        ]);

        // Enroll Students
        $group1->students()->attach($amine->id, ['enrolled_at' => now()]);
        $group2->students()->attach($sarah->id, ['enrolled_at' => now()]);

        // Create student tuitions
        StudentTuition::create([
            'student_id' => $amine->id,
            'course_id' => $anglais->id,
            'course_price' => $anglais->price,
        ]);

        StudentTuition::create([
            'student_id' => $sarah->id,
            'course_id' => $maths->id,
            'course_price' => $maths->price,
        ]);

        // 8. Seed Schedules
        Schedule::create([
            'class_id' => $group1->id,
            'room_id' => $room1->id,
            'day_of_week' => 'sunday',
            'start_time' => '09:00:00',
            'end_time' => '11:00:00',
        ]);

        Schedule::create([
            'class_id' => $group2->id,
            'room_id' => $room2->id,
            'day_of_week' => 'tuesday',
            'start_time' => '14:00:00',
            'end_time' => '16:00:00',
        ]);

        // 9. Seed Payments
        TuitionPayment::create([
            'student_id' => $amine->id,
            'recorded_by' => $admin->id,
            'amount' => 5000,
            'paid_on' => now()->toDateString(),
            'method' => 'cash',
            'notes' => 'Acompte scolarité',
            'sessions_purchased' => 10,
        ]);

        TuitionPayment::create([
            'student_id' => $sarah->id,
            'recorded_by' => $admin->id,
            'amount' => 6000,
            'paid_on' => now()->toDateString(),
            'method' => 'bank_transfer',
            'reference' => 'TXN-9823412',
            'notes' => 'Paiement intégral',
            'sessions_purchased' => 12,
        ]);

        EmployeePayment::create([
            'employee_id' => $lakhdar->id,
            'recorded_by' => $admin->id,
            'expected_salary' => 45000,
            'amount_paid' => 45000,
            'notes' => 'Salaire du mois',
        ]);

        EmployeePayment::create([
            'employee_id' => $fatima->id,
            'recorded_by' => $admin->id,
            'expected_salary' => 40000,
            'amount_paid' => 30000,
            'notes' => 'Avance sur salaire',
        ]);
    }
}
