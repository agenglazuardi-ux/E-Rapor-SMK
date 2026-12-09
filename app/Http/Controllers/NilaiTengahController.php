<?php

namespace App\Http\Controllers;

use App\Models\Mapel;
use App\Models\NilaiTengah;
use App\Models\Pengajar;
use App\Models\TahunAjaran;
use Illuminate\Http\Request;

// Nilai tengah semester (UTS / rapor bayangan): guru menginput, siswa hanya melihat. Tidak dicetak
// dan tidak ikut rapor resmi, leger, ranking, maupun kenaikan kelas.
class NilaiTengahController extends Controller
{
    public function index(Request $request)
    {
        $ta = TahunAjaran::aktif();
        $pengajars = Pengajar::with('mapel', 'kelas.siswas')->where('guru_id', $request->user()->guru?->id ?? 0)->get();

        $terisi = [];
        if ($ta) {
            foreach ($pengajars as $p) {
                $terisi[$p->id] = NilaiTengah::where('mapel_id', $p->mapel_id)->where('tahun_ajaran_id', $ta->id)
                    ->whereNotNull('nilai')->whereIn('siswa_id', $p->kelas->siswas()->pluck('id'))->count();
            }
        }

        return view('guru.uts.index', compact('pengajars', 'ta', 'terisi'));
    }

    public function edit(Request $request, Pengajar $pengajar)
    {
        $this->authorizePengajar($request, $pengajar);
        $ta = TahunAjaran::aktifOrAbort();
        $pengajar->load('mapel', 'kelas');
        $siswas = $pengajar->kelas->siswas;
        $nilais = NilaiTengah::where('mapel_id', $pengajar->mapel_id)->where('tahun_ajaran_id', $ta->id)
            ->whereIn('siswa_id', $siswas->pluck('id'))->get()->keyBy('siswa_id');

        return view('guru.uts.input', compact('pengajar', 'ta', 'siswas', 'nilais'));
    }

    public function update(Request $request, Pengajar $pengajar)
    {
        $this->authorizePengajar($request, $pengajar);
        $ta = TahunAjaran::aktifOrAbort();
        $request->validate([
            'nilai' => 'array',
            'nilai.*.nilai' => 'nullable|integer|min:0|max:100',
            'nilai.*.catatan' => 'nullable|string|max:500',
        ], [], ['nilai.*.nilai' => 'nilai UTS', 'nilai.*.catatan' => 'catatan']);

        $siswaIds = $pengajar->kelas->siswas()->pluck('id')->all();
        foreach ($request->input('nilai', []) as $siswaId => $row) {
            if (! in_array((int) $siswaId, $siswaIds, true)) {
                continue;
            }
            $kunci = ['siswa_id' => $siswaId, 'mapel_id' => $pengajar->mapel_id, 'tahun_ajaran_id' => $ta->id];
            $nilai = $row['nilai'] ?? null;
            $catatan = trim((string) ($row['catatan'] ?? '')) ?: null;

            if ($nilai === null && $catatan === null) {
                NilaiTengah::where($kunci)->delete(); // dikosongkan = dihapus, tidak menyisakan baris kosong
                continue;
            }
            NilaiTengah::updateOrCreate($kunci, ['nilai' => $nilai, 'catatan' => $catatan]);
        }

        return back()->with('success', 'Nilai UTS berhasil disimpan.');
    }

    // Siswa: lihat nilai UTS miliknya sendiri.
    public function saya(Request $request)
    {
        $siswa = $request->user()->siswa ?? abort(404, 'Data siswa tidak ditemukan.');
        $tahunAjarans = TahunAjaran::orderByDesc('nama')->orderByDesc('semester')->get();
        $ta = $request->ta ? TahunAjaran::findOrFail($request->ta) : (TahunAjaran::aktif() ?? $tahunAjarans->first());
        abort_unless($ta, 404, 'Belum ada Tahun Ajaran.');

        $nilais = NilaiTengah::with('mapel')->where('siswa_id', $siswa->id)->where('tahun_ajaran_id', $ta->id)
            ->whereNotNull('nilai')->get()
            ->sortBy(fn ($n) => $n->mapel->urutan)
            ->groupBy(fn ($n) => $n->mapel->kelompok);

        return view('uts.saya', ['siswa' => $siswa, 'ta' => $ta, 'tahunAjarans' => $tahunAjarans, 'nilais' => $nilais, 'kelompok' => Mapel::KELOMPOK]);
    }

    private function authorizePengajar(Request $request, Pengajar $pengajar): void
    {
        abort_unless($pengajar->guru_id === $request->user()->guru?->id, 403, 'Anda bukan pengajar mapel ini.');
    }
}