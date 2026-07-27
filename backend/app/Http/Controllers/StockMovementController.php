<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockMovementController extends Controller
{
    public function index(): JsonResponse
    {
        $movements = StockMovement::with('product')
            ->latest()
            ->get();

        return response()->json($movements);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'type' => ['required', 'in:entry,exit'],
            'quantity' => ['required', 'integer', 'min:1'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $movement = DB::transaction(function () use ($validated) {
            $product = Product::lockForUpdate()
                ->findOrFail($validated['product_id']);

            if (
                $validated['type'] === 'exit'
                && $product->stock_quantity < $validated['quantity']
            ) {
                throw ValidationException::withMessages([
                    'quantity' => 'A quantidade informada é maior que o estoque disponível.',
                ]);
            }

            if ($validated['type'] === 'entry') {
                $product->stock_quantity += $validated['quantity'];
            } else {
                $product->stock_quantity -= $validated['quantity'];
            }

            $product->save();

            return StockMovement::create($validated);
        });

        return response()->json(
            $movement->load('product'),
            201
        );
    }

    public function show(StockMovement $stockMovement): JsonResponse
    {
        return response()->json(
            $stockMovement->load('product')
        );
    }

    public function update(): JsonResponse
    {
        return response()->json([
            'message' => 'Movimentações não podem ser editadas.',
        ], 405);
    }

    public function destroy(): JsonResponse
    {
        return response()->json([
            'message' => 'Movimentações não podem ser excluídas.',
        ], 405);
    }
}