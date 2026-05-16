<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Warehouse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class WarehouseController extends Controller
{
    public function index()
    {
        return response()->json(Warehouse::orderBy('id','desc')->get());
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
           'code' => ['required', 'string', 'max:50', 'unique:warehouses,code'],
           'name' => ['required', 'string', 'max:255'],
           'address' => ['nullable', 'string', 'max:255'],
           'latitude' => ['nullable', 'numeric'],
           'longitude' => ['nullable', 'numeric'],
        ]);

        $warehouse = Warehouse::create($validated);
        return response()->json($warehouse, 201);
    }

    public function show(Warehouse $warehouse)
    {
        return response()->json($warehouse);
    }

    public function update(Request $request, Warehouse $warehouse)
{
    $validated = $request->validate([
        'code' => ['required', 'string', 'max:50', 'unique:warehouses,code,' . $warehouse->id],
        'name' => ['required', 'string', 'max:255'],
        'address' => ['nullable', 'string', 'max:255'],
        'latitude' => ['nullable', 'numeric'],
        'longitude' => ['nullable', 'numeric'],
    ]);

    $warehouse->update($validated);
    return response()->json($warehouse);
}

    public function destroy(Warehouse $warehouse)
{
    $warehouse->delete();

    return response()->json([
        'message' => 'Entrepôt archivé'
    ]);
}

    public function trashed()
{
    return response()->json(
        Warehouse::onlyTrashed()
            ->orderByDesc('deleted_at')
            ->get()
    );
}

public function restore($id)
{
    $warehouse = Warehouse::onlyTrashed()->findOrFail($id);
    $warehouse->restore();

    return response()->json([
        'message' => 'Entrepôt restauré avec succès',
        'warehouse' => $warehouse
    ]);
}
}