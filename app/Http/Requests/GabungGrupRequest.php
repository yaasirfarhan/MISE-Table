<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

// [DANI · Tugas 3 · M-06] Validasi form Gabung grup (nama dan email anggota).
// Kode grup datang dari alamat, bukan dari form, dan diperiksa oleh GrupService.
class GabungGrupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nama'  => ['required', 'string', 'max:60'],
            'email' => ['required', 'email', 'max:120'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama.required'  => 'Nama wajib diisi.',
            'nama.max'       => 'Nama maksimal 60 karakter.',
            'email.required' => 'Email wajib diisi.',
            'email.email'    => 'Format email belum benar.',
            'email.max'      => 'Email maksimal 120 karakter.',
        ];
    }
}
