<?php

namespace App\Http\Controllers\Api;
use App\Models\Article;
use Illuminate\Validation\Rule;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class ArticleController extends Controller
{
    /**
     * Display a listing of the resource.
     */
   
   public function index()
    {
        return response()->json(Article::orderBy('id', 'desc')->get());
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50', 'unique:articles,code'],
            'designation' => ['required', 'string', 'max:255'],
            'barcode' => ['nullable', 'string', 'max:100'],
            'unitWeightKg' => ['nullable', 'numeric', 'min:0'],
            'unitVolumeM3' => ['nullable', 'numeric', 'min:0'],
            'minStock' => ['required', 'integer', 'min:0'],
            'safetyStock' => ['required', 'integer', 'min:0'],
            'valuationMethod' => ['required', Rule::in(['FIFO', 'LIFO', 'PMP'])],
            'lotManaged' => ['required', 'boolean'],
            'expiryManaged' => ['required', 'boolean'],
        ]);

        $article = Article::create($validated);

        return response()->json($article, 201);
    }

    // ✅ Route Model Binding : Laravel récupère l'article automatiquement
    public function show(Article $article)
    {
        return response()->json($article);
    }

    public function update(Request $request, Article $article)
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50', Rule::unique('articles', 'code')->ignore($article->id)],
            'designation' => ['required', 'string', 'max:255'],
            'barcode' => ['nullable', 'string', 'max:100'],
            'unitWeightKg' => ['nullable', 'numeric', 'min:0'],
            'unitVolumeM3' => ['nullable', 'numeric', 'min:0'],
            'minStock' => ['required', 'integer', 'min:0'],
            'safetyStock' => ['required', 'integer', 'min:0'],
            'valuationMethod' => ['required', Rule::in(['FIFO', 'LIFO', 'PMP'])],
            'lotManaged' => ['required', 'boolean'],
            'expiryManaged' => ['required', 'boolean'],
        ]);

        $article->update($validated);

        return response()->json($article);
    }

   public function destroy(Article $article)
{
    $article->delete();

    return response()->json([
        'message' => 'Article archivé'
    ]);
}

    public function trashed()
{
    return response()->json(
        Article::onlyTrashed()
            ->orderByDesc('deleted_at')
            ->get()
    );
}

public function restore($id)
{
    $article = Article::onlyTrashed()->findOrFail($id);
    $article->restore();

    return response()->json([
        'message' => 'Article restauré avec succès',
        'article' => $article
    ]);
}
}