<?php
namespace Database\Seeders;

use App\Models\{Classroom, Fee, Package, School, Student, User};
use App\Support\Lbl;
use Illuminate\Database\Seeder;

/** A demo college and a demo tuition centre. Logins: admin@college.test / admin@tuition.test (password: password) */
class TypesDemoSeeder extends Seeder {
  public function run(): void {
    $pkg = Package::where('name', 'Pay-per-student')->value('id');
    foreach ([
      ['Lakeview Arts & Science College', 'college', 'admin@college.test', 'Prof. Anil Kumar', 'B.Sc Computer Science – Sem 3', 9500, 'Semester Fee', ['Adithya S', 'Fathima N', 'Gokul R', 'Haritha M', 'Irfan K', 'Jisna P']],
      ['Brain Boosters Tuition', 'tuition', 'admin@tuition.test', 'Ms. Reshma', 'Maths – Evening Batch', 1500, 'Monthly Fee', ['Kiran V', 'Lakshmi D', 'Mohan T', 'Nandana B', 'Omar F']],
    ] as [$name, $type, $email, $tutor, $cls, $fee, $title, $students]) {
      $s = School::firstOrCreate(['name' => $name], ['institution_type' => $type, 'package_id' => $pkg, 'fee_title' => $title, 'fee_amount' => $fee] + Lbl::defaults($type));
      $admin = User::firstOrCreate(['email' => $email], ['school_id' => $s->id, 'role' => 'admin', 'name' => $tutor, 'password' => 'password']);
      $c = Classroom::firstOrCreate(['school_id' => $s->id, 'name' => $cls], ['teacher_id' => $admin->id, 'fee_amount' => $fee]);
      if (!$c->wasRecentlyCreated) continue;
      foreach ($students as $i => $n) {
        $st = Student::create(['school_id' => $s->id, 'classroom_id' => $c->id, 'name' => $n, 'roll_no' => $i + 1, 'phone' => '+91980000000'.$i,
          'email' => strtolower(str_replace(' ', '.', $n)).'@student.test', 'parent_name' => "Parent of $n", 'parent_phone' => '+91900000001'.$i,
          'parent_email' => strtolower(str_replace(' ', '.', $n)).'.parent@example.test']);
        Fee::create(['school_id' => $s->id, 'classroom_id' => $c->id, 'student_id' => $st->id, 'title' => $title, 'amount' => $fee, 'due_date' => today()->addDays($i % 2 ? -3 : 12)]);
      }
    }
  }
}
