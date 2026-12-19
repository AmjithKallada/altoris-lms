<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up(): void {
    Schema::create('company_invoices', function (Blueprint $t) {
      $t->id(); $t->foreignId('school_id')->constrained('schools');
      $t->foreignId('package_id')->nullable()->constrained('packages')->nullOnDelete();
      $t->string('package_name'); $t->string('institution_type', 32);
      $t->string('period', 16); $t->date('period_start'); $t->date('period_end'); $t->date('due_on')->index();
      $t->decimal('amount', 14, 2); $t->timestamps();
      $t->unique(['school_id', 'period_start'], 'invoice_school_period_unique');
    });
    Schema::create('company_payment_allocations', function (Blueprint $t) {
      $t->id(); $t->foreignId('invoice_id')->constrained('company_invoices');
      $t->foreignId('payment_id')->constrained('company_payments');
      $t->decimal('amount', 14, 2); $t->foreignId('allocated_by')->nullable()->constrained('users')->nullOnDelete();
      $t->timestamps(); $t->unique(['invoice_id', 'payment_id'], 'invoice_payment_unique');
    });
    Schema::table('company_tickets', fn (Blueprint $t) => $t->timestamp('first_response_at')->nullable());
    Schema::create('company_ticket_replies', function (Blueprint $t) {
      $t->id(); $t->foreignId('ticket_id')->constrained('company_tickets');
      $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
      $t->text('body'); $t->timestamps();
    });
    Schema::table('students', fn (Blueprint $t) => $t->index('created_at', 'students_created_idx'));
    Schema::table('schools', fn (Blueprint $t) => $t->index('created_at', 'schools_created_idx'));
    Schema::table('company_tickets', fn (Blueprint $t) => $t->index('created_at', 'tickets_created_idx'));
  }
  public function down(): void {
    Schema::table('company_tickets', fn (Blueprint $t) => $t->dropIndex('tickets_created_idx'));
    Schema::table('schools', fn (Blueprint $t) => $t->dropIndex('schools_created_idx'));
    Schema::table('students', fn (Blueprint $t) => $t->dropIndex('students_created_idx'));
    Schema::dropIfExists('company_ticket_replies');
    Schema::table('company_tickets', fn (Blueprint $t) => $t->dropColumn('first_response_at'));
    Schema::dropIfExists('company_payment_allocations'); Schema::dropIfExists('company_invoices');
  }
};
