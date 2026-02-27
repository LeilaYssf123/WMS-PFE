<?php

namespace App\Services;

use App\Models\CustomerOrder;
use App\Models\OrderAllocation;
use App\Models\StockUnit;
use Illuminate\Support\Facades\DB;

class OrderService
{
    /**
     * CONFIRM = Réserver le stock en FEFO + créer allocations (traçabilité par lot)
     */
    public function confirm(CustomerOrder $order): CustomerOrder
    {
        if ($order->status !== 'DRAFT') {
            throw new \RuntimeException('Only DRAFT order can be confirmed');
        }

        return DB::transaction(function () use ($order) {

            $order->load('lines');

            if ($order->lines->isEmpty()) {
                throw new \RuntimeException('Cannot confirm an order without lines');
            }

            // Sécurité : si jamais tu as des allocations liées (cas tests), on supprime
            OrderAllocation::where('customer_order_id', $order->id)->delete();

            // 1) Vérifier stock suffisant (avant de réserver)
            foreach ($order->lines as $line) {
                $available = (int) StockUnit::where('article_id', $line->article_id)
                    ->where('status', 'AVAILABLE')
                    ->sum('quantity');

                if ($available < (int)$line->requested_qty) {
                    throw new \RuntimeException(
                        "Insufficient stock for article_id={$line->article_id}. Available={$available}, Requested={$line->requested_qty}"
                    );
                }
            }

            // 2) Réserver en FEFO + créer allocations
            foreach ($order->lines as $line) {

                $remaining = (int) $line->requested_qty;

                $stockUnits = StockUnit::where('article_id', $line->article_id)
                    ->where('status', 'AVAILABLE')
                    ->where('quantity', '>', 0)
                    // FEFO: expiryDate la plus petite d'abord, null à la fin
                    ->orderByRaw('CASE WHEN expiryDate IS NULL THEN 1 ELSE 0 END')
                    ->orderBy('expiryDate')
                    ->orderBy('entryDate')
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

                foreach ($stockUnits as $su) {
                    if ($remaining <= 0) break;

                    $availableQty = (int) $su->quantity;
                    if ($availableQty <= 0) continue;

                    $take = min($remaining, $availableQty);

                    // Mise à jour stock (réservation)
                    $su->quantity = $availableQty - $take;
                    $su->reservedQuantity = (int)$su->reservedQuantity + $take;
                    $su->save();

                    // Traçabilité : allocation par lot
                    OrderAllocation::create([
                        'customer_order_id' => $order->id,
                        'order_line_id'     => $line->id,
                        'stock_unit_id'     => $su->id,
                        'qty_reserved'      => $take,
                        'qty_picked'        => 0,
                    ]);

                    $remaining -= $take;
                }

                // ✅ CRITIQUE : si on n’a pas réussi à réserver tout ce qu’il faut
                if ($remaining > 0) {
                    throw new \RuntimeException(
                        "Reservation failed: missing {$remaining} units for article_id={$line->article_id}"
                    );
                }

                // Mettre la ligne à "réservée"
                $line->update([
                    'reserved_qty' => (int)$line->requested_qty,
                    'picked_qty'   => 0,
                ]);
            }

            $order->update([
                'status' => 'CONFIRMED'
            ]);

            return $order->refresh();
        });
    }

    /**
     * SHIP = Expédier : vérifier picking complet + consommer la réservation (reservedQuantity)
     * (Le stock quantity a déjà été diminué au CONFIRM.)
     */
    public function ship(CustomerOrder $order): CustomerOrder
    {
        if (!in_array($order->status, ['CONFIRMED', 'READY_TO_SHIP'], true)) {
            throw new \RuntimeException('Only CONFIRMED/READY_TO_SHIP order can be shipped');
        }

        return DB::transaction(function () use ($order) {

            $order->load('lines');

            // 1) Vérifier que toutes les lignes sont entièrement pickées
            foreach ($order->lines as $line) {
                if ((int)$line->picked_qty !== (int)$line->requested_qty) {
                    throw new \RuntimeException('Cannot ship: not fully picked');
                }
            }

            // 2) Consommer la réservation via allocations
            $allocations = OrderAllocation::where('customer_order_id', $order->id)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            foreach ($allocations as $alloc) {

                if ((int)$alloc->qty_picked !== (int)$alloc->qty_reserved) {
                    throw new \RuntimeException("Cannot ship: allocation {$alloc->id} not fully picked");
                }

                $su = StockUnit::lockForUpdate()->findOrFail($alloc->stock_unit_id);

                // Consommer la réservation
                $su->reservedQuantity = max(0, (int)$su->reservedQuantity - (int)$alloc->qty_reserved);
                $su->save();
            }

            $order->update([
                'status' => 'SHIPPED'
            ]);

            return $order->refresh();
        });
    }
}