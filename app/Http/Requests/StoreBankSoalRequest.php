<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreBankSoalRequest extends FormRequest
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
            'title' => ['required', 'string', 'max:150'],
            'subject' => ['nullable', 'string', 'max:100'],
            'kurikulum' => ['nullable', 'string', 'max:50'],
            'version_count' => ['required', 'integer', 'in:2,3'],
            'pdf_file' => ['required', 'file', 'mimes:pdf', 'mimetypes:application/pdf', 'max:10240'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Judul paket ujian wajib diisi.',
            'title.max' => 'Judul paket ujian maksimal 150 karakter.',
            'subject.max' => 'Nama mata pelajaran maksimal 100 karakter.',
            'version_count.required' => 'Jumlah versi paket wajib dipilih.',
            'version_count.integer' => 'Jumlah versi paket harus berupa angka.',
            'version_count.in' => 'Jumlah versi paket harus 2 atau 3.',
            'pdf_file.required' => 'Berkas PDF bank soal wajib diunggah.',
            'pdf_file.file' => 'Unggahan harus berupa berkas yang valid.',
            'pdf_file.mimes' => 'Format berkas harus berupa PDF.',
            'pdf_file.mimetypes' => 'Format berkas harus berupa PDF.',
            'pdf_file.max' => 'Ukuran berkas maksimal 10 MB.',
        ];
    }
}
