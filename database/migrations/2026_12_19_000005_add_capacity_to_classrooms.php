<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up(): void {
    Schema::table('classrooms', function (Blueprint $table) {
      $table->unsignedInteger('capacity')->default(60);
    });

    DB::table('classrooms')->orderBy('id')->chunkById(100, function ($classrooms) {
      foreach ($classrooms as $classroom) {
        $activeStudents = DB::table('students')->where('classroom_id', $classroom->id)
          ->whereNull('deleted_at')->count();
        if ($activeStudents > $classroom->capacity) {
          DB::table('classrooms')->where('id', $classroom->id)->update(['capacity' => $activeStudents]);
        }
      }
    });
  }

  public function down(): void {
    Schema::table('classrooms', function (Blueprint $table) {
      $table->dropColumn('capacity');
    });
  }
};
