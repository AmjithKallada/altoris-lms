<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up(): void {
    Schema::create('packages', function (Blueprint $t) {
      $t->id(); $t->string('name'); $t->string('description')->nullable();
      $t->string('pricing')->default('flat');            // flat | per_student
      $t->decimal('price', 10, 2)->default(0);            // flat price, or price per student
      $t->decimal('min_price', 10, 2)->nullable();        // minimum charge for per_student pricing
      $t->string('period')->default('monthly');           // monthly | yearly
      $t->unsignedInteger('student_limit')->nullable();   // blank = unlimited
      $t->boolean('active')->default(true); $t->timestamps();
    });
    Schema::table('schools', function (Blueprint $t) {
      $t->foreignId('package_id')->nullable();
      $t->decimal('custom_price', 10, 2)->nullable();     // negotiated price overrides the package price
    });
    $n = now();
    DB::table('packages')->insert([
      ['name' => 'Trial', 'description' => 'Free 14-day trial', 'pricing' => 'flat', 'price' => 0, 'min_price' => null, 'period' => 'monthly', 'student_limit' => 50, 'active' => true, 'created_at' => $n, 'updated_at' => $n],
      ['name' => 'Pay-per-student', 'description' => 'Grow at your own pace', 'pricing' => 'per_student', 'price' => 20, 'min_price' => 500, 'period' => 'monthly', 'student_limit' => null, 'active' => true, 'created_at' => $n, 'updated_at' => $n],
      ['name' => 'Standard', 'description' => 'Flat price, up to 500 students', 'pricing' => 'flat', 'price' => 2999, 'min_price' => null, 'period' => 'monthly', 'student_limit' => 500, 'active' => true, 'created_at' => $n, 'updated_at' => $n],
      ['name' => 'Unlimited', 'description' => 'Everything, yearly', 'pricing' => 'flat', 'price' => 24999, 'min_price' => null, 'period' => 'yearly', 'student_limit' => null, 'active' => true, 'created_at' => $n, 'updated_at' => $n],
    ]);
  }
};
