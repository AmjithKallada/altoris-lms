<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class CompanyTicket extends Model {
  protected $guarded = [];
  protected $casts = ['first_response_at' => 'datetime', 'upgrade_effective_on' => 'date',
    'upgrade_approved_at' => 'datetime', 'upgrade_applied_at' => 'datetime'];
  public function requestedPackage() { return $this->belongsTo(Package::class, 'requested_package_id'); }
  public function replies() { return $this->hasMany(CompanyTicketReply::class, 'ticket_id'); }
  public function school() { return $this->belongsTo(School::class); }
  public function classroom() { return $this->belongsTo(Classroom::class)->withoutGlobalScope('school'); }
  public function creator() { return $this->belongsTo(User::class, 'created_by'); }
}
