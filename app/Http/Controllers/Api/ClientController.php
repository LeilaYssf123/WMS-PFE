<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Client;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ClientController extends Controller
{
    public function index()
    {
        return response()->json(Client::orderBy('id', 'desc')->get());
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50', 'unique:clients,code'],
            'companyName' => ['required', 'string', 'max:255'],
            'deliveryAddress' => ['nullable', 'string', 'max:255'],
            'billingAddress' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
        ]);

        $client = Client::create($validated);

        return response()->json($client, 201);
    }

    public function show(Client $client)
    {
        return response()->json($client);
    }

    public function update(Request $request, Client $client)
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50', Rule::unique('clients', 'code')->ignore($client->id)],
            'companyName' => ['required', 'string', 'max:255'],
            'deliveryAddress' => ['nullable', 'string', 'max:255'],
            'billingAddress' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
        ]);

        $client->update($validated);

        return response()->json($client);
    }

    public function destroy(Client $client)
    {
        $client->delete();

        return response()->json(['message' => 'Client supprimé']);
    }

    public function trashed()
{
    return response()->json(
        Client::onlyTrashed()
            ->orderByDesc('deleted_at')
            ->get()
    );
}

public function restore($id)
{
    $client = Client::onlyTrashed()->findOrFail($id);
    $client->restore();

    return response()->json([
        'message' => 'Client restauré avec succès',
        'client' => $client
    ]);
}
}