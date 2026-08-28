<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Package extends Model
{
    use SoftDeletes;
    protected $fillable = [
        'kode_paket',
        'nama_paket',
        'deskripsi',
        'harga_paket',
        'status',
    ];

    public function packageProducts(): HasMany
    {
        return $this->hasMany(PackageProduct::class);
    }
}
