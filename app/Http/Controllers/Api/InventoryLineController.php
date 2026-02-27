<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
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
            InventoryLine::with(['article','location'])
                ->where('inventory_id', $inv->id)
                ->orderByDesc('id')
                ->paginate(10)
        );
    }

    // ajouter une ligne (calcule expected automatiquement)
    public function store(StoreInventoryLineRequest $request, $inventoryId)
    {
        $inv = Inventory::findOrFail($inventoryId);

        if (!in_array($inv->status, ['DRAFT','IN_PROGRESS'], true)) {
            return response()->json(['message' => 'Cannot add lines to validated inventory'], 422);
        }

        $data = $request->validated();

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
    }

    // modifier counted qty
    public function update(UpdateInventoryLineRequest $request, $lineId)
    {
        $line = InventoryLine::findOrFail($lineId);
        $inv = Inventory::findOrFail($line->inventory_id);

        if ($inv->status !== 'IN_PROGRESS') {
            return response()->json(['message' => 'You can update counted_qty only when inventory is IN_PROGRESS'], 422);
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
            return response()->json(['message' => 'You can delete lines only when inventory is DRAFT'], 422);
        }

        $line->delete();
        return response()->json(['message' => 'Deleted successfully']);
    }
}
