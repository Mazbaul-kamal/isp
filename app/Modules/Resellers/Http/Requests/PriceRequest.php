<?php

namespace App\Modules\Resellers\Http\Requests;

use App\Support\Format;
use Illuminate\Foundation\Http\FormRequest;

class PriceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('resellers.manage');
    }

    protected function prepareForValidation(): void
    {
        $prices = [];

        foreach ((array) $this->input('prices', []) as $packageId => $row) {
            foreach (['wholesale_price', 'retail_price'] as $field) {
                $value = is_array($row) ? ($row[$field] ?? null) : null;
                $prices[$packageId][$field] = is_string($value) && trim($value) !== '' ? str_replace(',', '', Format::toAsciiDigits(trim($value))) : null;
            }
        }

        $this->merge(['prices' => $prices]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'prices' => ['array'],
            'prices.*.wholesale_price' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'prices.*.retail_price' => ['nullable', 'numeric', 'min:0', 'max:9999999', 'gte:prices.*.wholesale_price'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'prices.*.wholesale_price' => __('Wholesale price'),
            'prices.*.retail_price' => __('Retail price'),
        ];
    }
}
