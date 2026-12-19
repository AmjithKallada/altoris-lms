<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class SalesLead extends Model {
    protected $guarded = [];
    protected $casts = ['converted_at' => 'datetime'];
    public function converter() { return $this->belongsTo(User::class, 'converted_by'); }
    public function school() { return $this->belongsTo(School::class); }
}
