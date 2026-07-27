<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    public function index(): JsonResponse
    {
        $products = Product::with(['category', 'supplier'])
            ->orderBy('name')
            ->get();

        return response()->json($products);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $this->validateProduct($request);

        $product = Product::create($validated);

        return response()->json(
            $product->load(['category', 'supplier']),
            201
        );
    }

    public function show(Product $product): JsonResponse
    {
        return response()->json(
            $product->load([
                'category',
                'supplier',
                'stockMovements',
            ])
        );
    }

    public function update(Request $request, Product $product): JsonResponse
    {
        $validated = $this->validateProduct($request, $product);

        $product->update($validated);

        return response()->json(
            $product->load(['category', 'supplier'])
        );
    }

    public function destroy(Product $product): JsonResponse
    {
        if ($product->saleItems()->exists()) {
            return response()->json([
                'message' => 'Não é possível excluir um produto que possui vendas registradas.',
            ], 422);
        }

        $product->delete();

        return response()->json(null, 204);
    }

    private function validateProduct(
        Request $request,
        ?Product $product = null
    ): array {
        return $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'supplier_id' => ['nullable', 'exists:suppliers,id'],

            'name' => ['required', 'string', 'max:150'],

            'barcode' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('products', 'barcode')
                    ->ignore($product?->id),
            ],

            'description' => ['nullable', 'string'],

            'cost_price' => ['required', 'numeric', 'min:0'],

            'sale_price' => [
                'required',
                'numeric',
                'min:0',
                'gte:cost_price',
            ],

            'stock_quantity' => ['required', 'integer', 'min:0'],
            'minimum_stock' => ['required', 'integer', 'min:0'],

            'expiration_date' => ['nullable', 'date'],

            'requires_prescription' => ['required', 'boolean'],
            'is_active' => ['required', 'boolean'],
        ]);
    }
}
