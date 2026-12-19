<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('company_tickets', function (Blueprint $t) {
            $t->foreignId('requested_package_id')->nullable()->constrained('packages')->nullOnDelete();
            $t->date('upgrade_effective_on')->nullable()->index();
            $t->timestamp('upgrade_approved_at')->nullable();
            $t->timestamp('upgrade_applied_at')->nullable();
        });
    }

    public function down(): void {
        Schema::table('company_tickets', function (Blueprint $t) {
            $t->dropConstrainedForeignId('requested_package_id');
            $t->dropIndex(['upgrade_effective_on']);
            $t->dropColumn(['upgrade_effective_on', 'upgrade_approved_at', 'upgrade_applied_at']);
        });
    }
};
