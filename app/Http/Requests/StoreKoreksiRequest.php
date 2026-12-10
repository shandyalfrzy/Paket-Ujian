<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreKoreksiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $maxKb = (int) config('omr.max_file_size_kb', 20480);

        return [
            'paket_id' => ['required', 'integer', 'exists:paket,id'],
            'berkas' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:' . $maxKb],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $maxMb = (int) round(((int) config('omr.max_file_size_kb', 20480)) / 1024);

        return [
            'paket_id.required' => 'Pilih paket ujian yang akan dikoreksi terlebih dahulu.',
            'paket_id.exists' => 'Paket ujian yang dipilih tidak ditemukan.',
            'berkas.required' => 'Unggah berkas foto (JPG/PNG) atau PDF lembar jawab terlebih dahulu.',
            'berkas.file' => 'Unggahan harus berupa berkas yang valid.',
            'berkas.mimes' => 'Format berkas harus berupa JPG, PNG, atau PDF.',
            'berkas.max' => "Ukuran berkas maksimal {$maxMb} MB.",
        ];
    }
}
