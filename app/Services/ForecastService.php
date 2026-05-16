<?php

namespace App\Services;

use App\Models\Article;
use App\Models\AiForecast;
use App\Models\OrderLine;
use Carbon\Carbon;

class ForecastService
{
    public function generateForecasts()
    {
        $articles = Article::all();

        foreach ($articles as $article) {

            $currentStock = $article->stockUnits()
                ->where('status', 'AVAILABLE')
                ->sum('quantity');

            $totalDemand30Days = OrderLine::where('article_id', $article->id)
                ->whereHas('order', function ($query) {
                    $query->whereIn('status', ['SHIPPED', 'DELIVERED'])
                        ->where('order_date', '>=', Carbon::now()->subDays(30));
                })
                ->sum('picked_qty');

            $dailyAverage = $totalDemand30Days / 30;

            $forecast7Days = round($dailyAverage * 7);
            $forecast30Days = round($dailyAverage * 30);

            $daysUntilStockout = $dailyAverage > 0
                ? floor($currentStock / $dailyAverage)
                : null;

            $safetyStock = $article->safetyStock ?? 10;

            $recommendedQuantity = max(
                0,
                round($forecast30Days + $safetyStock - $currentStock)
            );

            $riskLevel = $this->calculateRiskLevel($daysUntilStockout, $currentStock);

            $comment = $this->generateComment(
                $article->designation,
                $dailyAverage,
                $daysUntilStockout,
                $recommendedQuantity,
                $riskLevel
            );

            AiForecast::updateOrCreate(
                ['article_id' => $article->id],
                [
                    'current_stock' => $currentStock,
                    'daily_average' => round($dailyAverage, 2),
                    'forecast_7_days' => $forecast7Days,
                    'forecast_30_days' => $forecast30Days,
                    'days_until_stockout' => $daysUntilStockout,
                    'recommended_quantity' => $recommendedQuantity,
                    'risk_level' => $riskLevel,
                    'ai_comment' => $comment,
                ]
            );
        }

        return true;
    }

    private function calculateRiskLevel($daysUntilStockout, $currentStock)
    {
        if ($currentStock <= 0) return 'High';

        if ($daysUntilStockout !== null && $daysUntilStockout <= 7) return 'High';

        if ($daysUntilStockout !== null && $daysUntilStockout <= 15) return 'Medium';

        return 'Low';
    }

    private function generateComment($articleName, $dailyAverage, $daysUntilStockout, $recommendedQuantity, $riskLevel)
    {
        if ($dailyAverage == 0) {
            return "No recent demand detected for {$articleName}. Stock level is stable.";
        }

        if ($riskLevel === 'High') {
            return "{$articleName} has a high stockout risk. Estimated stockout in {$daysUntilStockout} days. Recommended reorder quantity: {$recommendedQuantity}.";
        }

        if ($riskLevel === 'Medium') {
            return "{$articleName} may require monitoring. Estimated stockout in {$daysUntilStockout} days.";
        }

        return "{$articleName} demand is stable. No urgent reorder required.";
    }
}