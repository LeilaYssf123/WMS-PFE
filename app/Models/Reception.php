<?php

namespace App\Models;

use App\Enums\ReceptionStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
 use App\Models\Document;

class Reception extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'number',
        'expected_date',
        'arrival_date',
        'truck_plate',
        'status',
        'supplier_id',
        'created_by',
        'quay_location_id',
    ];

    protected $casts = [
        'expected_date' => 'date',
        'arrival_date'  => 'date',
        'status' => ReceptionStatus::class,
    ];

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function quay()
    {
        return $this->belongsTo(Location::class, 'quay_location_id');
    }

    public function lines()
    {
        return $this->hasMany(ReceptionLine::class);
    }

   

public function documents()
{
    return $this->morphMany(Document::class, 'documentable');
}

protected static function booted(): void
{
    static::deleting(function (Reception $reception) {
        $reception->documents()->delete();
    });
}
}