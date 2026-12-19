<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up(): void {
    Schema::table('schools', fn(Blueprint $t) => $t->unsignedTinyInteger('streak_grace')->default(2)); // slips forgiven per month
  }
};
