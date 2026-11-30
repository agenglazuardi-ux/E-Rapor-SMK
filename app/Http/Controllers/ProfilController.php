<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class ProfilController extends Controller
{
    // Guru mengubah data dirinya sendiri.NIGTY (username login) hanya bisa diubah admin.
    public function dataDiri(Request $request)
    {
        $guru = $request->user()->guru;
        abort_unless($guru, 403, 'Halaman ini khusus untuk guru.');

        return view('profil.data-diri', ['item' => $guru]);
    }

    public function simpanDataDiri(Request $request)
    {
        $guru = $request->user()->guru;
        abort_unless($guru, 403, 'Halaman ini khusus untuk guru.');

        $data = $request->validate([
            'nama' => 'required|string|max:255',
            'jenis_kelamin' => 'required|in:L,P',
            'telepon' => 'nullable|string|max:20',
        ]);

        DB::transaction(function () use ($guru, $data, $request) {
            $guru->update($data);
            $request->user()->update(['name' => $data['nama']]);
        });

        return back()->with('success', 'Data diri berhasil diperbarui.');
    }

    public function edit()
    {
        return view('profil.password');
    }

    public function update(Request $request)
    {
        $request->validate([
            'password_lama' => 'required',
            'password' => 'required|min:6|confirmed',
        ]);

        if (! Hash::check($request->password_lama, $request->user()->password)) {
            return back()->withErrors(['password_lama' => 'Password lama tidak sesuai.']);
        }

        $request->user()->update(['password' => $request->password]);

        return back()->with('success', 'Password berhasil diubah.');
    }
}