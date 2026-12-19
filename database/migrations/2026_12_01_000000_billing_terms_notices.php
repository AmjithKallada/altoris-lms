<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up(): void {
    Schema::table('fees', fn(Blueprint $t) => $t->foreignId('term_id')->nullable()->index());
    Schema::table('schools', function (Blueprint $t) {
      $t->boolean('auto_bill_students')->default(true);   // bill a new student when they join
      $t->boolean('auto_bill_terms')->default(true);      // bill every student when a new term is created
    });
    // existing fees of a class that already has terms belong to its first term (prevents double billing)
    foreach (DB::table('terms')->orderBy('id')->get()->groupBy('classroom_id') as $classId => $terms)
      DB::table('fees')->where('classroom_id', $classId)->whereNull('term_id')->update(['term_id' => $terms->first()->id]);
  }
};
