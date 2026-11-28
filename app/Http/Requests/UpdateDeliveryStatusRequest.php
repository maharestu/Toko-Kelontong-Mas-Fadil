<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDeliveryStatusRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->isKurir() ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'action' => ['required', 'string', Rule::in(['diantar', 'tiba_di_lokasi', 'terkirim', 'gagal'])],
            'recipient_name' => ['nullable', 'string', 'max:255'],
            'proof_photo' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:4096'],
            'cash_collected' => ['sometimes', 'boolean'],
            'delivery_notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * Get custom error messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'action.required' => 'Pilih status pengiriman baru terlebih dahulu.',
            'action.in' => 'Pilihan status pengiriman tidak valid.',
            'recipient_name.max' => 'Nama penerima maksimal 255 karakter.',
            'proof_photo.image' => 'Bukti pengiriman harus berupa file gambar.',
            'proof_photo.mimes' => 'Format foto bukti harus JPEG, PNG, JPG, atau WEBP.',
            'proof_photo.max' => 'Ukuran foto bukti maksimal 4 MB.',
            'delivery_notes.max' => 'Catatan pengiriman maksimal 500 karakter.',
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $mergeData = [];

        if ($this->has('recipient_name')) {
            $mergeData['recipient_name'] = trim(strip_tags((string) $this->recipient_name));
        }

        if ($this->has('delivery_notes')) {
            $mergeData['delivery_notes'] = trim(strip_tags((string) $this->delivery_notes));
        }

        if ($this->has('cash_collected')) {
            $mergeData['cash_collected'] = filter_var($this->cash_collected, FILTER_VALIDATE_BOOLEAN);
        }

        if (! empty($mergeData)) {
            $this->merge($mergeData);
        }
    }
}
