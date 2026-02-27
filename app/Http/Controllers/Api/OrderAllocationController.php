<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CustomerOrder;
use App\Models\OrderAllocation;
use App\Models\OrderLine;
use Illuminate\Http\Request;

class OrderAllocationController extends Controller
{
    public function pick(Request $request, $allocationId)
    {
        $data = $request->validate([
            'qty_picked' => ['required','integer','min:0'],
        ]);

        $alloc = OrderAllocation::findOrFail($allocationId);

        // règle: qty_picked ne dépasse pas qty_reserved
        $newPicked = (int) $data['qty_picked'];
        if ($newPicked > (int) $alloc->qty_reserved) {
            return response()->json([
                'message' => 'qty_picked cannot be greater than qty_reserved'
            ], 422);
        }

        // MAJ allocation
        $alloc->update([
            'qty_picked' => $newPicked
        ]);

        // Recalculer picked_qty de la ligne
        $line = OrderLine::findOrFail($alloc->order_line_id);
        $pickedSum = (int) OrderAllocation::where('order_line_id', $line->id)->sum('qty_picked');

        $line->update([
            'picked_qty' => $pickedSum
        ]);

        // Mettre à jour statut commande
        $order = CustomerOrder::with('lines')->findOrFail($alloc->customer_order_id);

        // si picking commence
        if ($order->status === 'CONFIRMED' && $pickedSum > 0) {
            $order->update(['status' => 'PREPARING']);
        }

        // si toutes les lignes sont complètement pickées => READY_TO_SHIP
        $allPicked = $order->lines->every(fn($l) => (int)$l->picked_qty === (int)$l->requested_qty);
        if ($allPicked && in_array($order->status, ['CONFIRMED','PREPARING'], true)) {
            $order->update(['status' => 'READY_TO_SHIP']);
        }

        return response()->json([
            'allocation' => $alloc->fresh(),
            'order_line' => $line->fresh(),
            'order_status' => $order->fresh()->status,
        ]);
    }
}