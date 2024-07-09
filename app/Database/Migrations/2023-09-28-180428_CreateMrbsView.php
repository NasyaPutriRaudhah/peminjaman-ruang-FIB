<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateMrbsView extends Migration
{
    public function up()
    {
        $query = "CREATE VIEW `area` AS
            select `gedung`.`id` AS `id`,
            0 AS `disabled`,
            `gedung`.`nama_gedung` AS `area_name`,
            `gedung`.`nama_gedung` AS `sort_key`,
            'Asia/Jakarta' AS `timezone`,
            NULL AS `area_admin_email`,
            1800 AS `resolution`,
            3600 AS `default_duration`,
            0 AS `default_duration_all_day`,
            7 AS `morningstarts`,
            0 AS `morningstarts_minutes`,
            18 AS `eveningends`,
            30 AS `eveningends_minutes`,
            0 AS `private_enabled`,
            0 AS `private_default`,
            0 AS `private_mandatory`,
            'none' AS `private_override`,
            0 AS `min_create_ahead_enabled`,
            0 AS `min_create_ahead_secs`,
            0 AS `max_create_ahead_enabled`,
            604800 AS `max_create_ahead_secs`,
            0 AS `min_delete_ahead_enabled`,
            0 AS `min_delete_ahead_secs`,
            0 AS `max_delete_ahead_enabled`,
            604800 AS `max_delete_ahead_secs`,
            0 AS `max_per_day_enabled`,
            1 AS `max_per_day`,
            0 AS `max_per_week_enabled`,
            5 AS `max_per_week`,
            0 AS `max_per_month_enabled`,
            10 AS `max_per_month`,
            0 AS `max_per_year_enabled`,
            50 AS `max_per_year`,
            0 AS `max_per_future_enabled`,
            100 AS `max_per_future`,
            0 AS `max_secs_per_day_enabled`,
            7200 AS `max_secs_per_day`,
            0 AS `max_secs_per_week_enabled`,
            36000 AS `max_secs_per_week`,
            0 AS `max_secs_per_month_enabled`,
            90000 AS `max_secs_per_month`,
            0 AS `max_secs_per_year_enabled`,
            360000 AS `max_secs_per_year`,
            0 AS `max_secs_per_future_enabled`,
            360000 AS `max_secs_per_future`,
            0 AS `max_duration_enabled`,
            7200 AS `max_duration_secs`,
            2 AS `max_duration_periods`,
            NULL AS `custom_html`,
            0 AS `approval_enabled`,
            1 AS `reminders_enabled`,
            0 AS `enable_periods`,
            '[\"Period 1\",\"Period 2\"]' AS `periods`,
            1 AS `confirmation_enabled`,
            1 AS `confirmed_default`,
            0 AS `times_along_top`,
            1 AS `default_type` 
            from `gedung` ;";
        $this->db->query($query);
        
        $query = "CREATE VIEW room AS
        select `ruang`.`id` AS `id`,
        0 AS `disabled`,
        `ruang`.`gedung_id` AS `area_id`,
        `ruang`.`nama_ruang` AS `room_name`,
        `ruang`.`nama_ruang` AS `sort_key`,
        `ruang`.`catatan` AS `description`,
        `ruang`.`kapasitas` AS `capacity`,
        'eko.priyantoo@mail.ugm.ac.id' AS `room_admin_email`,
        NULL AS `invalid_types`,
        NULL AS `custom_html` 
        from `ruang` ;";
        $this->db->query($query);
        
        $query = "CREATE VIEW entry AS
        select `surat_peminjaman_jadwal`.`id` AS `id`,
        unix_timestamp(`surat_peminjaman_jadwal`.`tanggal_mulai_pinjam`) AS `start_time`,
        unix_timestamp(`surat_peminjaman_jadwal`.`tanggal_selesai_pinjam`) AS `end_time`,
        0 AS `entry_type`,
        NULL AS `repeat_id`,
        `surat_peminjaman_jadwal`.`ruang_id` AS `room_id`,
        `surat_peminjaman_jadwal`.`created_at` AS `TIMESTAMP`,
        `surat_peminjaman`.`user_id` AS `create_by`,
        '' AS `modified_by`,
        `surat_peminjaman`.`nama_surat` AS `name`,
        tipe AS `type`,
        `surat_peminjaman`.`isi_surat` AS `description`,
        `surat_peminjaman`.`status` AS `status`,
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
        from (`surat_peminjaman` join `surat_peminjaman_jadwal` on((`surat_peminjaman`.`id` = `surat_peminjaman_jadwal`.`surat_peminjaman_id`))) ;";
        $this->db->query($query);
    }

    public function down()
    {
        $query = 'DROP VIEW area;';
        $this->db->query($query);

        $query = 'DROP VIEW room;';
        $this->db->query($query);

        $query = 'DROP VIEW entry;';
        $this->db->query($query);
    }
}