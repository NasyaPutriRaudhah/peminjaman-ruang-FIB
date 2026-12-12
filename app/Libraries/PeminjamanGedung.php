<?php

namespace App\Libraries;

use App\Models\GedungModel;
use App\Models\RuangModel;

class PeminjamanGedung
{
    public static function allIds(): array
    {
        $rows = (new GedungModel())->select('id')->findAll();
        $ids  = [];
        foreach ($rows as $row) {
            $ids[] = (int) $row->id;
        }

        return $ids;
    }

    /**
     * Gedung yang boleh diverifikasi oleh staf departemen tertentu.
     * Data ruang FIB dikelola fakultas, jadi default-nya semua gedung.
     */
    public static function idsForDepartemen($departemenId): array
    {
        $allIds = self::allIds();
        $departemenId = (int) $departemenId;

        if (in_array($departemenId, [5, 7, 8, 11], true)) {
            return $allIds;
        }

        if ($departemenId > 0) {
            $owned = (new RuangModel())
                ->select('gedung_id')
                ->where('departemen_id', $departemenId)
                ->groupBy('gedung_id')
                ->findAll();

            $ownedIds = [];
            foreach ($owned as $row) {
                $ownedIds[] = (int) $row->gedung_id;
            }

            if (!empty($ownedIds)) {
                return array_values(array_unique($ownedIds));
            }
        }

        return $allIds;
    }

    public static function isKendaraanDinas($gedung): bool
    {
        if (is_object($gedung)) {
            $id   = (int) ($gedung->id ?? 0);
            $nama = (string) ($gedung->nama_gedung ?? '');
        } else {
            $id     = (int) $gedung;
            $entity = (new GedungModel())->find($id);
            $nama   = $entity ? (string) $entity->nama_gedung : '';
        }

        $nama = strtolower($nama);

        return $id === 8 || strpos($nama, 'kendaraan') !== false;
    }
}
