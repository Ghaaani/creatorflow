<?php

namespace App\Http\Controllers\Prototype;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBusinessProfileRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

/**
 * Phase 2 Business Profile (interactive prototype). The profile lives in the
 * demo browser store; the server renders the page and validates statelessly.
 */
class BusinessController extends Controller
{
    public function show(): View
    {
        return view('app.business');
    }

    public function validateProfile(StoreBusinessProfileRequest $request): JsonResponse
    {
        return response()->json(['ok' => true, 'data' => $request->validated()]);
    }
}
