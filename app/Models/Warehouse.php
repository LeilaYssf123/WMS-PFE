<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Warehouse extends Model
{
    protected $fillable = [
        'code',
        'name',
        'address',
        'latitude',
        'longitude'
    ];

    public function zones()
    {
        return $this->hasMany(Zone::class);
    }
}