<?php
namespace App\Models;

trait BelongsToSchool {
  protected static function bootBelongsToSchool(): void {
    static::addGlobalScope('school', function ($q) {
      if (request()->attributes->has('public_school_id')) {
        $q->where($q->getModel()->getTable().'.school_id', request()->attributes->get('public_school_id'));
      } elseif (auth()->check()) {
        $q->where($q->getModel()->getTable().'.school_id', auth()->user()->school_id);
      }
    });
    static::creating(function ($m) {
      if (!$m->school_id && auth()->check()) $m->school_id = auth()->user()->school_id;
    });
  }
}
