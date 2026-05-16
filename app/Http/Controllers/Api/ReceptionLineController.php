<?php

namespace App\Http\Controllers\Api;

use App\Enums\ReceptionStatus;
use App\Http\Controllers\Controller;
use App\Models\Reception;
use App\Models\ReceptionLine;
use Illuminate\Http\Request;

class ReceptionLineController extends Controller
{
    public function index(Request $request)
    {
        $query = ReceptionLine::with(['reception', 'article'])
            ->orderBy('id', 'desc');

        if ($request->filled('reception_id')) {
            $query->where('reception_id', $request->reception_id);
        }

        return response()->json($query->get());
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'reception_id' => ['required', 'exists:receptions,id'],
            'article_id'   => ['required', 'exists:articles,id'],
            'expected_qty' => ['required', 'integer', 'min:0'],
            'received_qty' => ['nullable', 'integer', 'min:0'],
            'accepted_qty' => ['nullable', 'integer', 'min:0'],
        ]);

        $reception = Reception::findOrFail($data['reception_id']);

        if ($this->isLocked($reception)) {
            return response()->json([
                'message' => 'Impossible d’ajouter une ligne à une réception clôturée ou annulée.'
            ], 422);
        }

        $duplicateLine = ReceptionLine::where('reception_id', $data['reception_id'])
            ->where('article_id', $data['article_id'])
            ->exists();

        if ($duplicateLine) {
            return response()->json([
                'message' => 'Cet article existe déjà dans cette réception.'
            ], 422);
        }

        $data['received_qty'] = $data['received_qty'] ?? 0;
        $data['accepted_qty'] = $data['accepted_qty'] ?? 0;
        $data['difference'] = $data['received_qty'] - $data['accepted_qty'];

        $line = ReceptionLine::create($data);

        return response()->json(
            $line->load(['reception', 'article']),
            201
        );
    }

    public function show(ReceptionLine $receptionLine)
    {
        return response()->json(
            $receptionLine->load(['reception', 'article'])
        );
    }

    public function update(Request $request, ReceptionLine $receptionLine)
    {
        $receptionLine->load('reception');

        if ($this->isLocked($receptionLine->reception)) {
            return response()->json([
                'message' => 'Impossible de modifier une ligne d’une réception clôturée ou annulée.'
            ], 422);
        }

        $data = $request->validate([
            'reception_id' => ['sometimes', 'exists:receptions,id'],
            'article_id'   => ['sometimes', 'exists:articles,id'],
            'expected_qty' => ['sometimes', 'integer', 'min:0'],
            'received_qty' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'accepted_qty' => ['sometimes', 'nullable', 'integer', 'min:0'],
        ]);

        $newReceptionId = $data['reception_id'] ?? $receptionLine->reception_id;
        $newArticleId = $data['article_id'] ?? $receptionLine->article_id;

        $duplicateLine = ReceptionLine::where('reception_id', $newReceptionId)
            ->where('article_id', $newArticleId)
            ->where('id', '!=', $receptionLine->id)
            ->exists();

        if ($duplicateLine) {
            return response()->json([
                'message' => 'Cet article existe déjà dans cette réception.'
            ], 422);
        }

        $receivedQty = array_key_exists('received_qty', $data)
            ? ($data['received_qty'] ?? 0)
            : $receptionLine->received_qty;

        $acceptedQty = array_key_exists('accepted_qty', $data)
            ? ($data['accepted_qty'] ?? 0)
            : $receptionLine->accepted_qty;

        $data['difference'] = $receivedQty - $acceptedQty;

        $receptionLine->update($data);

        return response()->json(
            $receptionLine->fresh()->load(['reception', 'article'])
        );
    }

    public function destroy(ReceptionLine $receptionLine)
{
    $receptionLine->load('reception');

    if ($this->isLocked($receptionLine->reception)) {
        return response()->json([
            'message' => 'Impossible de supprimer une ligne d’une réception clôturée ou annulée.'
        ], 422);
    }

    $receptionLine->delete();

    return response()->json([
        'message' => 'Ligne réception archivée'
    ]);
}

    private function isLocked(?Reception $reception): bool
    {
        if (!$reception) {
            return false;
        }

        $status = $reception->status instanceof ReceptionStatus
            ? $reception->status->value
            : (string) $reception->status;

        return in_array($status, [
            ReceptionStatus::COMPLETED->value,
            ReceptionStatus::PARTIAL->value,
            ReceptionStatus::CANCELLED->value,
        ], true);
    }

    public function trashed()
{
    return response()->json(
        ReceptionLine::onlyTrashed()
            ->with(['reception', 'article'])
            ->orderByDesc('deleted_at')
            ->get()
    );
}

public function restore($id)
{
    $line = ReceptionLine::onlyTrashed()->findOrFail($id);
    $line->restore();

    return response()->json([
        'message' => 'Ligne réception restaurée avec succès',
        'line' => $line->load(['reception', 'article'])
    ]);
}
}