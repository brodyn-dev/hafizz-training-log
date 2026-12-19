# PROGRESS.md

Log progress, keputusan, dan pembetulan untuk projek ni. **Entri terbaru di ATAS.**

---

## Status semasa

- **App:** Dreeve (fork Strava dashboard single-user), tema **Moss**, default theme **Light**, branding "Hafizz's Training Log" (nama OAuth app neutral, ikut [Strava Brand Guidelines](CLAUDE.md)).
- **Domain production:** `metrain.brodynhq.com` (via Cloudflare Tunnel `dreeve-trainlog`) — tunnel connect, tapi masih **302 ke Cloudflare Access login** (disemak 2026-12-11; `/dashboard` dan `/dashboard/og-image.png`) — lihat Isu terbuka.
- **Local:** `localhost:8080` (Docker, 3 container: `dreeve` app + `dreeve-daemon` + `dreeve-cloudflared`) — healthy, HTTP 200 (image v5.9.4 dibina 2026-12-11).
- **Git:** `origin` = `brodyn-dev/hafizz-training-log` (fork, PUBLIC), `upstream` = `dreeveapp/dreeve`. Branch `master`, up to date dgn origin (disemak akhir sesi 2026-12-11).
- **Database:** SQLite (mod WAL) di **`D:/docker-data/dreeve/database/`** (luar OneDrive, dipindah 2026-12-06). Folder lama `deploy/storage/database/` dalam OneDrive **masih ada sebagai backup beku** — jangan edit/guna.
- **⚠️ Server berpindah (2026-12-11):** laptop lama terlalu panas, jadi **PC `Desk-Hafizz` kini jadi server Docker**. DB live = `D:/docker-data/dreeve/database` di PC ni. **Laptop lama: matikan stack** (`docker compose down` dalam `deploy/`) supaya tak ada dua penyambung tunnel `dreeve-trainlog` dgn DB berbeza. Jangan `compose up` di mesin lain tanpa pastikan mount DB wujud.
- **Server PC (Desk-Hafizz):** Windows Update boleh restart sendiri (insiden 2026-12-11 18:03/18:05) dan Docker Desktop hanya start **selepas log masuk** (`AutoStart: true` + entri Startup sudah ada, disahkan 2026-12-19). PC reboot 2026-12-18 04:09 tapi container baru hidup 2026-12-19 ~16:17 → backup 03:00 pada 12-18 & 12-19 terlepas. Active hours belum diset (perlu admin).
- **Data Strava:** 1042 aktiviti (sync 2026-12-19, terbaru 2026-12-18).
- **Audit 2026-12-19:** email git local ditukar ke noreply; PROGRESS.md dikecilkan (log lama → arkib); `NOTICE.md` + `.claude/` dalam `.gitignore`. Baki audit: lihat Isu terbuka (email lama dalam 51 commit, backup luar PC, upstream +87 commit).
- **Versi Dreeve semasa:** **v5.9.6** — merge + deploy 2026-12-19 (image dibina dari `D:\docker-build\strava`, rollback: `dreeve-custom:v5.9.4-backup`). Lihat Log Round.

## Keputusan tetap

| Keputusan | Nota |
|---|---|
| Base project | **Dreeve** (AGPL-3.0, PHP/Symfony/Docker) — bukan Runnr |
| Hosting | Laptop + Cloudflare Tunnel (percuma). Oracle Cloud Always Free **ditangguh** — jangan push topik ni lagi melainkan user bawa balik |
| Build method | Custom image `dreeve-custom:local` (build dari source, `docker/app/Dockerfile`) — bukan published image, sebab custom theme/branding |
| Theme | Moss accent + neutral hue-matched (bukan oren asal), default **Light** (bukan ikut OS) untuk share link, sport-tab default **Running** |
| Rebuild checklist wajib | `npx tailwindcss` + `webpack` → `composer install` (Docker, kalau composer.lock berubah) → `docker build` → `docker compose up -d --no-deps --force-recreate app daemon` → migration auto-run masa boot → `app:cache:render:clear` → purge Cloudflare (kalau static asset) → verify |
| Merge upstream checklist | `git fetch upstream` → `git diff --name-only <last-merge>..upstream/master` vs senarai fail custom kita (rujuk commit merge untuk senarai) → `git merge` → **selalu re-check `docker/app/Dockerfile`** secara manual (upstream kerap reorder layer, auto-merge boleh letak RUN step custom kita di tempat salah tanpa flag conflict) → rebuild penuh (checklist atas) → **kalau conflict dist file (`*.min.css`/`*.min.js`) diresolve guna `--theirs`/`--ours`, WAJIB `git status` semula lepas rebuild sebelum commit** — jangan assume rebuild auto ter-stage (insiden 2026-12-03: commit merge sempat bawa CSS oren upstream sebab ni) |
| Lokasi database | Di luar OneDrive (`D:/docker-data/dreeve/database`) — sebab & peraturan penuh: [CLAUDE.md](CLAUDE.md) §2 & §4 |
| Warna `#fc5200` | Lihat [CLAUDE.md](CLAUDE.md) §4 |
| Strava Brand Guidelines | Rujuk [CLAUDE.md](CLAUDE.md) — nama app tak boleh ada "Strava", dsb |

## Isu terbuka

| Isu | Status |
|---|---|
| ~~Email peribadi dalam 51 commit awam~~ — **selesai 2026-12-19** | Sejarah ditulis semula (filter-branch, 5204 commit, tree sama persis, 0 email lama), `push --force-with-lease`. Sandaran penuh pra-rewrite: `E:\Backups\strava-repo-before-rewrite-20261219.bundle` (**mengandungi email lama** — padam bila yakin). Klon sementara `D:\git-rewrite-tmp` boleh dipadam. Hash commit lama masih boleh dicapai di GitHub melalui SHA/cache sehingga GC; fork orang lain tak berubah. Nama penuh dalam commit tak diubah |
| Backup: restore **sudah diuji** (2026-12-19) | Restore `dreeve-2026-12-19-165845` dalam container sekali pakai: integrity ok, 1042 aktiviti, terbaru 12-18. Salinan satu kali di `E:\Backups\dreeve` (cakera fizikal berbeza, hash sama). **Automatik:** tugas Windows `Dreeve-Backup-Copy-To-E` (harian 04:00, `StartWhenAvailable`, robocopy tanpa padam) salin backup baru ke `E:\Backups\dreeve`; log `E:\Backups\dreeve-copy.log`. Exit code 1 = berjaya salin (normal). Tiada retention di E: — bersihkan manual bila perlu. Masih satu PC; salinan luar PC = OneDrive sahaja |
| **Strava API Agreement (Nov 2024): data aktiviti tak boleh dipapar kepada pengguna lain** | **Keputusan user 2026-12-19: dashboard kekal PERIBADI** (Cloudflare Access). Jangan buka polisi / bypass `/dashboard/og-image.png` tanpa semak semula perjanjian Strava. Sumber: support.strava.com "API Agreement Update: How Data Appears on 3rd Party Apps" |
| AGPL §13: fork diubah + pengguna jauh guna → mesti tawar source kepada pengguna dari server | Repo awam sudah ada; **belum disahkan** ada pautan source dalam UI app |
| ~~Upstream ketinggalan 87 commit~~ — **selesai 2026-12-19** (v5.9.6) | Image lama `dreeve-custom:v5.9.3-backup` boleh dibuang dengan `docker rmi` bila v5.9.6 stabil (jangan `prune`) |
| Hosting 24/7 (Oracle Cloud Always Free) | **Ditangguh** — 2x signup gagal + 2 kad kena verification hold. Jangan push topik ni melainkan user bawa balik sendiri |
| `metrain.brodynhq.com` redirect ke Cloudflare Access login (2026-12-05, disahkan semula 2026-12-11) | Keputusan user: dashboard untuk kongsi atau peribadi? Kalau kongsi → buka polisi (atau bypass path `/dashboard/og-image.png` sahaja supaya preview link jalan). Kalau peribadi → biar, OG image tak berguna. Tetapan di Cloudflare Zero Trust, bukan kod |
| Laptop lama masih (mungkin) sambung ke tunnel sama | Pelawat boleh kena DB lama (setakat 2026-12-06, v5.9.3). Pilihan: `docker compose down` di laptop lama, atau roll token tunnel di Cloudflare lalu kemas kini `deploy/.env` di PC ni. User malas buka laptop lama — belum buat |
| Selepas reboot, app mati sehingga user log masuk; Windows 10 EOL | Auto-start Docker ON tapi perlu sesi log masuk. **Polisi WU diset 2026-12-19** (HKLM\...\WindowsUpdate\AU: `AUOptions=4`, `NoAutoRebootWithLoggedOnUsers=1`) — MS Learn label polisi ini *legacy*; **kesan belum disahkan**, semak selepas kitaran update seterusnya. Active hours tak dipakai (max 18 jam, tak berkesan bersama polisi ni). **Windows 11:** perkakasan nampak layak (Ryzen 5 3600, UEFI+GPT, TPM 2.0 ready, Secure Boot ON, RAM 16 GB); percubaan upgrade 2026-08-20 (Windows Installation Assistant) gagal selepas reboot dan di-rollback: **0xC1900101 / bugcheck 0x1000007E, pemacu `amdkmdag.sys` (AMD Radeon RX 5700)** — log: `C:\$WINDOWS.~BT\Sources\Rollback\setupact.log`. Pemacu GPU kini 32.0.21045.29003 (17-11-2026, lebih baru dari masa percubaan) — mungkin dah selesai tapi belum dicuba semula. Kalau gagal lagi: clean install pemacu AMD (DDU) dan SetupDiag. Tak perlu gopoh — ESU cukup hingga 2027-10-12; buat dalam tetingkap penyelenggaraan selepas backup. **ESU Windows 10: PC ini SUDAH didaftar** (disahkan screenshot Settings 2026-12-19: "Your PC is enrolled to get Extended Security Updates"), sah hingga 2027-10-12. Active hours semasa 10:00–02:00 (reboot 12-18 04:09 jatuh di luar tetingkap itu). Auto-login belum diputuskan |
| Projek dalam OneDrive (Files On-Demand) | Risiko fail placeholder/reparse masa `docker build`; cadangan pindah ke `C:\dev\Strava` — belum diputuskan. Sementara ini: build dari salinan `D:\docker-build\strava` (lihat CLAUDE.md §4). Semakan 2026-12-11: `deploy/`, `vendor/`, `node_modules/` 0 placeholder |
| Folder DB lama dalam OneDrive (`deploy/storage/database/`) | Simpan 1-2 hari lepas pindah 2026-12-06, kemudian rename `database.lama` dulu, baru padam. `deploy/docker-compose.yml.bak-sebelum-pindah-db` boleh dibuang bila stabil |
| Backup dreeve (`deploy/backups`) | Dalam OneDrive yang sama dgn PC server — tiada salinan di cakera/NAS lain. Cloud OneDrive dikira cukup buat masa ni |
| Logo OG image (`icon-512.png`) masih oren asal | Rendah priority, out of scope — boleh regenerate guna teknik GD blend-ratio (rujuk arkib) kalau user nak match 100% |
| Base image Docker (`golang:1.27-alpine`, `frankenphp`) tak dicache lokal | Punca: `docker builder prune` (25-11-2026) rupanya buang base image layer, bukan build cache je — rebuild akan datang (terutama lepas merge upstream yang bump versi base image) jadi **cold build** (~40 min, bukan ~10-20 min biasa). Accept as tradeoff, tak perlu fix |

---

## Log Round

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
