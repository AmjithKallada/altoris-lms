<?php
namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable {
  protected $guarded = [];
  protected $hidden = ['password', 'remember_token'];
    protected function casts(): array { return ['password' => 'hashed', 'company_permissions' => 'array', 'company_enabled' => 'boolean']; }
  public function isSuper(): bool { return $this->role === 'superadmin'; }
  public function isAdmin(): bool { return $this->role === 'admin'; }
}
