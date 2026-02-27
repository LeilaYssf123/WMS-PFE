<?php
namespace App\Services;


use App\Models\Inventory;
use App\Models\InventoryLine;
use App\Models\StockUnit;
use Illuminate\Support\Facades\DB;

class InventoryService
{
    /**
     * Calculer expected_qty pour une ligne (article + location)
     * 👉 Adapte la colonne quantité selon ton StockUnit.
     */
    public function computeExpectedQty(int $articleId, int $locationId): int
    {
        // OPTION 1 (si tu as une colonne "available_quantity")
        if (schema_has_column('stock_units', 'available_quantity')) {
            return (int) StockUnit::where('article_id', $articleId)
                ->where('location_id', $locationId)
                ->sum('available_quantity');
        }

        // OPTION 2 (si tu as "quantity")
        return (int) StockUnit::where('article_id', $articleId)
            ->where('location_id', $locationId)
            ->sum('quantity');
    }

    public function launch(Inventory $inventory, int $userId): Inventory
    {
        if ($inventory->status !== 'DRAFT') {
            throw new \RuntimeException("Only DRAFT inventory can be launched.");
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
            throw new \RuntimeException("Only IN_PROGRESS inventory can be validated.");
        }

        DB::transaction(function () use ($inventory, $userId) {

            $inventory->load('lines');

            foreach ($inventory->lines as $line) {
                $variance = $line->counted_qty - $line->expected_qty;

                $line->update([
                    'variance' => $variance,
                ]);

                if ($variance !== 0) {
                    $this->applyStockAdjustment($line, $variance);
                }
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
     * Appliquer l'ajustement stock.
     * variance > 0 : on ajoute stock
     * variance < 0 : on réduit stock
     */
    private function applyStockAdjustment(InventoryLine $line, int $variance): void
    {
        // On cherche un StockUnit existant, sinon on en crée un
        $su = StockUnit::firstOrCreate(
            [
                'article_id' => $line->article_id,
                'location_id' => $line->location_id,
            ],
            [
                // adapte selon tes colonnes obligatoires
                // 'status' => 'AVAILABLE',
                // 'lotNum' => null,
            ]
        );

        // Adapte la colonne quantité ici :
        if ($su->getAttributes() && array_key_exists('available_quantity', $su->getAttributes())) {
            $newQty = max(0, (int)$su->available_quantity + $variance);
            $su->available_quantity = $newQty;
            $su->save();
            return;
        }

        // fallback "quantity"
        $newQty = max(0, (int)$su->quantity + $variance);
        $su->quantity = $newQty;
        $su->save();
    }
}

/**
 * Petit helper: vérifier colonne existante (simple).
 * Si tu préfères, tu peux enlever et adapter manuellement.
 */
function schema_has_column(string $table, string $column): bool
{
    return \Illuminate\Support\Facades\Schema::hasColumn($table, $column);
}