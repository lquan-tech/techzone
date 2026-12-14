<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Services\AssistantService;
use Illuminate\Http\Request;

class AssistantController extends Controller
{
    public function chat(Request $request, AssistantService $assistant)
    {
        $data = $request->validate([
            'message' => ['required', 'string', 'max:500'],
            'products' => ['sometimes', 'array', 'min:1', 'max:3'],
            'products.*' => ['integer', 'distinct'],
            'history' => ['sometimes', 'array', 'max:8'],
            'history.*.role' => ['required_with:history', 'in:user,assistant'],
            'history.*.content' => ['required_with:history', 'string', 'max:600'],
        ]);

        return response()->json(
            $assistant->respond($data['message'], $data['history'] ?? [], $data['products'] ?? [])
        );
    }
}
