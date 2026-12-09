@extends('layouts.app')
@section('title', $pengajar->mapel->nama.' · '.$pengajar->kelas->nama)
@section('eyebrow', 'Nilai UTS · TA '.$ta->label)
@section('content')
<div class="panel">
    <div class="panel-head">
        <div><h2>Nilai Tengah Semester (UTS)</h2><small class="text-muted">KKM: <b>{{ $pengajar->mapel->kkm }}</b>. Hanya dilihat siswa, tidak masuk rapor resmi. Kosongkan nilai dan catatan untuk menghapus.</small></div>
        <a href="{{ route('uts.index') }}" class="btn btn-light" data-testid="back-to-uts-list"><i class="bi bi-arrow-left"></i> Kembali</a>
    </div>
    <form method="POST" action="{{ route('uts.update', $pengajar) }}" data-testid="uts-form">
        @csrf
        <div class="table-responsive"><table class="table">
            <thead><tr><th>#</th><th>Siswa</th><th class="text-center" style="width:130px">Nilai UTS</th><th>Catatan (opsional)</th></tr></thead>
            <tbody>
            @forelse($siswas as $i => $s)
                @php($n = $nilais[$s->id] ?? null)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td><div class="fw-semibold">{{ $s->nama }}</div><small class="text-muted">{{ $s->nis }}</small></td>
                    <td class="text-center"><input type="number" min="0" max="100" name="nilai[{{ $s->id }}][nilai]" value="{{ old("nilai.$s->id.nilai", $n?->nilai) }}" class="form-control mx-auto @error("nilai.$s->id.nilai") is-invalid @enderror" style="max-width:100px" data-testid="uts-input-{{ $s->id }}">
                        @error("nilai.$s->id.nilai")<div class="invalid-feedback">{{ $message }}</div>@enderror</td>
                    <td><input type="text" maxlength="500" name="nilai[{{ $s->id }}][catatan]" value="{{ old("nilai.$s->id.catatan", $n?->catatan) }}" class="form-control form-control-sm" placeholder="mis. perlu belajar lagi bab 2" data-testid="uts-catatan-{{ $s->id }}"></td>
                </tr>
            @empty
                <tr><td colspan="4" class="text-center text-muted py-4">Belum ada siswa di kelas ini.</td></tr>
            @endforelse
            </tbody>
        </table></div>
        @if($siswas->count())<button class="btn btn-primary btn-lg" data-testid="simpan-uts-button"><i class="bi bi-save me-1"></i>Simpan Nilai UTS</button>@endif
    </form>
</div>
@endsection