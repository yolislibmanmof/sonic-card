/* SONIC — util bersama (showcase & studio): Code128-B, data anggota, tilt */
(function (g) {
  'use strict';
  var P = ['212222','222122','222221','121223','121322','131222','122213','122312','132212','221213','221312','231212','112232','122132','122231','113222','123122','123221','223211','221132','221231','213212','223112','312131','311222','321122','321221','312212','322112','322211','212123','212321','232121','111323','131123','131321','112313','132113','132311','211313','231113','231311','112133','112331','132131','113123','113321','133121','313121','211331','231131','213113','213311','213131','311123','311321','331121','312113','312311','332111','314111','221411','431111','111224','111422','121124','121421','141122','141221','112214','112412','122114','122411','142112','142211','241211','221114','413111','241112','134111','111242','121142','121241','114212','124112','124211','411212','421112','421211','212141','214121','412121','111143','111341','131141','114113','114311','411113','411311','113141','114131','311141','411131','211412','211214','211232','2331112'];

  g.sonicC128 = function (code) {
    code = String(code || '').replace(/[^\x20-\x7E]/g, '') || '0';
    var vals = [104], sum = 104, i, j;
    for (i = 0; i < code.length; i++) { var v = code.charCodeAt(i) - 32; vals.push(v); sum += v * (i + 1); }
    vals.push(sum % 103); vals.push(106);
    var x = 10, r = '';
    for (i = 0; i < vals.length; i++) {
      var pat = P[vals[i]], bar = true;
      for (j = 0; j < pat.length; j++) {
        var w = +pat[j];
        if (bar) r += '<rect x="' + x + '" y="0" width="' + w + '" height="100"/>';
        x += w; bar = !bar;
      }
    }
    return '<svg class="sonic-bc" viewBox="0 0 ' + (x + 10) + ' 100" preserveAspectRatio="none" shape-rendering="crispEdges" fill="#0B1220" role="img" aria-label="' + g.sonicEsc(code) + '">' + r + '</svg>';
  };

  g.sonicEsc = function (s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  };

  var MO = ['JAN','FEB','MAR','APR','MAY','JUN','JUL','AUG','SEP','OCT','NOV','DEC'];
  g.sonicFmtDate = function (v) {
    v = String(v || '').trim();
    if (!v || v.indexOf('0000-00-00') === 0) return '—';
    var d = new Date(v);
    if (isNaN(d.getTime())) return '—';
    return ('0' + d.getDate()).slice(-2) + ' ' + MO[d.getMonth()] + ' ' + d.getFullYear();
  };

  g.sonicInitials = function (name) {
    var p = String(name || '').trim().split(/\s+/).filter(Boolean);
    return ((p[0] ? p[0][0] : 'S') + (p[1] ? p[1][0] : '')).toUpperCase();
  };

  g.sonicLogoSvg = function (c2, c3, uid) {
    return '<svg class="sf-logo" viewBox="0 0 48 48" aria-hidden="true">' +
      '<defs><linearGradient id="' + uid + '" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="' + c3 + '"/><stop offset="1" stop-color="' + c2 + '"/></linearGradient></defs>' +
      '<rect x="1.5" y="1.5" width="45" height="45" rx="12" fill="url(#' + uid + ')"/>' +
      '<rect x="1.5" y="1.5" width="45" height="45" rx="12" fill="none" stroke="rgba(255,255,255,.35)" stroke-width="1"/>' +
      '<g fill="none" stroke="#fff" stroke-width="2.6" stroke-linecap="round"><path d="M15 21 a12.5 12.5 0 0 1 18 0" opacity=".95"/><path d="M19 25.5 a7.5 7.5 0 0 1 10 0" opacity=".8"/></g>' +
      '<circle cx="24" cy="30" r="2" fill="#fff"/>' +
      '<path d="M10 36.5 C15 33.5 21 33.5 24 36.2 C27 33.5 33 33.5 38 36.5 L38 39.5 C33 36.8 27 36.8 24 39.2 C21 36.8 15 36.8 10 39.5 Z" fill="#fff" opacity=".92"/></svg>';
  };

  g.sonicApplyMember = function (scope, m, cfg) {
    scope.querySelectorAll('[data-field]').forEach(function (el) {
      var k = el.dataset.field, v = m[k] == null ? '' : String(m[k]);
      if (k === 'register' || k === 'expire' || k === 'birth') v = g.sonicFmtDate(v);
      if (k === 'type') v = (v || 'ANGGOTA').toUpperCase();
      if (!v) v = '—';
      el.textContent = v;
      if (k === 'name' || k === 'address' || k === 'email') el.title = m[k] || '';
    });
    scope.querySelectorAll('.sf-name').forEach(function (el) {
      var l = (m.name || '').length;
      el.classList.toggle('nm-long', l > 24 && l <= 32);
      el.classList.toggle('nm-xlong', l > 32);
    });
    scope.querySelectorAll('.sf-initials').forEach(function (el) { el.textContent = g.sonicInitials(m.name); });
    scope.querySelectorAll('[data-barcode]').forEach(function (el) { el.innerHTML = g.sonicC128(m.id); });
    scope.querySelectorAll('[data-serial]').forEach(function (el) {
      el.textContent = 'SONIC CARD SYSTEM • ' + String(cfg.serial_prefix || '').toUpperCase() + '-' + new Date().getFullYear() + '-' + m.id + ' • ISO/IEC 7810 ID-1';
    });
    scope.querySelectorAll('.sf-photo').forEach(function (box) {
      var img = box.querySelector('img');
      if (m.photo) {
        if (!img) {
          img = document.createElement('img'); img.alt = '';
          img.onerror = function () { this.style.display = 'none'; };
          var tick = box.querySelector('.sf-holo-tick');
          box.insertBefore(img, tick || null);
        }
        img.style.display = ''; img.src = m.photo;
      } else if (img) { img.style.display = 'none'; }
    });
  };

  g.sonicTilt = function (el) {
    if (!el || (window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches)) return;
    var host = el.parentNode;
    host.addEventListener('pointermove', function (e) {
      var r = host.getBoundingClientRect();
      var dx = (e.clientX - r.left) / r.width - .5, dy = (e.clientY - r.top) / r.height - .5;
      el.style.transform = 'rotateX(' + (-dy * 5).toFixed(2) + 'deg) rotateY(' + (dx * 6).toFixed(2) + 'deg)';
    });
    host.addEventListener('pointerleave', function () { el.style.transform = ''; });
  };
})(window);