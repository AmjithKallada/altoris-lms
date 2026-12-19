<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('website_content', function (Blueprint $t) {
            $t->id();
            $t->json('content');
            $t->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('website_content'); }
};
