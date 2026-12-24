<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PerbandinganAhp extends Model
{
    // Kunci gabungan (kriteria_1, kriteria_2), tanpa kolom id
    protected $table = 'perbandingan_ahp';
    protected $primaryKey = null;
    public $incrementing = false;
    public $timestamps = false;
    protected $guarded = [];
}