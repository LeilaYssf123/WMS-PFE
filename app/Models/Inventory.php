<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Document;

class Inventory extends Model
{
      use SoftDeletes;
  protected $fillable = [
        'number',
        'type',
        'start_date',
        'status',
        'warehouse_id',
        'launched_by',
        'validated_by',
        'launched_at',
        'validated_at'
    ];

    public function lines()
    {
        return $this->hasMany(InventoryLine::class);
    }

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function launchedBy()
    {
        return $this->belongsTo(User::class, 'launched_by');
    }

    public function validatedBy()
    {
        return $this->belongsTo(User::class, 'validated_by');
    }

public function documents()
{
    return $this->morphMany(Document::class, 'documentable');
}

public function launchedByUser()
{
    return $this->belongsTo(User::class, 'launched_by');
}

public function validatedByUser()
{
    return $this->belongsTo(User::class, 'validated_by');
}
}
