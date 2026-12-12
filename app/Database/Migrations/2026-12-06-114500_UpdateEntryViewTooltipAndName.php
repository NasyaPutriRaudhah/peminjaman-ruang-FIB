<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class UpdateEntryViewTooltipAndName extends Migration
{
    public function up()
    {
        $this->db->query("CREATE OR REPLACE VIEW `entry` AS
            SELECT
                `surat_peminjaman_jadwal`.`id` AS `id`,
                UNIX_TIMESTAMP(`surat_peminjaman_jadwal`.`tanggal_mulai_pinjam`) AS `start_time`,
                UNIX_TIMESTAMP(`surat_peminjaman_jadwal`.`tanggal_selesai_pinjam`) AS `end_time`,
                0 AS `entry_type`,
                NULL AS `repeat_id`,
                `surat_peminjaman_jadwal`.`ruang_id` AS `room_id`,
                `surat_peminjaman_jadwal`.`created_at` AS `TIMESTAMP`,
                `surat_peminjaman`.`user_id` AS `create_by`,
                '' AS `modified_by`,
                `surat_peminjaman`.`nama_surat` AS `name`,
                `surat_peminjaman`.`tipe` AS `type`,
                CONCAT(
                    CASE WHEN `surat_peminjaman`.`status` = 2 THEN 'Terverifikasi' ELSE 'Menunggu Verifikasi' END,
                    '\nNama Kegiatan: ', COALESCE(`surat_peminjaman`.`nama_surat`, '-'),
                    '\nWaktu Kegiatan: ', DATE_FORMAT(`surat_peminjaman_jadwal`.`tanggal_mulai_pinjam`, '%d/%m/%Y'),
                    ' ', TIME_FORMAT(`surat_peminjaman_jadwal`.`jam_mulai_pinjam`, '%H:%i'),
                    ' - ', TIME_FORMAT(`surat_peminjaman_jadwal`.`jam_selesai_pinjam`, '%H:%i'),
                    '\nPemilik Kegiatan: ', COALESCE(NULLIF(`surat_peminjaman`.`ketua_kegiatan`, ''), `users`.`nama`, '-')
                ) AS `description`,
                CASE
                    WHEN `surat_peminjaman`.`status` = 2 THEN 0
                    ELSE 2
                END AS `status`,
                NULL AS `reminded`,
                NULL AS `info_time`,
                NULL AS `info_user`,
                NULL AS `info_text`,
                `surat_peminjaman_jadwal`.`id` AS `ical_uid`,
                0 AS `ical_sequence`,
                NULL AS `ical_recur_id`,
                0 AS `allow_registration`,
                0 AS `registrant_limit`,
                1 AS `registrant_limit_enabled`,
                1209600 AS `registration_opens`,
                0 AS `registration_opens_enabled`,
                0 AS `registration_closes`,
                0 AS `registration_closes_enabled`
            FROM `surat_peminjaman`
            JOIN `surat_peminjaman_jadwal` ON (`surat_peminjaman`.`id` = `surat_peminjaman_jadwal`.`surat_peminjaman_id`)
            LEFT JOIN `users` ON (`users`.`id` = `surat_peminjaman`.`user_id`)
            WHERE `surat_peminjaman`.`status` >= 1");
    }

    public function down()
    {
        $this->db->query("CREATE OR REPLACE VIEW `entry` AS
            SELECT
                `surat_peminjaman_jadwal`.`id` AS `id`,
                UNIX_TIMESTAMP(`surat_peminjaman_jadwal`.`tanggal_mulai_pinjam`) AS `start_time`,
                UNIX_TIMESTAMP(`surat_peminjaman_jadwal`.`tanggal_selesai_pinjam`) AS `end_time`,
                0 AS `entry_type`,
                NULL AS `repeat_id`,
                `surat_peminjaman_jadwal`.`ruang_id` AS `room_id`,
                `surat_peminjaman_jadwal`.`created_at` AS `TIMESTAMP`,
                `surat_peminjaman`.`user_id` AS `create_by`,
                '' AS `modified_by`,
                CASE
                    WHEN `surat_peminjaman`.`status` = 2 THEN CONCAT('✓ [Disetujui] ', `surat_peminjaman`.`nama_surat`)
                    ELSE CONCAT('[Menunggu] ', `surat_peminjaman`.`nama_surat`)
                END AS `name`,
                `surat_peminjaman`.`tipe` AS `type`,
                `surat_peminjaman`.`isi_surat` AS `description`,
                CASE
                    WHEN `surat_peminjaman`.`status` = 2 THEN 0
                    ELSE 2
                END AS `status`,
                NULL AS `reminded`,
                NULL AS `info_time`,
                NULL AS `info_user`,
                NULL AS `info_text`,
                `surat_peminjaman_jadwal`.`id` AS `ical_uid`,
                0 AS `ical_sequence`,
                NULL AS `ical_recur_id`,
                0 AS `allow_registration`,
                0 AS `registrant_limit`,
                1 AS `registrant_limit_enabled`,
                1209600 AS `registration_opens`,
                0 AS `registration_opens_enabled`,
                0 AS `registration_closes`,
                0 AS `registration_closes_enabled`
            FROM `surat_peminjaman`
            JOIN `surat_peminjaman_jadwal` ON (`surat_peminjaman`.`id` = `surat_peminjaman_jadwal`.`surat_peminjaman_id`)
            WHERE `surat_peminjaman`.`status` >= 1");
    }
}
