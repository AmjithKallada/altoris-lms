<?php
namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Classroom;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use App\Support\SchoolRoles;

class TeacherController extends Controller {
  public function index(Request $r) {
    $q = $r->query('q', ''); $q = is_string($q) ? mb_substr(trim($q), 0, 120) : '';
    $role = $r->query('role', ''); $role = is_string($role) && isset(SchoolRoles::ROLES[$role]) ? $role : '';
    $base = User::where('school_id', auth()->user()->school_id)->whereIn('role', array_keys(SchoolRoles::ROLES));
    $counts = (clone $base)->selectRaw('role, count(*) as total')->groupBy('role')->pluck('total', 'role');
    $users = $base->when($role, fn($b) => $b->where('role', $role))
      ->when($q !== '', fn($b) => $b->where(fn($w) => $w->where('name', 'like', '%'.$q.'%')->orWhere('email', 'like', '%'.$q.'%')))
      ->orderBy('name')->orderBy('id')->paginate(25)->withQueryString();
    return view('teachers.index', compact('users', 'counts', 'q', 'role') + ['roles' => SchoolRoles::ROLES]);
  }
  private function authorizeStaff(User $user): void {
    abort_unless($user->school_id == auth()->user()->school_id && isset(SchoolRoles::ROLES[$user->role]), 403);
  }
  public function edit(User $user) {
    $this->authorizeStaff($user);
    return view('teachers.edit', ['employee' => $user, 'roles' => SchoolRoles::ROLES]);
  }
  public function store(Request $r) {
    $d = $r->validate(['name' => 'required|string|max:120', 'email' => 'required|email|max:255|unique:users', 'password' => 'required|string|min:8|confirmed', 'role' => 'required|in:admin,teacher,accountant']);
    User::create($d + ['school_id' => auth()->user()->school_id]);
    return redirect('/teachers')->with('ok', 'Staff account created.');
  }
  public function destroy(User $user) {
    $this->authorizeStaff($user);
    abort_unless($user->id != auth()->id(), 403);
    DB::transaction(function () use ($user) {
      if (\App\Models\ClassCourseAssignment::where('teacher_id', $user->id)->exists())
        throw ValidationException::withMessages(['teacher' => 'This teacher has subject assignment history and cannot be deleted.']);
      if (Classroom::where('teacher_id', $user->id)->exists())
        throw ValidationException::withMessages(['teacher' => 'Reassign this staff member’s classes before removing the account.']);
      $user->delete();
    });
    return redirect('/teachers')->with('ok', 'Staff account removed.');
  }
  public function update(Request $r, User $user) {
    $this->authorizeStaff($user);
    $d = $r->validate(['name' => 'required|string|max:120',
      'email' => ['required', 'email', Rule::unique('users', 'email')->ignore($user->id)],
      'password' => 'nullable|string|min:8|confirmed', 'role' => 'required|in:admin,teacher,accountant']);
    if ($d['role'] !== $user->role) {
      abort_if($user->id == auth()->id(), 403);
      if ($user->role === 'teacher' && (Classroom::where('teacher_id', $user->id)->exists()
        || \App\Models\ClassCourseAssignment::where('teacher_id', $user->id)->where('active', true)->exists()))
        throw ValidationException::withMessages(['role' => 'Reassign this teacher’s classes and subject assignments before changing their role.']);
    }
    if (empty($d['password'])) unset($d['password']);
    $user->update($d);
    return redirect('/teachers')->with('ok', 'Staff details updated.');
  }
}
