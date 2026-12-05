<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BerandaSlide extends Model
{
    protected $table = 'beranda_slides';

    protected $fillable = [
        'path',
        'sort',
    ];

    protected function casts(): array
    {
        return [
            'sort' => 'integer',
        ];
    }

    /**
     * URL gambar yang bisa diakses browser, sesuai jalur penyimpanan.
     * Aset bawaan statis (mis. /images/1.jpg) dipakai apa adanya; foto
     * hasil unggahan admin (beranda/xxx, disk publik) menunjuk ke route
     * penyimpanan publik agar tidak terikat domain yang keliru.
     */
    public function getUrlAttribute(): ?string
    {
        $path = $this->path;

        if (! $path) {
            return null;
        }

        if (str_starts_with($path, '/')) {
            return $path;
        }

        return route('storage.public-asset', ['path' => $path], false);
    }
}
