<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use App\Support\DocumentValidator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SupplierController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(
            Supplier::orderBy('name')->get()
        );
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $this->validateSupplier($request);

        $supplier = Supplier::create($validated);

        return response()->json($supplier, 201);
    }

    public function show(Supplier $supplier): JsonResponse
    {
        return response()->json($supplier);
    }

    public function update(Request $request, Supplier $supplier): JsonResponse
    {
        $validated = $this->validateSupplier($request, $supplier);

        $supplier->update($validated);

        return response()->json($supplier);
    }

    public function destroy(Supplier $supplier): JsonResponse
    {
        $supplier->delete();

        return response()->json(null, 204);
    }

    private function validateSupplier(
        Request $request,
        ?Supplier $supplier = null
    ): array {
        $data = $request->all();
        $data['document'] = DocumentValidator::normalize($data['document'] ?? null);

        $validator = validator($data, [
            'name' => ['required', 'string', 'max:150'],
            'document' => [
                'nullable',
                'string',
                'max:30',
                Rule::unique('suppliers', 'document')->ignore($supplier?->id),
            ],
            'email' => ['nullable', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
        ]);

        $validator->after(function (Validator $validator) use ($data): void {
            $document = $data['document'];

            if ($document !== null && ! DocumentValidator::isValid($document)) {
                $validator->errors()->add('document', 'Informe um CPF ou CNPJ válido.');
            }
        });

        $validated = $validator->validate();
        $validated['document'] = DocumentValidator::normalize($validated['document'] ?? null);

        return $validated;
    }
}
