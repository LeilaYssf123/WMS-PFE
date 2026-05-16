<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class InventoryLine extends Model
{

  use SoftDeletes;
   protected $fillable = [
        'inventory_id',
        'article_id',
        'location_id',
        'expected_qty',
        'counted_qty',
        'variance'
    ];

    public function inventory()
    {
        return $this->belongsTo(Inventory::class);
    }

    public function article()
    {
        return $this->belongsTo(Article::class);
    }

    public function location()
    {
        return $this->belongsTo(Location::class);
    }
}
