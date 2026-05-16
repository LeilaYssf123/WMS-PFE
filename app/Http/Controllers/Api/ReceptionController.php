<?php

namespace App\Http\Controllers\Api;

use App\Enums\DocumentType;
use App\Enums\ReceptionStatus;
use App\Http\Controllers\Controller;
use App\Models\Reception;
use App\Services\DocumentService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ReceptionController extends Controller
{
    public function __construct(
        private DocumentService $documentService
    ) {}

    public function index()
    {
        return response()->json(
            Reception::with(['supplier', 'quay', 'creator', 'lines.article'])
                ->orderBy('id', 'desc')
                ->get()
        );
    }

    public function store(Request $request)
    {
        $user = $request->user();

        if (!$user) {
            return response()->json([
                'message' => 'Utilisateur non authentifié.'
            ], 401);
        }

        $data = $request->validate([
            'number'           => ['required', 'string', 'max:50', 'unique:receptions,number'],
            'expected_date'    => ['required', 'date'],
            'arrival_date'     => ['nullable', 'date'],
            'truck_plate'      => ['nullable', 'string', 'max:50'],
            'supplier_id'      => ['required', 'exists:suppliers,id'],
            'quay_location_id' => ['nullable', 'exists:locations,id'],
        ]);

        $data['created_by'] = $user->id;
        $data['status'] = ReceptionStatus::PLANNED->value;

        $reception = Reception::create($data);

        return response()->json(
            $reception->load(['supplier', 'quay', 'creator', 'lines.article']),
            201
        );
    }

public function show($id)
{
    $reception = Reception::with([
        'supplier',
        'quay',
        'creator',
        'lines.article'
    ])->findOrFail($id);

    return response()->json($reception);
}
    public function update(Request $request, Reception $reception)
    {
        if ($this->isLocked($reception)) {
            return response()->json([
                'message' => 'Réception clôturée ou annulée. Modification interdite.'
            ], 422);
        }

        $data = $request->validate([
            'number'           => ['sometimes', 'string', 'max:50', Rule::unique('receptions', 'number')->ignore($reception->id)],
            'expected_date'    => ['sometimes', 'date'],
            'arrival_date'     => ['sometimes', 'nullable', 'date'],
            'truck_plate'      => ['sometimes', 'nullable', 'string', 'max:50'],
            'supplier_id'      => ['sometimes', 'exists:suppliers,id'],
            'quay_location_id' => ['sometimes', 'nullable', 'exists:locations,id'],
        ]);

        $reception->update($data);

        return response()->json(
            $reception->fresh()->load(['supplier', 'quay', 'creator', 'lines.article'])
        );
    }

  public function destroy(Reception $reception)
{
    if ($this->isLocked($reception)) {
        return response()->json([
            'message' => 'Réception clôturée ou annulée. Suppression interdite.'
        ], 422);
    }

    if ($reception->lines()->exists()) {
        return response()->json([
            'message' => 'Impossible de supprimer une réception qui contient déjà des lignes.'
        ], 422);
    }

    $reception->delete();

    return response()->json([
        'message' => 'Réception archivée'
    ]);
}

    public function markAtQuay(Reception $reception)
    {
        if ($this->isLocked($reception)) {
            return response()->json([
                'message' => 'Réception clôturée ou annulée.'
            ], 422);
        }

        if ($this->statusValue($reception) !== ReceptionStatus::PLANNED->value) {
            return response()->json([
                'message' => 'Seule une réception PLANNED peut passer à AT_QUAY.'
            ], 422);
        }

        $reception->update([
            'status' => ReceptionStatus::AT_QUAY->value
        ]);

        return response()->json([
            'message' => 'Réception passée à AT_QUAY.',
            'data' => $reception->fresh()->load(['supplier', 'quay', 'creator', 'lines.article'])
        ]);
    }

    public function startProcessing(Reception $reception)
    {
        if ($this->isLocked($reception)) {
            return response()->json([
                'message' => 'Réception clôturée ou annulée.'
            ], 422);
        }

        $status = $this->statusValue($reception);

        if (!in_array($status, [
            ReceptionStatus::PLANNED->value,
            ReceptionStatus::AT_QUAY->value,
        ], true)) {
            return response()->json([
                'message' => 'Seule une réception PLANNED ou AT_QUAY peut passer à IN_PROGRESS.'
            ], 422);
        }

        $reception->update([
            'status' => ReceptionStatus::IN_PROGRESS->value
        ]);

        return response()->json([
            'message' => 'Réception passée à IN_PROGRESS.',
            'data' => $reception->fresh()->load(['supplier', 'quay', 'creator', 'lines.article'])
        ]);
    }

    public function complete(Reception $reception)
    {
        if ($this->isLocked($reception)) {
            return response()->json([
                'message' => 'Réception déjà clôturée ou annulée.'
            ], 422);
        }

        if (!$reception->lines()->exists()) {
            return response()->json([
                'message' => 'Impossible de clôturer une réception sans lignes.'
            ], 422);
        }

        $hasGap = $reception->lines()
            ->where(function ($query) {
                $query->whereColumn('accepted_qty', '<', 'expected_qty')
                    ->orWhereColumn('received_qty', '<', 'expected_qty')
                    ->orWhere('difference', '>', 0);
            })
            ->exists();

        $finalStatus = $hasGap
            ? ReceptionStatus::PARTIAL->value
            : ReceptionStatus::COMPLETED->value;

        $reception->update([
            'status' => $finalStatus
        ]);

        return response()->json([
            'message' => "Réception clôturée avec le statut {$finalStatus}.",
            'data' => $reception->fresh()->load(['supplier', 'quay', 'creator', 'lines.article'])
        ]);
    }

    public function cancel(Reception $reception)
    {
        if ($this->isLocked($reception)) {
            return response()->json([
                'message' => 'Réception déjà clôturée ou annulée.'
            ], 422);
        }

        $reception->update([
            'status' => ReceptionStatus::CANCELLED->value
        ]);

        return response()->json([
            'message' => 'Réception annulée.',
            'data' => $reception->fresh()->load(['supplier', 'quay', 'creator', 'lines.article'])
        ]);
    }

    public function generateReceptionNote(Reception $reception)
    {
        $reception->load([
            'supplier',
            'quay',
            'creator',
            'lines.article',
            'documents',
        ]);

        $existing = $this->documentService->getExistingDocument(
            $reception,
            DocumentType::BON_RECEPTION
        );

        if ($existing && $existing->file_path) {
            return response()->json([
                'message' => 'Bon de réception déjà existant',
                'url' => $existing->url,
                'document' => $existing,
            ]);
        }

        $number = $this->documentService->nextNumber('BR');

        $pdf = Pdf::loadView('pdf.reception-note', [
            'reception' => $reception,
            'number' => $number,
            'date' => now()->format('Y-m-d'),
        ]);

        $filePath = $this->documentService->storePdf(
            'reception-notes',
            $number,
            $pdf->output()
        );

        $document = $this->documentService->createForEntity(
            $reception,
            DocumentType::BON_RECEPTION,
            $filePath,
            $number,
            'Génération initiale du bon de réception',
            true
        );

        return response()->json([
            'message' => 'Bon de réception généré',
            'url' => $document->url,
            'document' => $document,
        ], 201);
    }

    private function statusValue(Reception $reception): string
    {
        return $reception->status instanceof ReceptionStatus
            ? $reception->status->value
            : (string) $reception->status;
    }

    private function isLocked(Reception $reception): bool
    {
        return in_array($this->statusValue($reception), [
            ReceptionStatus::COMPLETED->value,
            ReceptionStatus::PARTIAL->value,
            ReceptionStatus::CANCELLED->value,
        ], true);
    }

    public function trashed()
{
    return response()->json(
        Reception::onlyTrashed()
            ->with(['supplier', 'quay', 'creator', 'lines.article'])
            ->orderByDesc('deleted_at')
            ->get()
    );
}

public function restore($id)
{
    $reception = Reception::onlyTrashed()->findOrFail($id);
    $reception->restore();

    return response()->json([
        'message' => 'Réception restaurée avec succès',
        'reception' => $reception->load(['supplier', 'quay', 'creator', 'lines.article'])
    ]);
}
}