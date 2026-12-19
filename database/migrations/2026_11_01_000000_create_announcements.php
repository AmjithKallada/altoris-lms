<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up(): void {
    Schema::create('announcements', function (Blueprint $t) {
      $t->id();
      $t->foreignId('school_id')->nullable()->index();      // null = platform-wide (from the super admin)
      $t->foreignId('user_id')->nullable();
      $t->string('title'); $t->text('body');
      $t->string('type')->default('info');                   // info | important | maintenance
      $t->string('audience')->default('staff');              // admins | staff | students | everyone
      $t->string('institution_type')->nullable();            // platform notices only: school | college | tuition | null = all
      $t->boolean('pinned')->default(false);
      $t->date('expires_on')->nullable();
      $t->timestamps();
    });
    Schema::create('announcement_reads', function (Blueprint $t) {
      $t->id(); $t->foreignId('announcement_id')->index(); $t->foreignId('user_id')->index(); $t->timestamps();
      $t->unique(['announcement_id', 'user_id']);
    });
  }
};
