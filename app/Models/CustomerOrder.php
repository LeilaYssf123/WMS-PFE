<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CustomerOrder extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'number',
        'client_id',
        'order_date',
        'requested_delivery_date',
        'priority',
        'status',
    ];

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function lines()
    {
        return $this->hasMany(OrderLine::class);
    }

    public function documents()
    {
        return $this->morphMany(Document::class, 'documentable');
    }

    public function packages()
    {
        return $this->hasMany(Package::class);
    }

    public function allocations()
    {
        return $this->hasMany(OrderAllocation::class, 'customer_order_id');
    }
}