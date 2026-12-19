<?php
namespace Database\Seeders;

use App\Models\Classroom;
use App\Models\Student;
use Illuminate\Database\Seeder;

class ClassroomStudentsSeeder extends Seeder {
  private const TARGET_COUNT = 60;

  public function run(): void {
    Classroom::withoutGlobalScopes()->chunkById(100, function ($classrooms) {
      foreach ($classrooms as $classroom) {
        $currentCount = $classroom->students()->count();
        $targetCapacity = max(self::TARGET_COUNT, $currentCount);
        if ($classroom->capacity < $targetCapacity) {
          $classroom->update(['capacity' => $targetCapacity]);
        }
        $needed = max(0, self::TARGET_COUNT - $currentCount);
        if ($needed === 0) continue;

        $lastRoll = $classroom->students()->withTrashed()->pluck('roll_no')
          ->filter(fn ($roll) => ctype_digit((string) $roll))
          ->map(fn ($roll) => (int) $roll)
          ->max() ?? 0;

        for ($i = 0; $i < $needed; $i++) {
          Student::create([
            'school_id' => $classroom->school_id,
            'classroom_id' => $classroom->id,
            'name' => fake()->name(),
            'roll_no' => (string) ++$lastRoll,
          ]);
        }
      }
    });
  }
}
