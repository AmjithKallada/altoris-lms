<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up(): void {
    Schema::table('schools', function (Blueprint $t) {
      $t->boolean('active')->default(true);          // super admin can suspend a school
      $t->string('plan')->default('trial');           // trial | basic | pro
      $t->date('expires_on')->nullable();             // subscription end; blank = no expiry
    });
  }
};
