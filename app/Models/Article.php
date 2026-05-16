<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Article extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'code',
        'designation',
        'barcode',
        'unitWeightKg',
        'unitVolumeM3',
        'minStock',
        'safetyStock',
        'valuationMethod',
        'lotManaged',
        'expiryManaged',
    ];

    protected $casts = [
        'unitWeightKg' => 'decimal:3',
        'unitVolumeM3' => 'decimal:3',
        'minStock' => 'integer',
        'safetyStock' => 'integer',
        'lotManaged' => 'boolean',
        'expiryManaged' => 'boolean',
    ];

    
    public function stockUnits()
{
    return $this->hasMany(StockUnit::class);
}
public function orderLines()
{
    return $this->hasMany(OrderLine::class);
}

}
