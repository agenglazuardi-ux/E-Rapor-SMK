@extends('layouts.app')
@section('title', 'Nilai UTS')
@section('eyebrow', 'TA '.$ta->label)
@section('content')
<style>
    .uts-table { width:100%; border-collapse:collapse; font-size:.92rem; min-width:480px; }
    .uts-table th, .uts-table td { border:1px solid var(--line); padding:8px 10px; }
    .uts-table th { background:var(--forest); color:#fff; font-weight:600; text-align:center; }
    .uts-table .kelompok td { background:#f5f2ea; font-weight:700; }
    .uts-table .c { text-align:center; } .uts-table .merah { color:#b42318; font-weight:700; }
</style>
<div class="panel">
    <div class="panel-head" style="flex-wrap:wrap;gap:10px">
        <div><h2>Nilai Tengah Semester (UTS)</h2><small class="text-muted">{{ $siswa->nama }} · NIS {{ $siswa->nis }}</small></div>
        <form method="GET" class="d-flex gap-2 align-items-center">
            <select name="ta" class="form-select w-auto" onchange="this.form.submit()" data-testid="uts-ta-select">
                @foreach($tahunAjarans as $t)<option value="{{ $t->id }}" @selected($t->id === $ta->id)>{{ $t->label }}</option>@endforeach
            </select>
        </form>
    </div>
    <div class="alert alert-info small"><i class="bi bi-info-circle me-1"></i>Ini nilai sementara (rapor bayangan) untuk memantau perkembanganmu, <b>bukan nilai rapor resmi</b>. Nilai merah berada di bawah KKM.</div>

    @if($nilais->isEmpty())
        <div class="text-muted py-4 text-center" data-testid="uts-kosong">Belum ada nilai UTS untuk semester ini.</div>
    @else
        <div class="table-responsive"><table class="uts-table" data-testid="uts-table">
            <thead><tr><th style="width:40px">No</th><th>Mata Pelajaran</th><th style="width:90px">Nilai</th><th>Catatan Guru</th></tr></thead>
            <tbody>
            @php($no = 1)
            @foreach($kelompok as $k)
                @if(isset($nilais[$k]))
                    <tr class="kelompok"><td colspan="4">{{ $k }}</td></tr>
                    @foreach($nilais[$k] as $n)
                        <tr>
                            <td class="c">{{ $no++ }}</td>
                            <td>{{ $n->mapel->nama }}</td>
                            <td class="c {{ $n->nilai < $n->mapel->kkm ? 'merah' : '' }}">{{ $n->nilai }}</td>
                            <td>{{ $n->catatan ?: '-' }}</td>
                        </tr>
                    @endforeach
                @endif
            @endforeach
            </tbody>
        </table></div>
    @endif
</div>
@endsection