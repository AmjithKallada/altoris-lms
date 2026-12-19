<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up(): void {
    Schema::table('schools', function (Blueprint $t) {
      $t->longText('emblem')->nullable();                       // uploaded emblem (data URI); null = built-in default
      $t->unsignedSmallInteger('emblem_size')->default(64);     // px on receipts / portal / pay page
      $t->longText('seal')->nullable();                         // uploaded paid seal (data URI); null = built-in default
      $t->unsignedSmallInteger('seal_size')->default(120);      // px
    });
  }
};
