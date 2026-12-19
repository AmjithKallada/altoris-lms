<?php
namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class SuperCreate extends Command {
  protected $signature = 'super:create {email} {password?} {--name=Platform Owner}';
  protected $description = 'Create or reset the platform super admin';

  public function handle(): int {
    $pw = $this->argument('password') ?: Str::random(12);
    User::updateOrCreate(['email' => $this->argument('email')],
      ['name' => $this->option('name'), 'role' => 'superadmin', 'school_id' => null, 'password' => $pw]);
    $this->info('Super admin ready.');
    $this->line('  Login:    '.$this->argument('email'));
    $this->line('  Password: '.$pw);
    return 0;
  }
}
