<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Perhitungan extends Model
{
    protected $table = 'perhitungan';
    public $timestamps = false; // dibuat_pada diisi otomatis oleh database
    protected $guarded = ['id'];
    protected $casts = ['bobot' => 'array'];
}