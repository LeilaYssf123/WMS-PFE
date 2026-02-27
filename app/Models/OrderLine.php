<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderLine extends Model
{
     protected $fillable = [
        'customer_order_id',
        'article_id',
        'requested_qty',
        'reserved_qty',
        'picked_qty',
    ];

    public function order()
    {
        return $this->belongsTo(CustomerOrder::class, 'customer_order_id');
    }

    public function article()
    {
        return $this->belongsTo(Article::class);
    }

    public function allocations()
{
    return $this->hasMany(OrderAllocation::class, 'order_line_id');
}
}
