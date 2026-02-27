<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Warehouse extends Model
{
   protected $fillable = ['code', 'name'];
   
   public function zones()
{
    return $this->hasMany(Zone::class);
}

}
