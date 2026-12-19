<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up(): void {
    Schema::table('company_tickets', function (Blueprint $t) {
      $t->foreignId('classroom_id')->nullable()->constrained('classrooms')->nullOnDelete();
      $t->index(['school_id', 'classroom_id']);
    });
  }
  public function down(): void {
    Schema::table('company_tickets', function (Blueprint $t) {
      $t->dropIndex(['school_id', 'classroom_id']);
      $t->dropConstrainedForeignId('classroom_id');
    });
  }
};
