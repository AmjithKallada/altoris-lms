<?php
namespace App\Support;

use App\Models\User;

class CompanyPermissions {
  public const LABELS = [
    'institutions.view' => 'View institutions',
    'institutions.create' => 'Onboard institutions',
    'payments.view' => 'View platform payments',
    'payments.record' => 'Record platform payments',
    'support.view' => 'View complaints and praises',
    'support.manage' => 'Log and update support records',
    'leads.view' => 'View sales leads', 'leads.manage' => 'Manage and convert sales leads',
  ];
  public const PRESETS = [
    'sales' => ['institutions.view', 'institutions.create', 'leads.view', 'leads.manage'],
    'finance' => ['institutions.view', 'payments.view', 'payments.record'],
    'support' => ['institutions.view', 'support.view', 'support.manage'],
    'operations' => ['institutions.view', 'payments.view', 'support.view'],
    'custom' => [],
  ];
  public static function allows(User $user, string $permission): bool {
    if ($user->role === 'superadmin') return true;
    return $user->role === 'company_staff' && $user->company_enabled
      && (in_array($permission, $user->company_permissions ?? [], true)
          || ($user->company_department === 'sales' && in_array($permission, ['leads.view', 'leads.manage'], true)));
  }
  public static function access(User $user): bool {
    return $user->role === 'superadmin' || ($user->role === 'company_staff' && $user->company_enabled);
  }
}
