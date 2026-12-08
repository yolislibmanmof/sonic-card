<?php
/* SONIC Card Studio — pintu masuk root SLiMS (hosting memblokir PHP di /files/). */
$sonicDir = __DIR__ . '/files/membercard/sonic';
if (!is_file($sonicDir.'/pengaturan.php')) { http_response_code(404); exit('SONIC: tema tidak ditemukan.'); }
$base = rtrim(str_replace('\\','/',dirname($_SERVER['SCRIPT_NAME'])),'/');
define('SONIC_STUDIO_URL',    $base.'/sonic-studio.php');
define('SONIC_STUDIO_ASSETS', $base.'/files/membercard/sonic/assets/');
define('SONIC_STUDIO_BASE',   $base.'/');
require $sonicDir.'/pengaturan.php';