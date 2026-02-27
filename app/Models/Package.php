<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Package extends Model
{
      protected $fillable = [
        'number',
        'customer_order_id',
        'weightKg',
        'volumeM3',
        'status',
    ];

    public function order()
    {
        return $this->belongsTo(CustomerOrder::class, 'customer_order_id');
    }

    // ✅ documents polymorphiques
    public function documents()
    {
        return $this->morphMany(Document::class, 'documentable');
    }
}
