<?php

namespace App\Services;

use App\Models\Inventory;
use App\Models\InventoryLine;
use App\Models\StockUnit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class InventoryService
{
    /**
     * Calculer la quantité théorique pour un article + emplacement.
     */
    public function computeExpectedQty(int $articleId, int $locationId): int
    {
        if (Schema::hasColumn('stock_units', 'available_quantity')) {
            return (int) StockUnit::where('article_id', $articleId)
                ->where('location_id', $locationId)
                ->sum('available_quantity');
        }

        return (int) StockUnit::where('article_id', $articleId)
            ->where('location_id', $locationId)
            ->sum('quantity');
    }

    public function launch(Inventory $inventory, int $userId): Inventory
    {
        if ($inventory->status !== 'DRAFT') {
            throw new \RuntimeException('Only DRAFT inventory can be launched.');
        }

        $inventory->update([
            'status' => 'IN_PROGRESS',
            'launched_by' => $userId,
            'launched_at' => now(),
        ]);

        return $inventory->refresh();
    }

    public function validate(Inventory $inventory, int $userId): Inventory
    {
        if ($inventory->status !== 'IN_PROGRESS') {
            throw new \RuntimeException('Only IN_PROGRESS inventory can be validated.');
        }

        DB::transaction(function () use ($inventory, $userId) {
            $inventory->load('lines');

            foreach ($inventory->lines as $line) {
                $variance = (int) $line->counted_qty - (int) $line->expected_qty;

                $line->update([
                    'variance' => $variance,
                ]);

                $this->applyStockAdjustment($line);
            }

            $inventory->update([
                'status' => 'VALIDATED',
                'validated_by' => $userId,
                'validated_at' => now(),
            ]);
        });

        return $inventory->refresh();
    }

    /**
     * Après validation, le stock réel doit devenir la quantité comptée.
     */
    private function applyStockAdjustment(InventoryLine $line): void
    {
        $su = StockUnit::where('article_id', $line->article_id)
            ->where('location_id', $line->location_id)
            ->first();

        if (!$su) {
            $data = [
                'article_id' => $line->article_id,
                'location_id' => $line->location_id,
            ];

            if (Schema::hasColumn('stock_units', 'available_quantity')) {
                $data['available_quantity'] = max(0, (int) $line->counted_qty);
            } else {
                $data['quantity'] = max(0, (int) $line->counted_qty);
            }

            if (Schema::hasColumn('stock_units', 'reservedQuantity')) {
                $data['reservedQuantity'] = 0;
            }

            if (Schema::hasColumn('stock_units', 'status')) {
                $data['status'] = 'AVAILABLE';
            }

            if (Schema::hasColumn('stock_units', 'entryDate')) {
                $data['entryDate'] = now()->toDateString();
            }

            if (Schema::hasColumn('stock_units', 'lotNumber')) {
                $data['lotNumber'] = null;
            }

            if (Schema::hasColumn('stock_units', 'expiryDate')) {
                $data['expiryDate'] = null;
            }

            StockUnit::create($data);
            return;
        }

        if (Schema::hasColumn('stock_units', 'available_quantity')) {
            $su->available_quantity = max(0, (int) $line->counted_qty);
        } else {
            $su->quantity = max(0, (int) $line->counted_qty);
        }

        $su->save();
    }
}