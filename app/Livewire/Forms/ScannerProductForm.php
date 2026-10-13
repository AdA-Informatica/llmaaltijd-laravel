<?php

declare(strict_types=1);

namespace App\Livewire\Forms;

use Livewire\Form;

/**
 * Validates a barcode received from the camera scanner before it is sent to
 * the Python service.
 */
final class ScannerProductForm extends Form
{
    public string $barcode = '';

    /**
     * EAN-8 up to GTIN-14: only digits, 8 to 14 characters.
     *
     * @return array<string, list<string>>
     */
    protected function rules(): array
    {
        return [
            'barcode' => ['required', 'string', 'regex:/^\d{8,14}$/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'barcode.required' => __('messages.validation.barcode_required'),
            'barcode.regex' => __('messages.validation.barcode_format'),
        ];
    }
}
