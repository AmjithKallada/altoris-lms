<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
  public function up(): void {
    if (DB::table('packages')->where('pricing', 'custom')->exists()) return;
    $n = now();
    DB::table('packages')->insert([
      'name' => 'Custom',
      'description' => 'A package shaped around your institution',
      'pricing' => 'custom',
      'price' => 0,
      'min_price' => null,
      'period' => 'yearly',
      'student_limit' => null,
      'active' => true,
      'created_at' => $n,
      'updated_at' => $n,
    ]);
  }

  public function down(): void {
    DB::table('packages')->where('pricing', 'custom')->where('name', 'Custom')->delete();
  }
};
