<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class CompanyTicket extends Model {
  protected $guarded = [];
  protected $casts = ['first_response_at' => 'datetime'];
  public function replies() { return $this->hasMany(CompanyTicketReply::class, 'ticket_id'); }
  public function school() { return $this->belongsTo(School::class); }
  public function classroom() { return $this->belongsTo(Classroom::class)->withoutGlobalScope('school'); }
  public function creator() { return $this->belongsTo(User::class, 'created_by'); }
}
