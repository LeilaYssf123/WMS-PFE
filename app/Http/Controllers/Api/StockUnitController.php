<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\StockUnit;
use Illuminate\Http\Request;

class StockUnitController extends Controller
{
    public function index()
    {
        return response()->json(
            StockUnit::with(['article', 'location'])->get()
        );
    }

    public function store(Request $request)
    {
         $data = $request->validate([
        'article_id'        => ['required', 'exists:articles,id'],
        'location_id'       => ['required', 'exists:locations,id'],
        'quantity'          => ['required', 'integer', 'min:0'],
        'reservedQuantity'  => ['nullable', 'integer', 'min:0'],
        'entryDate'         => ['nullable', 'date'],
        'lotNumber'         => ['nullable', 'string'],
        'expiryDate'        => ['nullable', 'date'],
        'status'            => ['nullable', 'string'],
    ]);

    $stockUnit = StockUnit::create($data);

    return response()->json($stockUnit, 201);
    }

    public function show(StockUnit $stockUnit)
    {
        return response()->json(
            $stockUnit->load(['article', 'location'])
        );
    }

    public function update(Request $request, StockUnit $stockUnit)
    {
        $data = $request->validate([
        'article_id'        => ['sometimes', 'exists:articles,id'],
        'location_id'       => ['sometimes', 'exists:locations,id'],
        'quantity'          => ['sometimes', 'integer', 'min:0'],
        'reservedQuantity'  => ['sometimes', 'nullable', 'integer', 'min:0'],
        'entryDate'         => ['sometimes', 'nullable', 'date'],
        'lotNumber'         => ['sometimes', 'nullable', 'string'],
        'expiryDate'        => ['sometimes', 'nullable', 'date'],
        'status'            => ['sometimes', 'nullable', 'string'],
    ]);

    $stockUnit->update($data);

    return response()->json($stockUnit);
    }

    public function destroy(StockUnit $stockUnit)
{
    $stockUnit->delete();

    return response()->json([
        'message' => 'Stock archivé'
    ]);
}

    public function trashed()
{
    return response()->json(
        StockUnit::onlyTrashed()
            ->with(['article', 'location'])
            ->orderByDesc('deleted_at')
            ->get()
    );
}

public function restore($id)
{
    $stockUnit = StockUnit::onlyTrashed()->findOrFail($id);
    $stockUnit->restore();

    return response()->json([
        'message' => 'Stock restauré avec succès',
        'stock_unit' => $stockUnit
    ]);
}
}
