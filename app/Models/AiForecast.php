<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AiForecast extends Model
{
    protected $fillable = [
        'article_id',
        'current_stock',
        'daily_average',
        'forecast_7_days',
        'forecast_30_days',
        'days_until_stockout',
        'recommended_quantity',
        'risk_level',
        'ai_comment',
    ];

    public function article()
    {
        return $this->belongsTo(Article::class);
    }
}