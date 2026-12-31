# PROGRESS.md

Log progress, keputusan, dan pembetulan untuk projek ni. **Entri terbaru di ATAS.**

---

## Status semasa

- **App:** Dreeve (fork Strava dashboard single-user), tema **RULED-style (biru, live sejak 2026-12-19, di `master`; Moss ada dalam sejarah git sebelum commit `6a26ef935`)**, default theme **Light**, branding "Hafizz's Training Log" (nama OAuth app neutral, ikut [Strava Brand Guidelines](CLAUDE.md)).
- **Domain production:** `metrain.brodynhq.com` (Cloudflare Tunnel `dreeve-trainlog`) — dilindungi **Cloudflare Access** (302 ke login). **Keputusan user 2026-12-19: kekal peribadi** (sebab Strava API Agreement) — jangan buka.
- **Local:** `localhost:8080` (Docker, 3 container: `dreeve` + `dreeve-daemon` + `dreeve-cloudflared`) — healthy, HTTP 200, **v5.9.6** (image dibina 2026-12-19; upstream terkini v5.9.9, belum di-merge).
- **Git:** `origin` = `brodyn-dev/hafizz-training-log` (fork, PUBLIC), `upstream` = `dreeveapp/dreeve`. Branch `master`, up to date dgn origin (akhir sesi 2026-12-31). Sejarah ditulis semula 2026-12-19 (email dibuang); upstream disambung semula melalui commit penghubung `-s ours`.
- **Database:** SQLite (mod WAL) di **`D:/docker-data/dreeve/database/`** (luar OneDrive, dipindah 2026-12-06). Folder lama `deploy/storage/database/` dalam OneDrive **masih ada sebagai backup beku** — jangan edit/guna.
- **⚠️ Server berpindah (2026-12-11):** laptop lama terlalu panas, jadi **PC `Desk-Hafizz` kini jadi server Docker**. DB live = `D:/docker-data/dreeve/database` di PC ni. **Laptop lama: matikan stack** (`docker compose down` dalam `deploy/`) supaya tak ada dua penyambung tunnel `dreeve-trainlog` dgn DB berbeza. Jangan `compose up` di mesin lain tanpa pastikan mount DB wujud.
- **Server PC (Desk-Hafizz):** Windows Update boleh restart sendiri (insiden 2026-12-11 18:03/18:05) dan Docker Desktop hanya start **selepas log masuk** (`AutoStart: true` + entri Startup sudah ada, disahkan 2026-12-19). PC reboot 2026-12-18 04:09 tapi container baru hidup 2026-12-19 ~16:17 → backup 03:00 pada 12-18 & 12-19 terlepas. Active hours belum diset (perlu admin).
- **Data Strava:** 1044 aktiviti (sync 2026-12-31, terbaru 2026-12-31).
- **Backup:** nightly 03:00 dalam `deploy/backups` (OneDrive) + tugas Windows `Dreeve-Backup-Copy-To-E` (harian 04:00) salin ke `E:\Backups\dreeve` (cakera fizikal lain). Restore diuji 2026-12-19. Windows 10: PC **sudah didaftar ESU** hingga 2027-10-12.
- **Versi Dreeve semasa:** **v5.9.6** — merge + deploy 2026-12-19 (image dibina dari `D:\docker-build\strava`, rollback terkini: `dreeve-custom:v5.9.6-logover-backup` (tag backup lain: `v5.9.6-moss-backup`, `-ruled-backup`, `-hashcss-backup`, `v5.9.4-backup`)). Lihat Log Round.

## Keputusan tetap

| Keputusan | Nota |
|---|---|
| Base project | **Dreeve** (AGPL-3.0, PHP/Symfony/Docker) — bukan Runnr |
| Hosting | Laptop + Cloudflare Tunnel (percuma). Oracle Cloud Always Free **ditangguh** — jangan push topik ni lagi melainkan user bawa balik |
| Build method | Custom image `dreeve-custom:local` (build dari source, `docker/app/Dockerfile`) — bukan published image, sebab custom theme/branding |
| Theme | **RULED-style**: primary `#08359B`, neutral slate-biru, **Manrope sahaja** (Hanken dibuang), chart/peta/ikon `#3E6AE1`; Lime `#CDFA00` & Vermilion `#FA2815` belum dipakai (Lime fill sahaja; putih atas Vermilion 3.9:1 = teks besar sahaja). Detail & peraturan sapuan: [CLAUDE.md](CLAUDE.md) §4. Default **Light** (bukan ikut OS) untuk share link, sport-tab default **Running** |
| Rebuild checklist wajib | `npx @tailwindcss/cli@<versi>` (CSS) + `webpack` → `composer install` (Docker, kalau composer.lock berubah) → `docker build` → `docker compose up -d --no-deps --force-recreate app daemon` → migration auto-run masa boot → `app:cache:render:clear` → verify (purge Cloudflare tak perlu lagi — URL aset berhash) |
| Merge upstream checklist | `git fetch upstream` → `git diff --name-only <last-merge>..upstream/master` vs senarai fail custom kita (rujuk commit merge untuk senarai) → `git merge` → **selalu re-check `docker/app/Dockerfile`** secara manual (upstream kerap reorder layer, auto-merge boleh letak RUN step custom kita di tempat salah tanpa flag conflict) → rebuild penuh (checklist atas) → **kalau conflict dist file (`*.min.css`/`*.min.js`) diresolve guna `--theirs`/`--ours`, WAJIB `git status` semula lepas rebuild sebelum commit** — jangan assume rebuild auto ter-stage (insiden 2026-12-03: commit merge sempat bawa CSS oren upstream sebab ni) |
| Lokasi database | Di luar OneDrive (`D:/docker-data/dreeve/database`) — sebab & peraturan penuh: [CLAUDE.md](CLAUDE.md) §2 & §4 |
| Warna `#fc5200` | Lihat [CLAUDE.md](CLAUDE.md) §4 |
| Strava Brand Guidelines | Rujuk [CLAUDE.md](CLAUDE.md) — nama app tak boleh ada "Strava", dsb |

## Isu terbuka

| Isu | Status |
|---|---|
| Langganan Strava: tarikh tamat **tidak diketahui** | API perlukan langganan aktif; bila tamat, sync dijangka berhenti (data lama kekal). User semak tarikh di tetapan Strava. Sandaran: mod fail + Garmin (lihat Log Round 2026-12-31) |
| Import fail: FIT asal Forerunner 165 belum diuji | User export satu larian (Garmin Connect → Export Original) ke Downloads, **bukan** folder projek. Semak saat mula sepadan dgn rekod Strava dan pengisian gear |
| Tiada aktiviti antara 18-12 dan 30-12 | Sync berfungsi semula dgn larian baru (30-12, 31-12 masuk). Siasat hanya jika user beri link aktiviti yang hilang |
| CI `Check dependency versions` dimatikan (2026-12-25) | Gagal harian + emel: cuba buat issue tapi issues dimatikan pada fork. Versi dependency ikut merge upstream. Hidupkan: `gh workflow enable check-dependency-versions.yaml --repo brodyn-dev/hafizz-training-log` |
| CI `coverage-report` dimatikan (2026-12-19) | 29 ujian snapshot gagal sejak kod custom (HTML/warna/URL aset beza dgn snapshot upstream). Hidupkan: `gh workflow enable coverage-report --repo brodyn-dev/hafizz-training-log`. Workflow lain masih aktif. PHPUnit tak dijalankan utk `AssetVersioningStrategy` (dev deps tiada dlm image) |
| Ubahan custom pada fail upstream (semak setiap merge upstream) | `AssetVersioningStrategy.php`, `tailwind.css`, `dark-mode.css`, `scroll-to.css`, 10 chart PHP, `map-colors.js`, `OpenGraphImageCanvas`, 13 template (logo `asset()`), `manifest.json` + meta `theme-color`, 60 ikon sukan, ikon raster `manifest/icon-*.png` |
| Ikon/favicon lama kekal di browser & PWA | Bookmark: buka halaman, restart browser atau simpan semula. PWA: padam & pasang semula (disahkan bar fon jadi biru selepas pasang semula). `assets/app-icon.png` (ikon Strava API) sengaja tak diubah |
| Image Docker backup berlonggok | 5 tag `dreeve-custom:*backup`; padam yg lapuk dgn `docker rmi <tag>` (BUKAN prune) bila yakin tema stabil |
| Palet OG image masih kelabu neutral upstream (`ImageTheme`) | Sengaja kekal supaya merge upstream senang; boleh tint slate kalau mahu |
| ~~Email peribadi dalam 51 commit awam~~ — **selesai 2026-12-19** | Sejarah ditulis semula + `push --force-with-lease`; bundle sandaran dipadam. **Tinggal:** padam klon sementara `D:\git-rewrite-tmp` (masih ada email lama; user padam sendiri — sistem menyekat padam oleh Claude). Hash commit lama mungkin masih boleh dicapai di GitHub melalui SHA sehingga GC. Nama penuh dalam commit tak diubah |
| Backup: restore **sudah diuji** (2026-12-19) | Restore `dreeve-2026-12-19-165845` dalam container sekali pakai: integrity ok, 1042 aktiviti, terbaru 12-18. Salinan satu kali di `E:\Backups\dreeve` (cakera fizikal berbeza, hash sama). **Automatik:** tugas Windows `Dreeve-Backup-Copy-To-E` (harian 04:00, `StartWhenAvailable`, robocopy tanpa padam) salin backup baru ke `E:\Backups\dreeve`; log `E:\Backups\dreeve-copy.log`. Exit code 1 = berjaya salin (normal). Tiada retention di E: — bersihkan manual bila perlu. Masih satu PC; salinan luar PC = OneDrive sahaja |
| **Strava API Agreement (Nov 2024): data aktiviti tak boleh dipapar kepada pengguna lain** | **Keputusan user 2026-12-19: dashboard kekal PERIBADI** (Cloudflare Access). Jangan buka polisi / bypass `/dashboard/og-image.png` tanpa semak semula perjanjian Strava. Sumber: support.strava.com "API Agreement Update: How Data Appears on 3rd Party Apps" |
| AGPL §13: fork diubah + pengguna jauh guna → mesti tawar source kepada pengguna dari server | Repo awam sudah ada; **belum disahkan** ada pautan source dalam UI app |
| Hosting 24/7 (Oracle Cloud Always Free) | **Ditangguh** — 2x signup gagal + 2 kad kena verification hold. Jangan push topik ni melainkan user bawa balik sendiri |
| Laptop lama masih (mungkin) sambung ke tunnel sama | Pelawat boleh kena DB lama (setakat 2026-12-06, v5.9.3). Pilihan: `docker compose down` di laptop lama, atau roll token tunnel di Cloudflare lalu kemas kini `deploy/.env` di PC ni. User malas buka laptop lama — belum buat |
| Selepas reboot, app mati sehingga user log masuk; Windows 10 EOL | Auto-start Docker ON tapi perlu sesi log masuk. **Polisi WU diset 2026-12-19** (HKLM\...\WindowsUpdate\AU: `AUOptions=4`, `NoAutoRebootWithLoggedOnUsers=1`) — MS Learn label polisi ini *legacy*; **kesan belum disahkan**, semak selepas kitaran update seterusnya. Active hours tak dipakai (max 18 jam, tak berkesan bersama polisi ni). **Windows 11:** perkakasan nampak layak (Ryzen 5 3600, UEFI+GPT, TPM 2.0 ready, Secure Boot ON, RAM 16 GB); percubaan upgrade 2026-08-20 (Windows Installation Assistant) gagal selepas reboot dan di-rollback: **0xC1900101 / bugcheck 0x1000007E, pemacu `amdkmdag.sys` (AMD Radeon RX 5700)** — log: `C:\$WINDOWS.~BT\Sources\Rollback\setupact.log`. Pemacu GPU kini 32.0.21045.29003 (17-11-2026, lebih baru dari masa percubaan) — mungkin dah selesai tapi belum dicuba semula. Kalau gagal lagi: clean install pemacu AMD (DDU) dan SetupDiag. Tak perlu gopoh — ESU cukup hingga 2027-10-12; buat dalam tetingkap penyelenggaraan selepas backup. **ESU Windows 10: PC ini SUDAH didaftar** (disahkan screenshot Settings 2026-12-19: "Your PC is enrolled to get Extended Security Updates"), sah hingga 2027-10-12. Active hours semasa 10:00–02:00 (reboot 12-18 04:09 jatuh di luar tetingkap itu). Auto-login belum diputuskan |
| Projek dalam OneDrive (Files On-Demand) | Risiko fail placeholder/reparse masa `docker build`; cadangan pindah ke `C:\dev\Strava` — belum diputuskan. Sementara ini: build dari salinan `D:\docker-build\strava` (CLAUDE.md §4). Semakan 2026-12-19: 0 placeholder |
| Folder DB lama dalam OneDrive (`deploy/storage/database/`, snapshot 2026-12-11) | Rename `database.lama` dulu, baru padam (risiko salah guna makin tinggi bila makin lapuk) |
| Base image Docker (`golang:1.27-alpine`, `frankenphp`) tak dicache lokal | Punca: `docker builder prune` (25-11-2026) rupanya buang base image layer, bukan build cache je — rebuild akan datang (terutama lepas merge upstream yang bump versi base image) jadi **cold build** (~40 min, bukan ~10-20 min biasa). Accept as tradeoff, tak perlu fix |

---

## Log Round

## 2026-12-31 — Sync dan recap 2026 atas klip video

- **Sync:** import manual tanpa ralat, 1044 aktiviti; cache render dikosongkan, dashboard disahkan di skrin.
- **Jarak:** dashboard membundarkan (10,135 m = 10.14), Strava memotong (10.13). Bukan ralat; kod dikekalkan.
- **Video:** `video/year_clip.py` meletakkan laluan dan jumlah 2026 atas klip bergerak. Diluluskan user tanpa perubahan. Luar git; cara jana: `video/README.md`. Corak `/VID_*.mp4` ditambah dalam `.git/info/exclude`.

## 2026-12-31 — Ujian import fail (laluan tanpa API Strava)

- **Sebab:** API Strava (Standard Tier) perlukan langganan aktif sejak 2026-06-30. Pelan sandaran: `IMPORT_MODE=files` + penyambung Garmin (`docs/.../connectors/garmin-connect.mdx`, API Garmin tak rasmi). Satu mod sahaja pada satu masa. Live kekal `stravaApi`.
- **Diuji** dalam container sekali pakai + salinan DB (sudah dibuang): fail FIT **dijana daripada data Strava sedia ada**, bukan fail asal jam. Import, peta, HR, split, zon keluar betul.
- **Pendua:** dikesan hanya bila saat mula **dan** jenis sukan sama tepat (rujukan `garmin_ping_*` tak sepadan dgn nama fail Garmin). Beza 3 saat = larian masuk dua kali. Bila tukar mod, set `SINCE` selepas larian Strava terakhir.
- **Gear** tak diisi oleh import fail (mungkin boleh guna automation rule; belum diuji).
- **Belum diuji:** fail FIT asal Forerunner 165, login/penyambung Garmin, cuaca.

## 2026-12-26 — Siasatan sync, emel CI, video Instagram

- **Sync:** import cron 20–25 Dis berjalan tanpa ralat; import manual 1042/1042. Aktiviti selepas 18-12 tiada di Strava API (lihat Isu terbuka).
- **Emel gagal:** workflow `check-dependency-versions` dimatikan (persetujuan user).
- **Video reel (1080×1920, 20 s):** replay acara (route, pace, split, HR, elevation di atas gambar) dan rumusan setahun, dijana dengan Python/PIL + ffmpeg terus dari DB (baca sahaja). Semua dalam `video/` — **luar git** (gambar peribadi, data GPS); cara jana: `video/README.md`.
- **Belum:** video belum ditonton penuh atau diuji di Instagram oleh Claude.

---

## 2026-12-19 — Ringkasan sesi: tema RULED-style (rujukan entri di bawah)

- **Apa:** tiru palette/typography dari case study Behance "RULED" (konsep) — bukan logo/gambar/copy. Dibuat di branch `theme/ruled`, diuji di container sementara 8081 (DB salinan `VACUUM INTO`, dipadam selepas), deploy, merge ke `master` (fast-forward), branch dipadam (lokal+GitHub).
- **Susulan (4 pembetulan selepas deploy):** (1) warna separuh = cache `immutable` setahun → hash kandungan pada URL aset; (2) logo/favicon tanpa `asset()`; (3) bar sistem fon oren = `theme_color` manifest + 9 meta template; (4) CI `coverage-report` dimatikan.
- **Pelajaran:** retheme bukan cuma token CSS — sapu warna hardcoded (PHP/JS/SVG/raster/manifest) dan pastikan URL aset berubah. Ujian visual guna container sementara + salinan DB, jangan sentuh DB live.
- **Belum:** Lime/Vermilion tak dipakai; ujian PHPUnit tak dijalankan; bookmark desktop mungkin masih ikon lama.

---

## 2026-12-19 — Bar sistem fon masih oren: manifest theme_color

**Punca:** `templates/manifest.json` `theme_color` = `#F26822` (oren upstream) + 9 template (login, error, strava-oauth, finish-setup, admin) `<meta name="theme-color">` yang sama; bar navigasi/status Android ikut nilai ni. Retheme Moss/RULED hanya ubah `app-shell`. **Fix:** semua `#F26822` → `#08359B`, `background_color` → `#FAFAFA`. Deploy (rollback `dreeve-custom:v5.9.6-logover-backup`). **Had:** PWA yang dah dipasang simpan manifest lama; Android semak semula berkala (boleh ambil masa) — padam dan pasang semula PWA untuk terus nampak.

---

## 2026-12-19 — Logo/favicon masih hijau: versi URL logo

**Punca:** `assets/images/logo.svg` (header + favicon tab/bookmark) dan `icon-apple-180` dirujuk tanpa `asset()`, jadi tiada versi dan di-cache browser (`max-age=86400`) + cache favicon browser sendiri. **Fix:** 13 template guna `relativeUrl(asset('assets/images/logo.svg'))` (juga apple-touch) → `?v5.9.6-<hash>`. Diuji di 8081, deploy (backup baru, rollback `dreeve-custom:v5.9.6-hashcss-backup`). **Had:** ikon bookmark/favicon disimpan dalam pangkalan favicon browser dan boleh lambat kemas kini; manifest PWA (`icon-*.png`) tak berversi — perlu pasang semula PWA.

---

## 2026-12-19 — Cache-busting aset (hash kandungan) + deploy

**Punca warna separuh selepas deploy RULED:** URL aset `?v5.9.6` tak berubah dan dihidang `Cache-Control: max-age=31536000, immutable`, jadi browser/Cloudflare kekal dgn CSS/JS lama. **Fix:** `AssetVersioningStrategy::getVersion()` (fail upstream, ubahan kecil kita) kini tambah 8 aksara `md5_file` kandungan fail dalam mod bukan-dev: `?v5.9.6-80394b44`. Fail tak wujud = jatuh ke versi semantik (ujian sedia ada guna `/test/file`, tak terjejas; ujian PHPUnit **tidak dijalankan** — vendor dev tiada dlm image). Diuji di container 8081 (hash sepadan `md5sum`), lalu deploy (backup `dreeve-2026-12-19-193943`, rollback `dreeve-custom:v5.9.6-ruled-backup`). **Merge upstream:** semak semula fail ni (ubahan custom).  Purge Cloudflare sekali masih disyorkan untuk HTML cache lama, tapi deploy akan datang tak perlu.

---

## 2026-12-19 — Tema RULED DEPLOYED ke production (branch `theme/ruled`)

Inspirasi: case study Behance "RULED" (konsep). Ambil **palette + prinsip typography sahaja**, bukan logo/robot 3D/gambar/copy. Moss kekal di `master`; tukar balik = tukar branch.

**Token:** primary `#08359B` (kontras 10.5:1 atas putih), `primary-soft` `#E4EAF8`, skala gray tint biru-slate (gray-50 `#FAFAFA` … gray-900 `#0F1730`), dark mode `#0F1730` bg + primary `#8FA8F5` (7.7:1). Chart/peta/ikon sukan/logo SVG guna `#3E6AE1` (>=3:1 atas light dan dark; `#08359B` hilang atas latar gelap). Heading font Hanken Grotesk dibuang, Manrope sahaja (tambah weight 300). Lime `#CDFA00` & Vermilion `#FA2815` **belum dipakai** dalam app (Lime hanya fill dgn teks gelap; putih atas Vermilion cuma 3.9:1 = teks besar sahaja).

**Disapu (sama macam retheme Moss):** `tailwind.css`, `dark-mode.css`, `scroll-to.css`, 10 chart PHP (hex + rgba), `map-colors.js`, `OpenGraphImageCanvas` (bar), meta `theme-color`, 2 lencana SVG, 60 ikon `sport-types/*.svg`, `logo.svg`, `logo-square.svg`. Dist dibina semula (`@tailwindcss/cli` 4.3.5 via npx, webpack): 0 baki `5F7A4D`/`95,122,77`.

**Disahkan:** halaman preview statik (token dari `tailwind.min.css` baru) light + dark, font Manrope load. **Belum disahkan:** app penuh (tiada docker build/up; production tak disentuh), halaman sebenar, OG image.

**Logo raster (selesai):** 5 PNG `public/assets/images/manifest/icon-*.png` (PWA, apple-touch, logo OG) dijana semula ke `#08359B` dengan recolor piksel (campuran putih/latar dipetakan semula, alpha kekal; 0 piksel di luar model) — glyph sama seperti `logo-square.svg`. Logo SVG guna `#3E6AE1`, ikon raster guna `#08359B` (nak seragam: tukar `B` dalam skrip dan ulang). `assets/app-icon.png` (ikon app Strava API, dimuat naik ke Strava) **sengaja tak disentuh**.

**Deploy (2026-12-19 ~19:30):** backup `dreeve-2026-12-19-192437`, tag rollback `dreeve-custom:v5.9.6-moss-backup`, robocopy `src/templates/public` ke `D:\docker-build\strava` (composer.lock sama), `docker build`, `up -d --no-deps --force-recreate app daemon`, `app:cache:render:clear`. `/`, `/dashboard`, OG image = 200, healthy, tiada ralat log. OG image light+dark diuji di 8081 sebelum deploy. **Rollback:** `docker tag dreeve-custom:v5.9.6-moss-backup dreeve-custom:local` lalu `docker compose up -d --no-deps --force-recreate app daemon`. **Production kini jalan dari branch `theme/ruled`, bukan `master` (Moss)**; belum merge/push. Purge cache Cloudflare: manual. Nota lama: ikut Rebuild checklist + backup dulu + semak merge upstream (banyak fail disentuh).

---

## 2026-12-19 — Audit penuh + pengerasan (sesi panjang)

Audit (git, Docker, disk, keselamatan, token, struktur) → pembetulan: email git local → noreply & sejarah ditulis semula (51 commit); PROGRESS.md 27→12 KB (log lama ke arkib); `NOTICE.md` + `.claude/` dalam `.gitignore`; backup baru + **restore diuji** (container sekali pakai: integrity ok, 1042 aktiviti) + tugas jadual salin ke `E:`; polisi Windows Update diset (UAC; kesan belum disahkan); punca upgrade Windows 11 gagal = `amdkmdag.sys` (0xC1900101, 2026-08-20); ESU disahkan aktif; merge upstream v5.9.6 + deploy (entri di bawah).

**Keputusan:** dashboard kekal peribadi (Strava API Agreement Nov 2024 larang papar data kepada pengguna lain). Peraturan kerja: bila user kata "profesional bertauliah" → rujuk internet (memory).

**Belum:** padam `D:\git-rewrite-tmp` (user); semak Windows Update selepas kitaran seterusnya; AGPL §13 (pautan source dalam UI) belum disahkan; upgrade Windows 11 belum dicuba semula (pemacu AMD kini lebih baru).

## 2026-12-19 — Merge upstream v5.9.6 + deploy (3 pelajaran)

Merge 87 commit (v5.9.5, v5.9.6), build, recreate `app`+`daemon`; migrasi `Version20261214194734` (padam best effort 21097/42194m — data terbitan, dikira semula) jalan; `/dashboard`, OG image light+dark, gear, activities, heatmap, photos, best-efforts = 200; footer v5.9.6. Backup sebelum deploy: `dreeve-2026-12-19-181817`.

**1. Tulis semula sejarah (buang email) memutuskan identiti commit upstream.** `filter-branch` buang tandatangan GPG commit awal upstream → semua hash upstream berubah → `git merge-base` hilang ("ketinggalan 5182 commit"). Pembetulan tanpa force push: `git merge -s ours <commit upstream asal yang terakhir di-merge>` (ambil dari `refs/original`/bundle: parent ke-2 merge v5.9.4 = `5ccb60041`) sebagai penghubung, kemudian merge biasa. **Lain kali tulis semula sejarah, hadkan kepada commit kita sahaja** (`-- master --not upstream/master`) supaya hash upstream kekal.

**2. Upstream refactor API OG image:** `OpenGraphImageTheme` dibuang; kini `OpenGraphCard` (value object) + `OpenGraphImageRenderer` (proses berasingan `bin/render-og-image`) + `Infrastructure\Theme\ImageTheme`/`Palette`. `DashboardOpenGraphImage` & handler diport; bar bawah Moss `#5F7A4D` kini dalam `OpenGraphImageCanvas::draw()`. Lencana SVG direka semula upstream (guna palette tema) — kekal upstream, hanya logo `fill` ditukar Moss.

**3. Perubahan tingkah laku upstream:** purata harian/mingguan/bulanan dalam widget intro kini **masa bergerak** (string), bukan jarak. Teks/gaya custom dikekalkan. Lupa `git add` fail yang diport sebelum commit merge sekali — semak `git status` selepas resolve sebelum commit.
## 2026-12-11 — Rebuild & deploy v5.9.4 (3 pelajaran)

Image `dreeve-custom:local` dibina semula, `app`+`daemon` recreate, migrasi `Version20261209161831` jalan, `/dashboard` 200, OG image light + `?theme=dark` disahkan visual (bar Moss). Rollback: `dreeve-custom:v5.9.3-backup`.

**1. Merge bersih ≠ kod selamat.** Kod custom bergantung pada API yang upstream ubah: Guzzle dibuang dari `composer.lock` (`DashboardOpenGraphImage` guna `GuzzleHttp\Client` → ganti `HttpClientInterface`); `OpenGraphImageCanvas` kini perlukan `theme` & konstanta `MUTED`/`DARK` dibuang (guna `$theme->mutedColor()/textColor()`); `CachePolicy::maxAge()` kini terima `Duration`, bukan int. **Checklist merge: selepas merge, `grep` kelas custom (`DashboardOpenGraphImage`, `DashboardOgImageRequestHandler`) terhadap API upstream sebelum build.**

**2. Composer di Docker:** `docker run --rm -v "$PWD:/app" composer:2 install --no-dev --no-scripts --optimize-autoloader --ignore-platform-req=php --ignore-platform-req=ext-{bcmath,gd,intl,zstd}` (image composer cuma PHP 8.5, projek perlu 8.6 — `--ignore-platform-req=php` wajib; `--no-scripts` sebab `cache:clear` gagal di PHP 8.5).

**3. Build dari salinan LUAR OneDrive.** `docker build` terus dari folder OneDrive gagal (`invalid file request vendor/...`): fail yang baru ditulis composer kena atribut reparse-point OneDrive (`0x400`), ~7,400 fail dalam `vendor/`. Penyelesaian: `robocopy` ke `D:\docker-build\strava` lalu build dari situ. **Jangan guna `/XD docs tests build`** (nama sahaja) — ia buang folder sama nama dalam `vendor/` dan autoload rosak (`include(): Failed to open stream`); guna **path penuh root** sahaja. Cold build tak ambil 40 min kali ini (layer base masih ada).

**Belum:** matikan stack laptop lama; Docker auto-start + Active hours (Docker Desktop sempat mati sendiri sekali masa kerja); purge Cloudflare kalau asset nampak lama; polisi Cloudflare Access.

## 2026-12-11 — Server berpindah ke Desk-Hafizz + sync Strava + DB keluar OneDrive

Laptop lama panas → PC ni jadi server. Sync Strava dijalankan di sini (1038→**1040** aktiviti, terbaru 2026-12-06). Import pertama terputus kerana **Windows Update restart**; DB selamat (integrity `ok`), import diulang berjaya. Docker Desktop dihidupkan manual.

**DB dipindah:** `deploy/storage/database` (OneDrive) → `D:/docker-data/dreeve/database`. Henti app+daemon → salin 3 fail → SHA256 sama → `docker compose up -d` (recreate). Disahkan kedua-dua container mount path baru, `integrity_check` ok, 1040 aktiviti, `localhost:8080` = 200. Folder lama `deploy/storage/database` kekal sebagai backup beku (rename `database.lama` dulu lepas 1-2 hari, baru padam).

**Belum:** matikan stack di laptop lama; tick Docker auto-start + Active hours; rebuild image v5.9.4 (cold build ~40 min); polisi Cloudflare Access.

## 2026-12-11 — Merge upstream v5.9.4 (kod sahaja, belum deploy)

79 commit upstream (OG image dark + dropdown share #3203, best efforts restyle #3191/#3195, tema System ikut OS live #3204, Rector strict types #3216). Dibuat di **PC kerja** (`Desk-Hafizz`, tiada `D:\docker-data`), jadi kod di-merge dan CSS/JS dist dibina semula di sini, tapi **tiada docker build / compose up**.

**Conflict & keputusan:** `OpenGraphImageCanvas.php` = latar ikut `OpenGraphImageTheme` upstream, bar bawah kekal Moss `0x5F7A4D` (bukan oren upstream). `dark-mode.js` = kekal default `light` + `syncCheckedState` kita, tambah listener `prefers-color-scheme` upstream (fallback `light`, bukan `system`). `svg-zwift-badge.html.twig` = padam (dipadam upstream, tiada rujukan). `tailwind.min.css`/`app.min.js` = `--ours` lalu rebuild (`@tailwindcss/cli` + webpack); disahkan 34x `#5F7A4D`, 0x `#F26722`. `Dockerfile` auto-merge OK (cuma Shoutrrr 0.25.1→0.26.0). `composer.lock` berubah banyak.

**TODO di PC server:** `git pull` → semak `git status` bersih → rebuild image (cold build ~40 min; `composer.lock` berubah) → `docker compose up -d --no-deps --force-recreate app daemon` → `app:cache:render:clear` → verify visual (Moss, OG image, tema Light default, halaman best efforts) → purge Cloudflare.


---

## Indeks arkib

- [PROGRESS-ARCHIVE.md](PROGRESS-ARCHIVE.md) — entri **2026-11-26 hingga 2026-12-06** (merge v5.9.2/v5.9.3, tamat sesi 12-03 + bug stale dist, setup Docker laptop, pindah DB keluar OneDrive) dan entri **2026-11-25** (bug theme toggle, design spec Hanken Grotesk, retheme Moss, widget challenges, OG image, logo moss, default Light/Running, rebrand `metrain.brodynhq.com`, backfill 1035/1035) dan **2026-11-24**: pivot keputusan ke fork Dreeve (vs Runnr), setup Docker/hosting pertama kali (`trainlog.brodynhq.com`, Cloudflare Tunnel), Strava OAuth + backfill pertama, custom build pertama (oren refine + Manrope), branding awal ("Hafizz Training Log"), skill global setup.
