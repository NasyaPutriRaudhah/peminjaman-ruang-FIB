<?php
/**
 * Standalone seeder: Import daftar ruang FIB dari Excel ke MySQL.
 * Tidak memerlukan CodeIgniter framework - koneksi langsung via PDO.
 *
 * Usage: php run_seeder_ruang.php
 */

// ---- Konfigurasi DB (dari .env) ----
$dbHost = 'localhost';
$dbPort = '3306';
$dbName = 'fib_persuratan';
$dbUser = 'root';
$dbPass = 'cacaprut1234';

// ---- Path Excel ----
$excelPath = __DIR__ . '/Daftar_Ruang-1795496015373.xlsx';

echo "=================================================\n";
echo "  Import Daftar Ruang FIB - E-Office\n";
echo "=================================================\n\n";

// ---- Koneksi DB ----
try {
    $pdo = new PDO(
        "mysql:host={$dbHost};port={$dbPort};dbname={$dbName};charset=utf8mb4",
        $dbUser,
        $dbPass,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
    echo "✓ Koneksi database OK\n";
} catch (\PDOException $e) {
    die("✗ Koneksi database GAGAL: " . $e->getMessage() . "\n");
}

// ---- Pastikan kolom kode_ruang, kode_internal, tipe_ruang ada ----
ensureColumns($pdo);

// ---- Parse Excel ----
echo "Membaca Excel: $excelPath\n";
$rows = parseXlsx($excelPath);
echo "Total baris data: " . count($rows) . "\n\n";

// ---- Cache gedung ----
$gedungCache = [];
$stmt = $pdo->query("SELECT id, nama_gedung FROM gedung");
foreach ($stmt->fetchAll() as $row) {
    $gedungCache[normalizeKey($row['nama_gedung'])] = (int) $row['id'];
}

// ---- Cache ruang ----
$existingByKode = [];
$existingByNama = [];
$stmt = $pdo->query("SELECT id, nama_ruang, kode_ruang FROM ruang");
foreach ($stmt->fetchAll() as $row) {
    if (!empty($row['kode_ruang'])) {
        $existingByKode[$row['kode_ruang']] = (int) $row['id'];
    }
    $existingByNama[normalizeKey($row['nama_ruang'])] = (int) $row['id'];
}

$inserted       = 0;
$updated        = 0;
$gedungInserted = 0;

foreach ($rows as $cols) {
    $kodeRuang    = trim($cols['B'] ?? '');
    $kodeInternal = trim($cols['C'] ?? '');
    $namaRuangRaw = trim($cols['D'] ?? '');
    $gedungRaw    = trim($cols['E'] ?? '');
    $lantai       = trim($cols['F'] ?? '');
    $kapasitas    = toInt($cols['G'] ?? null);
    $luas         = trim($cols['H'] ?? '');
    $tipeRuang    = trim($cols['J'] ?? '');
    $kondisi      = trim($cols['K'] ?? '');
    $pic          = trim($cols['L'] ?? '');

    if ($kodeRuang === '' && $namaRuangRaw === '' && $gedungRaw === '') {
        continue;
    }

    // ---- Gedung ----
    $namaGedung = cleanGedungName($gedungRaw);
    if ($namaGedung === '') $namaGedung = 'Gedung FIB';

    $gedungKey = normalizeKey($namaGedung);
    if (!isset($gedungCache[$gedungKey])) {
        $stmtG = $pdo->prepare("INSERT INTO gedung (nama_gedung, lokasi) VALUES (?, ?)");
        $stmtG->execute([$namaGedung, 'Fakultas Ilmu Budaya UGM']);
        $gedungCache[$gedungKey] = (int) $pdo->lastInsertId();
        $gedungInserted++;
        echo "  + Gedung baru: $namaGedung\n";
    }
    $gedungId = $gedungCache[$gedungKey];

    // ---- Ruang ----
    $namaRuang = composeNamaRuang($kodeInternal, $namaRuangRaw);
    $catatan   = composeCatatan($kodeRuang, $kodeInternal, $lantai, $tipeRuang, $kondisi, $pic, $luas);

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
        'kode_ruang'        => $kodeRuang !== '' ? $kodeRuang : null,
        'kode_internal'     => $kodeInternal !== '' ? $kodeInternal : null,
        'tipe_ruang'        => $tipeRuang !== '' ? $tipeRuang : null,
    ];

    // Cari apakah sudah ada
    $existingId = null;
    if ($kodeRuang !== '' && isset($existingByKode[$kodeRuang])) {
        $existingId = $existingByKode[$kodeRuang];
    } elseif (isset($existingByNama[normalizeKey($namaRuang)])) {
        $existingId = $existingByNama[normalizeKey($namaRuang)];
    }

    if ($existingId) {
        // Update
        $setClauses = implode(', ', array_map(fn($k) => "`$k` = ?", array_keys($data)));
        $stmtU = $pdo->prepare("UPDATE ruang SET $setClauses WHERE id = ?");
        $stmtU->execute([...array_values($data), $existingId]);
        $updated++;
    } else {
        // Insert
        $cols2  = implode(', ', array_map(fn($k) => "`$k`", array_keys($data)));
        $params = implode(', ', array_fill(0, count($data), '?'));
        $stmtI  = $pdo->prepare("INSERT INTO ruang ($cols2) VALUES ($params)");
        $stmtI->execute(array_values($data));
        $newId = (int) $pdo->lastInsertId();
        if ($kodeRuang !== '') $existingByKode[$kodeRuang] = $newId;
        $existingByNama[normalizeKey($namaRuang)] = $newId;
        $inserted++;
    }
}

echo "\n=== Selesai ===\n";
echo "Gedung baru : $gedungInserted\n";
echo "Ruang baru  : $inserted\n";
echo "Ruang update: $updated\n";
echo "Total ruang : " . ($inserted + $updated) . "\n";

// =============================================================================
// Fungsi-fungsi helper
// =============================================================================

function ensureColumns(PDO $pdo): void
{
    $cols = [];
    $stmt = $pdo->query("SHOW COLUMNS FROM ruang");
    foreach ($stmt->fetchAll() as $row) {
        $cols[] = $row['Field'];
    }

    if (!in_array('kode_ruang', $cols)) {
        $pdo->exec("ALTER TABLE ruang ADD COLUMN kode_ruang VARCHAR(100) NULL");
        echo "✓ Kolom kode_ruang ditambahkan\n";
    }
    if (!in_array('kode_internal', $cols)) {
        $pdo->exec("ALTER TABLE ruang ADD COLUMN kode_internal VARCHAR(100) NULL");
        echo "✓ Kolom kode_internal ditambahkan\n";
    }
    if (!in_array('tipe_ruang', $cols)) {
        $pdo->exec("ALTER TABLE ruang ADD COLUMN tipe_ruang VARCHAR(100) NULL");
        echo "✓ Kolom tipe_ruang ditambahkan\n";
    }
}

function parseXlsx(string $path): array
{
    $zip = new ZipArchive();
    $res = $zip->open($path);
    if ($res !== true) {
        throw new RuntimeException("Tidak dapat membuka file xlsx: $path (kode: $res)");
    }

    // Shared strings
    $sharedStrings = [];
    $ssXml = $zip->getFromName('xl/sharedStrings.xml');
    if ($ssXml) {
        $dom = new DOMDocument();
        $dom->loadXML($ssXml);
        foreach ($dom->getElementsByTagName('si') as $si) {
            $text = '';
            foreach ($si->getElementsByTagName('t') as $t) {
                $text .= $t->textContent;
            }
            $sharedStrings[] = $text;
        }
    }

    $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
    $zip->close();

    if (!$sheetXml) return [];

    $dom = new DOMDocument();
    $dom->loadXML($sheetXml);

    $allRows = [];
    foreach ($dom->getElementsByTagName('row') as $rowEl) {
        $rowNum = (int) $rowEl->getAttribute('r');
        if ($rowNum < 3) continue; // skip header

        $rowData = [];
        foreach ($rowEl->getElementsByTagName('c') as $cellEl) {
            $ref  = $cellEl->getAttribute('r');
            $type = $cellEl->getAttribute('t');

            $vNodes = $cellEl->getElementsByTagName('v');
            $val    = $vNodes->length > 0 ? $vNodes->item(0)->textContent : '';

            if ($type === 's') {
                $val = $sharedStrings[(int) $val] ?? '';
            }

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

function cleanGedungName(string $raw): string
{
    return trim((string) preg_replace('/\s*\([^)]*\)\s*$/', '', $raw));
}

function composeNamaRuang(string $internal, string $nama): string
{
    if ($internal !== '' && $nama !== ''
        && stripos($nama, $internal) === false
        && stripos($internal, $nama) === false
    ) {
        return $internal . ' - ' . $nama;
    }
    return $nama !== '' ? $nama : ($internal !== '' ? $internal : 'Ruang FIB');
}

function composeCatatan(
    string $kode, string $internal, string $lantai,
    string $tipe, string $kondisi, string $pic, string $luas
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

function toInt($value): ?int
{
    if ($value === null || $value === '') return null;
    if (is_numeric($value)) return (int) round((float) $value);
    $digits = preg_replace('/[^\d]/', '', (string) $value);
    return $digits !== '' ? (int) $digits : null;
}

function normalizeKey(string $value): string
{
    return strtolower(trim(preg_replace('/\s+/', ' ', $value)));
}
