<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Promo extends Model
{
    use SoftDeletes;
    protected $fillable = [
        'nama_promo',
        'kode_promo',
        'deskripsi',
        'tipe_diskon',
        'tipe_promo',
        'nilai_diskon',
        'maksimal_diskon',
        'minimal_transaksi',
        'tanggal_mulai',
        'tanggal_selesai',
        'status',
        'stackable',
        'prioritas',
        'batas_penggunaan',
        'terpakai',
        'target_product_id',
        'target_package_id',
    ];

    public function targetProduct()
    {
        return $this->belongsTo(Product::class, 'target_product_id')->withTrashed();
    }

    public function targetPackage()
    {
        return $this->belongsTo(Package::class, 'target_package_id')->withTrashed();
    }
}
