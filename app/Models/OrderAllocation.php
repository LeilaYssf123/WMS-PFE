<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderAllocation extends Model
{
    protected $fillable = [
        'customer_order_id',
        'order_line_id',
        'stock_unit_id',
        'qty_reserved',
        'qty_picked',
    ];

    public function order()
    {
        return $this->belongsTo(CustomerOrder::class, 'customer_order_id');
    }

    public function line()
    {
        return $this->belongsTo(OrderLine::class, 'order_line_id');
    }

    public function stockUnit()
    {
        return $this->belongsTo(StockUnit::class, 'stock_unit_id');
    }
}
