<?php
/**
 * SONIC — tinfo.inc.php
 * Dipanggil SLiMS (membercard_theme.php) saat Kustomisasi.
 * Membangun ulang $sysconf['print']['membercard'] menjadi skema field yang valid
 * (memperbaiki TypeError "Cannot access offset of type string on string").
 */
if (!defined('SONIC_LIB_ONLY')) define('SONIC_LIB_ONLY', true);
require_once __DIR__ . '/index.php';

/* ---- bangun skema field SONIC (bersih, semua entri array bertipe) ---- */
$current = (isset($sysconf['print']['membercard']) && is_array($sysconf['print']['membercard'])) ? $sysconf['print']['membercard'] : [];
$def = sonic_resolve(sonic_config(), ['membercard' => $current]);
sonic_render_preview($def, __DIR__);
$theme = basename(__DIR__);
$schema = [];
$schema['template'] = ['type'=>'hidden','dbfield'=>'template','label'=>'Template','default'=>$theme];

$add = function(string $key, string $type, string $label, $default, array $extra = []) use (&$schema) {
    $schema['sonic_'.$key] = array_merge([
        'type'=>$type, 'dbfield'=>'sonic_'.$key, 'label'=>$label,
        'default'=>$default, 'width'=>'90',
    ], $extra);
};

$add('library_name','text','Nama Perpustakaan',$def['library_name']);
$add('library_subname','text','Sub-nama / Tagline',$def['library_subname']);
$add('library_address','longtext','Alamat Perpustakaan',$def['library_address']);
$add('library_phone','text','Telepon Perpustakaan',$def['library_phone']);
$add('library_email','text','Email Perpustakaan',$def['library_email']);
$add('library_website','text','Website Perpustakaan',$def['library_website']);
$add('city','text','Kota Penerbitan',$def['city']);
$add('signer_name','text','Nama Pejabat Penandatangan',$def['signer_name']);
$add('signer_title','text','Jabatan Penandatangan',$def['signer_title']);
$add('card_title','text','Judul Kartu (ID)',$def['card_title']);
$add('card_title_en','text','Judul Kartu (EN)',$def['card_title_en']);
$add('serial_prefix','text','Prefiks Serial',$def['serial_prefix']);
$add('rules','longtext','Ketentuan (1 baris = 1 poin)',$def['rules']);
$add('back_note','longtext','Catatan Pengembalian',$def['back_note']);
$add('lang','dropdown','Bahasa Label',$def['lang'],['data'=>['bi'=>'Dwibahasa (ID / EN)','id'=>'Indonesia','en'=>'English']]);
$add('photo_shape','dropdown','Bentuk Foto',$def['photo_shape'],['data'=>['rounded'=>'Sudut membulat','circle'=>'Lingkaran']]);
$add('theme','dropdown','Preset Tema',$def['theme'],['data'=>['midnight'=>'Midnight Sonic','ocean'=>'Deep Ocean','ember'=>'Ember Red','forest'=>'Emerald Forest','royal'=>'Royal Violet','graphite'=>'Graphite Gold','porcelain'=>'Porcelain (hemat tinta)','custom'=>'Custom']]);
$add('color_primary','text','Warna Dasar',$def['color_primary'],['class'=>'colorpicker','width'=>'40']);
$add('color_secondary','text','Warna Utama',$def['color_secondary'],['class'=>'colorpicker','width'=>'40']);
$add('color_accent','text','Warna Aksen',$def['color_accent'],['class'=>'colorpicker','width'=>'40']);
$add('color_foil','text','Warna Foil',$def['color_foil'],['class'=>'colorpicker','width'=>'40']);
$yn = ['1'=>'Ya','0'=>'Tidak'];
$add('show_photo','dropdown','Tampilkan Foto Anggota','1',['data'=>$yn]);
$add('show_barcode','dropdown','Tampilkan Barcode (belakang)','1',['data'=>$yn]);
$add('show_register','dropdown','Tampilkan Tanggal Terdaftar','1',['data'=>$yn]);
$add('show_type','dropdown','Tampilkan Badge Tipe Anggota','1',['data'=>$yn]);
$add('show_birth','dropdown','Tampilkan Tanggal Lahir','0',['data'=>$yn]);
$add('radius','numeric','Sudut Kartu (mm)',$def['radius'],['max'=>'6']);
$add('wave','numeric','Intensitas Motif Sonar (0-1.5)',$def['wave'],['max'=>'1.5']);
$add('barcode_height','numeric','Tinggi Barcode (mm)',$def['barcode_height'],['max'=>'12']);

/* jembatan ke Studio live-preview — deteksi pintu masuk root */
$rootUrl   = rtrim(defined('SWB') ? SWB : '/', '/');
$studioUrl = is_file(dirname(__DIR__, 3) . '/sonic-studio.php')
    ? $rootUrl . '/sonic-studio.php'
    : $rootUrl . '/files/membercard/' . $theme . '/pengaturan.php';

$thumb = function($file) { $u = sonic_asset_uri((string)$file); return $u ? '<img src="'.$u.'" style="height:34px;max-width:64px;object-fit:contain;background:#fff;border-radius:4px;padding:2px;vertical-align:middle">' : '<span style="opacity:.6">—</span>'; };
$schema['sonic_visual'] = ['type'=>'anything','dbfield'=>null,'label'=>'Logo / Tanda Tangan / Cap',
'default'=>$thumb($def['logo']).' &nbsp;'.$thumb($def['signature']).' &nbsp;'.$thumb($def['stamp'])
.' <span style="opacity:.75;font-size:12px">Unggah &amp; atur lewat Studio (tombol di bawah); nilai tersimpan sinkron dengan form ini.</span>'];
$schema['sonic_studio'] = ['type'=>'anything','dbfield'=>null,'label'=>'SONIC Card Studio',
    'default'=>'<a class="btn btn-success" target="_blank" rel="noopener" href="'.$studioUrl.'">⚙ Buka Studio Live Preview</a> '
        .'<span style="opacity:.75;font-size:12px">Pratinjau langsung, unggah logo, ekspor PNG/PDF. Sandi awal <b>sonic2026</b>. Pengaturan di form ini tersimpan ke database dan langsung dipakai saat mencetak.</span>'];

/* ganti skema seluruhnya -> tidak ada entri string tersisa */
$sysconf['print']['membercard'] = $schema;
if (!isset($sysconf['membercard']) || !is_array($sysconf['membercard'])) $sysconf['membercard'] = [];

return ['name'=>'Sonic','author'=>'yolislibmanmof','version'=>'1.0.0','preview'=>'preview.png','customizable'=>true];