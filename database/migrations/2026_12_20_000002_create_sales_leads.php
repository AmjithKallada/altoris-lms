<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('sales_leads', function (Blueprint $t) {
            $t->id();
            $t->string('name', 120);
            $t->string('email');
            $t->string('phone', 40)->nullable();
            $t->string('institution', 120)->nullable();
            $t->text('message');
            $t->string('status', 20)->default('new')->index();
            $t->foreignId('school_id')->nullable()->constrained('schools')->nullOnDelete();
            $t->foreignId('converted_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('converted_at')->nullable();
            $t->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('sales_leads'); }
};
