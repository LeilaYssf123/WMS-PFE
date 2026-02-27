<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePackageRequest;
use App\Http\Requests\UpdatePackageRequest;
use Illuminate\Http\Request;
use App\Models\CustomerOrder;
use App\Models\Document;
use App\Models\Package;

class PackageController extends Controller
{
    
    // Liste des packages d'une commande
    public function indexByOrder($orderId)
    {
        $order = CustomerOrder::findOrFail($orderId);

        return response()->json(
            Package::where('customer_order_id', $order->id)
                ->orderByDesc('id')
                ->get()
        );
    }

    // Créer package pour une commande
    public function store(StorePackageRequest $request, $orderId)
    {
        $order = CustomerOrder::findOrFail($orderId);

        // recommandé: on crée des colis quand la commande est READY_TO_SHIP ou PREPARING
        if (!in_array($order->status, ['PREPARING','READY_TO_SHIP','CONFIRMED'], true)) {
            return response()->json(['message' => 'You can create packages only when order is CONFIRMED/PREPARING/READY_TO_SHIP'], 422);
        }

        $nextId = (Package::max('id') ?? 0) + 1;
        $number = 'PKG-' . str_pad((string)$nextId, 5, '0', STR_PAD_LEFT);

        $pkg = Package::create(array_merge(
            $request->validated(),
            [
                'number' => $number,
                'customer_order_id' => $order->id,
                'status' => 'CREATED',
            ]
        ));

        return response()->json($pkg, 201);
    }

    public function show($id)
    {
        return response()->json(
            Package::with(['order','documents'])->findOrFail($id)
        );
    }

    public function update(UpdatePackageRequest $request, $id)
    {
        $pkg = Package::findOrFail($id);

        // si déjà SHIPPED => pas de modification
        if ($pkg->status === 'SHIPPED') {
            return response()->json(['message' => 'Cannot update shipped package'], 422);
        }

        $pkg->update($request->validated());
        return response()->json($pkg);
    }

    public function destroy($id)
    {
        $pkg = Package::findOrFail($id);

        if ($pkg->status !== 'CREATED') {
            return response()->json(['message' => 'You can delete package only when status is CREATED'], 422);
        }

        $pkg->delete();
        return response()->json(['message' => 'Deleted successfully']);
    }

    // ✅ Générer étiquette (Document polymorphique)
    public function generateLabel($id)
    {
        $pkg = Package::findOrFail($id);

        $number = 'DOC-' . str_pad((string)((Document::max('id') ?? 0) + 1), 5, '0', STR_PAD_LEFT);

        $doc = $pkg->documents()->create([
            'number' => $number,
            'type' => 'PACKAGE_LABEL',
            'file_path' => null,
            'emailed' => false,
            'created_by' => auth()->id(),
        ]);

        return response()->json($doc, 201);
    }
}
