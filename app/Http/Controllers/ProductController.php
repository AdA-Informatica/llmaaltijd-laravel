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

    public function show(Request $request, string $product): View
    {
        $fromScanner = $request->query('from') === 'scanner';

        return view('products.show', [
            'barcode' => $product,
            'backUrl' => $fromScanner ? route('scanner.index', ['barcode' => $product]) : route('products.index'),
            'backLabel' => $fromScanner ? __('ui.scanner.back') : __('ui.products.back'),
        ]);
    }
}
