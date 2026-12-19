<?php
namespace App\Support;

class SchoolRoles {
  public const ROLES = [
    'admin' => ['label' => 'Administrator', 'description' => 'Manage institution settings, staff, academics and fees.'],
    'teacher' => ['label' => 'Teacher', 'description' => 'View assigned classes and work with class teaching tools.'],
    'accountant' => ['label' => 'Accountant', 'description' => 'Manage student fees, payments and receipts.'],
  ];
}
