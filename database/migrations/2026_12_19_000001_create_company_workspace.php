<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up(): void {
    Schema::table('users', function (Blueprint $t) {
      $t->string('company_department', 32)->nullable();
      $t->json('company_permissions')->nullable();
      $t->boolean('company_enabled')->default(true);
    });
    Schema::create('company_payments', function (Blueprint $t) {
      $t->id();
      $t->foreignId('school_id')->constrained('schools');
      $t->decimal('amount', 12, 2);
      $t->date('paid_on')->index();
      $t->string('method', 24);
      $t->string('reference', 100)->nullable()->unique();
      $t->text('note')->nullable();
      $t->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
      $t->timestamp('voided_at')->nullable();
      $t->foreignId('voided_by')->nullable()->constrained('users')->nullOnDelete();
      $t->string('void_reason', 255)->nullable();
      $t->timestamps();
    });
    Schema::create('company_tickets', function (Blueprint $t) {
      $t->id();
      $t->foreignId('school_id')->constrained('schools');
      $t->string('type', 20);
      $t->string('status', 20)->default('open')->index();
      $t->string('subject', 160);
      $t->text('details');
      $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
      $t->timestamps();
    });
    Schema::create('company_activities', function (Blueprint $t) {
      $t->id();
      $t->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
      $t->string('action', 60);
      $t->string('subject_type', 40)->nullable();
      $t->unsignedBigInteger('subject_id')->nullable();
      $t->string('description', 255);
      $t->timestamps();
    });
  }
  public function down(): void {
    Schema::dropIfExists('company_activities');
    Schema::dropIfExists('company_tickets');
    Schema::dropIfExists('company_payments');
    Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['company_department', 'company_permissions', 'company_enabled']));
  }
};
