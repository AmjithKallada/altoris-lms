<?php
namespace App\Services;
use App\Models\{CompanyActivity, School, User};
use App\Support\Lbl;
use Illuminate\Support\Facades\DB;

class InstitutionOnboarding {
  public static function create(array $data): School {
    return DB::transaction(function () use ($data) {
      $school = School::create(['name' => $data['school'], 'package_id' => $data['package_id'] ?? null,
        'expires_on' => $data['expires_on'] ?? null, 'institution_type' => $data['type']] + Lbl::defaults($data['type']));
      User::create(['school_id' => $school->id, 'role' => 'admin', 'name' => $data['name'],
        'email' => $data['email'], 'password' => $data['password']]);
      CompanyActivity::log('institution.created', 'Added '.$school->name, 'school', $school->id);
      PlatformCache::clear();
      return $school;
    });
  }
  public static function validate(\Illuminate\Http\Request $request): array {
    return $request->validate(['school' => 'required|string|max:120', 'type' => 'required|in:school,college,tuition',
      'name' => 'required|string|max:120', 'email' => 'required|email|max:255|unique:users',
      'password' => 'required|string|min:8', 'package_id' => 'nullable|exists:packages,id', 'expires_on' => 'nullable|date']);
  }
}
