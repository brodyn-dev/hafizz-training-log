# CLAUDE.md — Projek Strava

> **Wajib:** baca [PROGRESS.md](PROGRESS.md) dulu sebelum mula kerja, dan update dia lepas keputusan/pembetulan penting.

## 1. Tentang projek

Fork **Dreeve** (AGPL-3.0, PHP/Symfony + FrankenPHP/Docker) — dashboard latihan Strava single-user, tema **Moss**, branding "Hafizz's Training Log". Production: `https://metrain.brodynhq.com` (Cloudflare Tunnel). Local: `http://localhost:8080`.

## 2. Peta fail

| Path | Fungsi |
|---|---|
| `src/`, `templates/`, `public/`, `migrations/` | Kod app (custom: tema Moss, widget intro, OG image dashboard) |
| `docker/app/Dockerfile` | Build image `dreeve-custom:local` (bukan published image) |
| `deploy/docker-compose.yml`, `deploy/.env` | Stack 3 container: `dreeve`, `dreeve-daemon`, `dreeve-cloudflared` (`.env` = secret, gitignored) |
| `D:/docker-data/dreeve/database/` | **Database SQLite live** (`dreeve.db`+`-shm`+`-wal`), di luar OneDrive — **jangan padam, jangan salin `.db` sahaja semasa container hidup** |
| `deploy/storage/` | `files/` runtime — **jangan padam**. `database/` di sini = salinan lama beku (jangan guna) |
| `E:\Backups\dreeve` | Salinan backup harian (tugas Windows `Dreeve-Backup-Copy-To-E`, 04:00). Backup asal: `deploy/backups` |
| `PROGRESS.md`, `PROGRESS-ARCHIVE.md` | Log, keputusan, isu terbuka (arkib di root, bukan `docs/` — `docs/` ialah source upstream) |

## 3. Arahan lazim

- Start/stop stack: `docker compose up -d` / `down` dalam folder `deploy/` (root `docker-compose.yml` tak dipakai — perlukan `.env.local`).
- Sync Strava: `docker compose exec app bin/console app:import:strava`, kemudian `app:cache:render:clear`.
- Rebuild & merge upstream: ikut checklist dalam PROGRESS.md §Keputusan tetap.

## 4. Peraturan tetap

- **OneDrive (Files On-Demand):** projek duduk dalam OneDrive. Sebelum `docker build`, pastikan 0 fail placeholder (atribut `0x400000`/`0x40000`/`0x1000`) dalam `deploy/`, `vendor/`, `node_modules/`. Tanda hijau OneDrive tak jamin fail dah turun.
- **Build image dari salinan luar OneDrive:** `docker build` terus dari OneDrive gagal (`invalid file request`, fail reparse-point `0x400` lepas composer tulis `vendor/`). Salin dgn `robocopy` ke `D:\docker-build\strava` (`/XD` guna **path penuh root** sahaja — nama biasa seperti `tests`/`docs` turut buang folder dalam `vendor/` & rosakkan autoload; tanpa `.git`, `node_modules`, `var`, `deploy`, `.env*`), build dari situ. Tambah `vendor` ke `/XD` dan jalankan `composer:2` Docker **dalam salinan build** dgn `install --no-dev --no-scripts --optimize-autoloader --ignore-platform-reqs`.
- **Lepas merge upstream:** merge bersih tak jamin kod custom selamat — semak `DashboardOpenGraphImage` & `DashboardOgImageRequestHandler` terhadap API upstream (`OpenGraphCard`, `OpenGraphImageRenderer`, `ImageTheme`, `CachePolicy`, dependency dalam `composer.lock`) dan `git status` (jangan lupa `git add` fail yang diport) sebelum build. Bar Moss `#5F7A4D` ada dalam `OpenGraphImageCanvas::draw()`; logo lencana SVG `fill` Moss.
- **Database SQLite jangan letak dalam OneDrive** (WAL tak selamat disync). Path live: `D:/docker-data/dreeve/database`. Lepas ubah `volumes` compose, mesti `docker compose up -d` (recreate) — restart biasa guna mount lama.
- **Jangan** `docker builder prune`/`docker system prune` — buang base image, rebuild jadi cold build ~40 min.
- **Git:** repo awam, GitHub block email peribadi (GH007). Guna `335613517+brodyn-dev@users.noreply.github.com` untuk author. Tiada identiti git global — set `user.email` repo-local ke noreply. Jangan `--no-verify`. `push --force` **hanya** dengan persetujuan eksplisit user, `--force-with-lease`, sandaran dulu. **Jangan tulis semula sejarah merentas commit upstream** (tandatangan GPG hilang → hash berubah → merge-base putus); hadkan kepada commit kita (`-- master --not upstream/master`). Kalau terputus: `git merge -s ours <commit upstream asal>` sebagai penghubung.
- **Dashboard kekal PERIBADI** (Cloudflare Access): Strava API Agreement (Nov 2024) larang papar data aktiviti kepada pengguna lain. Jangan buka polisi/bypass OG image tanpa semak perjanjian semula.
- **Backup:** sebelum deploy/merge jalankan `app:backup:create`. Restore diuji dgn container sekali pakai (jangan sentuh DB live).
- **Hosting 24/7 (Oracle/VPS):** ditangguh — jangan bangkitkan melainkan user bawa balik.
- **Warna `#fc5200`:** jangan assume = brand Strava; render-check dulu.
- Selepas ubah template/CSS/JS: recreate container dgn `--no-deps` dan jalankan `app:cache:render:clear`.

### Strava API Brand Guidelines (wajib patuh — https://developers.strava.com/guidelines/)
- **Nama aplikasi/app tak boleh ada perkataan "Strava" di dalamnya** dan tak boleh bagi kesan ia official app Strava. Guna nama neutral (contoh: "Dreeve", bukan "My Strava Dashboard").
- Kalau nak sebut interoperability, guna ayat **"Powered by Strava"** atau **"Compatible with Strava"** je — font size nama "Strava" tak boleh lagi besar dari nama app sendiri.
- Kalau pakai butang "Connect with Strava" (OAuth), kena guna graphic rasmi (orange/white, download dari Strava) dan link ke `https://www.strava.com/oauth/authorize`.
- Kalau papar logo "Powered by Strava"/"Compatible with Strava", kena guna fail rasmi dari Strava (jangan modify/animate/guna sebagai app icon sendiri), letak berasingan dan tak lebih menonjol dari branding app sendiri.
- Kalau link balik ke data asal di Strava, guna text **"View on Strava"** (bold/underline/warna orange #FC5200).
- Strava boleh ubah guideline/API Agreement bila-bila masa — recheck https://developers.strava.com/guidelines/ dari semasa ke semasa.
