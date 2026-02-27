<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\InventoryService;
use App\Models\Inventory;
use App\Http\Requests\StoreInventoryRequest;
use App\Http\Requests\UpdateInventoryRequest;
use Illuminate\Http\Request;

class InventoryController extends Controller
{
     public function __construct(private InventoryService $service) {}

    public function index()
    {
        return response()->json(
            Inventory::with('warehouse')
                ->orderByDesc('id')
                ->paginate(10)
        );
    }

    public function store(StoreInventoryRequest $request)
    {
        $inv = Inventory::create(array_merge(
            $request->validated(),
            ['status' => 'DRAFT']
        ));

        return response()->json($inv, 201);
    }

    public function show($id)
    {
        $inv = Inventory::with(['warehouse','lines.article','lines.location'])->findOrFail($id);
        return response()->json($inv);
    }

    public function update(UpdateInventoryRequest $request, $id)
    {
        $inv = Inventory::findOrFail($id);

        if ($inv->status !== 'DRAFT') {
            return response()->json(['message' => 'Only DRAFT inventory can be updated'], 422);
        }

        $inv->update($request->validated());
        return response()->json($inv);
    }

    public function destroy($id)
    {
        $inv = Inventory::findOrFail($id);

        if ($inv->status !== 'DRAFT') {
            return response()->json(['message' => 'Only DRAFT inventory can be deleted'], 422);
        }

        $inv->delete();
        return response()->json(['message' => 'Deleted successfully']);
    }

    // ✅ Action métier: launch
    public function launch(Request $request, $id)
    {
        $inv = Inventory::findOrFail($id);

        // si tu utilises auth: $userId = auth()->id();
        $userId = $request->user()?->id ?? 1; // fallback dev

        try {
            $inv = $this->service->launch($inv, $userId);
            return response()->json($inv);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    // ✅ Action métier: validate
    public function validateInventory(Request $request, $id)
    {
        $inv = Inventory::findOrFail($id);
        $userId = $request->user()?->id ?? 1;

        try {
            $inv = $this->service->validate($inv, $userId);
            return response()->json($inv);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }
}
