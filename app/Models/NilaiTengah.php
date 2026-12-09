<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NilaiTengah extends Model
{
    protected $table = 'nilai_tengahs';

    protected $fillable = ['siswa_id', 'mapel_id', 'tahun_ajaran_id', 'nilai', 'catatan'];

    public function mapel()
    {
        return $this->belongsTo(Mapel::class);
    }

    public function siswa()
    {
        return $this->belongsTo(Siswa::class);
    }
}