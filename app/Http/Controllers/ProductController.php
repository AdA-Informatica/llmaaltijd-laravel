<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

final readonly class ProductController
{
    public function index(): View
    {
        return view('products.index');
    }

    /**
     * The search term (`?q=`) is passed on so the back link returns to the
     * same search results.
     */
    public function show(Request $request, string $product): View
    {
        return view('products.show', [
            'barcode' => $product,
            'searchTerm' => $request->string('q')->trim()->toString(),
        ]);
    }
}
