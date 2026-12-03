<?php

namespace App\Services;

use App\Models\Mapel;
use Illuminate\Support\Facades\Validator;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MapelExcel
{
    public const HEADER = ['Kode', 'Nama Mata Pelajaran', 'Kelompok', 'KKM', 'Urutan'];

    public function template(): StreamedResponse
    {
        $book = new Spreadsheet;
        $sheet = $book->getActiveSheet()->setTitle('Data Mapel');
        $sheet->fromArray([self::HEADER], null, 'A1');
        $contoh = [
            ['PAI', 'Pendidikan Agama Islam dan Budi Pekerti', 'Umum', '75', '1'],
            ['BIN', 'Bahasa Indonesia', 'Umum', '75', '2'],
            ['MTK', 'Matematika', 'Umum', '75', '3'],
            ['KJD', 'Komputer dan Jaringan Dasar', 'Kejuruan', '75', '1'],
            ['BJW', 'Bahasa Jawa', 'Muatan Lokal', '75', ''],
        ];
        foreach ($contoh as $i => $row) {
            foreach ($row as $c => $val) {
                $sheet->setCellValueExplicit([$c + 1, $i + 2], (string) $val, DataType::TYPE_STRING);
            }
        }
        $sheet->getStyle('A1:E1')->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
        $sheet->getStyle('A1:E1')->getFill()->setFillType('solid')->getStartColor()->setARGB('FF0F3D2E');
        foreach (range('A', 'E') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
        $sheet->getStyle('A2:A1000')->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
        $sheet->freezePane('A2');

        $info = $book->createSheet()->setTitle('Petunjuk');
        $info->fromArray([
            ['Kolom', 'Keterangan'],
            ['Kode', 'Wajib, unik, maks. 15 karakter (mis. MTK).'],
            ['Nama Mata Pelajaran', 'Wajib.'],
            ['Kelompok', 'Wajib: Umum, Kejuruan, atau Muatan Lokal.'],
            ['KKM', 'Boleh kosong (otomatis 75). Angka 0-100.'],
            ['Urutan', 'Boleh kosong. Urutan tampil di rapor, dihitung per kelompok (Umum 1,2,3… lalu Kejuruan 1,2,3…).'],
            ['', 'Jika dikosongkan, mapel baru otomatis ditaruh di akhir kelompoknya sesuai urutan baris di file ini.'],
        ], null, 'A1');
        $info->getStyle('A1:B1')->getFont()->setBold(true);
        $info->getColumnDimension('A')->setAutoSize(true);
        $info->getColumnDimension('B')->setAutoSize(true);
        $book->setActiveSheetIndex(0);

        return response()->streamDownload(fn () => (new Xlsx($book))->save('php://output'), 'template-import-mapel.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    // Mengembalikan ['baru' => n, 'diperbarui' => n, 'gagal' => [pesan...]].
    public function import(string $path, bool $perbarui): array
    {
        set_time_limit(600);
        $rows = IOFactory::load($path)->getSheet(0)->toArray(null, true, false, false);
        $hasil = ['baru' => 0, 'diperbarui' => 0, 'gagal' => []];

        // Nomor urutan terakhir per kelompok, dipakai untuk mapel baru yang kolom Urutan-nya kosong.
        $terakhir = [];
        foreach (Mapel::KELOMPOK as $k) {
            $terakhir[$k] = (int) Mapel::where('kelompok', $k)->max('urutan');
        }

        foreach (array_slice($rows, 1, null, true) as $i => $r) {
            $baris = $i + 1;
            $r = array_map(fn ($v) => is_string($v) ? trim($v) : $v, array_pad($r, count(self::HEADER), null));
            if (collect($r)->filter(fn ($v) => $v !== null && $v !== '')->isEmpty()) {
                continue;
            }
            [$kode, $nama, $kelompok, $kkm, $urutan] = $r;
            $kode = (string) $kode;
            $kelompok = $this->kelompok($kelompok);
            $kkm = $kkm === null || $kkm === '' ? 75 : $kkm;
            $urutan = $urutan === null || $urutan === '' ? null : $urutan;
            $ada = Mapel::where('kode', $kode)->first();

            $v = Validator::make(compact('kode', 'nama', 'kelompok', 'kkm', 'urutan'), [
                'kode' => 'required|max:15',
                'nama' => 'required|max:255',
                'kelompok' => 'required|in:'.implode(',', Mapel::KELOMPOK),
                'kkm' => 'integer|min:0|max:100',
                'urutan' => 'nullable|integer|min:1',
            ], ['kelompok.in' => 'Kelompok harus Umum, Kejuruan, atau Muatan Lokal.', 'kelompok.required' => 'Kelompok wajib diisi.']);
            $errors = $v->errors()->all();
            if ($ada && ! $perbarui) {
                $errors[] = "Kode {$kode} sudah terdaftar.";
            }
            if ($errors) {
                $hasil['gagal'][] = "Baris {$baris} ({$nama}): ".implode(' ', $errors);
                continue;
            }

            $data = ['kode' => $kode, 'nama' => $nama, 'kelompok' => $kelompok, 'kkm' => (int) $kkm];
            if ($urutan !== null) {
                $data['urutan'] = (int) $urutan;
                $terakhir[$kelompok] = max($terakhir[$kelompok], (int) $urutan);
            } elseif (! $ada) {
                $data['urutan'] = ++$terakhir[$kelompok];
            } // mapel lama tanpa Urutan di file: urutan lamanya dipertahankan

            if ($ada) {
                $ada->update($data);
                $hasil['diperbarui']++;
            } else {
                Mapel::create($data);
                $hasil['baru']++;
            }
        }

        return $hasil;
    }

    private function kelompok($v): ?string
    {
        $v = mb_strtolower(trim((string) $v));

        return match (true) {
            $v === 'umum' => 'Umum',
            $v === 'kejuruan' => 'Kejuruan',
            in_array($v, ['muatan lokal', 'mulok'], true) => 'Muatan Lokal',
            $v === '' => null,
            default => (string) $v,
        };
    }
}