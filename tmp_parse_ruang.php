<?php
require __DIR__ . '/vendor/autoload.php';

$path = __DIR__ . '/Daftar_Ruang-1795496015373.xlsx';
$ss = \PhpOffice\PhpSpreadsheet\IOFactory::load($path);

foreach ($ss->getWorksheetIterator() as $sheet) {
    echo '=== SHEET: ' . $sheet->getTitle() . " ===\n";
    echo 'rows=' . $sheet->getHighestRow() . ' cols=' . $sheet->getHighestColumn() . "\n";
    $maxR = (int) $sheet->getHighestRow();
    $maxC = $sheet->getHighestColumn();
    for ($r = 1; $r <= $maxR; $r++) {
        $vals = [];
        $range = range('A', $maxC);
        foreach ($range as $c) {
            $v = $sheet->getCell($c . $r)->getFormattedValue();
            if ($v !== '' && $v !== null) {
                $vals[] = $c . ':' . str_replace(["\r", "\n"], ' ', (string) $v);
            }
        }
        if ($vals) {
            echo $r . ' | ' . implode(' || ', $vals) . "\n";
        }
    }
}
