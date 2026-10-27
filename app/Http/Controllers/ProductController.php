<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;

final readonly class ProductController
{
    public function index(): View
    {
        return view('products.index');
    }

    public function show(string $product): View
    {
        return view('products.show', [
            'barcode' => $product,
        ]);
    }
}
