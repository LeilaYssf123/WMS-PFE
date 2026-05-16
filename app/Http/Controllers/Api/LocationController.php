<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Location;
use Illuminate\Validation\Rule;
use Illuminate\Http\Request;

class LocationController extends Controller
{
    public function index()
    {
        return Location::with('zone')->orderByDesc('id')->get();
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'zone_id' => ['required', 'exists:zones,id'],
            'address' => ['required', 'string', 'max:100', 'unique:locations,address'],
            'type' => ['nullable', 'string', 'max:50'],
            'maxWeightKg' => ['nullable', 'numeric', 'min:0'],
            'maxVolumeM3' => ['nullable', 'numeric', 'min:0'],
            'currentStatus' => ['nullable', 'string', 'max:30'],
        ]);

        return response()->json(Location::create($data), 201);
    }

    public function show(Location $location)
    {
        return $location->load('zone');
    }

    public function update(Request $request, Location $location)
    {
        $data = $request->validate([
            'zone_id' => ['required', 'exists:zones,id'],
            'address' => ['required', 'string', 'max:100', Rule::unique('locations', 'address')->ignore($location->id)],
            'type' => ['nullable', 'string', 'max:50'],
            'maxWeightKg' => ['nullable', 'numeric', 'min:0'],
            'maxVolumeM3' => ['nullable', 'numeric', 'min:0'],
            'currentStatus' => ['nullable', 'string', 'max:30'],
        ]);

        $location->update($data);
        return $location;
    }

   public function destroy(Location $location)
{
    $location->delete();

    return response()->json([
        'message' => 'Emplacement archivé'
    ]);
}

    public function trashed()
{
    return response()->json(
        Location::onlyTrashed()
            ->with('zone')
            ->orderByDesc('deleted_at')
            ->get()
    );
}

public function restore($id)
{
    $location = Location::onlyTrashed()->findOrFail($id);
    $location->restore();

    return response()->json([
        'message' => 'Emplacement restauré avec succès',
        'location' => $location
    ]);
}
}