<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

final readonly class ScannerController
{
    public function index(Request $request): View
    {
        $barcode = $request->query('barcode');

        return view('scanner.index', [
            'restoreBarcode' => is_string($barcode) && preg_match('/^\d{8,14}$/', $barcode) === 1 ? $barcode : '',
        ]);
    }
}
