<?php // -*-mode: PHP; coding:utf-8;-*-
namespace MRBS;

global $timezone;
global $dbsys;
global $db_host;
global $db_database;
global $db_login;
global $db_password;
global $db_tbl_prefix;
global $db_persist;
global $mrbs_url;

$timezone = "Asia/Jakarta";
$dbsys = "mysql";
$db_host = env('database.default.hostname');
$db_database = env('database.default.database');
$db_login = env('database.default.username');
$db_password = env('database.default.password');
$db_tbl_prefix = "mrbs_";
$db_persist = FALSE;
$mrbs_url = base_url('suratpeminjaman/mrbsview');
