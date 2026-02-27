<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Zone extends Model
{
     use HasFactory;

    protected $fillable = ['warehouse_id', 'code', 'name', 'type'];

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class);
    }
    public function locations()
{
    return $this->hasMany(Location::class);
}

}
