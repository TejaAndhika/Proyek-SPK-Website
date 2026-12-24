<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Hasil extends Model
{
    // Kunci gabungan (perhitungan_id, metode, alternatif_id), tanpa kolom id
    protected $table = 'hasil';
    protected $primaryKey = null;
    public $incrementing = false;
    public $timestamps = false;
    protected $guarded = [];
}