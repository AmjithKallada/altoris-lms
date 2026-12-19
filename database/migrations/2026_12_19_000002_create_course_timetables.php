<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up(): void {
    Schema::create('courses', function (Blueprint $t) {
      $t->id(); $t->foreignId('school_id')->constrained('schools');
      $t->string('name', 120); $t->string('code', 30)->nullable(); $t->boolean('active')->default(true);
      $t->timestamps(); $t->unique(['school_id', 'name']);
    });
    Schema::create('class_course_assignments', function (Blueprint $t) {
      $t->id(); $t->foreignId('school_id')->constrained('schools');
      $t->foreignId('classroom_id')->constrained('classrooms'); $t->foreignId('course_id')->constrained('courses');
      $t->foreignId('teacher_id')->constrained('users'); $t->boolean('active')->default(true);
      $t->timestamps(); $t->unique(['classroom_id', 'course_id', 'teacher_id'], 'class_course_teacher_unique');
    });
    Schema::create('weekly_timetables', function (Blueprint $t) {
      $t->id(); $t->foreignId('school_id')->constrained('schools');
      $t->foreignId('classroom_id')->constrained('classrooms'); $t->date('week_start');
      $t->string('status', 16)->default('draft'); $t->timestamp('published_at')->nullable();
      $t->timestamps(); $t->unique(['classroom_id', 'week_start']);
    });
    Schema::create('timetable_slots', function (Blueprint $t) {
      $t->id(); $t->foreignId('weekly_timetable_id')->constrained('weekly_timetables')->cascadeOnDelete();
      $t->foreignId('assignment_id')->constrained('class_course_assignments');
      $t->unsignedTinyInteger('day'); $t->time('starts_at'); $t->time('ends_at');
      $t->timestamps();
    });
  }
  public function down(): void {
    Schema::dropIfExists('timetable_slots'); Schema::dropIfExists('weekly_timetables');
    Schema::dropIfExists('class_course_assignments'); Schema::dropIfExists('courses');
  }
};
