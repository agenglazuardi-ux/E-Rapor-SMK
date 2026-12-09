<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\NilaiTengah;
use App\Models\Pengajar;
use App\Models\TahunAjaran;
use Illuminate\Http\Request;

// Admin: melihat (hanya lihat) nilai UTS semua siswa per kelas. Input tetap dilakukan guru.
class NilaiUtsController extends Controller
{
    public function index(Request $request)
    {
        $tahunAjarans = TahunAjaran::orderByDesc('nama')->orderByDesc('semester')->get();
        $ta = $request->ta ? TahunAjaran::findOrFail($request->ta) : (TahunAjaran::aktif() ?? $tahunAjarans->first());
        $kelasList = Kelas::with('jurusan')->orderBy('tingkat')->orderBy('nama')->get();
        $kelas = $request->kelas ? Kelas::with('jurusan', 'siswas')->findOrFail($request->kelas) : null;

        $pengajars = collect();
        $nilai = collect();
        if ($kelas && $ta) {
            $pengajars = Pengajar::with('mapel', 'guru')->where('kelas_id', $kelas->id)->get()
                ->unique('mapel_id')
                ->sortBy(fn ($p) => array_search($p->mapel->kelompok, Mapel::KELOMPOK) * 100000 + $p->mapel->urutan)
                ->values();
            $nilai = NilaiTengah::where('tahun_ajaran_id', $ta->id)
                ->whereIn('mapel_id', $pengajars->pluck('mapel_id'))
                ->whereIn('siswa_id', $kelas->siswas->pluck('id'))
                ->get()->groupBy('siswa_id')->map(fn ($rows) => $rows->keyBy('mapel_id'));
        }

        return view('admin.nilai-uts.index', compact('tahunAjarans', 'ta', 'kelasList', 'kelas', 'pengajars', 'nilai'));
    }
}