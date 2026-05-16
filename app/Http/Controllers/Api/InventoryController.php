<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\InventoryService;
use App\Models\Inventory;
use App\Http\Requests\StoreInventoryRequest;
use App\Http\Requests\UpdateInventoryRequest;
use Illuminate\Http\Request;
use App\Enums\DocumentType;
use App\Services\DocumentService;
use Barryvdh\DomPDF\Facade\Pdf;

class InventoryController extends Controller
{
    public function __construct(
        private InventoryService $service,
         private DocumentService $documentService) {}

    public function index()
    {
        $inventories = Inventory::with([
                'warehouse',
                'launchedByUser:id,name',
                'validatedByUser:id,name',
            ])
            ->orderByDesc('id')
            ->paginate(10);

        return response()->json($inventories);
    }

    public function store(StoreInventoryRequest $request)
    {
        $inv = Inventory::create(array_merge(
            $request->validated(),
            ['status' => 'DRAFT']
        ));

        $inv->load([
            'warehouse',
            'launchedByUser:id,name',
            'validatedByUser:id,name',
        ]);

        return response()->json($inv, 201);
    }

    public function show($id)
    {
        $inv = Inventory::with([
            'warehouse',
            'lines.article',
            'lines.location',
            'launchedByUser:id,name',
            'validatedByUser:id,name',
        ])->findOrFail($id);

        return response()->json($inv);
    }

    public function update(UpdateInventoryRequest $request, $id)
    {
        $inv = Inventory::findOrFail($id);

        if ($inv->status !== 'DRAFT') {
            return response()->json([
                'message' => 'Only DRAFT inventory can be updated'
            ], 422);
        }

        $inv->update($request->validated());

        $inv->load([
            'warehouse',
            'launchedByUser:id,name',
            'validatedByUser:id,name',
        ]);

        return response()->json($inv);
    }

   public function destroy($id)
{
    $inv = Inventory::findOrFail($id);

    if ($inv->status !== 'DRAFT') {
        return response()->json([
            'message' => 'Only DRAFT inventory can be deleted'
        ], 422);
    }

    $inv->delete();

    return response()->json([
        'message' => 'Inventaire archivé'
    ]);
}

    public function launch(Request $request, $id)
    {
        $inv = Inventory::findOrFail($id);

        $userId = $request->user()?->id ?? 1;

        try {
            $inv = $this->service->launch($inv, $userId);

            $inv->load([
                'warehouse',
                'launchedByUser:id,name',
                'validatedByUser:id,name',
            ]);

            return response()->json($inv);
        } catch (\RuntimeException $e) {
            return response()->json([
                'message' => $e->getMessage()
            ], 422);
        }
    }

    public function validateInventory(Request $request, $id)
    {
        $inv = Inventory::findOrFail($id);

        $userId = $request->user()?->id ?? 1;

        try {
            $inv = $this->service->validate($inv, $userId);

            $inv->load([
                'warehouse',
                'launchedByUser:id,name',
                'validatedByUser:id,name',
            ]);

            return response()->json($inv);
        } catch (\RuntimeException $e) {
            return response()->json([
                'message' => $e->getMessage()
            ], 422);
        }
    }

    public function generateInventoryReport(Inventory $inventory)
{
    $inventory->load([
        'warehouse',
        'lines.article',
        'lines.location',
        'launchedByUser:id,name',
        'validatedByUser:id,name',
        'documents',
    ]);

    $existing = $this->documentService->getExistingDocument(
        $inventory,
        DocumentType::INVENTORY_REPORT
    );

    if ($existing && $existing->file_path) {
        return response()->json([
            'message' => 'Rapport inventaire déjà existant',
            'url' => $existing->url,
            'document' => $existing,
        ]);
    }

    $number = $this->documentService->nextNumber('INV');

    $pdf = Pdf::loadView('pdf.inventory-report', [
        'inventory' => $inventory,
        'number' => $number,
        'date' => now()->format('Y-m-d'),
    ]);

    $filePath = $this->documentService->storePdf(
        'inventory-reports',
        $number,
        $pdf->output()
    );

    $document = $this->documentService->createForEntity(
        $inventory,
        DocumentType::INVENTORY_REPORT,
        $filePath,
        $number,
        'Génération initiale du rapport inventaire',
        true
    );

    return response()->json([
        'message' => 'Rapport inventaire généré',
        'url' => $document->url,
        'document' => $document,
    ], 201);
}
public function trashed()
{
    return response()->json(
        Inventory::onlyTrashed()
            ->with(['warehouse', 'launchedByUser:id,name', 'validatedByUser:id,name'])
            ->orderByDesc('deleted_at')
            ->get()
    );
}

public function restore($id)
{
    $inv = Inventory::onlyTrashed()->findOrFail($id);
    $inv->restore();

    return response()->json([
        'message' => 'Inventaire restauré avec succès',
        'inventory' => $inv->load(['warehouse', 'launchedByUser:id,name', 'validatedByUser:id,name'])
    ]);
}
}