<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ReceptionLine;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ReceptionLineController extends Controller
{
    public function index()
    {
        return response()->json(
            ReceptionLine::with(['reception', 'article'])
                ->orderBy('id', 'desc')
                ->get()
        );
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

        $data['received_qty'] = $data['received_qty'] ?? 0;
        $data['accepted_qty'] = $data['accepted_qty'] ?? 0;
        $data['difference'] = $data['received_qty'] - $data['accepted_qty'];

        $line = ReceptionLine::create($data);

        return response()->json($line->load(['reception', 'article']), 201);
    }

    public function show(ReceptionLine $receptionLine)
    {
        return response()->json($receptionLine->load(['reception', 'article']));
    }

    public function update(Request $request, ReceptionLine $receptionLine)
    {
        $data = $request->validate([
            'reception_id' => ['sometimes', 'exists:receptions,id'],
            'article_id'   => ['sometimes', 'exists:articles,id'],
            'expected_qty' => ['sometimes', 'integer', 'min:0'],
            'received_qty' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'accepted_qty' => ['sometimes', 'nullable', 'integer', 'min:0'],
        ]);

        $receivedQty = array_key_exists('received_qty', $data)
            ? ($data['received_qty'] ?? 0)
            : $receptionLine->received_qty;

        $acceptedQty = array_key_exists('accepted_qty', $data)
            ? ($data['accepted_qty'] ?? 0)
            : $receptionLine->accepted_qty;

        $data['difference'] = $receivedQty - $acceptedQty;

        $receptionLine->update($data);

        return response()->json($receptionLine->load(['reception', 'article']));
    }

    public function destroy(ReceptionLine $receptionLine)
    {
        $receptionLine->delete();

        return response()->json([
            'message' => 'Ligne réception supprimée'
        ]);
    }
}