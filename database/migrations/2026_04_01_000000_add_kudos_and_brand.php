<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up(): void {
    Schema::table('schools', fn(Blueprint $t) => $t->string('brand_color')->default('#4f46e5'));
    Schema::create('kudos', function (Blueprint $t) {
      $t->id(); $t->foreignId('school_id')->index(); $t->foreignId('classroom_id')->index(); $t->foreignId('student_id')->index();
      $t->foreignId('user_id')->nullable(); $t->unsignedTinyInteger('points')->default(1); $t->string('reason'); $t->timestamps();
    });
  }
};
