<?php

namespace App\Http\Controllers\Api;

use App\Enums\DocumentType;
use App\Http\Controllers\Controller;
use App\Http\Requests\StorePackageRequest;
use App\Http\Requests\UpdatePackageRequest;
use App\Models\CustomerOrder;
use App\Models\Package;
use App\Services\DocumentService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class PackageController extends Controller
{
    public function __construct(
        private DocumentService $documentService
    ) {}

    public function indexByOrder($orderId)
    {
        $order = CustomerOrder::findOrFail($orderId);

        return response()->json(
            Package::with('documents')
                ->where('customer_order_id', $order->id)
                ->orderByDesc('id')
                ->get()
        );
    }

    public function store(StorePackageRequest $request, $orderId)
    {
        $order = CustomerOrder::findOrFail($orderId);

        if (!in_array($order->status, ['CONFIRMED', 'PREPARING', 'READY_TO_SHIP'], true)) {
            return response()->json([
                'message' => 'You can create packages only when order is CONFIRMED/PREPARING/READY_TO_SHIP'
            ], 422);
        }

        $nextId = (Package::max('id') ?? 0) + 1;
        $number = 'PKG-' . str_pad((string) $nextId, 5, '0', STR_PAD_LEFT);

        $validated = $request->validated();

        $pkg = Package::create([
            'number' => $number,
            'customer_order_id' => $order->id,
            'weightKg' => $validated['weightKg'] ?? null,
            'volumeM3' => $validated['volumeM3'] ?? null,
            'status' => 'CREATED',
        ]);

        return response()->json($pkg, 201);
    }

    public function show($id)
    {
        return response()->json(
            Package::with(['order', 'documents'])->findOrFail($id)
        );
    }

    public function update(UpdatePackageRequest $request, $id)
    {
        $pkg = Package::findOrFail($id);
        $data = $request->validated();

        if (isset($data['status'])) {
            $newStatus = $data['status'];

            $allowedTransitions = [
                'CREATED' => ['PACKED'],
                'PACKED' => ['SHIPPED'],
                'SHIPPED' => ['IN_TRANSIT'],
                'IN_TRANSIT' => ['DELIVERED'],
                'DELIVERED' => [],
            ];

            if (!in_array($newStatus, $allowedTransitions[$pkg->status] ?? [], true)) {
                return response()->json([
                    'message' => "Invalid package status transition from {$pkg->status} to {$newStatus}"
                ], 422);
            }

            $pkg->update([
                'status' => $newStatus
            ]);

            return response()->json($pkg);
        }

        if (!in_array($pkg->status, ['CREATED', 'PACKED'], true)) {
            return response()->json([
                'message' => 'Package can be edited only when CREATED or PACKED'
            ], 422);
        }

        $pkg->update($data);

        return response()->json($pkg);
    }

    public function destroy($id)
    {
        $pkg = Package::findOrFail($id);

        if ($pkg->status !== 'CREATED') {
            return response()->json([
                'message' => 'You can delete package only when status is CREATED'
            ], 422);
        }

        $pkg->delete();

        return response()->json([
            'message' => 'Deleted successfully'
        ]);
    }

    public function generateLabel($id)
    {
        $pkg = Package::with(['order', 'documents'])->findOrFail($id);

        $existing = $this->documentService->getExistingDocument(
            $pkg,
            DocumentType::PACKAGE_LABEL
        );

        if ($existing && $existing->file_path) {
            return response()->json([
                'url' => $existing->url,
                'document' => $existing,
                'message' => 'Label déjà existant'
            ]);
        }

        $number = $this->documentService->nextNumber('LBL');

        $frontendUrl = 'http://172.20.10.6:4200/#';
        $qrUrl = $frontendUrl . '/customer-orders/' . $pkg->customer_order_id;

        $qr = base64_encode(
            QrCode::format('svg')
                ->size(180)
                ->margin(1)
                ->generate($qrUrl)
        );

        $pdf = Pdf::loadView('pdf.package-label', [
            'package' => $pkg,
            'number' => $number,
            'date' => now()->format('Y-m-d'),
            'qr' => $qr,
        ]);

        $filePath = $this->documentService->storePdf(
            'labels',
            $number,
            $pdf->output()
        );

        $document = $this->documentService->createForEntity(
            $pkg,
            DocumentType::PACKAGE_LABEL,
            $filePath,
            $number,
            'Génération initiale de l’étiquette colis',
            true
        );

        return response()->json([
            'url' => $document->url,
            'document' => $document,
            'message' => 'Label généré'
        ], 201);
    }
}