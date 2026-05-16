<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\OrderService;
use Illuminate\Http\Request;
use App\Http\Requests\StoreCustomerOrderRequest;
use App\Http\Requests\UpdateCustomerOrderRequest;
use App\Models\CustomerOrder;

class CustomerOrderController extends Controller
{
    public function index()
    {
        return response()->json(
            CustomerOrder::with('client')
                ->orderByDesc('id')
                ->paginate(10)
        );
    }

    public function store(StoreCustomerOrderRequest $request)
    {
        $order = CustomerOrder::create(array_merge(
            $request->validated(),
            ['status' => 'DRAFT', 'priority' => $request->input('priority', 'NORMAL')]
        ));

        return response()->json($order, 201);
    }

    public function show($id)
{
    $order = CustomerOrder::with([
        'client',
        'lines.article',
        'allocations.stockUnit'
    ])->findOrFail($id);

    return response()->json($order);
}

    public function update(UpdateCustomerOrderRequest $request, $id)
    {
        $order = CustomerOrder::findOrFail($id);

        if ($order->status !== 'DRAFT') {
            return response()->json(['message' => 'Only DRAFT order can be updated'], 422);
        }

        $order->update($request->validated());
        return response()->json($order);
    }

   public function destroy($id)
{
    $order = CustomerOrder::findOrFail($id);

    if ($order->status !== 'DRAFT') {
        return response()->json([
            'message' => 'Only DRAFT order can be deleted'
        ], 422);
    }

    $order->delete();

    return response()->json([
        'message' => 'Commande client archivée'
    ]);
}
    

    public function __construct(private OrderService $service) {}
 
    
    public function confirm($id)
{
    $order = CustomerOrder::with('lines')->findOrFail($id);

    try {
        $order = $this->service->confirm($order);
        return response()->json($order);
    } catch (\RuntimeException $e) {
        return response()->json(['message' => $e->getMessage()], 422);
    }
}

public function ship($id)
{
    $order = CustomerOrder::with('lines')->findOrFail($id);

    try {
        $order = $this->service->ship($order);
        return response()->json($order);
    } catch (\RuntimeException $e) {
        return response()->json(['message' => $e->getMessage()], 422);
    }
}

public function simulate($id)
{
    $order = CustomerOrder::with('lines')->findOrFail($id);

    try {
        $result = $this->service->simulate($order);
        return response()->json($result);
    } catch (\Exception $e) {
        return response()->json([
            'message' => $e->getMessage()
        ], 422);
    }
}
public function predict($id)
{
    $order = CustomerOrder::findOrFail($id);

    return response()->json(
        $this->service->predictOrder($order)
    );
}
public function analyze($id)
{
    $order = CustomerOrder::findOrFail($id);

    return response()->json(
        $this->service->analyzeOrder($order)
    );
}

public function trashed()
{
    return response()->json(
        CustomerOrder::onlyTrashed()
            ->with('client')
            ->orderByDesc('deleted_at')
            ->get()
    );
}

public function restore($id)
{
    $order = CustomerOrder::onlyTrashed()->findOrFail($id);
    $order->restore();

    return response()->json([
        'message' => 'Commande client restaurée avec succès',
        'order' => $order->load('client')
    ]);
}

}
