<?php
/**
 * SONIC CARD STUDIO — pengaturan mandiri kartu anggota SONIC
 * Akses langsung: .../sonic/pengaturan.php · sandi awal sonic2026
 */
define('SONIC_LIB_ONLY', true);
require __DIR__ . '/index.php';
if (session_status() === PHP_SESSION_NONE) session_start();
if (!defined('SONIC_STUDIO_URL')) { define('SONIC_STUDIO_URL','pengaturan.php'); define('SONIC_STUDIO_ASSETS','assets/');
  define('SONIC_STUDIO_BASE', preg_replace('#files/membercard/[^/]+.*$#','',str_replace('\\','/',dirname($_SERVER['SCRIPT_NAME'])))); }
$SELF = SONIC_STUDIO_URL; $ASSETS = SONIC_STUDIO_ASSETS;

if (isset($_GET['t'])) {
    $f = __DIR__.'/.access.json';
    if (is_file($f)) {
        $d = json_decode((string)file_get_contents($f), true);
        if (is_array($d) && hash_equals((string)$d['t'], (string)$_GET['t']) && (int)$d['e'] > time()) {
            session_regenerate_id(true);
            $_SESSION['sonic_auth'] = true;
            $_SESSION['sonic_csrf'] = bin2hex(random_bytes(16));
            $_SESSION['sonic_embed'] = !empty($_GET['embed']);
            @unlink($f);
            header('Location: '.$SELF.(!empty($_GET['embed']) ? '?embed=1' : '')); exit;
        }
    }
}
$embed = !empty($_GET['embed']) && !empty($_SESSION['sonic_embed']);
$CFG_FILE = __DIR__ . '/config.php';
$PRESETS = ['midnight','ocean','ember','forest','royal','graphite','porcelain','custom'];
$ACT = $_GET['action'] ?? $_POST['action'] ?? '';

/* ================= API ================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $ACT === 'login') {
    $try = ($_SESSION['sonic_try'] ?? 0);
    if ($try >= 6) sleep(2);
    $cfg = sonic_config();
    $hash = $cfg['passcode_hash'] ?: password_hash('sonic2026', PASSWORD_DEFAULT);
    if (password_verify((string)($_POST['passcode'] ?? ''), $hash)) {
        session_regenerate_id(true);
        $_SESSION['sonic_auth'] = true; $_SESSION['sonic_try'] = 0;
        $_SESSION['sonic_csrf'] = bin2hex(random_bytes(16));
        header('Location: '.$SELF.($embed ? '?embed=1' : '')); exit;
    }
    $_SESSION['sonic_try'] = $try + 1;
    $_SESSION['sonic_login_err'] = 'Sandi salah. Coba lagi.';
    header('Location: '.$SELF.($embed ? '?embed=1' : '')); exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $ACT === 'logout') {
    unset($_SESSION['sonic_auth'], $_SESSION['sonic_csrf'], $_SESSION['sonic_embed']);
    header('Location: '.$SELF); exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $ACT === 'save') {
    header('Content-Type: application/json; charset=utf-8');
    if (empty($_SESSION['sonic_auth'])) { http_response_code(403); echo json_encode(['ok'=>false,'msg'=>'Sesi berakhir, muat ulang halaman.']); exit; }
    $in = json_decode(file_get_contents('php://input'), true);
    if (!is_array($in) || !hash_equals($_SESSION['sonic_csrf'] ?? '', (string)($_SERVER['HTTP_X_CSRF'] ?? ''))) {
        http_response_code(400); echo json_encode(['ok'=>false,'msg'=>'Token tidak valid.']); exit;
    }
    $old = sonic_config(); $s = [];
    $texts = ['library_name'=>120,'library_subname'=>120,'library_address'=>200,'library_phone'=>40,'library_email'=>80,'library_website'=>80,'card_title'=>40,'card_title_en'=>40,'city'=>60,'signer_name'=>80,'signer_title'=>60];
    foreach ($texts as $k=>$max) $s[$k] = mb_substr(trim(strip_tags((string)($in[$k] ?? ''))), 0, $max);
    $s['serial_prefix'] = substr(preg_replace('/[^A-Za-z0-9\-]/','',strtoupper((string)($in['serial_prefix'] ?? 'UNIMOF'))),0,20) ?: 'UNIMOF';
    $rules = str_replace(["\r\n","\r"],"\n",strip_tags((string)($in['rules'] ?? '')));
    $lines = array_values(array_filter(array_map('trim',explode("\n",$rules)),function($l){return $l!=='';}));
    $s['rules'] = mb_substr(implode("\n",array_slice($lines,0,6)),0,700);
    $s['back_note'] = mb_substr(trim(strip_tags((string)($in['back_note'] ?? ''))),0,260);
    foreach (['color_primary'=>'#0A1430','color_secondary'=>'#2C4BDF','color_accent'=>'#35E0FF','color_foil'=>'#FFC24B'] as $k=>$fb)
        $s[$k] = sonic_hex($in[$k] ?? '', $fb);
    $s['theme'] = in_array($in['theme'] ?? '', $PRESETS, true) ? $in['theme'] : 'custom';
    $s['lang'] = in_array($in['lang'] ?? '', ['id','en','bi'], true) ? $in['lang'] : 'bi';
    $s['photo_shape'] = in_array($in['photo_shape'] ?? '', ['rounded','circle'], true) ? $in['photo_shape'] : 'rounded';
    foreach (['show_photo','show_barcode','show_register','show_type','show_birth'] as $k) $s[$k] = !empty($in[$k]);
    $s['radius'] = round(max(1.5,min(6,(float)($in['radius'] ?? 3.2))),2);
    $s['wave'] = round(max(0,min(1.5,(float)($in['wave'] ?? .85))),2);
    $s['barcode_height'] = round(max(5,min(12,(float)($in['barcode_height'] ?? 8))),2);
    /* aset gambar: logo, signature, stamp */
    $uris = [];
    if (!is_dir(__DIR__.'/images')) @mkdir(__DIR__.'/images',0775,true);
    foreach (['logo','signature','stamp'] as $key) {
        $s[$key] = (string)($old[$key] ?? '');
        if (!empty($in[$key.'_remove'])) {
            if ($s[$key] && is_file(__DIR__.'/images/'.$s[$key])) @unlink(__DIR__.'/images/'.$s[$key]);
            $s[$key] = '';
        } elseif (!empty($in[$key.'_data']) && preg_match('#^data:image/(png|jpeg|webp);base64,#', (string)$in[$key.'_data'])) {
            if (strlen($in[$key.'_data']) > 2200000) { echo json_encode(['ok'=>false,'msg'=>'Gambar '.$key.' terlalu besar (maks ±1,5 MB).']); exit; }
            $bin = base64_decode(substr($in[$key.'_data'], strpos($in[$key.'_data'],',')+1), true);
            $info = $bin ? @getimagesizefromstring($bin) : false;
            if (!$bin || !$info || !in_array($info['mime'],['image/png','image/jpeg','image/webp'],true)) { echo json_encode(['ok'=>false,'msg'=>$key.' harus PNG / JPG / WEBP.']); exit; }
            $ext = ['image/png'=>'png','image/jpeg'=>'jpg','image/webp'=>'webp'][$info['mime']];
            $fn = $key.'-'.bin2hex(random_bytes(6)).'.'.$ext;
            if (@file_put_contents(__DIR__.'/images/'.$fn,$bin) === false) { echo json_encode(['ok'=>false,'msg'=>'Folder images/ tidak dapat ditulis.']); exit; }
            if ($s[$key] && $s[$key] !== $fn && is_file(__DIR__.'/images/'.$s[$key])) @unlink(__DIR__.'/images/'.$s[$key]);
            $s[$key] = $fn; $uris[$key] = 'data:'.$info['mime'].';base64,'.base64_encode($bin);
        }
    }
    $s['passcode_hash'] = (string)($old['passcode_hash'] ?? '');
    $pwChanged = false;
    if (!empty($in['passcode_new'])) {
        if (mb_strlen((string)$in['passcode_new']) < 6) { echo json_encode(['ok'=>false,'msg'=>'Sandi baru minimal 6 karakter.']); exit; }
        $s['passcode_hash'] = password_hash((string)$in['passcode_new'], PASSWORD_DEFAULT); $pwChanged = true;
    }
    $php = "<?php\n/* SONIC — ditulis otomatis oleh Card Studio. */\nreturn ".var_export($s,true).";\n";
    $tmp = $CFG_FILE.'.tmp';
    if (@file_put_contents($tmp,$php,LOCK_EX) === false || !@rename($tmp,$CFG_FILE)) { echo json_encode(['ok'=>false,'msg'=>'config.php tidak dapat ditulis.']); exit; }
    $flat = [];
    foreach ($s as $k=>$v) { if ($k==='passcode_hash') continue; $flat['sonic_'.$k] = is_bool($v) ? (int)$v : $v; }
    $flat['template'] = basename(__DIR__);
    $flat['logo'] = $s['logo'] ?: 'logo.png';
    $flat['signature_file'] = $s['signature'] ?: 'signature.png';
    $flat['stamp_file'] = $s['stamp'] ?: 'stamp.png';
    sonic_db_write(array_merge(sonic_db_read(), $flat));
    sonic_render_preview($s, __DIR__);
    echo json_encode(['ok'=>true,'files'=>['logo'=>$s['logo'],'signature'=>$s['signature'],'stamp'=>$s['stamp']],'uris'=>$uris,'pw'=>$pwChanged]); exit;
}

/* ================= HALAMAN ================= */
$authed = !empty($_SESSION['sonic_auth']);
$cfg = sonic_resolve(sonic_config(), ['membercard' => sonic_db_read()]);
$cfgPublic = array_diff_key($cfg, ['passcode_hash'=>1]);
$samples = sonic_samples();
$realMembers = sonic_members_list();
$favicon = 'data:image/svg+xml,'.rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 48 48"><rect width="48" height="48" rx="12" fill="#2C4BDF"/><g fill="none" stroke="#fff" stroke-width="3" stroke-linecap="round"><path d="M14 22 a13 13 0 0 1 20 0"/><path d="M19 27 a7.5 7.5 0 0 1 10 0"/></g><circle cx="24" cy="32" r="2.4" fill="#fff"/></svg>');

if (!$authed):
    $err = $_SESSION['sonic_login_err'] ?? ''; unset($_SESSION['sonic_login_err']);
?><!DOCTYPE html>
<html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Masuk · SONIC Card Studio</title><link rel="icon" href="<?= $favicon ?>"><?= sonic_css() ?>
<style>
*{box-sizing:border-box;margin:0;padding:0}
body{min-height:100vh;display:flex;align-items:center;justify-content:center;background:#070C18;color:#E8EEFF;font-family:'Quicksand','Trebuchet MS','Segoe UI',system-ui,sans-serif;overflow:hidden}
.aur{position:fixed;border-radius:50%;filter:blur(90px);opacity:.35;pointer-events:none}
.aur.a{width:520px;height:520px;left:-140px;top:-160px;background:radial-gradient(circle,#2C4BDF,transparent 70%);animation:dr 14s ease-in-out infinite alternate}
.aur.b{width:460px;height:460px;right:-120px;bottom:-140px;background:radial-gradient(circle,#0E7490,transparent 70%);animation:dr 18s ease-in-out infinite alternate-reverse}
@keyframes dr{to{transform:translate(60px,40px) scale(1.12)}}
.panel{position:relative;width:min(400px,92vw);background:rgba(13,21,38,.9);border:1px solid rgba(148,180,255,.18);border-radius:20px;padding:38px 34px;box-shadow:0 30px 80px rgba(0,0,0,.5);animation:up .6s cubic-bezier(.2,.7,.2,1) both}
@keyframes up{from{opacity:0;transform:translateY(26px)}to{opacity:1;transform:none}}
.panel.shake{animation:sh .4s}
@keyframes sh{20%{transform:translateX(-9px)}40%{transform:translateX(8px)}60%{transform:translateX(-6px)}80%{transform:translateX(4px)}}
.mark{display:flex;align-items:center;gap:12px;margin-bottom:8px}.mark svg{width:44px;height:44px}
.mark h1{font-size:24px;letter-spacing:4px;font-weight:700}.mark small{display:block;font-size:10.5px;letter-spacing:2.5px;color:#93A4C8;font-weight:600}
p.sub{color:#93A4C8;font-size:13px;margin:6px 0 22px}
label{display:block;font-size:11px;font-weight:700;letter-spacing:1.5px;color:#93A4C8;text-transform:uppercase;margin-bottom:8px}
input{width:100%;background:#0A1122;border:1px solid rgba(148,180,255,.22);border-radius:11px;color:#E8EEFF;font:600 15px/1 inherit;font-family:inherit;padding:13px 15px;outline:none;transition:.2s}
input:focus{border-color:#35E0FF;box-shadow:0 0 0 3px rgba(53,224,255,.15)}
button{width:100%;margin-top:16px;border:none;border-radius:11px;padding:13px;cursor:pointer;font:700 14px/1 inherit;font-family:inherit;letter-spacing:1px;color:#fff;background:linear-gradient(120deg,#3D6BFF,#22B8E8);box-shadow:0 6px 22px rgba(44,75,223,.45);transition:.2s}
button:hover{transform:translateY(-1px);box-shadow:0 8px 28px rgba(53,224,255,.5)}
.err{margin-top:14px;background:rgba(229,72,77,.12);border:1px solid rgba(229,72,77,.4);color:#FF9B9E;font-size:12.5px;padding:10px 13px;border-radius:9px}
.hint{margin-top:18px;font-size:11.5px;color:#5A6B92;text-align:center}.hint b{color:#FFC24B}a{color:#35E0FF;text-decoration:none}
</style></head>
<body>
<div class="aur a"></div><div class="aur b"></div>
<form class="panel<?= $err?' shake':'' ?>" method="post" action="<?= $SELF ?>?action=login<?= $embed?'&embed=1':'' ?>">
  <div class="mark"><svg viewBox="0 0 48 48"><rect width="48" height="48" rx="12" fill="#2C4BDF"/><g fill="none" stroke="#fff" stroke-width="3" stroke-linecap="round"><path d="M14 22 a13 13 0 0 1 20 0"/><path d="M19 27 a7.5 7.5 0 0 1 10 0"/></g><circle cx="24" cy="32" r="2.4" fill="#fff"/></svg>
    <div><h1>SONIC</h1><small>CARD STUDIO · SLiMS 9</small></div></div>
  <p class="sub">Studio pengaturan kartu anggota. Masukkan sandi untuk melanjutkan.</p>
  <label for="pw">Sandi Studio</label>
  <input type="password" id="pw" name="passcode" autofocus autocomplete="current-password" placeholder="••••••••">
  <button type="submit">MASUK →</button>
  <?php if ($err): ?><div class="err"><?= sonic_e($err) ?></div><?php endif; ?>
  <p class="hint">Sandi awal: <b>sonic2026</b> — ganti di panel Keamanan.<br><a href="<?= SONIC_STUDIO_BASE ?>">← Beranda perpustakaan</a></p>
</form>
</body></html><?php exit; endif;

$csrf = $_SESSION['sonic_csrf'];
$writable = is_writable(__DIR__) || (is_file($CFG_FILE) && is_writable($CFG_FILE));
$hasFonts = is_file(__DIR__.'/fonts/Quicksand/Quicksand-Regular.ttf') || is_file(__DIR__.'/fonts/Quicksand/Quicksand-Bold.ttf');
$defaults = array_diff_key(sonic_resolve(sonic_defaults()), ['passcode_hash'=>1]);
?><!DOCTYPE html>
<html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>SONIC Card Studio · Pengaturan Kartu Anggota</title><link rel="icon" href="<?= $favicon ?>">
<?= sonic_css() ?>
<style>
:root{--bg:#070C18;--sur:#0D1526;--up:#121D33;--line:rgba(148,180,255,.16);--tx:#E8EEFF;--soft:#93A4C8;--dim:#5A6B92;--cy:#35E0FF;--bl:#3D6BFF;--gold:#FFC24B;--ok:#2FBF71;--warn:#F5A524;--bad:#E5484D;--info:#3E9BFF;--topH:62px}
*{box-sizing:border-box;margin:0;padding:0}
html{scrollbar-color:#2C4BDF #0A1122}
body{background:var(--bg);color:var(--tx);font-family:'Quicksand','Trebuchet MS','Segoe UI',system-ui,sans-serif;min-height:100vh}
::-webkit-scrollbar{width:11px;height:11px}::-webkit-scrollbar-track{background:#0A1122}
::-webkit-scrollbar-thumb{background:linear-gradient(#3D6BFF,#35E0FF);border-radius:8px;border:2px solid #0A1122}
::-webkit-scrollbar-thumb:hover{background:linear-gradient(#FFC24B,#35E0FF)}
.aur{position:fixed;border-radius:50%;filter:blur(95px);opacity:.26;pointer-events:none;z-index:0}
.aur.a{width:560px;height:560px;left:-160px;top:-180px;background:radial-gradient(circle,#2C4BDF,transparent 70%);animation:dr 16s ease-in-out infinite alternate}
.aur.b{width:480px;height:480px;right:-130px;bottom:-150px;background:radial-gradient(circle,#0E7490,transparent 70%);animation:dr 21s ease-in-out infinite alternate-reverse}
.aur.c{width:340px;height:340px;right:26%;top:-140px;background:radial-gradient(circle,#6D28D9,transparent 70%);opacity:.16;animation:dr 26s ease-in-out infinite alternate}
@keyframes dr{to{transform:translate(60px,40px) scale(1.12)}}
.grain{position:fixed;inset:0;z-index:0;pointer-events:none;opacity:.05;background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='140' height='140'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='.9' numOctaves='2'/%3E%3C/filter%3E%3Crect width='140' height='140' filter='url(%23n)' opacity='.6'/%3E%3C/svg%3E")}
.top{position:sticky;top:0;z-index:40;height:var(--topH);display:flex;align-items:center;gap:10px;padding:0 18px;background:rgba(7,12,24,.85);backdrop-filter:blur(12px);border-bottom:1px solid var(--line);animation:dn .5s cubic-bezier(.2,.7,.2,1) both}
@keyframes dn{from{transform:translateY(-100%)}to{transform:none}}
.brand{display:flex;align-items:center;gap:10px;font-weight:700;font-size:17px;letter-spacing:3px;margin-right:6px}.brand svg{width:30px;height:30px}
.brand small{display:block;font-size:9.5px;letter-spacing:2px;color:var(--soft);font-weight:600}
.status{display:flex;align-items:center;gap:7px;font-size:11.5px;color:var(--soft);border:1px solid var(--line);border-radius:99px;padding:6px 12px;white-space:nowrap}
.status .dot{width:8px;height:8px;border-radius:50%;background:var(--ok)}
.status.dirty .dot{background:var(--warn);animation:pu 1.2s infinite}.status.saving .dot{background:var(--cy);animation:pu .6s infinite}
@keyframes pu{50%{opacity:.35}}
.top .sp{flex:1}
.btn{display:inline-flex;align-items:center;gap:7px;border:1px solid var(--line);background:var(--sur);color:var(--tx);font:600 12.5px/1 inherit;font-family:inherit;padding:9px 14px;border-radius:10px;cursor:pointer;transition:.18s;white-space:nowrap}
.btn:hover{border-color:var(--cy);color:var(--cy);transform:translateY(-1px)}
.btn:focus-visible{outline:2px solid var(--cy);outline-offset:2px}
.btn.pri{background:linear-gradient(120deg,#3D6BFF,#22B8E8);border:none;color:#fff;box-shadow:0 4px 18px rgba(44,75,223,.4)}
.btn.pri:hover{color:#fff;box-shadow:0 6px 24px rgba(53,224,255,.45)}
.btn.pri .sd{width:7px;height:7px;border-radius:50%;background:var(--gold);display:none}.btn.pri.dirty .sd{display:block;animation:pu 1.2s infinite}
.btn.icon{padding:9px 11px}.btn.warn:hover{border-color:var(--warn);color:var(--warn)}
.wrap{position:relative;z-index:1;display:grid;grid-template-columns:minmax(0,1fr) 362px;gap:18px;padding:18px;max-width:1560px;margin:0 auto}
.stage-col{min-width:0;animation:up .6s .1s cubic-bezier(.2,.7,.2,1) both}
@keyframes up{from{opacity:0;transform:translateY(22px)}to{opacity:1;transform:none}}
.stage-tools{display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:14px}
.chip{border:1px solid var(--line);background:var(--sur);color:var(--soft);font:600 12px/1 inherit;font-family:inherit;padding:8px 14px;border-radius:99px;cursor:pointer;transition:.18s}
.chip:hover{color:var(--tx);border-color:var(--cy)}
.chip.on{background:linear-gradient(120deg,rgba(61,107,255,.25),rgba(53,224,255,.18));border-color:var(--cy);color:var(--cy)}
.seg{display:flex;border:1px solid var(--line);border-radius:10px;overflow:hidden}
.seg button{border:none;background:transparent;color:var(--soft);font:600 12px/1 inherit;font-family:inherit;padding:9px 13px;cursor:pointer;transition:.15s}
.seg button.on{background:var(--up);color:var(--gold)}
.zoombox{display:flex;align-items:center;gap:8px;margin-left:auto;font-size:11.5px;color:var(--soft)}.zoombox input{width:110px}
.stage{position:relative;display:flex;justify-content:center;align-items:flex-start;padding:34px 16px 40px;border:1px solid var(--line);border-radius:18px;background:radial-gradient(1100px 500px at 50% -10%,rgba(44,75,223,.14),transparent 60%),radial-gradient(rgba(120,150,255,.13) 1px,transparent 1.4px);background-size:auto,22px 22px;background-color:#0A1122;overflow:auto;min-height:380px;scrollbar-width:thin;scrollbar-color:#2C4BDF transparent}
.coin-outer{perspective:1400px;flex:none;width:calc(85.6mm*var(--zoom,1.7));height:calc(53.98mm*var(--zoom,1.7));transition:transform .25s ease-out}
body.mode-duo .coin-outer{width:calc(179.2mm*var(--zoom,1.7))}
.coin{position:relative;width:85.6mm;height:53.98mm;transform-origin:top left;transform:scale(var(--zoom,1.7)) rotateY(var(--flip,0deg));transform-style:preserve-3d;transition:transform .45s cubic-bezier(.3,.7,.3,1);cursor:pointer}
body.mode-back .coin{--flip:180deg}
body.mode-duo .coin{width:179.2mm;display:flex;gap:8mm;transform:scale(var(--zoom,1.7));cursor:default}
.face{position:absolute;inset:0;backface-visibility:hidden;-webkit-backface-visibility:hidden}
.f-back{transform:rotateY(180deg)}
body.mode-duo .face{position:static;transform:none;backface-visibility:visible}
.coin-fold{display:none}
.stage-meta{display:flex;gap:14px;flex-wrap:wrap;margin-top:12px;font-size:11.5px;color:var(--dim);letter-spacing:.6px}.stage-meta b{color:var(--gold);font-weight:700}
.rail{position:sticky;top:calc(var(--topH) + 16px);max-height:calc(100vh - var(--topH) - 32px);overflow:auto;background:rgba(13,21,38,.86);border:1px solid var(--line);border-radius:18px;padding:6px 16px 18px;scrollbar-width:thin;scrollbar-color:#2C4BDF transparent;animation:up .6s .18s cubic-bezier(.2,.7,.2,1) both}
.grp{padding:16px 0 6px;border-bottom:1px solid var(--line)}.grp:last-child{border-bottom:none}
.grp h3{display:flex;align-items:center;gap:8px;font-size:11px;font-weight:700;letter-spacing:2.2px;text-transform:uppercase;color:var(--cy);margin-bottom:13px}
.grp h3::after{content:'';flex:1;height:1px;background:linear-gradient(90deg,rgba(53,224,255,.35),transparent)}
.fld{margin-bottom:12px}
.fld label{display:block;font-size:10.5px;font-weight:700;letter-spacing:1.2px;text-transform:uppercase;color:var(--soft);margin-bottom:6px}
.fld input[type=text],.fld input[type=password],.fld input[type=email],.fld input[type=date],.fld select,.fld textarea{width:100%;background:#0A1122;border:1px solid rgba(148,180,255,.2);border-radius:9px;color:var(--tx);font:500 13px/1.4 inherit;font-family:inherit;padding:9px 11px;outline:none;transition:.18s}
.fld textarea{resize:vertical;min-height:58px}
.fld input:focus,.fld select:focus,.fld textarea:focus{border-color:var(--cy);box-shadow:0 0 0 3px rgba(53,224,255,.13)}
.fld select{cursor:pointer}.row2{display:grid;grid-template-columns:1fr 1fr;gap:10px}
.rng{display:flex;align-items:center;gap:10px}.rng output{font-size:11.5px;font-weight:700;color:var(--gold);min-width:44px;text-align:right}
input[type=range]{-webkit-appearance:none;appearance:none;flex:1;height:5px;border-radius:5px;background:linear-gradient(90deg,#3D6BFF,#35E0FF);outline:none;cursor:pointer}
input[type=range]::-webkit-slider-thumb{-webkit-appearance:none;width:16px;height:16px;border-radius:50%;background:#fff;border:3px solid #3D6BFF;box-shadow:0 0 8px rgba(53,224,255,.6);cursor:grab}
input[type=range]::-moz-range-thumb{width:12px;height:12px;border-radius:50%;background:#fff;border:3px solid #3D6BFF;cursor:grab}
.colors{display:grid;grid-template-columns:1fr 1fr;gap:10px}
.col{display:flex;align-items:center;gap:9px;background:#0A1122;border:1px solid rgba(148,180,255,.2);border-radius:9px;padding:7px 9px}
.col span{font-size:10.5px;font-weight:700;letter-spacing:.8px;color:var(--soft);text-transform:uppercase}
input[type=color]{-webkit-appearance:none;appearance:none;width:30px;height:30px;border:none;border-radius:8px;background:none;cursor:pointer;padding:0}
input[type=color]::-webkit-color-swatch-wrapper{padding:0}
input[type=color]::-webkit-color-swatch{border:2px solid rgba(255,255,255,.25);border-radius:8px}
input[type=color]::-moz-color-swatch{border:2px solid rgba(255,255,255,.25);border-radius:8px}
.tgl{display:flex;align-items:center;justify-content:space-between;gap:10px;background:#0A1122;border:1px solid rgba(148,180,255,.2);border-radius:9px;padding:9px 11px;margin-bottom:9px;cursor:pointer}
.tgl span{font-size:12px;font-weight:600;color:var(--tx)}.tgl input{position:absolute;opacity:0;pointer-events:none}
.tgl .sw{flex:none;width:36px;height:20px;border-radius:99px;background:#1A2540;border:1px solid rgba(148,180,255,.25);position:relative;transition:.2s}
.tgl .sw::after{content:'';position:absolute;top:2px;left:2px;width:14px;height:14px;border-radius:50%;background:#93A4C8;transition:.2s}
.tgl input:checked + .sw{background:linear-gradient(120deg,#3D6BFF,#22B8E8);border-color:transparent}
.tgl input:checked + .sw::after{left:18px;background:#fff}
.logo-box{display:flex;align-items:center;gap:12px}
.logo-prev{flex:none;width:52px;height:52px;border-radius:12px;background:#0A1122;border:1px solid rgba(148,180,255,.2);display:flex;align-items:center;justify-content:center;overflow:hidden}
.logo-prev svg,.logo-prev img{width:44px;height:44px;object-fit:contain;border-radius:9px}
.logo-btns{display:flex;flex-direction:column;gap:6px;flex:1}
.mini{border:1px solid var(--line);background:var(--sur);color:var(--soft);font:600 11.5px/1 inherit;font-family:inherit;padding:7px 10px;border-radius:8px;cursor:pointer;text-align:center;transition:.15s}
.mini:hover{color:var(--cy);border-color:var(--cy)}.mini.bad:hover{color:var(--bad);border-color:var(--bad)}
.note{font-size:11px;color:var(--dim);line-height:1.5;margin-top:4px}
.banner{margin:0 0 12px;border-radius:10px;padding:10px 13px;font-size:12px;line-height:1.5}
.banner.warn{background:rgba(245,165,36,.1);border:1px solid rgba(245,165,36,.4);color:#FFD79A}
.banner.info{background:rgba(62,155,255,.1);border:1px solid rgba(62,155,255,.35);color:#A8CDFF}
.toasts{position:fixed;left:18px;bottom:18px;z-index:90;display:flex;flex-direction:column;gap:9px}
.toast{display:flex;align-items:center;gap:10px;background:rgba(13,21,38,.95);border:1px solid var(--line);border-left:4px solid var(--info);border-radius:11px;padding:11px 16px;font-size:12.5px;font-weight:600;box-shadow:0 12px 34px rgba(0,0,0,.5);animation:tin .3s cubic-bezier(.2,.7,.2,1) both;max-width:340px}
.toast.ok{border-left-color:var(--ok)}.toast.bad{border-left-color:var(--bad)}.toast.warn{border-left-color:var(--warn)}
@keyframes tin{from{opacity:0;transform:translateX(-24px)}to{opacity:1;transform:none}}
.toast.out{transition:.3s;opacity:0;transform:translateX(-24px)}
select.psel{width:100%}
@media (max-width:1120px){.wrap{grid-template-columns:minmax(0,1fr) 322px}}
@media (max-width:920px){.wrap{grid-template-columns:1fr}.rail{position:static;max-height:none}.top{height:auto;flex-wrap:wrap;padding:10px 12px;gap:8px}.brand{font-size:15px}.status{order:5}.btn{padding:8px 11px;font-size:11.5px}}
body.embed{--topH:52px}body.embed .top{padding:0 12px}body.embed .brand{font-size:14px}body.embed .brand small{display:none}
body.embed .wrap{grid-template-columns:minmax(0,1fr) 300px;padding:12px;gap:12px}
body.embed .rail{top:calc(var(--topH) + 12px);max-height:calc(100vh - var(--topH) - 24px)}
body.embed .stage{min-height:300px;padding:22px 12px 28px}
@media (max-width:760px){body.embed .wrap{grid-template-columns:1fr}}
@media (prefers-reduced-motion:reduce){.aur,.top,.stage-col,.rail{animation:none}.coin,.coin-outer{transition:none}}
body.exporting .coin-outer{width:auto!important;height:auto!important;perspective:none;transform:none!important}
body.exporting .coin{transform:none!important;width:auto!important;height:auto!important;display:flex;gap:8mm;position:static;transition:none}
body.exporting .face{position:static!important;transform:none!important;backface-visibility:visible}
@media print{
 body{background:#fff}.noprint,.toasts,.aur,.grain{display:none!important}
 .wrap{display:block;padding:0;max-width:none}
 .stage{border:none;background:none;padding:0;min-height:0;display:block;overflow:visible}
 .coin-outer{width:auto!important;height:auto!important;perspective:none;transform:none!important}
 .coin{transform:none!important;width:auto!important;height:auto!important;display:flex;gap:0;position:static;cursor:default}
 .face{position:static!important;transform:none!important;backface-visibility:visible}
 body.mode-duo .coin-fold{display:block;width:0;border-left:.35mm dashed #9aa3b8}
 body.mode-front .f-back,body.mode-back .f-front{display:none!important}
 body.print-id1.mode-duo .f-back,body.print-id1.mode-duo .coin-fold{display:none!important}
 .sonic-card{box-shadow:none}
}
</style>
<style id="printStyle"></style>
</head>
<body class="mode-duo<?= $embed?' embed':'' ?>">
<div class="aur a"></div><div class="aur b"></div><div class="aur c"></div><div class="grain"></div>

<header class="top noprint">
  <div class="brand"><svg viewBox="0 0 48 48"><rect width="48" height="48" rx="12" fill="#2C4BDF"/><g fill="none" stroke="#fff" stroke-width="3" stroke-linecap="round"><path d="M14 22 a13 13 0 0 1 20 0"/><path d="M19 27 a7.5 7.5 0 0 1 10 0"/></g><circle cx="24" cy="32" r="2.4" fill="#fff"/></svg><span>SONIC<small>CARD STUDIO</small></span></div>
  <div class="status" id="status"><span class="dot"></span><span id="statusTx">Tersimpan</span></div>
  <div class="sp"></div>
  <button class="btn" id="btnRand" title="Acak tema & motif">🎲 Acak</button>
  <button class="btn warn" id="btnReset" title="Kembalikan ke bawaan">↺ Reset</button>
  <button class="btn" id="btnPng" title="Unduh PNG sisi yang tampil">⬇ PNG</button>
  <button class="btn" id="btnPrint" title="Cetak / simpan PDF">🖨 Cetak</button>
  <button class="btn pri" id="btnSave" title="Simpan pengaturan (Ctrl+S)">💾 Simpan<span class="sd"></span></button>
  <?php if (!$embed): ?><form method="post" action="<?= $SELF ?>?action=logout" style="display:inline"><button class="btn icon" title="Kunci studio" aria-label="Keluar">🔒</button></form><?php endif; ?>
</header>

<main class="wrap">
  <section class="stage-col">
    <?php if (!$writable): ?><div class="banner warn noprint">⚠ Folder <b>sonic/</b> tidak dapat ditulis oleh PHP — pengaturan tidak bisa disimpan.</div><?php endif; ?>
    <?php if (!$hasFonts): ?><div class="banner info noprint">ℹ Font <b>Quicksand</b> belum ada — salin folder <b>fonts/</b> dari <b>classic</b> ke <b>sonic/fonts/</b>.</div><?php endif; ?>
    <div class="stage-tools noprint">
      <span id="chips"><?php foreach ($samples as $i=>$s): ?><button class="chip<?= $i===0?' on':'' ?>" data-i="<?= $i ?>"><?= sonic_e(explode(' ',$s['name'])[0]) ?></button><?php endforeach; ?></span>
      <div class="seg" id="seg"><button data-m="front">Depan</button><button data-m="back">Belakang</button><button data-m="duo" class="on">Dua Sisi</button></div>
      <div class="zoombox"><span>Zoom</span><input type="range" id="zoomRange" min="0.7" max="2.6" step="0.05" value="1.7" aria-label="Zoom pratinjau"><output id="zoomOut">×1.70</output></div>
      <select id="printSize" class="mini" style="padding:8px 10px" aria-label="Ukuran cetak"><option value="a4">Cetak: A4 (lipat)</option><option value="id1">Cetak: ID-1 pas kartu</option></select>
    </div>
    <div class="stage" id="stage">
      <div class="coin-outer" id="tilt"><div class="coin" id="coin" title="Klik untuk membalik (mode satu sisi)">
        <div class="face f-front"><?= sonic_card_front($samples[0],$cfg) ?></div>
        <div class="coin-fold" aria-hidden="true"></div>
        <div class="face f-back"><?= sonic_card_back($samples[0],$cfg) ?></div>
      </div></div>
    </div>
    <div class="stage-meta noprint"><span>ISO/IEC 7810 <b>ID-1</b></span><span><b>85,60 × 53,98</b> mm</span><span>CODE <b>128-B</b></span><span>TEMA <b id="metaTheme">Midnight Sonic</b></span><span id="flipHint">Mode dua sisi</span></div>
  </section>

  <aside class="rail noprint" id="rail">
    <div class="grp"><h3>Identitas Perpustakaan</h3>
      <div class="fld"><label>Nama Perpustakaan</label><input type="text" data-key="library_name"></div>
      <div class="fld"><label>Sub-nama / Tagline</label><input type="text" data-key="library_subname"></div>
      <div class="fld"><label>Alamat</label><textarea rows="2" data-key="library_address"></textarea></div>
      <div class="row2"><div class="fld"><label>Telepon</label><input type="text" data-key="library_phone"></div><div class="fld"><label>Email</label><input type="text" data-key="library_email"></div></div>
      <div class="fld"><label>Website</label><input type="text" data-key="library_website"></div>
      <div class="fld"><label>Logo (PNG / JPG / WEBP)</label>
        <div class="logo-box"><span class="logo-prev" id="logoPrev"></span>
          <span class="logo-btns"><label class="mini" for="logoFile">⬆ Unggah logo</label><input type="file" id="logoFile" accept="image/png,image/jpeg,image/webp" style="display:none"><button class="mini bad" id="logoDel" type="button">✕ Hapus logo</button></span></div>
        <p class="note">Kosong = lambang bawaan SONIC.</p></div>
    </div>

    <div class="grp"><h3>Tema &amp; Warna</h3>
      <div class="fld"><label>Preset Tema</label><select class="psel" id="themeSel"><option value="midnight">Midnight Sonic</option><option value="ocean">Deep Ocean</option><option value="ember">Ember Red</option><option value="forest">Emerald Forest</option><option value="royal">Royal Violet</option><option value="graphite">Graphite Gold</option><option value="porcelain">Porcelain (hemat tinta)</option><option value="custom">Custom</option></select></div>
      <div class="colors">
        <div class="col"><input type="color" data-key="color_primary" aria-label="Warna dasar"><span>Dasar</span></div>
        <div class="col"><input type="color" data-key="color_secondary" aria-label="Warna utama"><span>Utama</span></div>
        <div class="col"><input type="color" data-key="color_accent" aria-label="Warna aksen"><span>Aksen</span></div>
        <div class="col"><input type="color" data-key="color_foil" aria-label="Warna foil"><span>Foil</span></div>
      </div>
      <div class="fld" style="margin-top:12px"><label>Sudut Kartu</label><div class="rng"><input type="range" data-key="radius" min="1.5" max="6" step="0.1"><output data-out="radius"></output></div></div>
      <div class="fld"><label>Intensitas Motif Sonar</label><div class="rng"><input type="range" data-key="wave" min="0" max="1.5" step="0.05"><output data-out="wave"></output></div></div>
    </div>

    <div class="grp"><h3>Elemen Kartu</h3>
      <div class="fld"><label>Bahasa Label</label><select data-key="lang"><option value="bi">Dwibahasa (ID / EN)</option><option value="id">Indonesia</option><option value="en">English</option></select></div>
      <label class="tgl"><span>Foto anggota</span><input type="checkbox" data-key="show_photo"><span class="sw"></span></label>
      <div class="fld"><label>Bentuk Foto</label><select data-key="photo_shape"><option value="rounded">Sudut membulat</option><option value="circle">Lingkaran</option></select></div>
      <label class="tgl"><span>Barcode Code 128 (belakang)</span><input type="checkbox" data-key="show_barcode"><span class="sw"></span></label>
      <div class="fld"><label>Tinggi Barcode</label><div class="rng"><input type="range" data-key="barcode_height" min="5" max="12" step="0.5"><output data-out="barcode_height"></output></div></div>
      <label class="tgl"><span>Tanggal terdaftar</span><input type="checkbox" data-key="show_register"><span class="sw"></span></label>
      <label class="tgl"><span>Badge tipe anggota</span><input type="checkbox" data-key="show_type"><span class="sw"></span></label>
      <label class="tgl"><span>Tanggal lahir</span><input type="checkbox" data-key="show_birth"><span class="sw"></span></label>
      <div class="row2"><div class="fld"><label>Judul Kartu (ID)</label><input type="text" data-key="card_title"></div><div class="fld"><label>Judul Kartu (EN)</label><input type="text" data-key="card_title_en"></div></div>
      <div class="fld"><label>Prefiks Serial</label><input type="text" data-key="serial_prefix"></div>
    </div>

    <div class="grp"><h3>Pengesahan &amp; Belakang</h3>
      <div class="fld"><label>Kota Penerbitan</label><input type="text" data-key="city"></div>
      <div class="fld"><label>Nama Pejabat</label><input type="text" data-key="signer_name"></div>
      <div class="fld"><label>Jabatan</label><input type="text" data-key="signer_title"></div>
      <div class="fld"><label>Tanda Tangan Kepala (PNG transparan disarankan)</label>
        <div class="logo-box"><span class="logo-prev" id="signPrev"></span>
          <span class="logo-btns"><label class="mini" for="signFile">⬆ Unggah tanda tangan</label><input type="file" id="signFile" accept="image/png,image/jpeg,image/webp" style="display:none"><button class="mini bad" id="signDel" type="button">✕ Hapus</button></span></div></div>
      <div class="fld"><label>Cap / Stempel (PNG transparan)</label>
        <div class="logo-box"><span class="logo-prev" id="stampPrev"></span>
          <span class="logo-btns"><label class="mini" for="stampFile">⬆ Unggah cap</label><input type="file" id="stampFile" accept="image/png,image/jpeg,image/webp" style="display:none"><button class="mini bad" id="stampDel" type="button">✕ Hapus</button></span></div></div>
      <div class="fld"><label>Ketentuan (1 baris = 1 poin, maks 6)</label><textarea rows="5" data-key="rules"></textarea></div>
      <div class="fld"><label>Catatan Pengembalian</label><textarea rows="2" data-key="back_note"></textarea></div>
    </div>

    <div class="grp"><h3>Data Anggota (Pratinjau)</h3>
      <div class="fld"><label>Pilih Anggota Terdaftar</label><select id="memberPick"><option value="">— data contoh —</option><?php foreach ($realMembers as $rm): ?><option value="<?= sonic_e($rm['id']) ?>"><?= sonic_e($rm['id'].' — '.$rm['name']) ?></option><?php endforeach; ?></select></div>
      <div class="fld"><label>Nama Anggota</label><input type="text" data-mkey="name"></div>
      <div class="row2"><div class="fld"><label>ID Anggota</label><input type="text" data-mkey="id"></div><div class="fld"><label>Tipe</label><input type="text" data-mkey="type"></div></div>
      <div class="fld"><label>Alamat</label><textarea rows="2" data-mkey="address"></textarea></div>
      <div class="row2"><div class="fld"><label>Email</label><input type="text" data-mkey="email"></div><div class="fld"><label>No. HP</label><input type="text" data-mkey="phone"></div></div>
      <div class="row2"><div class="fld"><label>Terdaftar</label><input type="date" data-mkey="register"></div><div class="fld"><label>Berlaku Hingga</label><input type="date" data-mkey="expire"></div></div>
      <div class="fld"><label>Foto Anggota (pratinjau)</label>
        <div class="logo-box"><span class="logo-prev" id="photoPrev"></span>
          <span class="logo-btns"><label class="mini" for="photoFile">⬆ Unggah foto</label><input type="file" id="photoFile" accept="image/png,image/jpeg,image/webp" style="display:none"><button class="mini bad" id="photoDel" type="button">✕ Hapus foto</button></span></div></div>
      <p class="note">Hanya untuk pratinjau studio. Saat cetak dari SLiMS, data &amp; foto diambil dari database anggota.</p>
    </div>

    <div class="grp"><h3>Keamanan</h3>
      <div class="fld"><label>Sandi Baru (kosongkan = tetap)</label><input type="password" id="pwNew" autocomplete="new-password" placeholder="minimal 6 karakter"></div>
      <p class="note">Sandi awal <b style="color:var(--gold)">sonic2026</b>. Pengaturan tersimpan ke <b>config.php</b> dan langsung dipakai saat mencetak.</p>
    </div>
  </aside>
</main>

<div class="toasts" id="toasts"></div>
<script>
window.SONIC_CFG=<?= json_encode($cfgPublic) ?>;
window.SONIC_DEF=<?= json_encode($defaults) ?>;
window.SONIC_SAMPLES=<?= json_encode($samples) ?>;
window.SONIC_MEMBERS=<?= json_encode($realMembers) ?>;
window.SONIC_CSRF=<?= json_encode($csrf) ?>;
window.SONIC_SELF=<?= json_encode($SELF) ?>;
window.SONIC_BASE=<?= json_encode(SONIC_STUDIO_BASE) ?>;
</script>
<script src="<?= $ASSETS ?>sonic.js"></script>
<script defer src="https://cdn.jsdelivr.net/npm/html2canvas@1.4.1/dist/html2canvas.min.js" onerror="window.__h2cFailed=true"></script>
<script>
(function(){
'use strict';
var PRESETS={midnight:{n:'Midnight Sonic',color_primary:'#0A1430',color_secondary:'#2C4BDF',color_accent:'#35E0FF',color_foil:'#FFC24B'},ocean:{n:'Deep Ocean',color_primary:'#04222E',color_secondary:'#0E7490',color_accent:'#4AEDD9',color_foil:'#FFD166'},ember:{n:'Ember Red',color_primary:'#1A0E12',color_secondary:'#B3232E',color_accent:'#FF7A45',color_foil:'#FFC24B'},forest:{n:'Emerald Forest',color_primary:'#07211A',color_secondary:'#147A52',color_accent:'#A8F06E',color_foil:'#E8C15A'},royal:{n:'Royal Violet',color_primary:'#170A33',color_secondary:'#6D28D9',color_accent:'#F06AE0',color_foil:'#F5C044'},graphite:{n:'Graphite Gold',color_primary:'#101318',color_secondary:'#3A4356',color_accent:'#9FB4D8',color_foil:'#E8B84B'},porcelain:{n:'Porcelain',color_primary:'#F4EFE6',color_secondary:'#E9E1D2',color_accent:'#1F3A8A',color_foil:'#B08A2E'}};
var CK=['color_primary','color_secondary','color_accent','color_foil'];
var AK=['logo','signature','stamp'];
var state=Object.assign({},SONIC_CFG),dirty=false,cur=0,saving=false;
var assetsData={logo:null,signature:null,stamp:null},assetsRemove={logo:false,signature:false,stamp:false};
var member=Object.assign({},SONIC_SAMPLES[0]);
var $=function(s){return document.querySelector(s)},$$=function(s){return Array.prototype.slice.call(document.querySelectorAll(s))};
var coin=$('#coin'),stage=$('#stage'),rail=$('#rail');
function h2r(h){h=h.replace('#','');if(h.length===3)h=h[0]+h[0]+h[1]+h[1]+h[2]+h[2];return [parseInt(h.slice(0,2),16),parseInt(h.slice(2,4),16),parseInt(h.slice(4,6),16)];}
function mix(a,b,t){var A=h2r(a),B=h2r(b);return '#'+[0,1,2].map(function(i){return ('0'+Math.round(A[i]+(B[i]-A[i])*t).toString(16)).slice(-2);}).join('').toUpperCase();}
function lum(h){var c=h2r(h).map(function(v){v/=255;return v<=.03928?v/12.92:Math.pow((v+.055)/1.055,2.4);});return .2126*c[0]+.7152*c[1]+.0722*c[2];}
function themeVars(s){var light=lum(mix(s.color_primary,s.color_secondary,.35))>.45;
 return {'--c1':s.color_primary,'--c2':s.color_secondary,'--c3':s.color_accent,'--foil':s.color_foil,'--ink':light?'#15223F':'#F3F7FF','--ink-soft':light?'rgba(21,34,63,.74)':'rgba(236,243,255,.78)','--ink-faint':light?'rgba(21,34,63,.46)':'rgba(236,243,255,.50)','--line':light?'rgba(21,34,63,.22)':'rgba(236,243,255,.24)','--chip':light?'rgba(21,34,63,.08)':'rgba(255,255,255,.10)'};}
function storedUri(sel){var img=document.querySelector(sel);return img?img.src:'';}
function assetHtml(k){
 var cls=k==='logo'?' class="sf-logo-img"':'';
 if(assetsData[k])return '<img'+cls+' src="'+assetsData[k]+'" alt="">';
 if(assetsRemove[k]||!state[k])return k==='logo'?sonicLogoSvg(state.color_secondary,state.color_accent,'lgjs'+Math.random().toString(36).slice(2,7)):'';
 var sel=k==='logo'?'.f-front [data-logo] img':(k==='signature'?'[data-signature] img':'[data-stamp] img');
 var u=storedUri(sel);return u?'<img'+cls+' src="'+u+'" alt="">':(k==='logo'?sonicLogoSvg(state.color_secondary,state.color_accent,'lgjs'):'');
}
function applyConfig(){
 var vars=themeVars(state);
 $$('.sonic-card').forEach(function(card){
  Object.keys(vars).forEach(function(k){card.style.setProperty(k,vars[k]);});
  card.style.setProperty('--radius',state.radius+'mm');card.style.setProperty('--wave',state.wave);card.style.setProperty('--bch',state.barcode_height+'mm');
  var cls=card.dataset.base+' lang-'+state.lang+' ps-'+state.photo_shape;
  [['photo','show_photo'],['barcode','show_barcode'],['register','show_register'],['type','show_type'],['birth','show_birth']].forEach(function(p){if(!state[p[1]])cls+=' off-'+p[0];});
  card.className=cls;
  card.querySelectorAll('[data-ring],[data-ros]').forEach(function(g){g.setAttribute('stroke',state.color_accent);});
  card.querySelectorAll('[data-speed]').forEach(function(g){g.setAttribute('stroke',state.color_foil);});
 });
 $$('[data-bind]').forEach(function(el){var k=el.dataset.bind;
  if(k==='rules'){el.innerHTML=String(state.rules||'').split('\n').filter(function(l){return l.trim();}).map(function(l){return '<span>'+sonicEsc(l.trim())+'</span>';}).join('');}
  else el.textContent=state[k]||'';});
 $$('[data-logo]').forEach(function(el){el.innerHTML=assetHtml('logo');});$('#logoPrev').innerHTML=assetHtml('logo');
 $$('[data-signature]').forEach(function(el){el.innerHTML=assetHtml('signature');});$('#signPrev').innerHTML=assetHtml('signature')||'<span style="color:#5A6B92;font-size:10px">—</span>';
 $$('[data-stamp]').forEach(function(el){el.innerHTML=assetHtml('stamp');});$('#stampPrev').innerHTML=assetHtml('stamp')||'<span style="color:#5A6B92;font-size:10px">—</span>';
 $('#photoPrev').innerHTML=member.photo?'<img src="'+member.photo+'" alt="">':'<span style="color:#5A6B92;font-size:10px">—</span>';
 $('#metaTheme').textContent=PRESETS[state.theme]?PRESETS[state.theme].n:'Custom';
 sonicApplyMember(coin,member,state);
 $$('[data-out]').forEach(function(o){var k=o.dataset.out;o.textContent=k==='wave'?Math.round(state[k]*100)+'%':state[k]+' mm';});
}
function syncInputs(){$$('[data-key]').forEach(function(el){var k=el.dataset.key;if(!(k in state))return;if(el.type==='checkbox')el.checked=!!state[k];else el.value=state[k];});$('#themeSel').value=state.theme;}
function syncMemberInputs(){$$('[data-mkey]').forEach(function(el){el.value=member[el.dataset.mkey]||'';});}
function markDirty(){dirty=true;$('#status').className='status dirty';$('#statusTx').textContent='Belum disimpan';$('#btnSave').classList.add('dirty');}
function markSaved(){dirty=false;$('#status').className='status';$('#statusTx').textContent='Tersimpan';$('#btnSave').classList.remove('dirty');}
function toast(msg,type){var t=document.createElement('div');t.className='toast '+(type||'info');t.textContent=msg;var box=$('#toasts');box.appendChild(t);while(box.children.length>4)box.removeChild(box.firstChild);setTimeout(function(){t.classList.add('out');setTimeout(function(){t.remove();},320);},3400);}
rail.addEventListener('input',function(e){
 var el=e.target;
 if(el.dataset.mkey){member[el.dataset.mkey]=el.value;applyConfig();return;}
 var k=el.dataset.key;if(!k)return;
 var v=el.type==='checkbox'?el.checked:(el.type==='range'?parseFloat(el.value):el.value);
 state[k]=v;if(CK.indexOf(k)>-1){state.theme='custom';$('#themeSel').value='custom';}
 markDirty();applyConfig();
});
$('#themeSel').addEventListener('change',function(){var p=PRESETS[this.value];state.theme=this.value;if(p){CK.forEach(function(k){state[k]=p[k];});}syncInputs();markDirty();applyConfig();if(p)toast('Tema: '+p.n,'info');});
function bindUpload(inputId,delId,kind){
 $('#'+inputId).addEventListener('change',function(){
  var f=this.files[0];this.value='';if(!f)return;
  if(['image/png','image/jpeg','image/webp'].indexOf(f.type)<0){toast('Harus PNG / JPG / WEBP.','bad');return;}
  if(f.size>1500000){toast('Maks ±1,5 MB.','bad');return;}
  var r=new FileReader();
  r.onload=function(){
   if(kind==='photo'){member.photo=r.result;applyConfig();toast('Foto pratinjau dimuat.','info');}
   else{assetsData[kind]=r.result;assetsRemove[kind]=false;markDirty();applyConfig();toast('Gambar dimuat — klik Simpan.','info');}
  };
  r.readAsDataURL(f);
 });
 $('#'+delId).addEventListener('click',function(){
  if(kind==='photo'){member.photo='';applyConfig();return;}
  if(!state[kind]&&!assetsData[kind]){toast('Tidak ada gambar terpasang.','info');return;}
  assetsData[kind]=null;assetsRemove[kind]=true;state[kind]='';markDirty();applyConfig();toast('Dihapus — klik Simpan.','warn');
 });
}
bindUpload('logoFile','logoDel','logo');
bindUpload('signFile','signDel','signature');
bindUpload('stampFile','stampDel','stamp');
bindUpload('photoFile','photoDel','photo');
var BASE=window.SONIC_BASE;
function photoUrl(f){return f?location.origin+BASE+'images/persons/'+encodeURIComponent(f):'';}
$('#memberPick').addEventListener('change',function(){
 var id=this.value;
 if(!id){member=Object.assign({},SONIC_SAMPLES[cur]);}
 else{var m=(window.SONIC_MEMBERS||[]).find(function(x){return x.id===id;});if(!m)return;member=Object.assign({},m);member.photo=photoUrl(m.photo);}
 syncMemberInputs();applyConfig();
});
$('#chips').addEventListener('click',function(e){var b=e.target.closest('.chip');if(!b)return;cur=+b.dataset.i;
 $$('#chips .chip').forEach(function(c){c.classList.toggle('on',c===b);});
 member=Object.assign({},SONIC_SAMPLES[cur]);syncMemberInputs();applyConfig();});
function setMode(m){document.body.classList.remove('mode-front','mode-back','mode-duo');document.body.classList.add('mode-'+m);
 $$('#seg button').forEach(function(x){x.classList.toggle('on',x.dataset.m===m);});
 $('#flipHint').textContent=m==='duo'?'Mode dua sisi (cetak: lipat di tengah)':'Klik kartu untuk membalik ✦';fitZoom();}
$('#seg').addEventListener('click',function(e){var b=e.target.closest('button');if(b)setMode(b.dataset.m);});
coin.addEventListener('click',function(){if(document.body.classList.contains('mode-duo'))return;setMode(document.body.classList.contains('mode-back')?'front':'back');});
function setZoom(z){stage.style.setProperty('--zoom',z);$('#zoomRange').value=z;$('#zoomOut').textContent='×'+(+z).toFixed(2);}
function fitZoom(){var avail=stage.clientWidth-40;var need=(document.body.classList.contains('mode-duo')?179.2:85.6)*3.7795;setZoom(Math.min(2.2,Math.max(.7,avail/need)).toFixed(2));}
$('#zoomRange').addEventListener('input',function(){setZoom(this.value);});
window.addEventListener('resize',function(){fitZoom();});
$('#btnRand').addEventListener('click',function(){var keys=Object.keys(PRESETS),k=keys[Math.floor(Math.random()*keys.length)],p=PRESETS[k];state.theme=k;CK.forEach(function(c){state[c]=p[c];});state.radius=+(2.4+Math.random()*1.8).toFixed(1);state.wave=+(0.4+Math.random()*0.8).toFixed(2);syncInputs();markDirty();applyConfig();toast('Tema diacak: '+p.n,'info');});
$('#btnReset').addEventListener('click',function(){var keep={logo:state.logo,signature:state.signature,stamp:state.stamp};state=Object.assign({},SONIC_DEF,keep);
 assetsData={logo:null,signature:null,stamp:null};assetsRemove={logo:false,signature:false,stamp:false};
 member=Object.assign({},SONIC_SAMPLES[cur]);$('#pwNew').value='';syncInputs();syncMemberInputs();markDirty();applyConfig();toast('Kembali ke bawaan — klik Simpan.','warn');});
function save(){
 if(saving)return;var pw=$('#pwNew').value;
 if(pw&&pw.length<6){toast('Sandi baru minimal 6 karakter.','bad');return;}
 saving=true;$('#status').className='status saving';$('#statusTx').textContent='Menyimpan…';
 var payload=Object.assign({},state);delete payload.passcode_hash;
 payload.passcode_new=pw;
 AK.forEach(function(k){payload[k+'_data']=assetsData[k]||'';payload[k+'_remove']=assetsRemove[k];});
 fetch(window.SONIC_SELF+'?action=save'+(document.body.classList.contains('embed')?'&embed=1':''),{method:'POST',headers:{'Content-Type':'application/json','X-CSRF':SONIC_CSRF},body:JSON.stringify(payload)})
 .then(function(r){return r.json();}).then(function(res){
  saving=false;
  if(!res.ok){toast(res.msg||'Gagal menyimpan.','bad');markDirty();return;}
  AK.forEach(function(k){state[k]=(res.files&&res.files[k])||'';if(res.uris&&res.uris[k])assetsData[k]=res.uris[k];else if(!state[k])assetsData[k]=null;assetsRemove[k]=false;});
  $('#pwNew').value='';markSaved();applyConfig();
  toast(res.pw?'Pengaturan & sandi baru tersimpan ✔':'Pengaturan tersimpan ✔','ok');
 }).catch(function(){saving=false;markDirty();toast('Kesalahan jaringan saat menyimpan.','bad');});
}
$('#btnSave').addEventListener('click',save);
document.addEventListener('keydown',function(e){if((e.ctrlKey||e.metaKey)&&e.key.toLowerCase()==='s'){e.preventDefault();save();}});
window.addEventListener('beforeunload',function(e){if(dirty){e.preventDefault();e.returnValue='';}});
$('#btnPrint').addEventListener('click',function(){var id1=$('#printSize').value==='id1';
 $('#printStyle').textContent=id1?'@page{size:85.6mm 53.98mm;margin:0}':'@page{size:A4;margin:8mm}';
 document.body.classList.toggle('print-id1',id1);
 if(id1&&document.body.classList.contains('mode-duo'))toast('Mode ID-1 mencetak sisi depan saja.','info');
 window.print();});
window.addEventListener('afterprint',function(){document.body.classList.remove('print-id1');});
$('#btnPng').addEventListener('click',function(){
 if(window.__h2cFailed||typeof html2canvas==='undefined'){toast('Pengekspor PNG butuh internet (CDN). Gunakan 🖨 Cetak → Simpan PDF.','warn');return;}
 var faces=[];
 if(document.body.classList.contains('mode-duo'))faces=[['depan','.f-front'],['belakang','.f-back']];
 else if(document.body.classList.contains('mode-back'))faces=[['belakang','.f-back']];
 else faces=[['depan','.f-front']];
 document.body.classList.add('exporting');var id=member.id;var chain=Promise.resolve();
 faces.forEach(function(f){chain=chain.then(function(){return html2canvas(document.querySelector(f[1]+' .sonic-card'),{scale:4,backgroundColor:null,useCORS:true,logging:false});})
  .then(function(cv){var a=document.createElement('a');a.download='SONIC_'+id+'_'+f[0]+'.png';a.href=cv.toDataURL('image/png');a.click();});});
 chain.then(function(){document.body.classList.remove('exporting');toast('PNG terunduh ✔','ok');})
 .catch(function(){document.body.classList.remove('exporting');toast('Gagal membuat PNG — gunakan Cetak.','bad');});
});
syncInputs();syncMemberInputs();applyConfig();markSaved();fitZoom();sonicTilt($('#tilt'));
if(window.innerWidth<760||document.body.classList.contains('embed'))setMode('front');
})();
</script>
</body></html>