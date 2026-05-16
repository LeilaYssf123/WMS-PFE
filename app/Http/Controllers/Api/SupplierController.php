<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SupplierController extends Controller
{
    public function index()
    {
        return response()->json(Supplier::orderBy('id','desc')->get());
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'code' => ['required','string','max:50','unique:suppliers,code'],
            'name' => ['required','string','max:255'],
            'contact_name' => ['nullable','string','max:255'],
            'email' => ['nullable','email','max:255'],
        ]);

        $supplier = Supplier::create($validated);
        return response()->json($supplier, 201);
    }

    public function show(Supplier $supplier)
    {
        return response()->json($supplier);
    }

    public function update(Request $request, Supplier $supplier)
    {
        $validated = $request->validate([
            'code' => ['required','string','max:50', Rule::unique('suppliers','code')->ignore($supplier->id)],
            'name' => ['required','string','max:255'],
            'contact_name' => ['nullable','string','max:255'],
            'email' => ['nullable','email','max:255'],
        ]);

        $supplier->update($validated);
        return response()->json($supplier);
    }

    public function destroy(Supplier $supplier)
{
    $supplier->delete();

    return response()->json([
        'message' => 'Fournisseur archivé'
    ]);
}

    public function trashed()
{
    return response()->json(
        Supplier::onlyTrashed()
            ->orderByDesc('deleted_at')
            ->get()
    );
}

public function restore($id)
{
    $supplier = Supplier::onlyTrashed()->findOrFail($id);
    $supplier->restore();

    return response()->json([
        'message' => 'Fournisseur restauré avec succès',
        'supplier' => $supplier
    ]);
}
}