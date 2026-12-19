<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up(): void {
    Schema::create('school_calendar_closures', function (Blueprint $table) {
      $table->id();
      $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
      $table->date('date');
      $table->string('title', 120);
      $table->text('details')->nullable();
      $table->time('close_time')->nullable();
      $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
      $table->timestamps();
      $table->unique(['school_id', 'date']);
    });
  }

  public function down(): void {
    Schema::dropIfExists('school_calendar_closures');
  }
};
