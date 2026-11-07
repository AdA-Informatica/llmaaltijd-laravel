<?php

declare(strict_types=1);

namespace App\Livewire\Forms;

use Livewire\Form;

/**
 * Validates the search term before it is sent to the Python service.
 */
final class ProductSearchForm extends Form
{
    public string $searchTerm = '';

    /**
     * @return array<string, list<string>>
     */
    protected function rules(): array
    {
        return [
            'searchTerm' => [
                'required',
                'string',
                'min:'.config('prep_score.search.min_length'),
                'max:'.config('prep_score.search.max_length'),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'searchTerm.required' => __('messages.validation.search_term_required'),
            'searchTerm.min' => __('messages.validation.search_term_min'),
            'searchTerm.max' => __('messages.validation.search_term_max'),
        ];
    }
}
