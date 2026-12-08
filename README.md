# SONIC — Kartu Anggota Premium SLiMS 9.x

Kartu anggota standar ISO/IEC 7810 ID-1 (85,60 × 53,98 mm) — depan & belakang,
barcode Code 128-B asli (SVG, tanpa dependensi), dwibahasa ID/EN, 7 tema,
logo & foto anggota, Studio Pengaturan mandiri.

## Instalasi
1. Letakkan folder `sonic/` berdampingan dengan folder `classic` (folder desain kartu SLiMS Anda).
2. Salin `fonts/` dari `classic` ke `sonic/fonts/` (opsional — ada fallback font sistem).
3. Pastikan folder `sonic/` dapat ditulis PHP (untuk `config.php` & `images/`).
4. Buka `sonic/pengaturan.php` → sandi awal `sonic2026` → atur identitas, tema, elemen → Simpan.
5. Di SLiMS: Keanggotaan → Cetak Kartu Anggota → pilih desain **SONIC**.

## File
- `index.php` — template kartu + adapter variabel SLiMS + showcase publik
- `card.php` — alias entry
- `pengaturan.php` — Card Studio (login, live preview, simpan, cetak, ekspor PNG)
- `assets/sonic.css`, `assets/sonic.js` — design system & util
- `config.php`, `images/` — dibuat otomatis

Jika pemilih desain SLiMS Anda memakai nama entry berbeda dari `index.php`/`card.php`,
samakan nama file entry-nya (semua logika ada di `index.php`). Pemetaan variabel
anggota ada di fungsi `sonic_dispatch()` dan `sonic_member()`.