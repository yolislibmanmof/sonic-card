<?php
/**
 * SONIC — dipanggil SLiMS saat tombol "Kustomisasi" ditekan.
 * Menanam Card Studio (pengaturan.php) ke dalam modal lewat iframe + token sekali pakai.
 */
if (!defined('SB')) { header('Location: pengaturan.php'); exit; }

$token = bin2hex(random_bytes(16));
@file_put_contents(__DIR__.'/.access.json', json_encode(['t'=>$token,'e'=>time()+600]));

$base = rtrim(defined('SWB') ? SWB : '/', '/');
$dir  = basename(__DIR__);

/* deteksi pintu masuk root */
$entry = is_file(dirname(__DIR__, 3) . '/sonic-studio.php')
    ? $base . '/sonic-studio.php'
    : $base . '/files/membercard/' . $dir . '/pengaturan.php';

$src  = $entry . '?embed=1&t=' . $token;
$open = $entry;

echo '<div style="padding:6px">'
   . '<iframe title="SONIC Card Studio" src="'.htmlspecialchars($src,ENT_QUOTES,'UTF-8').'" '
   . 'style="width:100%;height:72vh;min-height:540px;border:0;border-radius:12px;background:#070C18"></iframe>'
   . '<p style="margin:8px 2px 0;font-size:12px;opacity:.75">Jika panel tidak muncul, buka langsung: '
   . '<a href="'.htmlspecialchars($open,ENT_QUOTES,'UTF-8').'" target="_blank" rel="noopener">'.$open.'</a> (sandi awal sonic2026)</p>'
   . '</div>';