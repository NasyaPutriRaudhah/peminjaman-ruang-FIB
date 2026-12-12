<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Seeder: Import daftar ruang FIB dari file Excel (.xlsx).
 *
 * Menggunakan ZipArchive + SimpleXML secara langsung (tanpa PhpSpreadsheet)
 * sehingga tidak bergantung pada is_readable() yang kadang bermasalah di
 * beberapa environment Windows / sandbox.
 *
 * Kolom Excel (baris header ada di baris 2, data mulai baris 3):
 *   A: NO  B: KODE RUANG  C: KODE RUANG INTERNAL  D: NAMA RUANG
 *   E: GEDUNG  F: LANTAI  G: KAPASITAS  H: LUAS RUANG (m2)
 *   I: RATIO  J: TIPE RUANG  K: KONDISI RUANG  L: PIC
 */
class DaftarRuangFib extends Seeder
{
    public function run()
    {
        $filePath = $this->resolveExcelPath();
        if ($filePath === null) {
            throw new \RuntimeException(
                'File Excel daftar ruang FIB tidak ditemukan. ' .
                'Letakkan file Daftar_Ruang*.xlsx di root project atau di ' .
                'app/Database/Seeds/data/Daftar_Ruang_FIB.xlsx'
            );
        }

        echo "Membaca file: $filePath\n";
        $rows = $this->parseXlsx($filePath);
        echo "Total baris data: " . count($rows) . "\n";

        $gedungTable = $this->db->table('gedung');
        $ruangTable  = $this->db->table('ruang');

        // ---- cache gedung yang sudah ada ----
        $gedungCache = [];
        foreach ($gedungTable->get()->getResultArray() as $row) {
            $gedungCache[$this->normalizeKey($row['nama_gedung'])] = (int) $row['id'];
        }

        // ---- cache ruang yang sudah ada (by kode_ruang & nama_ruang) ----
        $existingByKode = [];
        $existingByNama = [];
        $hasKodeRuang   = $this->db->fieldExists('kode_ruang', 'ruang');
        foreach ($ruangTable->get()->getResultArray() as $row) {
            if ($hasKodeRuang && !empty($row['kode_ruang'])) {
                $existingByKode[$row['kode_ruang']] = (int) $row['id'];
            }
            $existingByNama[$this->normalizeKey($row['nama_ruang'])] = (int) $row['id'];
        }

        $inserted = 0;
        $updated  = 0;

        foreach ($rows as $cols) {
            // $cols adalah array indexed by kolom huruf: A, B, C, ...
            $kodeRuang    = trim($cols['B'] ?? '');
            $kodeInternal = trim($cols['C'] ?? '');
            $namaRuangRaw = trim($cols['D'] ?? '');
            $gedungRaw    = trim($cols['E'] ?? '');
            $lantai       = trim($cols['F'] ?? '');
            $kapasitas    = $this->toInt($cols['G'] ?? null);
            $luas         = trim($cols['H'] ?? '');
            $tipeRuang    = trim($cols['J'] ?? '');
            $kondisi      = trim($cols['K'] ?? '');
            $pic          = trim($cols['L'] ?? '');

            // Skip baris kosong
            if ($kodeRuang === '' && $namaRuangRaw === '' && $gedungRaw === '') {
                continue;
            }

            // ---- gedung ----
            $namaGedung = $this->cleanGedungName($gedungRaw);
            if ($namaGedung === '') {
                $namaGedung = 'Gedung FIB';
            }

            $gedungKey = $this->normalizeKey($namaGedung);
            if (!isset($gedungCache[$gedungKey])) {
                $gedungTable->insert([
                    'nama_gedung' => $namaGedung,
                    'lokasi'      => 'Fakultas Ilmu Budaya UGM',
                ]);
                $gedungCache[$gedungKey] = (int) $this->db->insertID();
                echo "  + Gedung baru: $namaGedung\n";
            }
            $gedungId = $gedungCache[$gedungKey];

            // ---- compose data ruang ----
            $namaRuang = $this->composeNamaRuang($kodeInternal, $namaRuangRaw);
            $catatan   = $this->composeCatatan($kodeRuang, $kodeInternal, $lantai, $tipeRuang, $kondisi, $pic, $luas);

            $data = [
                'gedung_id'         => $gedungId,
                'departemen_id'     => null,
                'nama_ruang'        => $namaRuang,
                'kapasitas'         => $kapasitas,
                'fasilitas'         => $tipeRuang !== '' ? $tipeRuang : null,
                'dapat_disewa'      => 1,
                'harga_sewa_bawaan' => 0,
                'lokasi'            => $lantai !== '' ? $lantai : $namaGedung,
                'catatan'           => $catatan,
            ];

            if ($hasKodeRuang) {
                $data['kode_ruang']    = $kodeRuang !== '' ? $kodeRuang : null;
                $data['kode_internal'] = $kodeInternal !== '' ? $kodeInternal : null;
                $data['tipe_ruang']    = $tipeRuang !== '' ? $tipeRuang : null;
            }

            // ---- upsert ----
            $existingId = null;
            if ($kodeRuang !== '' && isset($existingByKode[$kodeRuang])) {
                $existingId = $existingByKode[$kodeRuang];
            } elseif (isset($existingByNama[$this->normalizeKey($namaRuang)])) {
                $existingId = $existingByNama[$this->normalizeKey($namaRuang)];
            }

            if ($existingId) {
                $ruangTable->where('id', $existingId)->update($data);
                $updated++;
            } else {
                $ruangTable->insert($data);
                $newId = (int) $this->db->insertID();
                if ($kodeRuang !== '') {
                    $existingByKode[$kodeRuang] = $newId;
                }
                $existingByNama[$this->normalizeKey($namaRuang)] = $newId;
                $inserted++;
            }
        }

        echo "\n=== Selesai ===\n";
        echo "Ruang baru  : $inserted\n";
        echo "Ruang update: $updated\n";

        log_message('info', "DaftarRuangFib seeder: inserted={$inserted} updated={$updated} from {$filePath}");
    }

    // -------------------------------------------------------------------------
    // XLSX Parser — ZipArchive + DOM (tidak memakai PhpSpreadsheet)
    // -------------------------------------------------------------------------

    /**
     * Parse file .xlsx dan kembalikan array of associative arrays
     * ['A' => val, 'B' => val, ...] untuk setiap baris data (mulai baris 3).
     */
    private function parseXlsx(string $path): array
    {
        $zip = new \ZipArchive();
        if ($zip->open($path) !== true) {
            throw new \RuntimeException("Tidak dapat membuka file: $path");
        }

        // 1. Shared strings
        $sharedStrings = [];
        $ssXml = $zip->getFromName('xl/sharedStrings.xml');
        if ($ssXml) {
            $dom = new \DOMDocument();
            $dom->loadXML($ssXml);
            foreach ($dom->getElementsByTagName('si') as $si) {
                // Gabungkan semua teks dalam <si> (mendukung rich text)
                $text = '';
                foreach ($si->getElementsByTagName('t') as $t) {
                    $text .= $t->textContent;
                }
                $sharedStrings[] = $text;
            }
        }

        // 2. Sheet pertama
        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();

        if (!$sheetXml) {
            return [];
        }

        $dom = new \DOMDocument();
        $dom->loadXML($sheetXml);

        $allRows = [];
        foreach ($dom->getElementsByTagName('row') as $rowEl) {
            $rowNum = (int) $rowEl->getAttribute('r');
            if ($rowNum < 3) {
                continue; // skip judul & header (baris 1-2)
            }

            $rowData = [];
            foreach ($rowEl->getElementsByTagName('c') as $cellEl) {
                $ref  = $cellEl->getAttribute('r');  // e.g. "B5"
                $type = $cellEl->getAttribute('t');

                $vNodes = $cellEl->getElementsByTagName('v');
                $val    = $vNodes->length > 0 ? $vNodes->item(0)->textContent : '';

                if ($type === 's') {
                    // shared string
                    $val = $sharedStrings[(int) $val] ?? '';
                } elseif ($type === 'str') {
                    // formula result — sudah ada di $val
                } else {
                    // number / date — gunakan apa adanya
                }

                // Ambil huruf kolom dari referensi sel
                preg_match('/^([A-Z]+)/', $ref, $m);
                $col = $m[1] ?? '';
                if ($col !== '') {
                    $rowData[$col] = $val;
                }
            }

            if (!empty($rowData)) {
                $allRows[] = $rowData;
            }
        }

        return $allRows;
    }

    // -------------------------------------------------------------------------
    // Helper: resolve path Excel
    // -------------------------------------------------------------------------

    private function resolveExcelPath(): ?string
    {
        // 1. Salinan di Seeds/data/ (paling diutamakan)
        $seedCopy = APPPATH . 'Database/Seeds/data/Daftar_Ruang_FIB.xlsx';
        if (is_file($seedCopy) && is_readable($seedCopy)) {
            return $seedCopy;
        }

        // 2. File asli di root project (coba fopen karena is_readable kadang false)
        $candidates = glob(ROOTPATH . 'Daftar_Ruang*.xlsx') ?: [];
        foreach ($candidates as $path) {
            if (@fopen($path, 'rb') !== false) {
                return $path;
            }
        }

        // 3. Seeds/data/ tanpa cek is_readable (fallback)
        if (is_file($seedCopy)) {
            return $seedCopy;
        }

        return null;
    }

    // -------------------------------------------------------------------------
    // Helper: nama gedung & ruang
    // -------------------------------------------------------------------------

    /** Hapus kode gedung di dalam kurung di akhir nama, misal "(4.1.4.19)" */
    private function cleanGedungName(string $raw): string
    {
        $name = preg_replace('/\s*\([^)]*\)\s*$/', '', $raw);
        return trim((string) $name);
    }

    private function composeNamaRuang(string $internal, string $nama): string
    {
        if (
            $internal !== ''
            && $nama !== ''
            && stripos($nama, $internal) === false
            && stripos($internal, $nama) === false
        ) {
            return $internal . ' - ' . $nama;
        }
        if ($nama !== '') {
            return $nama;
        }
        return $internal !== '' ? $internal : 'Ruang FIB';
    }

    private function composeCatatan(
        string $kode,
        string $internal,
        string $lantai,
        string $tipe,
        string $kondisi,
        string $pic,
        string $luas
    ): string {
        $parts = [];
        if ($kode !== '')     $parts[] = 'Kode: ' . $kode;
        if ($internal !== '') $parts[] = 'Kode internal: ' . $internal;
        if ($lantai !== '')   $parts[] = 'Lantai: ' . $lantai;
        if ($tipe !== '')     $parts[] = 'Tipe: ' . $tipe;
        if ($kondisi !== '')  $parts[] = 'Kondisi: ' . $kondisi;
        if ($pic !== '')      $parts[] = 'PIC: ' . $pic;
        if ($luas !== '')     $parts[] = 'Luas: ' . $luas . ' m2';
        return implode(' | ', $parts);
    }

    private function toInt($value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (is_numeric($value)) {
            return (int) round((float) $value);
        }
        $digits = preg_replace('/[^\d]/', '', (string) $value);
        return $digits !== '' ? (int) $digits : null;
    }

    private function normalizeKey(string $value): string
    {
        return strtolower(trim(preg_replace('/\s+/', ' ', $value)));
    }
}
