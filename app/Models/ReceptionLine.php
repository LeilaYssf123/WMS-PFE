<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ReceptionLine extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'reception_id',
        'article_id',
        'expected_qty',
        'received_qty',
        'accepted_qty',
        'difference'
    ];

    public function reception()
    {
        return $this->belongsTo(Reception::class);
    }

    public function article()
    {
        return $this->belongsTo(Article::class);
    }
}