<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Codelab 4: kolom file_path ditambahkan untuk menyimpan lokasi gambar cover.

class Book extends Model
{
    protected $fillable = ['title', 'author', 'is_available', 'member_id', 'file_path'];

    protected $casts = [
        'is_available' => 'boolean',
    ];

    /**
     * Relasi: satu Book dimiliki oleh satu Member (belongsTo)
     */
    public function member()
    {
        return $this->belongsTo(Member::class);
    }
}
