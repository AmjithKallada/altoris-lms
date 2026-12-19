<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up(): void {
    Schema::create('fees', function (Blueprint $t) {
      $t->id(); $t->foreignId('school_id')->index(); $t->foreignId('classroom_id')->index(); $t->foreignId('student_id')->index();
      $t->string('title'); $t->decimal('amount', 10, 2); $t->date('due_date'); $t->timestamps();
    });
    Schema::create('payments', function (Blueprint $t) {
      $t->id(); $t->foreignId('school_id')->index(); $t->foreignId('fee_id')->index(); $t->foreignId('student_id');
      $t->decimal('amount', 10, 2); $t->string('method')->default('cash'); $t->date('paid_on');
      $t->string('receipt_no')->nullable(); $t->string('note')->nullable(); $t->timestamps();
    });
  }
};
