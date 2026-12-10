<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class KonfirmasiLembarRequest extends FormRequest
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
        return [
            'nama_siswa' => ['nullable', 'string', 'max:120'],
            'no_absen' => ['nullable', 'integer', 'min:0', 'max:99'],
            'jawaban' => ['required', 'array'],
            'jawaban.*' => ['nullable', 'string', 'in:A,B,C,D,E'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama_siswa.max' => 'Nama siswa maksimal 120 karakter.',
            'no_absen.integer' => 'Nomor absen harus berupa angka (0-99).',
            'no_absen.min' => 'Nomor absen minimal 0.',
            'no_absen.max' => 'Nomor absen maksimal 99 (2 digit).',
            'jawaban.required' => 'Data jawaban wajib dikirim.',
            'jawaban.*.in' => 'Jawaban tiap nomor harus A, B, C, D, E, atau kosong.',
        ];
    }
}
