<?php
/**
 * SONIC — Kartu Anggota Premium untuk SLiMS 9.x (diuji untuk 9.8)
 * Card Name: SONIC
 * Description: Kartu anggota ISO/IEC 7810 ID-1 (85,60 x 53,98 mm), depan & belakang,
 *              barcode Code 128, dwibahasa ID/EN, Studio Pengaturan: pengaturan.php
 * Version: 1.1.0
 * Author: yolislibmanmof
 * Referensi struktur: https://github.com/yolislibmanmof/classic
 */

function sonic_defaults(): array {
    return [
        'theme' => 'midnight',
        'color_primary' => '#0A1430', 'color_secondary' => '#2C4BDF',
        'color_accent' => '#35E0FF', 'color_foil' => '#FFC24B',
        'library_name' => '', 'library_subname' => '', 'library_address' => '',
        'library_phone' => '', 'library_email' => '', 'library_website' => '',
        'card_title' => 'KARTU ANGGOTA', 'card_title_en' => 'MEMBER CARD',
        'city' => '', 'signer_name' => '', 'signer_title' => 'Kepala Perpustakaan',
        'serial_prefix' => 'UNIMOF',
        'rules' => "1. Kartu ini wajib dibawa saat meminjam koleksi.\n2. Kartu tidak boleh dipindahtangankan.\n3. Kehilangan kartu segera laporkan ke petugas.\n4. Kartu berlaku selama masa keanggotaan aktif.",
        'back_note' => 'Jika ditemukan, mohon kembalikan ke alamat perpustakaan di atas. Terima kasih.',
        'lang' => 'bi', 'photo_shape' => 'rounded',
        'show_photo' => true, 'show_barcode' => true, 'show_register' => true,
        'show_type' => true, 'show_birth' => false,
        'radius' => 3.2, 'wave' => 0.85, 'barcode_height' => 8.0,
        'logo' => '', 'signature' => '', 'stamp' => '', 'passcode_hash' => '',
    ];
}

function sonic_seed_identity(): array {
    return [
        'library_name' => 'Perpustakaan UNIMOF',
        'library_subname' => 'Learning Resource Center',
        'library_address' => 'Jl. Cendekia Raya No. 45, Jakarta 10110',
        'library_phone' => '(021) 555-0148',
        'library_email' => 'library@unimof.ac.id',
        'library_website' => 'library.unimof.ac.id',
        'city' => 'Jakarta',
        'signer_name' => 'Dr. Rina Wulandari, M.IP.',
    ];
}

function sonic_config(): array {
    $f = __DIR__ . '/config.php';
    $c = is_file($f) ? (include $f) : [];
    return array_merge(sonic_defaults(), is_array($c) ? $c : []);
}

function sonic_presets(): array {
    return [
        'midnight'=>['#0A1430','#2C4BDF','#35E0FF','#FFC24B'],
        'ocean'=>['#04222E','#0E7490','#4AEDD9','#FFD166'],
        'ember'=>['#1A0E12','#B3232E','#FF7A45','#FFC24B'],
        'forest'=>['#07211A','#147A52','#A8F06E','#E8C15A'],
        'royal'=>['#170A33','#6D28D9','#F06AE0','#F5C044'],
        'graphite'=>['#101318','#3A4356','#9FB4D8','#E8B84B'],
        'porcelain'=>['#F4EFE6','#E9E1D2','#1F3A8A','#B08A2E'],
    ];
}

/** Isi identitas: DB form SLiMS (menang) -> config.php Studio -> sysconf -> seed. */
function sonic_resolve(array $cfg, array $sysconf = []): array {
        $db = [];
    if (isset($sysconf['membercard']) && is_array($sysconf['membercard'])) $db = array_merge($db, $sysconf['membercard']);
    if (isset($sysconf['print']['membercard']) && is_array($sysconf['print']['membercard'])) $db = array_merge($db, $sysconf['print']['membercard']);
    $bools = ['show_photo','show_barcode','show_register','show_type','show_birth'];
    $nums  = ['radius','wave','barcode_height'];
    foreach ($db as $k => $v) {
        if (strpos($k, 'sonic_') !== 0 || !is_scalar($v)) continue;
        $key = substr($k, 6);
        $val = html_entity_decode((string)$v, ENT_QUOTES, 'UTF-8');
        if ($key === 'theme') {
            $cfg['theme'] = $val;
            $p = sonic_presets();
            if (isset($p[$val])) {
                $cfg['color_primary']=$p[$val][0]; $cfg['color_secondary']=$p[$val][1];
                $cfg['color_accent']=$p[$val][2]; $cfg['color_foil']=$p[$val][3];
            }
            continue;
        }
        if (!array_key_exists($key, sonic_defaults())) continue;
        if (in_array($key, $bools, true)) $cfg[$key] = (bool)(int)$val;
        elseif (in_array($key, $nums, true)) $cfg[$key] = (float)$val;
        else $cfg[$key] = $val;
    }
    $map = [
        'library_name'=>'library_name','library_subname'=>'library_subname',
        'library_address'=>'library_address','library_phone'=>'library_phone',
        'library_email'=>'library_email','library_website'=>'library_url',
        'city'=>'membercard_city',
    ];
    $seed = sonic_seed_identity();
    foreach ($seed as $k => $v) {
        if (trim((string)($cfg[$k] ?? '')) === '') {
            $sk = $map[$k] ?? '';
            $cfg[$k] = ($sk && !empty($sysconf[$sk])) ? trim((string)$sysconf[$sk]) : $v;
        }
    }
    return $cfg;
}

function sonic_samples(): array {
    return [
        ['id' => 'B2026001', 'name' => 'Raka Aditya Pratama', 'type' => 'Mahasiswa',
         'address' => 'Jl. Kenanga Raya No. 12, Lowokwaru, Malang 65141',
         'email' => 'raka.pratama@unimof.ac.id', 'phone' => '0812-3456-7890',
         'register' => '2026-01-12', 'expire' => '2028-01-12', 'birth' => '2004-05-21',
         'photo' => '', 'inst' => 'Universitas UNIMOF'],
        ['id' => 'B2026002', 'name' => 'Salsabila Nur Rahma', 'type' => 'Umum',
         'address' => 'Perum Griya Asri Blok C-7, Sukun, Malang 65147',
         'email' => 'salsabila.rahma@gmail.com', 'phone' => '0857-1122-3344',
         'register' => '2026-03-03', 'expire' => '2027-03-03', 'birth' => '1998-11-02',
         'photo' => '', 'inst' => ''],
        ['id' => 'P2026010', 'name' => 'Dr. Hendra Wijaya, M.Kom.', 'type' => 'Dosen',
         'address' => 'Jl. Cengger Ayam Dalam II No. 8, Malang 65142',
         'email' => 'hendra.wijaya@unimof.ac.id', 'phone' => '0813-9988-7766',
         'register' => '2026-08-20', 'expire' => '2029-08-20', 'birth' => '1985-02-14',
         'photo' => '', 'inst' => 'Universitas UNIMOF'],
    ];
}

/* ---------- Util ---------- */
function sonic_e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function sonic_hex($v, string $fb): string {
    $v = trim((string)$v);
    return preg_match('/^#([0-9a-f]{3}|[0-9a-f]{6})$/i', $v) ? $v : $fb;
}
function sonic_hex2rgb(string $h): array {
    $h = ltrim($h, '#');
    if (strlen($h) === 3) $h = $h[0].$h[0].$h[1].$h[1].$h[2].$h[2];
    return [hexdec(substr($h,0,2)), hexdec(substr($h,2,2)), hexdec(substr($h,4,2))];
}
function sonic_mix(string $a, string $b, float $t): string {
    $A = sonic_hex2rgb($a); $B = sonic_hex2rgb($b); $o = [];
    foreach ([0,1,2] as $i) $o[$i] = (int)round($A[$i] + ($B[$i]-$A[$i])*$t);
    return sprintf('#%02X%02X%02X', $o[0], $o[1], $o[2]);
}
function sonic_lum(string $h): float {
    [$r,$g,$b] = sonic_hex2rgb($h);
    $f = function($c){ $c /= 255; return $c <= 0.03928 ? $c/12.92 : pow(($c+0.055)/1.055, 2.4); };
    return 0.2126*$f($r) + 0.7152*$f($g) + 0.0722*$f($b);
}
function sonic_theme_vars(array $c): array {
    $c1 = sonic_hex($c['color_primary'] ?? '', '#0A1430');
    $c2 = sonic_hex($c['color_secondary'] ?? '', '#2C4BDF');
    $c3 = sonic_hex($c['color_accent'] ?? '', '#35E0FF');
    $fo = sonic_hex($c['color_foil'] ?? '', '#FFC24B');
    $light = sonic_lum(sonic_mix($c1, $c2, 0.35)) > 0.45;
    return [
        '--c1' => $c1, '--c2' => $c2, '--c3' => $c3, '--foil' => $fo,
        '--ink' => $light ? '#15223F' : '#F3F7FF',
        '--ink-soft' => $light ? 'rgba(21,34,63,.74)' : 'rgba(236,243,255,.78)',
        '--ink-faint' => $light ? 'rgba(21,34,63,.46)' : 'rgba(236,243,255,.50)',
        '--line' => $light ? 'rgba(21,34,63,.22)' : 'rgba(236,243,255,.24)',
        '--chip' => $light ? 'rgba(21,34,63,.08)' : 'rgba(255,255,255,.10)',
    ];
}
function sonic_card_style(array $cfg): string {
    $s = [];
    foreach (sonic_theme_vars($cfg) as $k => $v) $s[] = $k.':'.$v;
    $s[] = '--radius:'.max(1.5, min(6, (float)$cfg['radius'])).'mm';
    $s[] = '--wave:'.max(0, min(1.5, (float)$cfg['wave']));
    $s[] = '--bch:'.max(5, min(12, (float)$cfg['barcode_height'])).'mm';
    return implode(';', $s);
}
function sonic_card_class(array $cfg, string $side): string {
    $cls = 'sonic-card sonic-'.$side.' lang-'.($cfg['lang'] ?: 'bi').' ps-'.($cfg['photo_shape'] ?: 'rounded');
    foreach (['photo'=>'show_photo','barcode'=>'show_barcode','register'=>'show_register','type'=>'show_type','birth'=>'show_birth'] as $f => $k)
        if (empty($cfg[$k])) $cls .= ' off-'.$f;
    return $cls;
}
function sonic_uid(): string { static $i = 0; return 'sg'.(++$i); }

function sonic_date($v): string {
    $v = trim((string)$v);
    if ($v === '' || strpos($v, '0000-00-00') === 0) return '—';
    $t = strtotime($v);
    return $t ? strtoupper(date('d M Y', $t)) : '—';
}
function sonic_initials(string $name): string {
    $p = preg_split('/\s+/', trim($name)) ?: [];
    $p = array_values(array_filter($p));
    $sub = function($s){ return function_exists('mb_substr') ? mb_substr($s,0,1,'UTF-8') : substr($s,0,1); };
    $a = isset($p[0]) ? $sub($p[0]) : 'S';
    $b = isset($p[1]) ? $sub($p[1]) : '';
    return strtoupper($a.$b);
}
function sonic_name_class(string $n): string {
    $l = function_exists('mb_strlen') ? mb_strlen($n,'UTF-8') : strlen($n);
    return $l > 32 ? ' nm-xlong' : ($l > 24 ? ' nm-long' : '');
}

/** Normalisasi baris anggota dari berbagai bentuk variabel SLiMS. */
function sonic_member(array $raw): array {
    $g = function() use ($raw) {
        foreach (func_get_args() as $k)
            if (isset($raw[$k]) && trim((string)$raw[$k]) !== '') return trim((string)$raw[$k]);
        return '';
    };
    return [
        'id' => $g('member_id','id','nim','npm','no_anggota'),
        'name' => $g('member_name','nama','name') ?: 'Tanpa Nama',
        'address' => $g('member_address','alamat','address'),
        'email' => $g('member_email','member_mail_address','email','mail'),
        'phone' => $g('phone','member_phone','telepon','no_hp','hp','mobile'),
        'type' => strtoupper($g('member_type_name','member_type','type','tipe') ?: 'ANGGOTA'),
        'register' => $g('register_date','member_since_date','tgl_daftar'),
        'expire' => $g('expire_date','expired_date','tgl_kadaluarsa'),
        'birth' => $g('birth_date','tgl_lahir','birthday'),
        'photo' => $g('member_image','foto','photo','image'),
        'inst' => $g('inst_name','institusi','institution'),
    ];
}
function sonic_photo_url(string $v): string {
    if ($v === '') return '';
    if (preg_match('#^(https?:|data:)#i', $v)) return $v;
    if (defined('SWB')) return SWB.'images/persons/'.rawurlencode($v);
    return '';
}
/** Baca file gambar di images/ menjadi data-URI (mandiri, aman path). */
function sonic_asset_uri(string $file): string {
    $file = basename(trim($file));
    if ($file === '') return '';
    $p = __DIR__ . '/images/' . $file;
    if (!is_file($p)) return '';
    $mime = function_exists('mime_content_type') ? (mime_content_type($p) ?: 'image/png') : 'image/png';
    if (!in_array($mime, ['image/png','image/jpeg','image/webp'], true)) return '';
    return 'data:'.$mime.';base64,'.base64_encode(file_get_contents($p));
}

/* ---------- Font & CSS tertanam (mandiri, aman path SLiMS) ---------- */
function sonic_font_css(): string {
    static $css = null;
    if ($css !== null) return $css;
    $css = '';
    $dir = __DIR__.'/fonts/Quicksand/';
    foreach ([400=>'Quicksand-Regular.ttf',500=>'Quicksand-Medium.ttf',600=>'Quicksand-SemiBold.ttf',700=>'Quicksand-Bold.ttf'] as $w => $f) {
        $p = $dir.$f;
        if (is_file($p) && filesize($p) < 1500000) {
            $css .= "@font-face{font-family:'Quicksand';font-style:normal;font-weight:".$w.";font-display:swap;src:url(data:font/ttf;base64,".base64_encode(file_get_contents($p)).") format('truetype');}";
        }
    }
    return $css;
}
/** CSS tambahan (lipat, tanda tangan, cap) tertanam agar tidak bergantung tempelan manual. */
function sonic_extra_css(): string {
    return '.sonic-pair{gap:0;margin:1mm}'
        .'.sonic-fold{flex:none;width:0;border-left:.35mm dashed rgba(120,130,150,.55);position:relative}'
        .'.sonic-fold span{position:absolute;top:50%;left:0;transform:translate(-50%,-50%) rotate(90deg);font-size:1.5mm;letter-spacing:.2mm;color:#8a93a8;white-space:nowrap;font-family:inherit}'
        .'@media print{.sonic-pair{margin:1mm}.sonic-fold{border-left-color:#9aa3b8}}'
        .'.sf-logo-box{overflow:hidden}'
        .'.sb-holder-strip{height:5mm}'
        .'.sb-sign{position:relative}'
        .'.sb-auth{position:relative;text-align:center}'
        .'.sb-signature-box{display:block;height:6.6mm;margin:.5mm 0 .4mm}'
        .'.sb-signature-box:empty{display:none}'
        .'.sb-signature-box img{display:inline-block;height:6mm;max-width:72%;object-fit:contain;background:#fff;border-radius:.5mm;padding:.3mm .8mm;vertical-align:bottom}'
        .'.sb-stamp-box{position:absolute;right:-.6mm;bottom:1mm;width:13mm;height:13mm;pointer-events:none}'
        .'.sb-stamp-box:empty{display:none}'
        .'.sb-stamp-box img{width:100%;height:100%;object-fit:contain;opacity:.88;transform:rotate(-12deg)}';
}
function sonic_css(): string {
    static $done = false;
    if ($done) return '';
    $done = true;
    return "<style id=\"sonic-css\">".sonic_font_css().file_get_contents(__DIR__.'/assets/sonic.css').sonic_extra_css()."</style>";
}

/* ---------- Barcode Code 128-B (SVG, tanpa dependensi) ---------- */
function sonic_c128_patterns(): array {
    return ['212222','222122','222221','121223','121322','131222','122213','122312','132212','221213','221312','231212','112232','122132','122231','113222','123122','123221','223211','221132','221231','213212','223112','312131','311222','321122','321221','312212','322112','322211','212123','212321','232121','111323','131123','131321','112313','132113','132311','211313','231113','231311','112133','112331','132131','113123','113321','133121','313121','211331','231131','213113','213311','213131','311123','311321','331121','312113','312311','332111','314111','221411','431111','111224','111422','121124','121421','141122','141221','112214','112412','122114','122411','142112','142211','241211','221114','413111','241112','134111','111242','121142','121241','114212','124112','124211','411212','421112','421211','212141','214121','412121','111143','111341','131141','114113','114311','411113','411311','113141','114131','311141','411131','211412','211214','211232','2331112'];
}
function sonic_barcode_svg(string $code): string {
    $code = preg_replace('/[^\x20-\x7E]/', '', $code);
    if ($code === '') $code = '0';
    $p = sonic_c128_patterns();
    $vals = [104]; $sum = 104;
    for ($i = 0; $i < strlen($code); $i++) { $v = ord($code[$i]) - 32; $vals[] = $v; $sum += $v*($i+1); }
    $vals[] = $sum % 103; $vals[] = 106;
    $x = 10; $r = '';
    foreach ($vals as $v) {
        $pat = $p[$v]; $bar = true;
        for ($j = 0; $j < strlen($pat); $j++) {
            $w = (int)$pat[$j];
            if ($bar) $r .= '<rect x="'.$x.'" y="0" width="'.$w.'" height="100"/>';
            $x += $w; $bar = !$bar;
        }
    }
    return '<svg class="sonic-bc" viewBox="0 0 '.($x+10).' 100" preserveAspectRatio="none" shape-rendering="crispEdges" fill="#0B1220" role="img" aria-label="'.sonic_e($code).'">'.$r.'</svg>';
}

/* ---------- Ornamen ---------- */
function sonic_logo(array $cfg, string $uid): string {
    if (!empty($cfg['logo'])) {
        $f = __DIR__.'/images/'.basename($cfg['logo']);
        if (is_file($f)) {
            $mime = function_exists('mime_content_type') ? (mime_content_type($f) ?: 'image/png') : 'image/png';
            return '<img class="sf-logo-img" src="data:'.$mime.';base64,'.base64_encode(file_get_contents($f)).'" alt="">';
        }
    }
    $v = sonic_theme_vars($cfg);
    return '<svg class="sf-logo" viewBox="0 0 48 48" aria-hidden="true">'
        .'<defs><linearGradient id="'.$uid.'" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="'.$v['--c3'].'"/><stop offset="1" stop-color="'.$v['--c2'].'"/></linearGradient></defs>'
        .'<rect x="1.5" y="1.5" width="45" height="45" rx="12" fill="url(#'.$uid.')"/>'
        .'<rect x="1.5" y="1.5" width="45" height="45" rx="12" fill="none" stroke="rgba(255,255,255,.35)" stroke-width="1"/>'
        .'<g fill="none" stroke="#fff" stroke-width="2.6" stroke-linecap="round"><path d="M15 21 a12.5 12.5 0 0 1 18 0" opacity=".95"/><path d="M19 25.5 a7.5 7.5 0 0 1 10 0" opacity=".8"/></g>'
        .'<circle cx="24" cy="30" r="2" fill="#fff"/>'
        .'<path d="M10 36.5 C15 33.5 21 33.5 24 36.2 C27 33.5 33 33.5 38 36.5 L38 39.5 C33 36.8 27 36.8 24 39.2 C21 36.8 15 36.8 10 39.5 Z" fill="#fff" opacity=".92"/></svg>';
}
function sonic_rings(array $cfg, string $pos): string {
    $v = sonic_theme_vars($cfg);
    $c3 = $v['--c3']; $fo = $v['--foil'];
    if ($pos === 'front') {
        $g = '<g data-ring fill="none" stroke="'.$c3.'" stroke-width="0.28">';
        $ops = [.55,.45,.38,.30,.24,.18,.13,.09]; $r = 6;
        foreach ($ops as $o) { $g .= '<circle cx="80" cy="-4" r="'.$r.'" opacity="'.$o.'"/>'; $r += 5; }
        $g .= '<circle cx="80" cy="-4" r="23" opacity=".5" stroke-dasharray="0.6 1.4"/></g>';
        $g .= '<g data-speed stroke="'.$fo.'" stroke-width="0.3" stroke-linecap="round"><path d="M-2 44 H26" opacity=".35"/><path d="M-2 46.4 H18" opacity=".25"/><path d="M-2 48.8 H10" opacity=".15"/></g>';
    } else {
        $g = '<g data-ring fill="none" stroke="'.$c3.'" stroke-width="0.26">';
        $ops = [.4,.32,.25,.19,.14,.10]; $r = 8;
        foreach ($ops as $o) { $g .= '<circle cx="3" cy="58" r="'.$r.'" opacity="'.$o.'"/>'; $r += 6; }
        $g .= '</g><g data-ros fill="none" stroke="'.$c3.'" stroke-width="0.2" opacity=".14" transform="translate(72,13)">';
        for ($a = 0; $a < 180; $a += 30) $g .= '<ellipse rx="13" ry="4.6" transform="rotate('.$a.')"/>';
        $g .= '</g>';
    }
    return '<svg class="sonic-rings" viewBox="0 0 85.6 54" preserveAspectRatio="xMidYMid slice" aria-hidden="true">'.$g.'</svg>';
}
function sonic_label(string $id, string $en): string {
    return '<i class="l-id">'.sonic_e($id).'</i><i class="l-en">'.sonic_e($en).'</i>';
}
function sonic_rules_html(string $rules): string {
    $out = '';
    foreach (preg_split('/\r\n|\r|\n/', $rules) as $line)
        if (trim($line) !== '') $out .= '<span>'.sonic_e(trim($line)).'</span>';
    return $out;
}

/* ---------- Kartu ---------- */
function sonic_card_front(array $m, array $cfg): string {
    $uid = sonic_uid(); $st = sonic_card_style($cfg); $cls = sonic_card_class($cfg, 'front');
    $photo = sonic_photo_url($m['photo']);
    $serial = 'SONIC CARD SYSTEM • '.strtoupper($cfg['serial_prefix']).'-'.date('Y').'-'.$m['id'].' • ISO/IEC 7810 ID-1';
    ob_start(); ?>
<div class="<?= $cls ?>" data-base="sonic-card sonic-front" style="<?= $st ?>">
  <?= sonic_rings($cfg,'front') ?><div class="sonic-sheen"></div>
  <header class="sf-head">
    <div class="sf-brand">
      <span class="sf-logo-box" data-logo><?= sonic_logo($cfg,$uid) ?></span>
      <span class="sf-brand-tx">
        <span class="sf-lib" data-bind="library_name"><?= sonic_e($cfg['library_name']) ?></span>
        <span class="sf-sub" data-bind="library_subname"><?= sonic_e($cfg['library_subname']) ?></span>
      </span>
    </div>
    <div class="sf-title"><span class="l-id" data-bind="card_title"><?= sonic_e($cfg['card_title']) ?></span><span class="l-en" data-bind="card_title_en"><?= sonic_e($cfg['card_title_en']) ?></span></div>
  </header>
  <div class="sf-rule"></div>
  <div class="sf-body">
    <div class="sf-photo">
      <span class="sf-initials"><?= sonic_e(sonic_initials($m['name'])) ?></span>
      <?php if ($photo): ?><img src="<?= sonic_e($photo) ?>" alt="" onerror="this.style.display='none'"><?php endif; ?>
      <span class="sf-holo-tick"></span>
    </div>
    <div class="sf-info">
      <div class="sf-name<?= sonic_name_class($m['name']) ?>" data-field="name" title="<?= sonic_e($m['name']) ?>"><?= sonic_e($m['name']) ?></div>
      <div class="sf-idrow">
        <div class="sf-idbox"><span class="sf-label"><?= sonic_label('ID ANGGOTA','MEMBER ID') ?></span><span class="sf-id" data-field="id"><?= sonic_e($m['id'] ?: '—') ?></span></div>
        <div class="sf-dob"><span class="sf-label"><?= sonic_label('LAHIR','D.O.B') ?></span><span class="sf-dobval" data-field="birth"><?= sonic_e(sonic_date($m['birth'])) ?></span></div>
      </div>
      <div class="sf-grid">
        <div class="sf-cell sf-addr"><span class="sf-label"><?= sonic_label('ALAMAT','ADDRESS') ?></span><span class="sf-val" data-field="address" title="<?= sonic_e($m['address']) ?>"><?= sonic_e($m['address'] ?: '—') ?></span></div>
        <div class="sf-cell"><span class="sf-label">EMAIL</span><span class="sf-val" data-field="email" title="<?= sonic_e($m['email']) ?>"><?= sonic_e($m['email'] ?: '—') ?></span></div>
        <div class="sf-cell"><span class="sf-label"><?= sonic_label('NO. HP','PHONE') ?></span><span class="sf-val" data-field="phone"><?= sonic_e($m['phone'] ?: '—') ?></span></div>
      </div>
    </div>
  </div>
  <footer class="sf-foot">
    <span class="sf-type" data-field="type"><?= sonic_e($m['type']) ?></span>
    <span class="sf-dates">
      <span class="sf-date sf-reg"><span class="sf-label"><?= sonic_label('TERDAFTAR','REGISTERED') ?></span><b data-field="register"><?= sonic_e(sonic_date($m['register'])) ?></b></span>
      <span class="sf-date sf-valid"><span class="sf-label"><?= sonic_label('BERLAKU HINGGA','VALID THRU') ?></span><b data-field="expire"><?= sonic_e(sonic_date($m['expire'])) ?></b></span>
    </span>
  </footer>
  <div class="sf-serial" data-serial><?= sonic_e($serial) ?></div>
</div>
<?php return ob_get_clean();
}

function sonic_card_back(array $m, array $cfg): string {
    $st = sonic_card_style($cfg); $cls = sonic_card_class($cfg, 'back');
    $sig = sonic_asset_uri($cfg['signature'] ?? '');
    $stamp = sonic_asset_uri($cfg['stamp'] ?? '');
    ob_start(); ?>
<div class="<?= $cls ?>" data-base="sonic-card sonic-back" style="<?= $st ?>">
  <?= sonic_rings($cfg,'back') ?>
  <div class="sb-strip"><span class="sb-holo"></span><span class="sb-micro">SONIC • LIBRARY NETWORK • SONIC • LIBRARY NETWORK • SONIC • LIBRARY NETWORK • SONIC • LIBRARY NETWORK</span></div>
  <div class="sb-body">
    <div class="sb-scan"><span class="sb-bars" data-barcode><?= sonic_barcode_svg($m['id']) ?></span><span class="sb-code" data-field="id"><?= sonic_e($m['id'] ?: '—') ?></span></div>
    <div class="sb-cols">
      <div class="sb-rules">
        <span class="sf-label sb-h"><?= sonic_label('KETENTUAN','TERMS OF USE') ?></span>
        <div class="sb-rule-lines" data-bind="rules"><?= sonic_rules_html($cfg['rules']) ?></div>
      </div>
      <div class="sb-sign">
        <div class="sb-holder"><span class="sb-holder-strip"></span><span class="sf-label"><?= sonic_label('PEMEGANG KARTU','CARDHOLDER') ?></span></div>
        <div class="sb-auth">
          <span class="sb-city"><span data-bind="city"><?= sonic_e($cfg['city']) ?></span>, <span data-field="register"><?= sonic_e(sonic_date($m['register'])) ?></span></span>
          <span class="sb-signature-box" data-signature><?= $sig ? '<img src="'.$sig.'" alt="">' : '' ?></span>
          <span class="sb-name" data-bind="signer_name"><?= sonic_e($cfg['signer_name']) ?></span>
          <span class="sb-line"></span>
          <span class="sb-title" data-bind="signer_title"><?= sonic_e($cfg['signer_title']) ?></span>
          <span class="sb-stamp-box" data-stamp><?= $stamp ? '<img src="'.$stamp.'" alt="">' : '' ?></span>
        </div>
      </div>
    </div>
  </div>
  <footer class="sb-foot">
    <span class="sb-contact"><span data-bind="library_address"><?= sonic_e($cfg['library_address']) ?></span> • <span data-bind="library_phone"><?= sonic_e($cfg['library_phone']) ?></span> • <span data-bind="library_email"><?= sonic_e($cfg['library_email']) ?></span> • <span data-bind="library_website"><?= sonic_e($cfg['library_website']) ?></span></span>
    <em class="sb-note" data-bind="back_note"><?= sonic_e($cfg['back_note']) ?></em>
  </footer>
</div>
<?php return ob_get_clean();
}

function sonic_render_pair(array $member, array $cfg): string {
    return sonic_css().'<div class="sonic-pair">'
        .sonic_card_front($member,$cfg)
        .'<div class="sonic-fold" aria-hidden="true"><span>✂ lipat / fold</span></div>'
        .sonic_card_back($member,$cfg).'</div>';
}

/* ---------- Sinkronisasi DB SLiMS (setting membercard_print_settings) ---------- */
function sonic_db() {
    static $db = null; static $tried = false;
    if ($tried) return $db; $tried = true;
    if (!function_exists('mysqli_connect')) return null;
    $root = dirname(__DIR__, 3);
    $cred = null;
    $f = $root.'/config/database.php';
    if (is_file($f)) {
        $r = (function() use ($f) { return include $f; })();
        if (is_array($r)) {
            $pick = function(array $a, array $keys) { foreach ($keys as $k) if (isset($a[$k]) && is_scalar($a[$k])) return (string)$a[$k]; return null; };
            $cred = [
                'h'=>$pick($r,['host','db_host','DB_HOST','hostname']),
                'p'=>$pick($r,['port','db_port','DB_PORT']),
                'n'=>$pick($r,['name','database','db_name','DB_NAME','dbname']),
                'u'=>$pick($r,['user','username','db_user','DB_USERNAME','db_username']),
                'w'=>$pick($r,['password','pass','db_pass','DB_PASSWORD','db_password']),
            ];
        }
    }
    if (!$cred || empty($cred['h']) || empty($cred['n'])) {
        $src  = is_file($root.'/sysconfig.inc.php') ? (string)file_get_contents($root.'/sysconfig.inc.php') : '';
        $src .= is_file($root.'/config/sysconfig.local.inc.php') ? (string)file_get_contents($root.'/config/sysconfig.local.inc.php') : '';
        $get = function($k) use ($src) { return preg_match('/define\s*\(\s*[\'"]'.$k.'[\'"]\s*,\s*[\'"]([^\'"]*)[\'"]\s*\)/', $src, $m) ? $m[1] : null; };
        $cred = ['h'=>$get('DB_HOST'),'p'=>$get('DB_PORT'),'n'=>$get('DB_NAME'),'u'=>$get('DB_USERNAME'),'w'=>$get('DB_PASSWORD')];
    }
    if (empty($cred['h']) || empty($cred['n']) || empty($cred['u'])) return null;
    $db = @mysqli_connect($cred['h'], $cred['u'], (string)($cred['w'] ?? ''), $cred['n'], (int)($cred['p'] ?: 3306));
    if (!$db) { $db = null; return null; }
    $db->set_charset('utf8mb4');
    return $db;
}
function sonic_db_read(): array {
    $db = sonic_db(); if (!$db) return [];
    $q = $db->query("SELECT setting_value FROM setting WHERE setting_name='membercard_print_settings'");
    if (!$q || !$q->num_rows) return [];
    $r = $q->fetch_row();
    $a = @unserialize(stripslashes((string)$r[0]));
    return is_array($a) ? $a : [];
}
function sonic_db_write(array $flat): bool {
    $db = sonic_db(); if (!$db) return false;
    $ser = $db->real_escape_string(serialize($flat));
    $q = $db->query("SELECT setting_name FROM setting WHERE setting_name='membercard_print_settings'");
    if ($q && $q->num_rows) return (bool)$db->query("UPDATE setting SET setting_value='$ser' WHERE setting_name='membercard_print_settings'");
    return (bool)$db->query("INSERT INTO setting (setting_name, setting_value) VALUES ('membercard_print_settings', '$ser')");
}

/* ----------Discovery baris anggota & render string (kontrak $content SLiMS) ---------- */
function sonic_find_rows(array $ctx): array {
    foreach (['member_datas','members','cards','results','rows','data_members','member_cards','print_queue','queue','member_data','print_data','selected_members'] as $k)
        if (isset($ctx[$k]) && is_array($ctx[$k]) && $ctx[$k]) return $ctx[$k];
    if (isset($ctx['chunked_card_arrays']) && is_array($ctx['chunked_card_arrays'])) {
        $flat = [];
        foreach ($ctx['chunked_card_arrays'] as $chunk) if (is_array($chunk)) foreach ($chunk as $r) $flat[] = $r;
        if ($flat) return $flat;
    }
    foreach ($ctx as $v) if (is_object($v) && $v instanceof mysqli_result) return $v->fetch_all(MYSQLI_ASSOC);
    foreach ($ctx as $v) {
        if (is_array($v) && $v) {
            $first = reset($v);
            if (is_array($first) && (isset($first['member_id']) || isset($first['member_name']))) return $v;
            if (is_object($first) && (isset($first->member_id) || isset($first->member_name))) return array_map(function($r){ return (array)$r; }, $v);
            if (isset($v['member_id']) || isset($v['member_name'])) return [$v];
        }
        if (is_object($v) && (isset($v->member_id) || isset($v->member_name))) return [(array)$v];
    }
    $one = [];
    foreach (['member_id','member_name','member_address','member_mail_address','member_email','phone','member_phone','member_type_name','register_date','member_since_date','expire_date','birth_date','member_image','inst_name'] as $k)
        if (isset($ctx[$k])) $one[$k] = $ctx[$k];
    return $one ? [$one] : [];
}
function sonic_render_string(array $ctx): string {
    $sys = (isset($ctx['sysconf']) && is_array($ctx['sysconf'])) ? $ctx['sysconf'] : [];
    $cfg = sonic_resolve(sonic_config(), $sys);
    $rows = sonic_find_rows($ctx);
    if (!$rows) return '';
    $out = '';
    foreach ($rows as $r) $out .= sonic_render_pair(sonic_member((array)$r), $cfg);
    return $out;
}

/** Daftar anggota terdaftar untuk pemilih di Studio. */
function sonic_members_list(int $limit = 300): array {
    $db = sonic_db(); if (!$db) return [];
    $q = $db->query("SELECT m.member_id, m.member_name, m.member_image, m.member_address, m.member_email, m.member_mail_address, m.member_phone, m.birth_date, m.register_date, m.expire_date, m.inst_name, mt.member_type_name FROM member AS m LEFT JOIN mst_member_type AS mt ON m.member_type_id=mt.member_type_id ORDER BY m.last_update DESC LIMIT ".$limit);
    if (!$q) return [];
    $out = [];
    while ($r = $q->fetch_assoc()) {
        $out[] = [
            'id'=>(string)$r['member_id'], 'name'=>(string)$r['member_name'],
            'type'=>strtoupper((string)$r['member_type_name']),
            'address'=>(string)$r['member_address'],
            'email'=>(string)($r['member_email'] ?: $r['member_mail_address']),
            'phone'=>(string)$r['member_phone'],
            'register'=>(string)$r['register_date'], 'expire'=>(string)$r['expire_date'],
            'birth'=>(string)$r['birth_date'], 'photo'=>(string)$r['member_image'],
            'inst'=>(string)$r['inst_name'],
        ];
    }
    return $out;
}

/** Dokumen HTML mandiri untuk hasil cetak SLiMS (di-ob_capture oleh generator). */
function sonic_print_document(array $rows, array $cfg): string {
    $body = '';
    foreach ($rows as $r) $body .= sonic_render_pair(sonic_member((array)$r), $cfg);
    if ($body === '') $body = '<p style="font:600 13px sans-serif;color:#333">Tidak ada data anggota dalam antrian cetak.</p>';
    return '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><title>Kartu Anggota SONIC</title>'.sonic_css()
        .'<style>body{background:#fff;margin:0;padding:6mm;font-family:\'Quicksand\',\'Trebuchet MS\',sans-serif}'
        .'.sonic-toolbar{position:sticky;top:0;z-index:9;display:flex;gap:10px;align-items:center;padding:8px 10px;margin:-6mm -6mm 6mm;background:#0D1526;color:#E8EEFF;font-size:12px}'
        .'.sonic-toolbar button{border:0;border-radius:8px;padding:8px 14px;font:700 12px inherit;font-family:inherit;color:#fff;background:linear-gradient(120deg,#3D6BFF,#22B8E8);cursor:pointer}'
        .'@media print{.sonic-toolbar{display:none!important}body{padding:0}}'
        .'@page{size:A4;margin:8mm}</style></head><body>'
        .'<div class="sonic-toolbar"><b>SONIC</b><span>'.count($rows).' kartu — lipat di garis putus-putus</span><button onclick="window.print()">🖨 Cetak / Simpan PDF</button></div>'
        .$body.'</body></html>';
}

/* ---------- Preview thumbnail tema (digambar ulang dari pengaturan aktif) ---------- */
function sonic_render_preview(array $cfg, string $dir): bool {
    if (!function_exists('imagecreatetruecolor')) return false;
    $W=640; $H=404;
    $im = imagecreatetruecolor($W,$H);
    imagealphablending($im,true);
    $v = sonic_theme_vars($cfg);
    $up  = function($s){ return function_exists('mb_strtoupper') ? mb_strtoupper($s) : strtoupper($s); };
    $cut = function($s,$n){ return function_exists('mb_substr') ? mb_substr($s,0,$n) : substr($s,0,$n); };
    $hex  = function($s) use ($im){ [$r,$g,$b]=sonic_hex2rgb($s); return imagecolorallocate($im,$r,$g,$b); };
    $hexa = function($s,$a) use ($im){ [$r,$g,$b]=sonic_hex2rgb($s); return imagecolorallocatealpha($im,$r,$g,$b,127-(int)round(127*$a)); };
    [$r1,$g1,$b1]=sonic_hex2rgb($v['--c1']); [$r2,$g2,$b2]=sonic_hex2rgb($v['--c2']);
    for($x=0;$x<$W;$x++){ $t=$x/$W;
        imageline($im,$x,0,$x,$H,imagecolorallocate($im,(int)($r1+($r2-$r1)*$t),(int)($g1+($g2-$g1)*$t),(int)($b1+($b2-$b1)*$t))); }
    $ring=$hexa($v['--c3'],.5);
    for($r=40;$r<=360;$r+=44) imagearc($im,600,-20,$r*2,$r*2,0,360,$ring);
    $foil=$hex($v['--foil']);
    imagerectangle($im,8,8,$W-9,$H-9,$foil);
    $fB=$dir.'/fonts/Quicksand/Quicksand-Bold.ttf'; $fR=$dir.'/fonts/Quicksand/Quicksand-Regular.ttf';
    $hasTTF=is_file($fB)&&function_exists('imagettftext');
    $ink=$hex($v['--ink']); $soft=$hexa($v['--ink-soft'],.85); $faint=$hexa($v['--ink-faint'],.8);
    $txt=function($pt,$x,$y,$s,$col,$bold=true,$right=false) use ($im,$fB,$fR,$hasTTF){
        if($hasTTF){ $f=$bold?$fB:$fR;
            if($right){ $bb=imagettfbbox($pt,0,$f,$s); $x=$x-($bb[2]-$bb[0]); }
            imagettftext($im,$pt,0,$x,$y,$col,$f,$s);
        } else {
            $fn=$bold?5:3;
            if($right){ $x=$x-imagefontwidth($fn)*strlen($s); }
            imagestring($im,$fn,$x,$y-10,$s,$col);
        }
    };
    $lx=30;$ly=26;$ls=52;
    $logoFile=$dir.'/images/'.basename((string)($cfg['logo']??''));
    $logoIm=(!empty($cfg['logo'])&&is_file($logoFile))?@imagecreatefromstring((string)file_get_contents($logoFile)):false;
    if($logoIm){ $sw=imagesx($logoIm);$sh=imagesy($logoIm);$sc=min($ls/$sw,$ls/$sh);
        $dw=(int)($sw*$sc);$dh=(int)($sh*$sc);
        imagecopyresampled($im,$logoIm,$lx+(int)(($ls-$dw)/2),$ly+(int)(($ls-$dh)/2),0,0,$dw,$dh,$sw,$sh);
        imagedestroy($logoIm);
    } else {
        imagefilledrectangle($im,$lx,$ly,$lx+$ls,$ly+$ls,$hex($v['--c2']));
        $w=imagecolorallocate($im,255,255,255);
        imagearc($im,$lx+26,$ly+30,30,30,180,360,$w);
        imagearc($im,$lx+26,$ly+30,18,18,180,360,$w);
        imagefilledellipse($im,$lx+26,$ly+34,5,5,$w);
    }
    $tx=$lx+$ls+14;
    $txt(12,$tx,$ly+22,$up((string)$cfg['library_name']),$ink);
    $txt(7,$tx,$ly+40,$up((string)$cfg['library_subname']),$soft);
    $txt(9,$W-30,$ly+18,$up((string)$cfg['card_title']),$foil,true,true);
    $txt(6,$W-30,$ly+34,$up((string)$cfg['card_title_en']),$soft,true,true);
    imagefilledrectangle($im,30,96,$W-30,99,$foil);
    $list = sonic_members_list(1);
    $m = $list ? $list[0] : sonic_samples()[0];
    $txt(15,30,140,$m['name'],$ink);
    $txt(6,30,160,'ID ANGGOTA / MEMBER ID',$faint);
    $txt(12,30,180,$m['id'],$foil);
    $txt(6,30,204,'ALAMAT / ADDRESS',$faint);
    $txt(8,30,220,$cut((string)$m['address'],58),$ink,false);
    $txt(6,30,244,'EMAIL',$faint);
    $txt(8,30,260,(string)$m['email'],$ink,false);
    $txt(6,340,244,'NO. HP / PHONE',$faint);
    $txt(8,340,260,(string)$m['phone'],$ink,false);
    $type=$up((string)$m['type']);
    $bw=(function_exists('mb_strlen')?mb_strlen($type):strlen($type))*7+24;
    imagefilledrectangle($im,30,300,30+$bw,322,$hexa($v['--c3'],.25));
    imagerectangle($im,30,300,30+$bw,322,$hexa($v['--c3'],.8));
    $txt(8,42,315,$type,$hex($v['--c3']));
    $txt(6,420,306,'TERDAFTAR',$faint);  $txt(8,420,320,sonic_date($m['register']),$ink);
    $txt(6,515,306,'BERLAKU HINGGA',$faint); $txt(8,515,320,sonic_date($m['expire']),$foil);
    imagefilledrectangle($im,30,336,$W-30,384,imagecolorallocate($im,255,255,255));
    $code=(string)$m['id']; $p=sonic_c128_patterns(); $vals=[104]; $sum=104;
    for($i=0;$i<strlen($code);$i++){ $vv=ord($code[$i])-32; $vals[]=$vv; $sum+=$vv*($i+1); }
    $vals[]=$sum%103; $vals[]=106;
    $mod=4; $x=40; $black=imagecolorallocate($im,11,18,32); $bar=true;
    foreach($vals as $vv){ $pat=$p[$vv];
        for($j=0;$j<strlen($pat);$j++){ $w=(int)$pat[$j]*$mod;
            if($bar) imagefilledrectangle($im,$x,344,$x+$w,368,$black);
            $x+=$w; $bar=!$bar; } }
    $txt(8,(int)($W/2)-30,380,$code,$black);
    $txt(6,30,398,'SONIC CARD SYSTEM • '.$up((string)$cfg['serial_prefix']).'-'.date('Y').'-'.$m['id'].' • ISO/IEC 7810 ID-1',$faint,false);
    imagesavealpha($im,true);
    $ok = imagepng($im,$dir.'/preview.png',9);
    imagedestroy($im);
    return (bool)$ok;
}

/* ---------- Adapter SLiMS + mode showcase ---------- */
function sonic_dispatch(array $local_vars): void {
    $ctx = $local_vars + $GLOBALS;
    $in_slims = defined('SB') || isset($ctx['dbs']) || isset($ctx['sysconf']);
    if (!$in_slims) { sonic_showcase(); return; }

    $cfg = sonic_resolve(sonic_config(), isset($ctx['sysconf']) && is_array($ctx['sysconf']) ? $ctx['sysconf'] : []);
    $rows = [];
    foreach (['members','cards','results','rows','data_members'] as $k) {
        if (isset($ctx[$k]) && is_array($ctx[$k]) && $ctx[$k]) { $rows = $ctx[$k]; break; }
    }
    if (!$rows) {
        foreach (['member','data','card','row','m'] as $k) {
            if (!isset($ctx[$k]) || (!is_array($ctx[$k]) && !is_object($ctx[$k]))) continue;
            $v = (array)$ctx[$k];
            if (isset($v['member_id']) || isset($v['member_name']) || isset($v['id'])) $rows = [$v];
            elseif ($v && is_array(reset($v))) $rows = $v;
            elseif ($v && is_object(reset($v))) $rows = array_map(function($r){ return (array)$r; }, $v);
            break;
        }
    }
    if (!$rows) {
        $one = [];
        foreach (['member_id','member_name','member_address','member_mail_address','phone','member_phone','member_type_name','member_type_id','register_date','member_since_date','expire_date','birth_date','member_image','inst_name','gender'] as $k)
            if (isset($ctx[$k])) $one[$k] = $ctx[$k];
        if ($one) $rows = [$one];
    }
    if (!$rows) { echo '<!-- SONIC: tidak ada data anggota yang diterima. Petakan variabel di sonic_dispatch() bila perlu. -->'; return; }
    foreach ($rows as $r) echo sonic_render_pair(sonic_member((array)$r), $cfg);
}

function sonic_showcase(): void {
    $cfg = sonic_resolve(sonic_config());
    $samples = sonic_samples();
    $m = $samples[0];
    $favicon = 'data:image/svg+xml,'.rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 48 48"><rect width="48" height="48" rx="12" fill="#2C4BDF"/><g fill="none" stroke="#fff" stroke-width="3" stroke-linecap="round"><path d="M14 22 a13 13 0 0 1 20 0"/><path d="M19 27 a7.5 7.5 0 0 1 10 0"/></g><circle cx="24" cy="32" r="2.4" fill="#fff"/></svg>');
?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>SONIC — Kartu Anggota SLiMS</title>
<link rel="icon" href="<?= $favicon ?>">
<?= sonic_css() ?>
<style>
:root{--bg:#070C18;--sur:#0D1526;--line:rgba(148,180,255,.16);--tx:#E8EEFF;--soft:#93A4C8;--cy:#35E0FF;--bl:#3D6BFF;--gold:#FFC24B;--ok:#2FBF71}
*{box-sizing:border-box;margin:0;padding:0}
html{scrollbar-color:#2C4BDF #0A1122}
body{background:var(--bg);color:var(--tx);font-family:'Quicksand','Trebuchet MS','Segoe UI',system-ui,sans-serif;min-height:100vh;overflow-x:hidden}
body::-webkit-scrollbar{width:11px}body::-webkit-scrollbar-track{background:#0A1122}
body::-webkit-scrollbar-thumb{background:linear-gradient(#3D6BFF,#35E0FF);border-radius:8px;border:2px solid #0A1122}
.aur{position:fixed;border-radius:50%;filter:blur(90px);opacity:.30;pointer-events:none;z-index:0}
.aur.a{width:520px;height:520px;left:-140px;top:-160px;background:radial-gradient(circle,#2C4BDF,transparent 70%);animation:dr 16s ease-in-out infinite alternate}
.aur.b{width:460px;height:460px;right:-120px;bottom:-140px;background:radial-gradient(circle,#0E7490,transparent 70%);animation:dr 20s ease-in-out infinite alternate-reverse}
@keyframes dr{to{transform:translate(60px,40px) scale(1.12)}}
.top{position:sticky;top:0;z-index:20;display:flex;align-items:center;gap:14px;padding:14px 26px;background:rgba(7,12,24,.82);backdrop-filter:blur(12px);border-bottom:1px solid var(--line)}
.brand{display:flex;align-items:center;gap:10px;font-weight:700;font-size:19px;letter-spacing:3px}
.brand svg{width:30px;height:30px}.brand small{font-size:10px;letter-spacing:2px;color:var(--soft);font-weight:600;display:block}
.top .sp{flex:1}
.btn{display:inline-flex;align-items:center;gap:8px;border:1px solid var(--line);background:var(--sur);color:var(--tx);font:600 13px/1 inherit;font-family:inherit;padding:10px 16px;border-radius:10px;cursor:pointer;text-decoration:none;transition:.2s}
.btn:hover{border-color:var(--cy);color:var(--cy);transform:translateY(-1px)}
.btn.pri{background:linear-gradient(120deg,#3D6BFF,#22B8E8);border:none;color:#fff;box-shadow:0 4px 18px rgba(44,75,223,.4)}
.btn.pri:hover{color:#fff;box-shadow:0 6px 24px rgba(53,224,255,.45)}
main{position:relative;z-index:1;max-width:1180px;margin:0 auto;padding:34px 22px 60px}
.hero{text-align:center;animation:up .7s .05s cubic-bezier(.2,.7,.2,1) both}
.hero h1{font-size:clamp(24px,4vw,38px);font-weight:700;letter-spacing:1px}
.hero h1 b{background:linear-gradient(100deg,#35E0FF,#7FA4FF,#FFC24B);-webkit-background-clip:text;background-clip:text;color:transparent}
.hero p{color:var(--soft);margin-top:8px;font-size:14px}
.chips{display:flex;justify-content:center;gap:10px;margin:24px 0 8px;flex-wrap:wrap;animation:up .7s .15s cubic-bezier(.2,.7,.2,1) both}
.chip{border:1px solid var(--line);background:var(--sur);color:var(--soft);font:600 12.5px/1 inherit;font-family:inherit;padding:9px 16px;border-radius:99px;cursor:pointer;transition:.2s}
.chip:hover{color:var(--tx);border-color:var(--cy)}
.chip.on{background:linear-gradient(120deg,rgba(61,107,255,.25),rgba(53,224,255,.18));border-color:var(--cy);color:var(--cy)}
.seg{display:flex;justify-content:center;gap:6px;margin:10px 0 26px;animation:up .7s .2s both}
.seg button{border:1px solid var(--line);background:transparent;color:var(--soft);font:600 12px/1 inherit;font-family:inherit;padding:8px 14px;border-radius:8px;cursor:pointer}
.seg button.on{background:var(--sur);color:var(--gold);border-color:rgba(255,194,75,.5)}
.stage{display:flex;justify-content:center;padding:12px 0 6px;overflow:auto;animation:up .8s .28s cubic-bezier(.2,.7,.2,1) both;scrollbar-width:thin;scrollbar-color:#2C4BDF transparent}
.stage::-webkit-scrollbar{height:9px}.stage::-webkit-scrollbar-thumb{background:#2C4BDF;border-radius:8px}
.coin-outer{perspective:1400px;width:calc(85.6mm*var(--zoom,1.7));height:calc(53.98mm*var(--zoom,1.7));transition:transform .25s ease-out;flex:none}
body.mode-duo .coin-outer{width:calc(179.2mm*var(--zoom,1.7))}
.coin{position:relative;width:85.6mm;height:53.98mm;transform-origin:top left;transform:scale(var(--zoom,1.7)) rotateY(var(--flip,0deg));transform-style:preserve-3d;transition:transform .5s cubic-bezier(.3,.7,.3,1);cursor:pointer}
body.mode-back .coin{--flip:180deg}
body.mode-duo .coin{width:179.2mm;display:flex;gap:8mm;transform:scale(var(--zoom,1.7));cursor:default}
.face{position:absolute;inset:0;backface-visibility:hidden;-webkit-backface-visibility:hidden}
.f-back{transform:rotateY(180deg)}
body.mode-duo .face{position:static;transform:none;backface-visibility:visible}
.coin-fold{display:none}
.hint{text-align:center;color:var(--soft);font-size:12px;margin-top:20px}
.specs{display:flex;justify-content:center;gap:10px;flex-wrap:wrap;margin-top:26px}
.specs span{border:1px solid var(--line);border-radius:99px;padding:7px 14px;font-size:11.5px;color:var(--soft);letter-spacing:.6px}
.specs b{color:var(--gold);font-weight:700}
footer{position:relative;z-index:1;text-align:center;color:#5A6B92;font-size:11.5px;letter-spacing:1.5px;padding:26px;border-top:1px solid var(--line);text-transform:uppercase}
@keyframes up{from{opacity:0;transform:translateY(22px)}to{opacity:1;transform:none}}
@media (max-width:760px){.top{padding:12px 14px}.brand{font-size:16px}}
@media (prefers-reduced-motion:reduce){.aur,.hero,.chips,.seg,.stage{animation:none}.coin,.coin-outer{transition:none}}
@media print{
 body{background:#fff}.noprint{display:none!important}
 .stage{overflow:visible;display:block;padding:0}
 .coin-outer{width:auto!important;height:auto!important;perspective:none;transform:none!important}
 .coin{transform:none!important;width:auto!important;height:auto!important;display:flex;gap:0;position:static;cursor:default}
 .face{position:static!important;transform:none!important;backface-visibility:visible}
 body.mode-duo .coin-fold{display:block;width:0;border-left:.35mm dashed #9aa3b8}
 body.mode-front .f-back,body.mode-back .f-front{display:none!important}
 .sonic-card{box-shadow:none}
}
@page{size:A4;margin:8mm}
</style>
</head>
<body class="mode-duo">
<div class="aur a"></div><div class="aur b"></div>
<header class="top noprint">
  <div class="brand"><svg viewBox="0 0 48 48"><rect width="48" height="48" rx="12" fill="#2C4BDF"/><g fill="none" stroke="#fff" stroke-width="3" stroke-linecap="round"><path d="M14 22 a13 13 0 0 1 20 0"/><path d="M19 27 a7.5 7.5 0 0 1 10 0"/></g><circle cx="24" cy="32" r="2.4" fill="#fff"/></svg><span>SONIC<small>CARD SYSTEM · SLiMS 9</small></span></div>
  <div class="sp"></div>
  <button class="btn" onclick="window.print()">🖨 Cetak</button>
  <a class="btn pri" href="pengaturan.php">⚙ Studio Pengaturan</a>
</header>
<main>
  <div class="hero noprint"><h1>Kartu Anggota <b>Standar Internasional</b></h1><p>ISO/IEC 7810 ID-1 · Depan &amp; belakang · Barcode Code 128 asli · Dwibahasa · Siap cetak dari SLiMS</p></div>
  <div class="chips noprint" id="chips"><?php foreach ($samples as $i => $s): ?><button class="chip<?= $i===0?' on':'' ?>" data-i="<?= $i ?>"><?= sonic_e(explode(' ',$s['name'])[0]) ?> · <?= sonic_e($s['id']) ?></button><?php endforeach; ?></div>
  <div class="seg noprint" id="seg"><button data-m="front">Depan</button><button data-m="back">Belakang</button><button data-m="duo" class="on">Dua Sisi</button></div>
  <div class="stage"><div class="coin-outer" id="tilt"><div class="coin" id="coin">
    <div class="face f-front"><?= sonic_card_front($m,$cfg) ?></div>
    <div class="coin-fold" aria-hidden="true"></div>
    <div class="face f-back"><?= sonic_card_back($m,$cfg) ?></div>
  </div></div></div>
  <p class="hint noprint" id="hint">Mode dua sisi — pilih Depan/Belakang lalu klik kartu untuk membalik ✦</p>
  <div class="specs noprint"><span><b>85,60 × 53,98</b> mm</span><span>CODE <b>128-B</b></span><span>FONT <b>QUICKSAND</b></span><span>ID / <b>EN</b></span><span>7 TEMA</span></div>
</main>
<footer class="noprint">SONIC · Dibuat untuk SLiMS 9.8 · yolislibmanmof</footer>
<script>window.SONIC_SAMPLES=<?= json_encode($samples) ?>;window.SONIC_CFG=<?= json_encode(array_diff_key($cfg,['passcode_hash'=>1])) ?>;</script>
<script src="assets/sonic.js"></script>
<script>
(function(){
  var coin=document.getElementById('coin'),tilt=document.getElementById('tilt'),cur=0;
  function fit(){var avail=Math.min(document.querySelector('main').clientWidth,window.innerWidth)-40;
    var need=(document.body.classList.contains('mode-duo')?179.2:85.6)*3.7795;
    coin.parentNode.style.setProperty('--zoom',Math.min(1.9,Math.max(.8,avail/need)).toFixed(3));}
  fit();window.addEventListener('resize',fit);
  document.getElementById('chips').addEventListener('click',function(e){
    var b=e.target.closest('.chip');if(!b)return;cur=+b.dataset.i;
    this.querySelectorAll('.chip').forEach(function(c){c.classList.toggle('on',c===b);});
    sonicApplyMember(coin,SONIC_SAMPLES[cur],SONIC_CFG);});
  document.getElementById('seg').addEventListener('click',function(e){
    var b=e.target.closest('button');if(!b)return;
    this.querySelectorAll('button').forEach(function(x){x.classList.toggle('on',x===b);});
    document.body.className='mode-'+b.dataset.m;
    document.getElementById('hint').textContent=b.dataset.m==='duo'?'Mode dua sisi — pilih Depan/Belakang lalu klik kartu untuk membalik ✦':'Klik kartu untuk membalik ✦';
    fit();});
  coin.addEventListener('click',function(){
    if(document.body.classList.contains('mode-duo'))return;
    var back=document.body.classList.toggle('mode-back');
    document.body.classList.toggle('mode-front',!back);
    document.querySelectorAll('#seg button').forEach(function(x){x.classList.toggle('on',x.dataset.m===(back?'back':'front'));});});
  sonicTilt(tilt);
})();
</script>
</body>
</html><?php
}

/* Entry: tangkap variabel lingkup pemanggil (SLiMS sering include di dalam loop/fungsi). */
if (!defined('SONIC_LIB_ONLY')) {
    $__sonic_vars = get_defined_vars();
    sonic_dispatch($__sonic_vars);
}