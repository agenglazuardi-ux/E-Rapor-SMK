@extends('layouts.app')
@section('title', 'Nilai UTS')
@section('eyebrow', $ta ? 'TA '.$ta->label : 'Rapor')
@section('content')
<style>
    .uts-matrix { border-collapse:collapse; font-size:.88rem; min-width:100%; }
    .uts-matrix th, .uts-matrix td { border:1px solid var(--line); padding:6px 9px; }
    .uts-matrix th { background:var(--forest); color:#fff; font-weight:600; text-align:center; vertical-align:middle; }
    .uts-matrix th small { display:block; font-weight:400; opacity:.8; }
    .uts-matrix td.c { text-align:center; } .uts-matrix .merah { color:#b42318; font-weight:700; }
    .uts-matrix tfoot td { background:#f5f2ea; font-size:.8rem; text-align:center; }
</style>
<div class="panel">
    <div class="panel-head" style="flex-wrap:wrap;gap:10px">
        <div><h2>Nilai Tengah Semester (UTS)</h2><small class="text-muted">Hanya lihat. Nilai diinput oleh guru mapel dan tidak masuk rapor resmi.</small></div>
        <form method="GET" class="d-flex gap-2 flex-wrap">
            <select name="ta" class="form-select w-auto" onchange="this.form.submit()" data-testid="admin-uts-ta">
                @foreach($tahunAjarans as $t)<option value="{{ $t->id }}" @selected($ta && $t->id === $ta->id)>{{ $t->label }}</option>@endforeach
            </select>
            <select name="kelas" class="form-select w-auto" onchange="this.form.submit()" data-testid="admin-uts-kelas">
                <option value="">- Pilih kelas -</option>
                @foreach($kelasList as $k)<option value="{{ $k->id }}" @selected($kelas?->id === $k->id)>{{ $k->nama }}</option>@endforeach
            </select>
        </form>
    </div>

    @if(! $kelas)
        <div class="text-muted py-4 text-center">Pilih kelas untuk melihat nilai UTS siswanya.</div>
    @elseif($pengajars->isEmpty())
        <div class="text-muted py-4 text-center">Kelas {{ $kelas->nama }} belum memiliki penugasan guru pengajar.</div>
    @else
        <p class="small text-muted mb-2">Kelas <b>{{ $kelas->nama }}</b> · {{ $kelas->siswas->count() }} siswa (siswa yang saat ini berada di kelas ini). Nilai merah berada di bawah KKM.</p>
        <div class="table-responsive"><table class="uts-matrix" data-testid="admin-uts-table">
            <thead><tr>
                <th style="width:40px">No</th><th style="text-align:left">Siswa</th>
                @foreach($pengajars as $p)<th title="{{ $p->mapel->nama }}">{{ $p->mapel->kode }}<small>{{ $p->guru?->nama }}</small></th>@endforeach
            </tr></thead>
            <tbody>
            @forelse($kelas->siswas as $i => $s)
                <tr>
                    <td class="c">{{ $i + 1 }}</td>
                    <td><div class="fw-semibold">{{ $s->nama }}</div><small class="text-muted">{{ $s->nis }}</small></td>
                    @foreach($pengajars as $p)
                        @php($n = $nilai[$s->id][$p->mapel_id] ?? null)
                        <td class="c {{ $n && $n->nilai !== null && $n->nilai < $p->mapel->kkm ? 'merah' : '' }}" @if($n?->catatan) title="{{ $n->catatan }}" @endif>{{ $n?->nilai ?? '-' }}@if($n?->catatan) <i class="bi bi-chat-left-text text-muted" style="font-size:.7rem"></i>@endif</td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ 2 + $pengajars->count() }}" class="text-center text-muted py-4">Belum ada siswa di kelas ini.</td></tr>
            @endforelse
            </tbody>
            <tfoot><tr>
                <td colspan="2">Terisi</td>
                @foreach($pengajars as $p)
                    @php($isi = $kelas->siswas->filter(fn ($s) => isset($nilai[$s->id][$p->mapel_id]) && $nilai[$s->id][$p->mapel_id]->nilai !== null)->count())
                    <td>{{ $isi }}/{{ $kelas->siswas->count() }}</td>
                @endforeach
            </tr></tfoot>
        </table></div>
        <p class="small text-muted mt-2 mb-0"><i class="bi bi-chat-left-text"></i> = ada catatan guru (arahkan kursor untuk membaca). Judul kolom adalah kode mapel; arahkan kursor untuk nama lengkapnya.</p>
    @endif
</div>
@endsection