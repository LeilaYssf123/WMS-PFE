<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Inventory;
use Carbon\Carbon;

class InventoryDashboardController extends Controller
{
    public function stats()
    {
        return response()->json([
            'total' => Inventory::count(),
            'draft' => Inventory::where('status', 'DRAFT')->count(),
            'in_progress' => Inventory::where('status', 'IN_PROGRESS')->count(),
            'validated' => Inventory::where('status', 'VALIDATED')->count(),
        ]);
    }

    public function alerts()
    {
        $today = Carbon::today();

        $lateInProgress = Inventory::with('warehouse')
            ->where('status', 'IN_PROGRESS')
            ->whereDate('start_date', '<', $today->copy()->subDays(2))
            ->orderBy('start_date')
            ->get()
            ->map(function ($inventory) use ($today) {
                return [
                    'id' => $inventory->id,
                    'number' => $inventory->number,
                    'type' => $inventory->type,
                    'warehouse_name' => $inventory->warehouse?->name,
                    'status' => $inventory->status,
                    'start_date' => $inventory->start_date,
                    'days_late' => Carbon::parse($inventory->start_date)->diffInDays($today),
                    'message' => 'Inventaire en cours depuis plusieurs jours',
                ];
            });

        $oldDrafts = Inventory::with('warehouse')
            ->where('status', 'DRAFT')
            ->whereDate('created_at', '<', $today->copy()->subDays(3))
            ->orderBy('created_at')
            ->get()
            ->map(function ($inventory) use ($today) {
                return [
                    'id' => $inventory->id,
                    'number' => $inventory->number,
                    'type' => $inventory->type,
                    'warehouse_name' => $inventory->warehouse?->name,
                    'status' => $inventory->status,
                    'start_date' => $inventory->start_date,
                    'days_old' => Carbon::parse($inventory->created_at)->diffInDays($today),
                    'message' => 'Brouillon ancien non lancé',
                ];
            });

        $emptyInProgress = Inventory::with(['warehouse', 'lines'])
            ->where('status', 'IN_PROGRESS')
            ->get()
            ->filter(function ($inventory) {
                return $inventory->lines->count() === 0;
            })
            ->values()
            ->map(function ($inventory) {
                return [
                    'id' => $inventory->id,
                    'number' => $inventory->number,
                    'type' => $inventory->type,
                    'warehouse_name' => $inventory->warehouse?->name,
                    'status' => $inventory->status,
                    'start_date' => $inventory->start_date,
                    'message' => 'Inventaire lancé sans aucune ligne',
                ];
            });

        return response()->json([
            'late_in_progress' => $lateInProgress,
            'old_drafts' => $oldDrafts,
            'empty_in_progress' => $emptyInProgress,
        ]);
    }
}