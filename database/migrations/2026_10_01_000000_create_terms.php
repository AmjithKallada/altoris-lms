<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up(): void {
    Schema::create('terms', function (Blueprint $t) {
      $t->id(); $t->foreignId('school_id')->index(); $t->foreignId('classroom_id')->index();
      $t->string('name'); $t->date('starts_on')->nullable(); $t->date('ends_on')->nullable(); $t->timestamps();
    });
    Schema::table('notes', fn(Blueprint $t) => $t->foreignId('term_id')->nullable()->index());
    Schema::table('assessments', fn(Blueprint $t) => $t->foreignId('term_id')->nullable()->index());
  }
};
