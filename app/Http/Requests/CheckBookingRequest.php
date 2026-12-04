<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class CheckBookingRequest extends FormRequest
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
            'code' => ['required', 'string', 'max:20'],
            'phone' => ['required', 'string', 'max:30'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.required' => 'Kode booking wajib diisi.',
            'phone.required' => 'Nomor WhatsApp wajib diisi.',
        ];
    }

    public function normalizedCode(): string
    {
        return strtoupper(trim((string) $this->validated('code')));
    }

    public function normalizedPhone(): string
    {
        return self::normalizePhone((string) $this->validated('phone'));
    }

    /**
     * Compare numbers by their digits, treating the +62 country code like a leading 0.
     */
    public static function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone);

        return str_starts_with($digits, '62') ? '0'.substr($digits, 2) : $digits;
    }
}
