<?php

namespace App\Http\Controllers\Api;

use App\Enums\DocumentType;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDocumentRequest;
use App\Models\CustomerOrder;
use App\Models\Document;
use App\Models\Package;
use App\Services\DocumentService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class DocumentController extends Controller
{
    public function __construct(
        private DocumentService $documentService
    ) {}

    public function index(Request $request)
    {
        $query = Document::with(['creator', 'documentable'])
            ->orderByDesc('id');

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('latest')) {
            $query->where('is_latest', filter_var($request->latest, FILTER_VALIDATE_BOOLEAN));
        }

        return response()->json([
    'data' => $query->get()
]);
    }

    public function show($id)
    {
        $doc = Document::with(['creator', 'documentable'])->findOrFail($id);

        return response()->json($doc);
    }

    public function orderDocuments($orderId)
    {
        $order = CustomerOrder::findOrFail($orderId);

        return response()->json(
            $order->documents()
                ->with(['creator', 'documentable'])
                ->orderByDesc('id')
                ->get()
        );
    }

    public function packageDocuments($packageId)
    {
        $package = Package::findOrFail($packageId);

        return response()->json(
            $package->documents()
                ->with(['creator', 'documentable'])
                ->orderByDesc('id')
                ->get()
        );
    }

    public function uploadForOrder(StoreDocumentRequest $request, $orderId)
    {
        $order = CustomerOrder::findOrFail($orderId);

        $document = $this->documentService->uploadForEntity(
            $order,
            $request->file('file'),
            DocumentType::from($request->type)
        );

        return response()->json([
            'message' => 'Document ajouté à la commande',
            'document' => $document,
            'url' => $document->url,
        ], 201);
    }

    public function uploadForPackage(StoreDocumentRequest $request, $packageId)
    {
        $package = Package::findOrFail($packageId);

        $document = $this->documentService->uploadForEntity(
            $package,
            $request->file('file'),
            DocumentType::from($request->type)
        );

        return response()->json([
            'message' => 'Document ajouté au colis',
            'document' => $document,
            'url' => $document->url,
        ], 201);
    }

    public function generateDeliveryNote($orderId)
    {
        $order = CustomerOrder::with([
            'client',
            'lines.article',
            'packages',
        ])->findOrFail($orderId);

        $existing = $this->documentService->getExistingDocument(
            $order,
            DocumentType::BON_LIVRAISON
        );

        if ($existing && $existing->file_path) {
            return response()->json([
                'message' => 'Bon de livraison déjà existant',
                'url' => $existing->url,
                'document' => $existing,
            ]);
        }

        return $this->createDeliveryNoteDocument(
            $order,
            'Génération initiale du bon de livraison'
        );
    }

    public function regenerateDeliveryNote($orderId)
    {
        $order = CustomerOrder::with([
            'client',
            'lines.article',
            'packages',
        ])->findOrFail($orderId);

        return $this->createDeliveryNoteDocument(
            $order,
            'Régénération du bon de livraison'
        );
    }

    private function createDeliveryNoteDocument(CustomerOrder $order, string $reason)
    {
        $number = $this->documentService->nextNumber('BL');

        $pdf = Pdf::loadView('pdf.delivery-note', [
            'order' => $order,
            'number' => $number,
            'date' => now()->format('Y-m-d'),
        ]);

        $filePath = $this->documentService->storePdf(
            'delivery-notes',
            $number,
            $pdf->output()
        );

        $document = $this->documentService->createForEntity(
            $order,
            DocumentType::BON_LIVRAISON,
            $filePath,
            $number,
            $reason,
            true
        );

        return response()->json([
            'message' => 'Bon de livraison généré',
            'url' => $document->url,
            'document' => $document,
        ], 201);
    }

    public function generatePickingList($orderId)
    {
        $order = CustomerOrder::with([
            'client',
            'lines.article',
            'allocations.line.article',
            'allocations.stockUnit.article',
            'allocations.stockUnit.location',
        ])->findOrFail($orderId);

        $existing = $this->documentService->getExistingDocument(
            $order,
            DocumentType::PICKING_LIST
        );

        if ($existing && $existing->file_path) {
            return response()->json([
                'message' => 'Liste de picking déjà existante',
                'url' => $existing->url,
                'document' => $existing,
            ]);
        }

        return $this->createPickingListDocument(
            $order,
            'Génération initiale de la picking list'
        );
    }

    public function regeneratePickingList($orderId)
    {
        $order = CustomerOrder::with([
            'client',
            'lines.article',
            'allocations.line.article',
            'allocations.stockUnit.article',
            'allocations.stockUnit.location',
        ])->findOrFail($orderId);

        return $this->createPickingListDocument(
            $order,
            'Régénération de la picking list'
        );
    }

    private function createPickingListDocument(CustomerOrder $order, string $reason)
    {
        $number = $this->documentService->nextNumber('PICK');

        $pdf = Pdf::loadView('pdf.picking-list', [
            'order' => $order,
            'number' => $number,
            'date' => now()->format('Y-m-d'),
        ]);

        $filePath = $this->documentService->storePdf(
            'picking-lists',
            $number,
            $pdf->output()
        );

        $document = $this->documentService->createForEntity(
            $order,
            DocumentType::PICKING_LIST,
            $filePath,
            $number,
            $reason,
            true
        );

        return response()->json([
            'message' => 'Liste de picking générée',
            'url' => $document->url,
            'document' => $document,
        ], 201);
    }

    public function destroy($id)
    {
        $doc = Document::findOrFail($id);

        if (!$this->documentService->canDelete($doc)) {
            return response()->json([
                'message' => 'Ce document est critique ou dernière version officielle. Il ne peut pas être supprimé.'
            ], 422);
        }

        $this->documentService->deletePhysicalFile($doc);

        $doc->delete();

        return response()->json([
            'message' => 'Document supprimé avec succès'
        ]);
    }
}