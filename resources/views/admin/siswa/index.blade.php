@extends('layouts.app')
@section('title', 'Data Siswa')
@section('eyebrow', 'Data Master')
@section('content')
<div class="panel">
    <div class="panel-head">
        <h2>Daftar Siswa</h2>
        <div class="d-flex gap-2 flex-wrap">
            <a href="{{ route('admin.siswa.import.form') }}" class="btn btn-accent" data-testid="import-siswa-btn"><i class="bi bi-file-earmark-arrow-up me-1"></i>Import Excel</a>
            <a href="{{ route('admin.siswa.export', request()->query()) }}" class="btn btn-light" data-testid="export-siswa-btn"><i class="bi bi-file-earmark-excel me-1"></i>Export Excel</a>
            <a href="{{ route('admin.siswa.create') }}" class="btn btn-primary" data-testid="add-siswa-btn"><i class="bi bi-plus-lg me-1"></i>Tambah</a>
        </div>
    </div>
    <form class="d-flex gap-2 flex-wrap mb-3">
        <select name="kelas_id" class="form-select w-auto" data-testid="siswa-filter-kelas"><option value="">Semua kelas</option>
            @foreach($kelas as $k)<option value="{{ $k->id }}" @selected(request('kelas_id') == $k->id)>{{ $k->nama }}</option>@endforeach
        </select>
        <select name="status" class="form-select w-auto" data-testid="siswa-filter-status"><option value="">Semua status</option>
            @foreach(['aktif' => 'Aktif', 'lulus' => 'Lulus', 'pindah' => 'Pindah/Keluar'] as $v => $l)<option value="{{ $v }}" @selected(request('status') === $v)>{{ $l }}</option>@endforeach
        </select>
        <input name="q" value="{{ request('q') }}" class="form-control w-auto" placeholder="Cari nama / NIS" data-testid="siswa-search-input">
        <select name="per_page" class="form-select w-auto" title="Jumlah data per halaman" onchange="this.form.submit()" data-testid="siswa-per-page">
            @foreach([10, 20, 50, 100] as $n)<option value="{{ $n }}" @selected((int) request('per_page', 20) === $n)>Tampilkan {{ $n }}</option>@endforeach
        </select>
        <button class="btn btn-light" data-testid="siswa-search-btn"><i class="bi bi-search"></i> Filter</button>
    </form>
    {{-- Ubah status banyak siswa sekaligus. Kotak centang di tabel terhubung ke form ini lewat atribut form="bulkForm". --}}
    <form id="bulkForm" method="POST" action="{{ route('admin.siswa.status-massal') }}" class="border rounded-3 p-3 mb-3 bg-light" data-testid="bulk-status-form">
        @csrf
        <input type="hidden" name="f_kelas_id" value="{{ request('kelas_id') }}">
        <input type="hidden" name="f_status" value="{{ request('status') }}">
        <input type="hidden" name="f_q" value="{{ request('q') }}">
        <div class="d-flex gap-2 flex-wrap align-items-center">
            <strong class="me-1"><i class="bi bi-ui-checks-grid me-1"></i>Ubah status sekaligus</strong>
            <span class="badge text-bg-secondary" id="bulkCount">0 dipilih</span>
            <select name="status" id="bulkStatus" class="form-select w-auto" data-testid="bulk-status-select">
                <option value="aktif">Aktif</option><option value="lulus">Lulus</option><option value="pindah">Pindah / Keluar</option>
            </select>
            <select name="kelas_id" id="bulkKelas" class="form-select w-auto" data-testid="bulk-kelas-select">
                <option value="">Pilih kelas…</option>
                @foreach($kelas as $k)<option value="{{ $k->id }}">{{ $k->nama }}</option>@endforeach
            </select>
            <input type="number" name="tahun_lulus" id="bulkTahun" class="form-control w-auto" style="width:130px" placeholder="Tahun lulus" value="{{ ($taAktif = \App\Models\TahunAjaran::aktif()) ? (int) substr($taAktif->nama, 0, 4) : '' }}">
            <button type="submit" class="btn btn-primary" data-testid="bulk-status-submit"><i class="bi bi-check2-all me-1"></i>Terapkan</button>
        </div>
        @if(request()->filled('kelas_id') || request()->filled('status') || request()->filled('q'))
            <div class="form-check mt-2">
                <input class="form-check-input" type="checkbox" name="semua_hasil" value="1" id="bulkSemua">
                <label class="form-check-label small" for="bulkSemua">Terapkan ke <strong>semua {{ $items->total() }} siswa</strong> hasil filter (bukan hanya yang dicentang di halaman ini)</label>
            </div>
        @endif
    </form>
    <div class="table-responsive"><table class="table table-hover" data-testid="siswa-table">
        <thead><tr><th style="width:36px"><input type="checkbox" class="form-check-input" id="cekSemua" title="Pilih semua di halaman ini"></th><th>NIS</th><th>NISN</th><th>Nama</th><th>L/P</th><th>Kelas</th><th>Status</th><th>TTL</th><th></th></tr></thead>
        <tbody>
        @forelse($items as $it)
            <tr><td><input type="checkbox" class="form-check-input cek-siswa" name="ids[]" value="{{ $it->id }}" form="bulkForm"></td><td class="font-monospace small">{{ $it->nis }}</td><td class="font-monospace small">{{ $it->nisn ?? '-' }}</td><td class="fw-semibold">{{ $it->nama }}</td><td>{{ $it->jenis_kelamin }}</td>
                <td>{{ $it->kelas?->nama ?? '-' }}</td>
                <td><span class="badge {{ $it->status === 'aktif' ? 'badge-tuntas' : 'text-bg-warning' }}" data-testid="siswa-status-{{ $it->id }}">{{ ucfirst($it->status) }}{{ $it->tahun_lulus ? ' '.$it->tahun_lulus : '' }}</span></td>
                <td class="small">{{ $it->tempat_lahir }}{{ $it->tanggal_lahir ? ', '.$it->tanggal_lahir->format('d-m-Y') : '' }}</td>
                <td>@include('partials.actions', ['edit' => route('admin.siswa.edit', $it), 'delete' => route('admin.siswa.destroy', $it), 'tid' => 'siswa-'.$it->id])</td></tr>
        @empty
            <tr><td colspan="9" class="text-center text-muted py-4">Belum ada data.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    {{ $items->links('pagination::bootstrap-5') }}
</div>
@endsection
@push('scripts')
<script>
(function () {
    const form = document.getElementById('bulkForm');
    const cekSemua = document.getElementById('cekSemua');
    const cek = () => Array.from(document.querySelectorAll('.cek-siswa'));
    const status = document.getElementById('bulkStatus');
    const kelas = document.getElementById('bulkKelas');
    const tahun = document.getElementById('bulkTahun');
    const hitung = document.getElementById('bulkCount');
    const semua = document.getElementById('bulkSemua');

    function segarkan() {
        const n = cek().filter(c => c.checked).length;
        hitung.textContent = n + ' dipilih';
        if (cekSemua) cekSemua.checked = n > 0 && n === cek().length;
        kelas.style.display = status.value === 'aktif' ? '' : 'none';
        kelas.required = status.value === 'aktif';
        tahun.style.display = status.value === 'lulus' ? '' : 'none';
    }
    if (cekSemua) cekSemua.addEventListener('change', () => { cek().forEach(c => c.checked = cekSemua.checked); segarkan(); });
    cek().forEach(c => c.addEventListener('change', segarkan));
    status.addEventListener('change', segarkan);
    segarkan();

    form.addEventListener('submit', function (e) {
        const n = cek().filter(c => c.checked).length;
        const modeSemua = semua && semua.checked;
        if (!modeSemua && n === 0) { e.preventDefault(); alert('Pilih minimal satu siswa dengan mencentang kotak di tabel.'); return; }
        const teks = modeSemua ? 'SEMUA siswa hasil filter' : n + ' siswa terpilih';
        if (!confirm('Ubah status ' + teks + ' menjadi "' + status.options[status.selectedIndex].text + '"?')) e.preventDefault();
    });
})();
</script>
@endpush