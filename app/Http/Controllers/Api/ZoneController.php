<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Zone;
use Illuminate\Validation\Rule;
use Illuminate\Http\Request;

class ZoneController extends Controller
{
   public function index()
    {
        return Zone::with('warehouse')->orderByDesc('id')->get();
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'warehouse_id' => ['required', 'exists:warehouses,id'],
            'code' => ['required', 'string', 'max:50', 'unique:zones,code'],
            'name' => ['required', 'string', 'max:255'],
            'type' => ['nullable', 'string', 'max:50'],
        ]);

        return response()->json(Zone::create($data), 201);
    }

    public function show(Zone $zone)
    {
        return $zone->load('warehouse');
    }

    public function update(Request $request, Zone $zone)
    {
        $data = $request->validate([
            'warehouse_id' => ['required', 'exists:warehouses,id'],
            'code' => ['required', 'string', 'max:50', Rule::unique('zones', 'code')->ignore($zone->id)],
            'name' => ['required', 'string', 'max:255'],
            'type' => ['nullable', 'string', 'max:50'],
        ]);

        $zone->update($data);
        return $zone;
    }

    public function destroy(Zone $zone)
{
    $zone->delete();

    return response()->json([
        'message' => 'Zone archivée'
    ]);
}

    public function trashed()
{
    return response()->json(
        Zone::onlyTrashed()
            ->with('warehouse')
            ->orderByDesc('deleted_at')
            ->get()
    );
}

public function restore($id)
{
    $zone = Zone::onlyTrashed()->findOrFail($id);
    $zone->restore();

    return response()->json([
        'message' => 'Zone restaurée avec succès',
        'zone' => $zone
    ]);
}
}