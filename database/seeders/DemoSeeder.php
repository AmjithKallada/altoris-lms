<?php
namespace Database\Seeders;

use App\Models\{Assessment, Attendance, Classroom, Fee, Note, Payment, School, Score, Student, User};
use Illuminate\Database\Seeder;

/**
 * Demo data. All passwords: password
 *  admin@demo.test     (admin)    - sees every class in "Demo School"
 *  teacher1@demo.test  (teacher)  - only class 8-A
 *  teacher2@demo.test  (teacher)  - only class 8-B
 *  accounts@demo.test  (accountant) - fees & payments only
 *  admin@other.test    (admin)    - a second school, to test tenant isolation
 * Replace the parent phone/email values to receive real test messages.
 */
class DemoSeeder extends Seeder {
  public function run(): void {
    $demo = School::firstOrCreate(['name' => 'Demo School']);
    $demo->update(['fee_title' => 'Term 1 Fee', 'fee_amount' => 12000, 'fee_due_days' => 15, 'upi_id' => 'demo@upi', 'upi_name' => 'Demo School']);
    $other = School::firstOrCreate(['name' => 'Other School']);

    $mk = fn($school, $name, $email, $role) => User::firstOrCreate(['email' => $email],
      ['school_id' => $school->id, 'name' => $name, 'role' => $role, 'password' => 'password']);

    $supradmin = $mk($demo, 'Super Admin', 'superadmin@demo.test', 'superadmin');
    $admin = $mk($demo, 'Demo Admin', 'admin@demo.test', 'admin');
    $t1 = $mk($demo, 'Teacher One', 'teacher1@demo.test', 'teacher');
    $t2 = $mk($demo, 'Teacher Two', 'teacher2@demo.test', 'teacher');
    $mk($demo, 'Accounts Clerk', 'accounts@demo.test', 'accountant');
    $mk($other, 'Other Admin', 'admin@other.test', 'admin');

    $names = [
      '8-A' => [$t1, ['Aarav Nair', 'Meera Menon', 'Rahul Das', 'Sana Fathima', 'Joel Thomas']],
      '8-B' => [$t2, ['Anjana Raj', 'Nikhil Varma', 'Fida Basheer', 'Gokul Krishnan', 'Diya Joseph']],
    ];

    foreach ($names as $cls => [$teacher, $students]) {
      $c = Classroom::firstOrCreate(['school_id' => $demo->id, 'name' => $cls], ['teacher_id' => $teacher->id]);
      if (!$c->wasRecentlyCreated) continue;

      $ids = [];
      foreach ($students as $i => $n) {
        $ids[] = Student::create([
          'school_id' => $demo->id, 'classroom_id' => $c->id, 'name' => $n, 'roll_no' => $i + 1,
          'parent_name' => "Parent of $n", 'parent_phone' => '+91900000000'.$i,
          'parent_email' => strtolower(str_replace(' ', '.', $n)).'.parent@example.test',
        ])->id;
      }

      $status = ['present', 'present', 'absent', 'late', 'present'];
      foreach ($ids as $i => $sid)
        Attendance::create(['school_id' => $demo->id, 'classroom_id' => $c->id, 'student_id' => $sid, 'date' => today(), 'status' => $status[$i]]);

      foreach ([['Unit Test 1', 'test', 50], ['Viva - Term 1', 'viva', 20]] as [$title, $type, $max]) {
        $a = Assessment::create(['school_id' => $demo->id, 'classroom_id' => $c->id, 'title' => $title, 'type' => $type, 'max_marks' => $max, 'date' => today()]);
        foreach ($ids as $i => $sid)
          Score::create(['school_id' => $demo->id, 'assessment_id' => $a->id, 'student_id' => $sid, 'marks' => round($max * (0.55 + 0.08 * $i), 1)]);
      }

      foreach ($ids as $i => $sid) {
        $fee = Fee::create(['school_id' => $demo->id, 'classroom_id' => $c->id, 'student_id' => $sid, 'title' => 'Term 1 Fee',
          'amount' => 12000, 'due_date' => $i < 3 ? today()->subDays(5) : today()->addDays(10)]);
        foreach ([0 => 12000, 1 => 5000] as $k => $amt) if ($i === $k) {
          $p = Payment::create(['school_id' => $demo->id, 'fee_id' => $fee->id, 'student_id' => $sid, 'amount' => $amt, 'method' => 'upi', 'paid_on' => today()]);
          $p->update(['receipt_no' => 'RCPT-'.str_pad($p->id, 6, '0', STR_PAD_LEFT)]);
        }
      }

      Note::create(['school_id' => $demo->id, 'classroom_id' => $c->id, 'type' => 'homework', 'title' => 'Chapter 3 exercises',
        'body' => 'Solve questions 1-10 from page 42.', 'due_date' => today()->addDays(2)]);
      Note::create(['school_id' => $demo->id, 'classroom_id' => $c->id, 'student_id' => $ids[2], 'type' => 'note', 'title' => 'Meet class teacher',
        'body' => 'Please meet the class teacher regarding attendance.']);
    }
  }
}
