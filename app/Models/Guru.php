<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Guru extends Model
{
    protected $table = 'gurus';

    protected $fillable = ['user_id', 'nip', 'nama', 'jenis_kelamin', 'telepon', 'status'];

    public function scopeAktif($query)
    {
        return $query->where('status', 'aktif');
    }

    // Daftar guru untuk dropdown: hanya yang aktif (+ guru yang sedang terpasang pada data yang diedit).
    public static function pilihan(?int $sertakanId = null)
    {
        return static::where(fn ($q) => $q->where('status', 'aktif')->when($sertakanId, fn ($q, $id) => $q->orWhere('id', $id)))
            ->orderBy('nama')->get();
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function pengajars()
    {
        return $this->hasMany(Pengajar::class);
    }

    public function ekstrakurikulers()
    {
        return $this->hasMany(Ekstrakurikuler::class);
    }

    public function kelasWali()
    {
        return $this->hasMany(Kelas::class, 'wali_kelas_id');
    }
}