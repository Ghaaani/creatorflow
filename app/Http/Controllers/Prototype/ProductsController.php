<?php

namespace App\Http\Controllers\Prototype;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreProductRequest;
use App\Support\Demo\DemoProducts;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

/**
 * Phase 2 "My Products" (interactive prototype).
 *
 * The server renders page shells plus seed data; products live in a demo
 * browser store (sessionStorage) and are rendered client-side. Product ids
 * in URLs are only format-checked here — whether they exist is decided by
 * the browser store, which shows a "not found" state otherwise.
 * Phase 3: route-model binding on Product, policies and real persistence.
 */
class ProductsController extends Controller
{
    public function index(): View
    {
        return view('app.products.index', ['config' => DemoProducts::config()]);
    }

    public function create(): View
    {
        return view('app.products.form', ['config' => DemoProducts::config(), 'productId' => null]);
    }

    public function edit(string $product): View
    {
        return view('app.products.form', ['config' => DemoProducts::config(), 'productId' => $product]);
    }

    public function show(string $product): View
    {
        return view('app.products.show', ['config' => DemoProducts::config(), 'productId' => $product]);
    }

    /** Stateless validation (nothing stored, no files). */
    public function validateProduct(StoreProductRequest $request): JsonResponse
    {
        return response()->json(['ok' => true, 'data' => $request->validated()]);
    }
}
