<?php

namespace App\Services;

use App\Models\Guru;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class GuruExcel
{
    public const HEADER = ['NIGTY', 'Nama Lengkap', 'L/P', 'Telepon'];

    public function template(): StreamedResponse
    {
        $book = $this->book([['198501012010011001', 'Contoh Nama Guru, S.Pd.', 'L', '081234567890']]);

        return $this->download($book, 'template-import-guru.xlsx');
    }

    // Mengembalikan ['baru' => n, 'diperbarui' => n, 'gagal' => [pesan...]].
    public function import(string $path, bool $perbarui): array
    {
        set_time_limit(600);
        $rows = IOFactory::load($path)->getSheet(0)->toArray(null, true, false, false);
        $hasil = ['baru' => 0, 'diperbarui' => 0, 'gagal' => []];

        foreach (array_slice($rows, 1, null, true) as $i => $r) {
            $baris = $i + 1;
            $r = array_map(fn ($v) => is_string($v) ? trim($v) : $v, array_pad($r, count(self::HEADER), null));
            if (collect($r)->filter(fn ($v) => $v !== null && $v !== '')->isEmpty()) {
                continue;
            }
            [$nip, $nama, $jk, $telepon] = $r;
            $nip = (string) $nip;
            $jk = $this->jenisKelamin($jk);
            $telepon = $telepon === null || $telepon === '' ? null : (string) $telepon;
            $ada = Guru::where('nip', $nip)->first();

            $v = Validator::make(compact('nip', 'nama', 'jk', 'telepon'), [
                'nip' => 'required|max:30',
                'nama' => 'required|max:255',
                'jk' => 'required|in:L,P',
                'telepon' => 'nullable|max:20',
            ], ['jk.in' => 'L/P harus L atau P.', 'jk.required' => 'L/P wajib diisi.']);
            $errors = $v->errors()->all();
            if ($ada && ! $perbarui) {
                $errors[] = "NIGTY {$nip} sudah terdaftar.";
            }
            // Akun guru "yatim" (data guru sudah terhapus, akun login masih ada) dipakai ulang, bukan ditolak.
            $yatim = null;
            if (! $ada && ($pemilik = User::where('username', $nip)->first())) {
                if ($pemilik->role === 'guru' && ! $pemilik->guru) {
                    $yatim = $pemilik;
                } else {
                    $errors[] = "Username {$nip} sudah dipakai akun lain.";
                }
            }
            if ($errors) {
                $hasil['gagal'][] = "Baris {$baris} ({$nama}): ".implode(' ', $errors);
                continue;
            }

            $data = ['nip' => $nip, 'nama' => $nama, 'jenis_kelamin' => $jk, 'telepon' => $telepon];

            DB::transaction(function () use ($ada, $data, $nip, $yatim) {
                if ($ada) {
                    $ada->update($data);
                    $ada->user->update(['name' => $data['nama']]);

                    return;
                }
                if ($yatim) {
                    $yatim->update(['name' => $data['nama'], 'password' => Hash::make($nip, ['rounds' => 10])]);
                    $yatim->guru()->create($data);

                    return;
                }
                $user = User::create(['name' => $data['nama'], 'username' => $nip, 'role' => 'guru', 'password' => Hash::make($nip, ['rounds' => 10])]);
                $user->guru()->create($data);
            });
            $ada ? $hasil['diperbarui']++ : $hasil['baru']++;
        }

        return $hasil;
    }

    private function jenisKelamin($v): ?string
    {
        $v = mb_strtoupper(trim((string) $v));

        return match (true) {
            in_array($v, ['L', 'LAKI-LAKI', 'LAKI LAKI', 'PRIA'], true) => 'L',
            in_array($v, ['P', 'PEREMPUAN', 'WANITA'], true) => 'P',
            $v === '' => null,
            default => $v,
        };
    }

    private function book(array $rows): Spreadsheet
    {
        $book = new Spreadsheet;
        $sheet = $book->getActiveSheet()->setTitle('Data Guru');
        $sheet->fromArray([self::HEADER], null, 'A1');
        foreach ($rows as $i => $row) {
            foreach (array_values($row) as $c => $val) {
                $sheet->setCellValueExplicit([$c + 1, $i + 2], (string) $val, DataType::TYPE_STRING);
            }
        }
        $last = $sheet->getHighestColumn();
        $sheet->getStyle("A1:{$last}1")->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
        $sheet->getStyle("A1:{$last}1")->getFill()->setFillType('solid')->getStartColor()->setARGB('FF0F3D2E');
        foreach (range('A', $last) as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
        // NIGTY & Telepon diformat teks agar angka 0 di depan tidak hilang saat diketik/ditempel di Excel.
        $sheet->getStyle('A2:A1000')->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
        $sheet->getStyle('D2:D1000')->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
        $sheet->freezePane('A2');

        return $book;
    }

    private function download(Spreadsheet $book, string $nama): StreamedResponse
    {
        return response()->streamDownload(fn () => (new Xlsx($book))->save('php://output'), $nama, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}