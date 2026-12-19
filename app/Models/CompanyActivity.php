<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class CompanyActivity extends Model {
  protected $guarded = [];
  public function actor() { return $this->belongsTo(User::class, 'actor_id'); }
  public static function log(string $action, string $description, ?string $type = null, ?int $id = null): void {
    static::create(['actor_id' => auth()->id(), 'action' => $action, 'description' => mb_substr($description, 0, 255),
      'subject_type' => $type, 'subject_id' => $id]);
  }
}
