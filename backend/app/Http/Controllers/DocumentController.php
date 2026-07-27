<?php

namespace App\Http\Controllers;

use App\Support\DocumentValidator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DocumentController extends Controller
{
    public function validateDocument(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'document' => ['required', 'string', 'max:30'],
        ]);

        $document = DocumentValidator::normalize($validated['document']);

        return response()->json([
            'document' => $document,
            'type' => DocumentValidator::type($document),
            'valid' => DocumentValidator::isValid($document),
        ]);
    }
}
