<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ListUmrohPackagesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'month' => ['nullable', 'date_format:Y-m'],
            'origin' => ['nullable', 'string', 'size:3'],
            'pilgrims' => ['nullable', 'integer', 'min:1', 'max:'.StoreBookingRequest::MAX_PASSENGERS],
        ];
    }

    /**
     * @return array{month?: string|null, origin?: string|null, pilgrims?: int|string|null}
     */
    public function filters(): array
    {
        return $this->validated();
    }
}
