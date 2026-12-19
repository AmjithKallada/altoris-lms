<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up(): void {
    Schema::table('schools', function (Blueprint $t) {
      $t->string('fee_title')->default('Tuition Fee');
      $t->decimal('fee_amount', 10, 2)->nullable();          // standard fee billed to every new student
      $t->unsignedSmallInteger('fee_due_days')->default(15);  // due date = join date + N days
      $t->string('notify_channels')->default('whatsapp,sms,email'); // channels enabled for this school
      $t->string('upi_id')->nullable();
      $t->string('upi_name')->nullable();
      $t->longText('upi_qr')->nullable();                     // optional uploaded QR image (data URI)
    });
  }
};
