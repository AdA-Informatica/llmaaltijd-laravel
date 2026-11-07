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
     * The back link returns to the scanned result, or to the same search
     * results when a search term (`?q=`) is passed on.
     */
    public function show(Request $request, string $product): View
    {
        $fromScanner = $request->query('from') === 'scanner';
        $searchTerm = $request->string('q')->trim()->toString();

        return view('products.show', [
            'barcode' => $product,
            'backUrl' => $fromScanner ? route('scanner.index', ['barcode' => $product]) : route('products.index', array_filter(['q' => $searchTerm])),
            'backLabel' => $fromScanner ? __('ui.scanner.back') : __('ui.products.back'),
        ]);
    }
}
