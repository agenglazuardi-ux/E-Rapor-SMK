@extends('layouts.app')
@section('title', 'Data Guru')
@section('eyebrow', 'Data Master')
@section('content')
<div class="panel">
    <div class="panel-head">
        <h2>Daftar Guru</h2>
        <div class="d-flex gap-2">
            <form class="d-flex gap-2"><input name="q" value="{{ request('q') }}" class="form-control" placeholder="Cari nama / NIGTY" data-testid="guru-search-input"><select name="status" class="form-select w-auto" onchange="this.form.submit()" data-testid="guru-status-filter"><option value="">Semua status</option><option value="aktif" @selected(request('status') === 'aktif')>Aktif</option><option value="nonaktif" @selected(request('status') === 'nonaktif')>Nonaktif</option></select><button class="btn btn-light" data-testid="guru-search-btn"><i class="bi bi-search"></i></button></form>
            <a href="{{ route('admin.guru.import.form') }}" class="btn btn-accent" data-testid="import-guru-btn"><i class="bi bi-file-earmark-arrow-up me-1"></i>Import Excel</a>
            <a href="{{ route('admin.guru.create') }}" class="btn btn-primary" data-testid="add-guru-btn"><i class="bi bi-plus-lg me-1"></i>Tambah</a>
        </div>
    </div>
    <div class="table-responsive"><table class="table table-hover" data-testid="guru-table">
        <thead><tr><th>NIGTY</th><th>Nama</th><th>L/P</th><th>Telepon</th><th>Mengajar</th><th>Wali Kelas</th><th>Ekstrakurikuler</th><th>Status</th><th></th></tr></thead>
        <tbody>
        @forelse($items as $it)
            <tr><td class="font-monospace small">{{ $it->nip }}</td><td class="fw-semibold">{{ $it->nama }}</td><td>{{ $it->jenis_kelamin }}</td><td>{{ $it->telepon ?? '-' }}</td>
                <td>{{ $it->pengajars_count }} mapel</td><td>{{ $it->kelasWali->pluck('nama')->join(', ') ?: '-' }}</td>
                <td>@forelse($it->ekstrakurikulers as $e)<span class="badge text-bg-light border me-1">{{ $e->nama }}</span>@empty - @endforelse</td>
                <td>@if($it->status === 'nonaktif')<span class="badge text-bg-secondary">Nonaktif</span>@else<span class="badge text-bg-success">Aktif</span>@endif</td>
                <td><div class="d-flex gap-1 justify-content-end align-items-start">
                    <form method="POST" action="{{ route('admin.guru.status', $it) }}" onsubmit="return confirm('{{ $it->status === 'nonaktif' ? 'Aktifkan kembali guru ini?' : 'Nonaktifkan guru ini? Guru tidak bisa login lagi dan tidak muncul di pilihan guru.' }}')">
                        @csrf
                        <button class="btn btn-sm {{ $it->status === 'nonaktif' ? 'btn-outline-success' : 'btn-outline-warning' }}" title="{{ $it->status === 'nonaktif' ? 'Aktifkan' : 'Nonaktifkan' }}" data-testid="status-guru-{{ $it->id }}"><i class="bi {{ $it->status === 'nonaktif' ? 'bi-person-check' : 'bi-person-slash' }}"></i></button>
                    </form>
                    @include('partials.actions', ['edit' => route('admin.guru.edit', $it), 'delete' => route('admin.guru.destroy', $it), 'tid' => 'guru-'.$it->id])
                </div></td></tr>
        @empty
            <tr><td colspan="9" class="text-center text-muted py-4">Belum ada data.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    {{ $items->links('pagination::bootstrap-5') }}
</div>
@endsection