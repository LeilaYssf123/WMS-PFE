<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Reception;
use App\Enums\ReceptionStatus;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ReceptionController extends Controller
{
    public function index()
    {
        return response()->json(
            Reception::with(['supplier', 'lines.article'])
                ->orderBy('id', 'desc')
                ->get()
        );
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'number'           => ['required', 'string', 'max:50', 'unique:receptions,number'],
            'expected_date'    => ['required', 'date'],
            'arrival_date'     => ['nullable', 'date'],
            'truck_plate'      => ['nullable', 'string', 'max:50'],
            'status'           => ['nullable', Rule::in(array_column(ReceptionStatus::cases(), 'value'))],
            'supplier_id'      => ['required', 'exists:suppliers,id'],
            'quay_location_id' => ['nullable', 'exists:locations,id'],
        ]);

        // ✅ créé par l'utilisateur connecté (token)
        $data['created_by'] = $request->user()->id;

        // ✅ status par défaut
        $data['status'] = $data['status'] ?? ReceptionStatus::PLANNED->value;

        $reception = Reception::create($data);

        return response()->json($reception->load(['supplier','lines.article']), 201);
    }

    public function show(Reception $reception)
    {
        return response()->json($reception->load(['supplier','lines.article']));
    }

    public function update(Request $request, Reception $reception)
    {
        $data = $request->validate([
            'number'           => ['sometimes', 'string', 'max:50', Rule::unique('receptions','number')->ignore($reception->id)],
            'expected_date'    => ['sometimes', 'date'],
            'arrival_date'     => ['sometimes', 'nullable', 'date'],
            'truck_plate'      => ['sometimes', 'nullable', 'string', 'max:50'],
            'status'           => ['sometimes', 'nullable', Rule::in(array_column(ReceptionStatus::cases(), 'value'))],
            'supplier_id'      => ['sometimes', 'exists:suppliers,id'],
            'quay_location_id' => ['sometimes', 'nullable', 'exists:locations,id'],
        ]);

        $reception->update($data);

        return response()->json($reception->load(['supplier','lines.article']));
    }

    public function destroy(Reception $reception)
    {
        $reception->delete();
        return response()->json(['message' => 'Réception supprimée']);
    }
}