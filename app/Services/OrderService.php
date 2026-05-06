<?php

namespace App\Services;

use App\Models\CustomerOrder;
use App\Models\OrderAllocation;
use App\Models\Package;
use App\Models\StockUnit;
use Illuminate\Support\Facades\DB;

class OrderService
{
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

            OrderAllocation::where('customer_order_id', $order->id)->delete();

            foreach ($order->lines as $line) {
                $available = (int) StockUnit::where('article_id', $line->article_id)
                    ->where('status', 'AVAILABLE')
                    ->sum('quantity');

                if ($available < (int) $line->requested_qty) {
                    throw new \RuntimeException(
                        "Insufficient stock for article_id={$line->article_id}. Available={$available}, Requested={$line->requested_qty}"
                    );
                }
            }

            foreach ($order->lines as $line) {
                $remaining = (int) $line->requested_qty;

                $stockUnits = StockUnit::where('article_id', $line->article_id)
                    ->where('status', 'AVAILABLE')
                    ->where('quantity', '>', 0)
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

                    $su->quantity = $availableQty - $take;
                    $su->reservedQuantity = (int) $su->reservedQuantity + $take;
                    $su->save();

                    OrderAllocation::create([
                        'customer_order_id' => $order->id,
                        'order_line_id'     => $line->id,
                        'stock_unit_id'     => $su->id,
                        'qty_reserved'      => $take,
                        'qty_picked'        => 0,
                    ]);

                    $remaining -= $take;
                }

                if ($remaining > 0) {
                    throw new \RuntimeException(
                        "Reservation failed: missing {$remaining} units for article_id={$line->article_id}"
                    );
                }

                $line->update([
                    'reserved_qty' => (int) $line->requested_qty,
                    'picked_qty'   => 0,
                ]);
            }

            $order->update([
                'status' => 'CONFIRMED'
            ]);

            return $order->refresh();
        });
    }

    public function ship(CustomerOrder $order): CustomerOrder
    {
        if (!in_array($order->status, ['CONFIRMED', 'READY_TO_SHIP'], true)) {
            throw new \RuntimeException('Only CONFIRMED/READY_TO_SHIP order can be shipped');
        }

        return DB::transaction(function () use ($order) {

            $order->load('lines');

            foreach ($order->lines as $line) {
                if ((int) $line->picked_qty !== (int) $line->requested_qty) {
                    throw new \RuntimeException('Cannot ship: not fully picked');
                }
            }

            $packages = Package::where('customer_order_id', $order->id)
                ->lockForUpdate()
                ->get();

            if ($packages->isEmpty()) {
                throw new \RuntimeException('Cannot ship: at least one package is required');
            }

            foreach ($packages as $package) {
                if ($package->status !== 'PACKED') {
                    throw new \RuntimeException("Cannot ship: package {$package->number} is not PACKED");
                }

                $hasLabel = $package->documents()
                    ->where('type', 'PACKAGE_LABEL')
                    ->exists();

                if (!$hasLabel) {
                    throw new \RuntimeException("Cannot ship: package {$package->number} has no label");
                }
            }

            $allocations = OrderAllocation::where('customer_order_id', $order->id)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            foreach ($allocations as $alloc) {
                if ((int) $alloc->qty_picked !== (int) $alloc->qty_reserved) {
                    throw new \RuntimeException("Cannot ship: allocation {$alloc->id} not fully picked");
                }

                $su = StockUnit::lockForUpdate()->findOrFail($alloc->stock_unit_id);

                $su->reservedQuantity = max(0, (int) $su->reservedQuantity - (int) $alloc->qty_reserved);
                $su->save();
            }

            foreach ($packages as $package) {
                $package->update([
                    'status' => 'SHIPPED'
                ]);
            }

            $order->update([
                'status' => 'SHIPPED'
            ]);

            return $order->refresh();
        });
    }

    public function simulate(CustomerOrder $order): array
    {
        $order->load('lines');

        $result = [];

        foreach ($order->lines as $line) {
            $needed = (int) $line->requested_qty;

            $stockUnits = StockUnit::where('article_id', $line->article_id)
                ->where('quantity', '>', 0)
                ->orderByRaw('expiryDate IS NULL, expiryDate ASC')
                ->whereNotNull('expiryDate')
                ->get();

            $allocations = [];
            $totalAllocated = 0;

            foreach ($stockUnits as $su) {
                if ($needed <= 0) break;

                $available = (int) $su->quantity;
                $take = min($available, $needed);

                if ($take > 0) {
                    $allocations[] = [
                        'stock_unit_id' => $su->id,
                        'lot' => $su->lotNumber,
                        'expiry' => $su->expiryDate,
                        'taken' => $take
                    ];

                    $needed -= $take;
                    $totalAllocated += $take;
                }
            }

            $result[] = [
                'article_id' => $line->article_id,
                'requested' => $line->requested_qty,
                'allocated' => $totalAllocated,
                'missing' => max(0, $line->requested_qty - $totalAllocated),
                'allocations' => $allocations
            ];
        }

        return $result;
    }

    public function predictOrder($order)
    {
        $order->load('lines.article');

        $result = [];

        foreach ($order->lines as $line) {
            $article = $line->article;

            $stock = (int) StockUnit::where('article_id', $line->article_id)
                ->sum('quantity');

            $requested = (int) $line->requested_qty;
            $remainingAfterOrder = $stock - $requested;

            $safetyStock = (int) ($article->safetyStock ?? 0);
            $minStock = (int) ($article->minStock ?? 0);

            $replenishmentNeeded = max(0, $safetyStock - $remainingAfterOrder);

            $risk = 'LOW';
            $message = 'Aucun risque futur détecté.';

            if ($remainingAfterOrder < 0) {
                $risk = 'CRITICAL';
                $message = 'Stock insuffisant : la commande ne peut pas être couverte.';
            } elseif ($remainingAfterOrder < $minStock) {
                $risk = 'HIGH';
                $message = 'Après cette commande, le stock sera sous le stock minimum.';
            } elseif ($remainingAfterOrder < $safetyStock) {
                $risk = 'MEDIUM';
                $message = 'Après cette commande, le stock sera sous le stock de sécurité.';
            }

            $suggestion = $replenishmentNeeded > 0
                ? "Prévoir un réapprovisionnement minimum de {$replenishmentNeeded} unités."
                : 'Aucun réapprovisionnement immédiat nécessaire.';

            $result[] = [
                'article_id' => $line->article_id,
                'article' => $article->designation ?? 'N/A',
                'requested' => $requested,
                'current_stock' => $stock,
                'remaining_after_order' => $remainingAfterOrder,
                'min_stock' => $minStock,
                'safety_stock' => $safetyStock,
                'replenishment_needed' => $replenishmentNeeded,
                'future_risk' => $risk,
                'message' => $message,
                'suggestion' => $suggestion,
            ];
        }

        return $result;
    }

    public function analyzeOrder($order)
    {
        $order->load('lines.article');

        $result = [];

        foreach ($order->lines as $line) {
            $stock = StockUnit::where('article_id', $line->article_id)
                ->sum('quantity');

            $ratio = $stock > 0 ? ($line->requested_qty / $stock) : 999;

            $risk = 'LOW';

            if ($ratio > 1) {
                $risk = 'CRITICAL';
            } elseif ($ratio > 0.7) {
                $risk = 'HIGH';
            } elseif ($ratio > 0.4) {
                $risk = 'MEDIUM';
            }

            $result[] = [
                'article' => $line->article->designation ?? 'N/A',
                'requested' => $line->requested_qty,
                'available' => $stock,
                'ratio' => round($ratio, 2),
                'risk' => $risk,
                'suggestion' => $stock < $line->requested_qty
                    ? 'Réduire la quantité ou lancer un réapprovisionnement'
                    : 'Stock suffisant'
            ];
        }

        return $result;
    }
}