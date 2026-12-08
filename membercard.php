<?php
/* SONIC — entry cetak SLiMS. Generator menangkap output via ob_start(), jadi harus ECHO. */
if (!defined('SONIC_LIB_ONLY')) define('SONIC_LIB_ONLY', true);
require_once __DIR__ . '/index.php';
$__ctx = get_defined_vars();
if (defined('SB') || isset($__ctx['dbs']) || isset($__ctx['sysconf'])) {
    $__sys = (isset($__ctx['sysconf']) && is_array($__ctx['sysconf'])) ? $__ctx['sysconf'] : [];
    $__cfg = sonic_resolve(sonic_config(), $__sys);
    echo sonic_print_document(sonic_find_rows($__ctx), $__cfg);
} else {
    echo sonic_render_string($__ctx);
}