<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ReceptionLine extends Model
{
    use HasFactory;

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
