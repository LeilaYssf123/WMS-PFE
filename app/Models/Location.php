<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Location extends Model
{
     use HasFactory;

    protected $fillable = [
        'zone_id', 'address', 'type',
        'maxWeightKg', 'maxVolumeM3', 'currentStatus'
    ];

    public function zone()
    {
        return $this->belongsTo(Zone::class);
    }
    
    public function stockUnits()
{
    return $this->hasMany(StockUnit::class);
}

}
