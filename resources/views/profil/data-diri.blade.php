@extends('layouts.app')
@section('title', 'Data Diri')
@section('eyebrow', 'Akun')
@section('content')
<div class="panel" style="max-width:560px">
    <form method="POST" action="{{ route('profil.data-diri.update') }}" data-testid="data-diri-form">
        @csrf @method('PUT')
        <div class="mb-3">
            <label class="form-label">NIGTY</label>
            <input type="text" class="form-control" value="{{ $item->nip }}" disabled data-testid="data-diri-nip">
            <div class="form-text">NIGTY dipakai sebagai username login dan hanya bisa diubah oleh admin.</div>
        </div>
        <div class="mb-3">
            <label class="form-label">Nama Lengkap</label>
            <input type="text" name="nama" value="{{ old('nama', $item->nama) }}" class="form-control @error('nama') is-invalid @enderror" required data-testid="data-diri-nama">
            @error('nama')<div class="invalid-feedback">{{ $message }}</div>@enderror
            <div class="form-text">Sertakan gelar bila perlu. Nama ini tampil di rapor (kolom wali kelas) dan di halaman lain.</div>
        </div>
        <div class="mb-3">
            <label class="form-label">Jenis Kelamin</label>
            <select name="jenis_kelamin" class="form-select @error('jenis_kelamin') is-invalid @enderror" required data-testid="data-diri-jk">
                <option value="L" @selected(old('jenis_kelamin', $item->jenis_kelamin) === 'L')>Laki-laki</option>
                <option value="P" @selected(old('jenis_kelamin', $item->jenis_kelamin) === 'P')>Perempuan</option>
            </select>
            @error('jenis_kelamin')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="mb-4">
            <label class="form-label">Telepon</label>
            <input type="text" name="telepon" value="{{ old('telepon', $item->telepon) }}" class="form-control @error('telepon') is-invalid @enderror" data-testid="data-diri-telepon">
            @error('telepon')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <button class="btn btn-primary" data-testid="data-diri-submit-button"><i class="bi bi-check2 me-1"></i>Simpan Data Diri</button>
    </form>
</div>
@endsection