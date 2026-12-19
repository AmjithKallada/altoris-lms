<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up(): void {
    Schema::create('schools', function (Blueprint $t) { $t->id(); $t->string('name'); $t->timestamps(); });
    Schema::table('users', function (Blueprint $t) {
      $t->foreignId('school_id')->nullable()->index();
      $t->string('role')->default('teacher'); // admin | teacher
    });
    Schema::create('classrooms', function (Blueprint $t) {
      $t->id(); $t->foreignId('school_id')->index(); $t->foreignId('teacher_id')->nullable();
      $t->string('name'); $t->timestamps();
    });
    Schema::create('students', function (Blueprint $t) {
      $t->id(); $t->foreignId('school_id')->index(); $t->foreignId('classroom_id')->index();
      $t->string('name'); $t->string('roll_no')->nullable();
      $t->string('parent_name')->nullable(); $t->string('parent_phone')->nullable(); $t->string('parent_email')->nullable();
      $t->timestamps(); $t->softDeletes();
    });
    Schema::create('attendances', function (Blueprint $t) {
      $t->id(); $t->foreignId('school_id'); $t->foreignId('classroom_id')->index(); $t->foreignId('student_id');
      $t->date('date'); $t->string('status'); $t->timestamps();
      $t->unique(['student_id', 'date']);
    });
    Schema::create('assessments', function (Blueprint $t) {
      $t->id(); $t->foreignId('school_id'); $t->foreignId('classroom_id')->index();
      $t->string('title'); $t->string('type')->default('test'); // test | viva
      $t->decimal('max_marks', 6, 2); $t->date('date'); $t->timestamps();
    });
    Schema::create('scores', function (Blueprint $t) {
      $t->id(); $t->foreignId('school_id'); $t->foreignId('assessment_id'); $t->foreignId('student_id');
      $t->decimal('marks', 6, 2)->nullable(); $t->timestamps();
      $t->unique(['assessment_id', 'student_id']);
    });
    Schema::create('notes', function (Blueprint $t) {
      $t->id(); $t->foreignId('school_id'); $t->foreignId('classroom_id')->index();
      $t->foreignId('student_id')->nullable(); // null = whole class
      $t->string('type')->default('homework'); // homework | note
      $t->string('title'); $t->text('body')->nullable(); $t->date('due_date')->nullable(); $t->timestamps();
    });
    Schema::create('message_logs', function (Blueprint $t) {
      $t->id(); $t->foreignId('school_id'); $t->foreignId('student_id')->nullable();
      $t->string('channel'); $t->string('to')->nullable(); $t->text('body'); $t->boolean('ok')->default(false); $t->text('error')->nullable(); $t->timestamps();
    });
  }
};
