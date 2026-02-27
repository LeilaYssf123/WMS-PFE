<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOrderLineRequest;
use App\Http\Requests\UpdateOrderLineRequest;
use App\Models\CustomerOrder;
use App\Models\OrderLine;

class OrderLineController extends Controller
{
    public function index($orderId)
    {
        $order = CustomerOrder::findOrFail($orderId);

        return response()->json(
            OrderLine::with('article')
                ->where('customer_order_id', $order->id)
                ->orderByDesc('id')
                ->paginate(10)
        );
    }

    public function store(StoreOrderLineRequest $request, $orderId)
    {
        $order = CustomerOrder::findOrFail($orderId);

        if ($order->status !== 'DRAFT') {
            return response()->json(['message' => 'Cannot add lines unless order is DRAFT'], 422);
        }

        $data = $request->validated();

        $line = OrderLine::create([
            'customer_order_id' => $order->id,
            'article_id'        => $data['article_id'],
            'requested_qty'     => (int)$data['requested_qty'],
            'reserved_qty'      => 0,
            'picked_qty'        => 0,
        ]);

        return response()->json($line, 201);
    }

    public function update(UpdateOrderLineRequest $request, $lineId)
    {
        $line  = OrderLine::findOrFail($lineId);
        $order = CustomerOrder::findOrFail($line->customer_order_id);

        $data = $request->validated();

        // 1) requested_qty => فقط في DRAFT
        if (array_key_exists('requested_qty', $data)) {
            if ($order->status !== 'DRAFT') {
                return response()->json(['message' => 'You can update requested_qty only when order is DRAFT'], 422);
            }
            $data['requested_qty'] = (int)$data['requested_qty'];
        }

        // 2) picked_qty => CONFIRMED / PREPARING فقط (وليس READY_TO_SHIP ولا SHIPPED)
        if (array_key_exists('picked_qty', $data)) {

            if (!in_array($order->status, ['CONFIRMED', 'PREPARING'], true)) {
                return response()->json(['message' => 'You can update picked_qty only when order is CONFIRMED or PREPARING'], 422);
            }

            $newPicked = (int)$data['picked_qty'];

            if ($newPicked > (int)$line->requested_qty) {
                return response()->json(['message' => 'picked_qty cannot be greater than requested_qty'], 422);
            }

            // Si picking commence : passer à PREPARING
            if ($order->status === 'CONFIRMED' && $newPicked > 0) {
                $order->update(['status' => 'PREPARING']);
            }

            $data['picked_qty'] = $newPicked;
        }

        $line->update($data);

        // Si toutes les lignes sont pickées => READY_TO_SHIP
        $order->load('lines');
        $allPicked = $order->lines->every(fn($l) => (int)$l->picked_qty === (int)$l->requested_qty);

        if ($allPicked && in_array($order->status, ['CONFIRMED', 'PREPARING'], true)) {
            $order->update(['status' => 'READY_TO_SHIP']);
        }

        return response()->json($line->fresh());
    }

    public function destroy($lineId)
    {
        $line  = OrderLine::findOrFail($lineId);
        $order = CustomerOrder::findOrFail($line->customer_order_id);

        if ($order->status !== 'DRAFT') {
            return response()->json(['message' => 'You can delete lines only when order is DRAFT'], 422);
        }

        $line->delete();

        return response()->json(['message' => 'Deleted successfully']);
    }
}