<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Guru;
use App\Models\User;
use App\Services\GuruExcel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GuruController extends Controller
{
    public function index(Request $request)
    {
        $items = Guru::with(['kelasWali', 'ekstrakurikulers'])->withCount('pengajars')
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('nama', 'like', "%$s%")->orWhere('nip', 'like', "%$s%")))
            ->when(in_array($request->status, ['aktif', 'nonaktif'], true), fn ($q) => $q->where('status', $request->status))
            ->orderBy('nama')->paginate(15)->withQueryString();

        return view('admin.guru.index', compact('items'));
    }

    public function importForm()
    {
        return view('admin.guru.import', ['header' => GuruExcel::HEADER]);
    }

    public function import(Request $request, GuruExcel $excel)
    {
        $request->validate(['file' => 'required|file|mimes:xlsx,xls,csv|max:10240'], ['file.mimes' => 'File harus berformat .xlsx, .xls, atau .csv.']);
        $hasil = $excel->import($request->file('file')->getRealPath(), $request->boolean('perbarui'));

        return redirect()->route('admin.guru.import.form')->with('hasil_import', $hasil);
    }

    public function template(GuruExcel $excel)
    {
        return $excel->template();
    }

    public function create()
    {
        return view('admin.guru.form', ['item' => new Guru]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['nama'],
                'username' => $data['nip'],
                'role' => 'guru',
                'password' => $data['password'] ?: $data['nip'],
            ]);
            $user->guru()->create($data);
        });

        return redirect()->route('admin.guru.index')->with('success', 'Guru ditambahkan. Login: NIGTY, password default: NIGTY (jika dikosongkan).');
    }

    public function edit(Guru $guru)
    {
        return view('admin.guru.form', ['item' => $guru]);
    }

    public function update(Request $request, Guru $guru)
    {
        $data = $this->validated($request, $guru);
        DB::transaction(function () use ($data, $guru) {
            $guru->update($data);
            $userData = ['name' => $data['nama'], 'username' => $data['nip']];
            if (! empty($data['password'])) {
                $userData['password'] = $data['password'];
            }
            $guru->user->update($userData);
        });

        return redirect()->route('admin.guru.index')->with('success', 'Data guru diperbarui.');
    }

    // Aktifkan / nonaktifkan guru. Guru nonaktif tidak bisa login dan tidak muncul di pilihan guru,
    // tetapi datanya tetap ada untuk riwayat.
    public function toggleStatus(Guru $guru)
    {
        if ($guru->status === 'nonaktif') {
            $guru->update(['status' => 'aktif']);

            return back()->with('success', "Guru {$guru->nama} diaktifkan kembali.");
        }
        if ($guru->kelasWali()->exists()) {
            $daftar = $guru->kelasWali()->pluck('nama')->join(', ');

            return back()->with('error', "Guru {$guru->nama} masih menjadi wali kelas {$daftar}. Ganti wali kelasnya terlebih dahulu di menu Kelas & Wali.");
        }
        if ($guru->ekstrakurikulers()->exists()) {
            $daftar = $guru->ekstrakurikulers()->pluck('nama')->join(', ');

            return back()->with('error', "Guru {$guru->nama} masih menjadi pembina ekstrakurikuler {$daftar}. Ganti pembinanya terlebih dahulu di menu Ekstrakurikuler.");
        }
        $guru->update(['status' => 'nonaktif']);
        $sisa = $guru->pengajars()->count();
        $catatan = $sisa ? " Masih ada {$sisa} penugasan mengajar — alihkan ke guru lain di menu Penugasan Pengajar." : '';

        return back()->with('success', "Guru {$guru->nama} dinonaktifkan dan tidak bisa login.".$catatan);
    }

    public function destroy(Guru $guru)
    {
        if ($guru->kelasWali()->exists()) {
            $daftar = $guru->kelasWali()->pluck('nama')->join(', ');
            return back()->with('error', "Guru {$guru->nama} masih menjadi wali kelas {$daftar}. Ganti wali kelasnya terlebih dahulu di menu Kelas & Wali.");
        }
        if ($guru->ekstrakurikulers()->exists()) {
            $daftar = $guru->ekstrakurikulers()->pluck('nama')->join(', ');
            return back()->with('error', "Guru {$guru->nama} masih menjadi pembina ekstrakurikuler {$daftar}. Ganti pembinanya terlebih dahulu di menu Ekstrakurikuler.");
        }
        $guru->user->delete();

        return back()->with('success', 'Guru dihapus.');
    }

    private function validated(Request $request, ?Guru $guru = null): array
    {
        return $request->validate([
            'nip' => 'required|string|max:30|unique:gurus,nip,'.$guru?->id.'|unique:users,username,'.$guru?->user_id,
            'nama' => 'required|string|max:255',
            'jenis_kelamin' => 'required|in:L,P',
            'telepon' => 'nullable|string|max:20',
            'password' => 'nullable|string|min:6',
        ], [], ['nip' => 'NIGTY']);
    }
}