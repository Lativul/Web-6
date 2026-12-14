<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

// Aturan berbeda untuk POST (required) dan PATCH (sometimes).
// Codelab 4: ditambah validasi file_path (gambar, tipe, dan ukuran).
class StoreBookRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $isPatch = $this->isMethod('PATCH');

        return [
            'title'  => $isPatch ? 'sometimes|string|max:255' : 'required|string|max:255',
            'author' => $isPatch ? 'sometimes|string|max:255' : 'required|string|max:255',

            // opsional | harus gambar | tipe diperiksa dari isi file | maksimal 10240 KB (10 MB)
            'file_path' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:10240',
        ];
    }

    public function messages(): array
    {
        return [
            'title.required'  => 'Judul buku wajib diisi',
            'author.required' => 'Nama penulis wajib diisi',
            'file_path.image' => 'File harus berupa gambar',
            'file_path.mimes' => 'Format gambar harus jpg, jpeg, png, atau webp',
            'file_path.max'   => 'Ukuran gambar maksimal 10 MB',
        ];
    }
}
