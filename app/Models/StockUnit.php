<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class StockUnit extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'article_id',
        'location_id',
        'quantity',
        'reservedQuantity',
        'entryDate',
        'lotNumber',
        'expiryDate',
        'status',
    ];

    protected $casts = [
        'entryDate' => 'date',
        'expiryDate' => 'date',
    ];

    public function article()
    {
        return $this->belongsTo(Article::class);
    }

    public function location()
    {
        return $this->belongsTo(Location::class);
    }

    public function allocations()
    {
        return $this->hasMany(OrderAllocation::class, 'stock_unit_id');
    }
}