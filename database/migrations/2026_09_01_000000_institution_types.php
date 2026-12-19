<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up(): void {
    Schema::table('schools', function (Blueprint $t) {
      $t->string('institution_type')->default('school');   // school | college | tuition
      $t->string('notify_target')->default('guardian');    // guardian | student | both
      $t->string('grade_scale')->default('percent');       // percent | grades
    });
    Schema::table('students', function (Blueprint $t) { $t->string('phone')->nullable(); $t->string('email')->nullable(); });
    Schema::table('classrooms', fn(Blueprint $t) => $t->decimal('fee_amount', 10, 2)->nullable()); // per class/course/batch fee
  }
};
