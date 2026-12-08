<?php
/* SONIC Card Studio — pintu masuk di root SLiMS.
   Hosting mematikan PHP di folder upload /files/, jadi studio diakses lewat file ini.
   Kompatibel dengan pengaturan.php APA ADANYA (tanpa edit). */
$sonicDir = __DIR__ . '/files/membercard/sonic';
if (!is_file($sonicDir . '/pengaturan.php')) { http_response_code(404); exit('SONIC: tema tidak ditemukan.'); }
$base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
define('SONIC_STUDIO_URL',    $base . '/sonic-studio.php');
define('SONIC_STUDIO_ASSETS', $base . '/files/membercard/sonic/assets/');
define('SONIC_STUDIO_BASE',   $base . '/');

/* aliaskan redirect "Location: pengaturan.php..." ke file ini */
header_register_callback(function () {
    foreach (headers_list() as $h) {
        if (stripos($h, 'Location:') === 0) {
            $loc = trim(substr($h, 9));
            if (strpos($loc, 'pengaturan.php') === 0) {
                header_remove('Location');
                header('Location: ' . SONIC_STUDIO_URL . substr($loc, strlen('pengaturan.php')));
            }
        }
    }
});

/* aliaskan URL relatif di badan halaman (form, fetch, asset) */
ob_start(function ($buf) {
    $buf = strtr($buf, [
        'action="pengaturan.php' => 'action="' . SONIC_STUDIO_URL,
        "fetch('pengaturan.php"  => "fetch('" . SONIC_STUDIO_URL,
        'src="assets/sonic.js"'  => 'src="' . SONIC_STUDIO_ASSETS . 'sonic.js"',
        'href="index.php"'       => 'href="' . SONIC_STUDIO_BASE . '"',
    ]);
    return preg_replace('/var BASE=location\.pathname\.replace\([^;]*;/',
        'var BASE=' . json_encode(SONIC_STUDIO_BASE) . ';', $buf, 1);
});

require $sonicDir . '/pengaturan.php';