<?php

namespace App\Http\Requests;

use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class StorePaymentProofRequest extends FormRequest
{
    public function authorize(): Response
    {
        return Gate::inspect('uploadPaymentProof', $this->route('booking'));
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'receipt' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'sender_bank' => ['required', 'string', 'max:100'],
            'sender_name' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'required' => ':Attribute wajib diisi.',
            'max' => ':Attribute maksimal :max karakter.',
            'receipt.max' => 'Ukuran file maksimal 5 MB.',
            'receipt.image' => 'Bukti transfer harus berupa gambar.',
            'receipt.mimes' => 'Bukti transfer harus berformat JPG, PNG, atau WEBP.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'receipt' => 'bukti transfer',
            'sender_bank' => 'bank pengirim',
            'sender_name' => 'nama pemilik rekening',
        ];
    }
}
