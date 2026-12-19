<?php

namespace App\Services;

use App\Models\{CompanyActivity, CompanyTicket, Package, School};
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PackageUpgrade
{
    public function approve(CompanyTicket $ticket, Package $package): void
    {
        DB::transaction(function () use ($ticket, $package) {
            $school = School::whereKey($ticket->school_id)->lockForUpdate()->firstOrFail();
            $ticket = CompanyTicket::whereKey($ticket->id)->lockForUpdate()->firstOrFail();
            if ($ticket->type !== 'service_enquiry' || !str_starts_with($ticket->subject, 'Package change request: ')
                || $ticket->upgrade_approved_at || $ticket->status === 'resolved' || !$package->active
                || $school->package_id == $package->id
                || ($ticket->requested_package_id && $ticket->requested_package_id != $package->id)) {
                throw ValidationException::withMessages(['package_id' => 'This package request cannot be approved.']);
            }
            if (CompanyTicket::where('school_id', $school->id)->whereNotNull('upgrade_approved_at')
                ->whereNull('upgrade_applied_at')->exists()) {
                throw ValidationException::withMessages(['package_id' => 'This school already has a scheduled upgrade.']);
            }
            $effective = $school->expires_on && $school->expires_on->gt(today()) ? $school->expires_on : today();
            $ticket->update(['requested_package_id' => $package->id, 'upgrade_effective_on' => $effective->toDateString(),
                'upgrade_approved_at' => now(), 'status' => 'in_progress']);
            CompanyActivity::log('package.approved', 'Package upgrade scheduled for '.$effective->toDateString(), 'ticket', $ticket->id);
            if ($effective->lte(today())) $this->applyLocked($school, $ticket, $package, $effective);
            PlatformCache::clear();
        });
    }

    private function applyLocked(School $school, CompanyTicket $ticket, Package $package, $effective): void
    {
        $expiry = $package->period === 'yearly' ? $effective->copy()->addYearNoOverflow() : $effective->copy()->addMonthNoOverflow();
        $school->update(['package_id' => $package->id, 'custom_price' => null, 'expires_on' => $expiry->toDateString()]);
        $ticket->update(['upgrade_applied_at' => now(), 'status' => 'resolved']);
        CompanyActivity::log('package.applied', 'Package upgraded to '.$package->name.'; expires '.$expiry->toDateString(), 'ticket', $ticket->id);
    }

    public function applyDue(?int $schoolId = null): void
    {
        $ids = CompanyTicket::whereNotNull('upgrade_approved_at')->whereNull('upgrade_applied_at')
            ->whereDate('upgrade_effective_on', '<=', today())->when($schoolId, fn ($q) => $q->where('school_id', $schoolId))
            ->pluck('id', 'school_id');
        foreach ($ids as $schoolKey => $id) {
            DB::transaction(function () use ($schoolKey, $id) {
                $school = School::whereKey($schoolKey)->lockForUpdate()->first();
                $ticket = CompanyTicket::whereKey($id)->lockForUpdate()->first();
                if (!$school || !$ticket || $ticket->upgrade_applied_at || !$ticket->upgrade_approved_at) return;
                $package = $ticket->requestedPackage;
                if (!$package) return;
                // A later manual extension moves the upgrade to the new payment date.
                if ($school->expires_on && $school->expires_on->gt($ticket->upgrade_effective_on)) {
                    $ticket->update(['upgrade_effective_on' => $school->expires_on->toDateString()]);
                    return;
                }
                $this->applyLocked($school, $ticket, $package, $ticket->upgrade_effective_on);
                PlatformCache::clear();
            });
        }
    }
}
