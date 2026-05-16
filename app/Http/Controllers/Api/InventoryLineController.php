<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Database\QueryException;
use App\Services\InventoryService;
use App\Models\InventoryLine;
use App\Models\Inventory;
use App\Http\Requests\UpdateInventoryLineRequest;
use App\Http\Requests\StoreInventoryLineRequest;

class InventoryLineController extends Controller
{
    public function __construct(private InventoryService $service) {}

    // liste des lignes d’un inventory
    public function index($inventoryId)
    {
        $inv = Inventory::findOrFail($inventoryId);

        return response()->json(
            InventoryLine::with(['article', 'location'])
                ->where('inventory_id', $inv->id)
                ->orderByDesc('id')
                ->paginate(10)
        );
    }

    // ajouter une ligne (calcule expected automatiquement)
    public function store(StoreInventoryLineRequest $request, $inventoryId)
    {
        $inv = Inventory::findOrFail($inventoryId);

        if (!in_array($inv->status, ['DRAFT', 'IN_PROGRESS'], true)) {
            return response()->json([
                'message' => 'Impossible d’ajouter des lignes à un inventaire déjà validé.'
            ], 422);
        }

        $data = $request->validated();

        // Vérification avant insertion pour éviter le message SQL brut
        $alreadyExists = InventoryLine::where('inventory_id', $inv->id)
            ->where('article_id', $data['article_id'])
            ->where('location_id', $data['location_id'])
            ->exists();

        if ($alreadyExists) {
            return response()->json([
                'message' => 'Cette ligne existe déjà pour cet article et cette location dans cet inventaire.'
            ], 422);
        }

        try {
            $expected = $this->service->computeExpectedQty($data['article_id'], $data['location_id']);
            $counted  = $data['counted_qty'] ?? 0;

            $line = InventoryLine::create([
                'inventory_id' => $inv->id,
                'article_id'   => $data['article_id'],
                'location_id'  => $data['location_id'],
                'expected_qty' => $expected,
                'counted_qty'  => $counted,
                'variance'     => $counted - $expected,
            ]);

            return response()->json($line, 201);

        } catch (QueryException $e) {
            // Fallback si jamais la contrainte SQL se déclenche quand même
            if ((int) $e->getCode() === 23000) {
                return response()->json([
                    'message' => 'Cette ligne existe déjà pour cet article et cette location dans cet inventaire.'
                ], 422);
            }

            return response()->json([
                'message' => 'Une erreur est survenue lors de l’ajout de la ligne d’inventaire.'
            ], 500);
        }
    }

    // modifier counted qty
    public function update(UpdateInventoryLineRequest $request, $lineId)
    {
        $line = InventoryLine::findOrFail($lineId);
        $inv = Inventory::findOrFail($line->inventory_id);

        if ($inv->status !== 'IN_PROGRESS') {
            return response()->json([
                'message' => 'La quantité comptée ne peut être modifiée que lorsque l’inventaire est en cours.'
            ], 422);
        }

        $counted = $request->validated()['counted_qty'];
        $expected = $line->expected_qty;

        $line->update([
            'counted_qty' => $counted,
            'variance' => $counted - $expected,
        ]);

        return response()->json($line);
    }

  public function destroy($lineId)
{
    $line = InventoryLine::findOrFail($lineId);
    $inv = Inventory::findOrFail($line->inventory_id);

    if ($inv->status !== 'DRAFT') {
        return response()->json([
            'message' => 'Les lignes ne peuvent être supprimées que lorsque l’inventaire est en brouillon.'
        ], 422);
    }

    $line->delete();

    return response()->json([
        'message' => 'Ligne inventaire archivée'
    ]);
}

    public function trashed()
{
    return response()->json(
        InventoryLine::onlyTrashed()
            ->with(['inventory', 'article', 'location'])
            ->orderByDesc('deleted_at')
            ->get()
    );
}

public function restore($id)
{
    $line = InventoryLine::onlyTrashed()->findOrFail($id);
    $line->restore();

    return response()->json([
        'message' => 'Ligne inventaire restaurée avec succès',
        'line' => $line->load(['inventory', 'article', 'location'])
    ]);
}
}