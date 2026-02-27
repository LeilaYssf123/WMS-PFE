<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CustomerOrder;
use App\Models\Document;
use Illuminate\Http\Request;

class DocumentController extends Controller
{
     // Liste globale documents
    public function index()
    {
        return response()->json(
            Document::orderByDesc('id')->paginate(10)
        );
    }

    // Générer un BL pour une commande (exemple)
    public function generateDeliveryNote($orderId)
    {
        $order = CustomerOrder::findOrFail($orderId);

        // numéro simple (tu peux améliorer)
        $number = 'DOC-' . str_pad((string)(Document::max('id') + 1), 5, '0', STR_PAD_LEFT);

        $doc = $order->documents()->create([
            'number' => $number,
            'type' => 'BON_LIVRAISON',
            'file_path' => null,
            'emailed' => false,
            'created_by' => auth()->id(), // si sanctum actif sinon null
        ]);

        return response()->json($doc, 201);
    }

    public function show($id)
    {
        $doc = Document::findOrFail($id);
        return response()->json($doc);
    }

    public function destroy($id)
    {
        $doc = Document::findOrFail($id);
        $doc->delete();
        return response()->json(['message' => 'Deleted successfully']);
    }
}
