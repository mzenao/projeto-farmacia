<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Sale;
use App\Models\StockMovement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaleController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(
            Sale::with(['items.product'])
                ->latest()
                ->get()
        );
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'customer_name' => ['nullable', 'string', 'max:150'],
            'payment_method' => ['nullable', 'in:cash,card,pix,other'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
        ]);

        $sale = DB::transaction(function () use ($validated) {
            $sale = Sale::create([
                'customer_name' => $validated['customer_name'] ?? null,
                'payment_method' => $validated['payment_method'] ?? null,
                'total_amount' => 0,
            ]);

            $totalAmount = 0;

            foreach ($validated['items'] as $item) {
                $product = Product::lockForUpdate()->findOrFail($item['product_id']);

                if (! $product->is_active) {
                    throw ValidationException::withMessages([
                        'items' => "O produto {$product->name} está inativo.",
                    ]);
                }

                if ($product->stock_quantity < $item['quantity']) {
                    throw ValidationException::withMessages([
                        'items' => "Estoque insuficiente para {$product->name}.",
                    ]);
                }

                $unitPrice = (float) $product->sale_price;
                $totalPrice = $unitPrice * $item['quantity'];

                $product->stock_quantity -= $item['quantity'];
                $product->save();

                $saleItem = $sale->items()->create([
                    'product_id' => $product->id,
                    'quantity' => $item['quantity'],
                    'unit_price' => $unitPrice,
                    'total_price' => $totalPrice,
                ]);

                $movement = StockMovement::create([
                    'product_id' => $product->id,
                    'type' => 'exit',
                    'quantity' => $item['quantity'],
                    'reason' => "Venda #{$sale->id}",
                ]);

                $saleItem->update([
                    'stock_movement_id' => $movement->id,
                ]);

                $totalAmount += $totalPrice;
            }

            $sale->update([
                'total_amount' => $totalAmount,
            ]);

            return $sale;
        });

        return response()->json(
            $sale->load(['items.product']),
            201
        );
    }

    public function show(Sale $sale): JsonResponse
    {
        return response()->json(
            $sale->load(['items.product', 'items.stockMovement'])
        );
    }
}
