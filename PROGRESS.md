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
- **Server PC (Desk-Hafizz):** Windows Update boleh restart sendiri (insiden 2026-12-11 18:03/18:05) dan Docker Desktop **tak auto-start** — user belum tick "Start Docker Desktop when you sign in" dan set Active hours. Sehingga siap, lepas restart kena buka Docker Desktop manual.
- **Data Strava:** 1040 aktiviti (sync 2026-12-11, terbaru 2026-12-06).
- **Versi Dreeve semasa:** **v5.9.4** — merge 2026-12-11, image dibina semula dan container dah recreate di PC server (Desk-Hafizz). Lihat Log Round.

## Keputusan tetap

| Keputusan | Nota |
|---|---|
| Base project | **Dreeve** (AGPL-3.0, PHP/Symfony/Docker) — bukan Runnr |
| Hosting | Laptop + Cloudflare Tunnel (percuma). Oracle Cloud Always Free **ditangguh** — jangan push topik ni lagi melainkan user bawa balik |
| Build method | Custom image `dreeve-custom:local` (build dari source, `docker/app/Dockerfile`) — bukan published image, sebab custom theme/branding |
| Theme | Moss accent + neutral hue-matched (bukan oren asal), default **Light** (bukan ikut OS) untuk share link, sport-tab default **Running** |
| Rebuild checklist wajib | `npx tailwindcss` + `webpack` → `composer install` (Docker, kalau composer.lock berubah) → `docker build` → `docker compose up -d --no-deps --force-recreate app daemon` → migration auto-run masa boot → `app:cache:render:clear` → purge Cloudflare (kalau static asset) → verify |
| Merge upstream checklist | `git fetch upstream` → `git diff --name-only <last-merge>..upstream/master` vs senarai fail custom kita (rujuk commit merge untuk senarai) → `git merge` → **selalu re-check `docker/app/Dockerfile`** secara manual (upstream kerap reorder layer, auto-merge boleh letak RUN step custom kita di tempat salah tanpa flag conflict) → rebuild penuh (checklist atas) → **kalau conflict dist file (`*.min.css`/`*.min.js`) diresolve guna `--theirs`/`--ours`, WAJIB `git status` semula lepas rebuild sebelum commit** — jangan assume rebuild auto ter-stage (insiden 2026-12-03: commit merge sempat bawa CSS oren upstream sebab ni) |
| Lokasi database | **Di luar OneDrive** (`D:/docker-data/dreeve/database`, mount dalam `deploy/docker-compose.yml`). Sebab: SQLite WAL (`.db`+`-shm`+`-wal`) tak selamat disync fail-demi-fail oleh OneDrive (risiko salinan rosak / "database is locked"). Folder lain (`files`, `backups`, `watch`, `build`) kekal dalam OneDrive. Ubah `volumes` compose **tak berkesan** sampai container di-recreate (`docker compose up -d`) — restart/auto-start Docker Desktop guna mount lama |
| Warna `#fc5200` | Kekal **hanya** untuk logo/brand Strava rasmi yang **confirmed** via render-check — jangan assume hex = brand tanpa check visual dulu |
| Strava Brand Guidelines | Rujuk [CLAUDE.md](CLAUDE.md) — nama app tak boleh ada "Strava", dsb |

## Isu terbuka

| Isu | Status |
|---|---|
| Hosting 24/7 (Oracle Cloud Always Free) | **Ditangguh** — 2x signup gagal + 2 kad kena verification hold. Jangan push topik ni melainkan user bawa balik sendiri |
| `metrain.brodynhq.com` redirect ke Cloudflare Access login (2026-12-05, disahkan semula 2026-12-11) | Keputusan user: dashboard untuk kongsi atau peribadi? Kalau kongsi → buka polisi (atau bypass path `/dashboard/og-image.png` sahaja supaya preview link jalan). Kalau peribadi → biar, OG image tak berguna. Tetapan di Cloudflare Zero Trust, bukan kod |
| Laptop lama masih (mungkin) sambung ke tunnel sama | Pelawat boleh kena DB lama (setakat 2026-12-06, v5.9.3). Pilihan: `docker compose down` di laptop lama, atau roll token tunnel di Cloudflare lalu kemas kini `deploy/.env` di PC ni. User malas buka laptop lama — belum buat |
| Docker Desktop tak auto-start + Windows Update restart sendiri | Docker Desktop mati sendiri sekali masa kerja 2026-12-11. User belum tick "Start Docker Desktop when you sign in" dan set Active hours |
| Projek dalam OneDrive (Files On-Demand) | Risiko fail placeholder/reparse masa `docker build`; cadangan pindah ke `C:\dev\Strava` — belum diputuskan. Sementara ini: build dari salinan `D:\docker-build\strava` (lihat CLAUDE.md §4). Semakan 2026-12-11: `deploy/`, `vendor/`, `node_modules/` 0 placeholder |
| Folder DB lama dalam OneDrive (`deploy/storage/database/`) | Simpan 1-2 hari lepas pindah 2026-12-06, kemudian rename `database.lama` dulu, baru padam. `deploy/docker-compose.yml.bak-sebelum-pindah-db` boleh dibuang bila stabil |
| Backup dreeve (`deploy/backups`) | Dalam OneDrive yang sama dgn PC server — tiada salinan di cakera/NAS lain. Cloud OneDrive dikira cukup buat masa ni |
| Logo OG image (`icon-512.png`) masih oren asal | Rendah priority, out of scope — boleh regenerate guna teknik GD blend-ratio (rujuk arkib) kalau user nak match 100% |
| Base image Docker (`golang:1.27-alpine`, `frankenphp`) tak dicache lokal | Punca: `docker builder prune` (25-11-2026) rupanya buang base image layer, bukan build cache je — rebuild akan datang (terutama lepas merge upstream yang bump versi base image) jadi **cold build** (~40 min, bukan ~10-20 min biasa). Accept as tradeoff, tak perlu fix |

---

## Log Round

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

## 2026-12-06 — Semak tenaga PC server + pindah database dreeve keluar OneDrive

PC ni dah ditetapkan **khas untuk Docker** (kerja user di PC lain). Semakan tenaga/hardware (baca sahaja): i7-8550U, RAM 7.9GB (ketat tapi cukup), 2 SSD sihat, power plan Balanced, sleep AC = tak pernah (betul untuk server). 5 container ringan (~150MB RAM, CPU ~0%). Bateri mati (user tahu, plug AC je). OneDrive nampak boros CPU (10,526s) tapi itu jumlah terkumpul sejak start — beban sebenar 0.6%, bukan masalah.

**Startup:** `Microsoft.Lists` dimatikan (HKCU StartupApproved, boleh undur). Teams/Adobe/Edge/Brave/Garmin memang dah disabled. 4 entri HKLM (Realtek `RTHDVCPL`, `RtHDVBg_Dolby`, `RtHDVBg_PushButton`, On Screen Display Utility) **belum** — perlu admin; user boleh disable manual di Task Manager → Startup apps. Docker Desktop, OneDrive, SecurityHealth dibiar.

**Pindah database (kenapa):** `docker inspect` tunjuk dreeve/daemon bind-mount `deploy/storage/database` (SQLite WAL, 62MB) terus dari folder OneDrive. WAL + sync OneDrive fail-demi-fail = risiko salinan rosak/lock. Disahkan SQLite: header `SQLite format 3`, fail `dreeve.db`+`-shm`+`-wal`, tiada env `DB_*`.

**Langkah dibuat:** container dihentikan (WAL 0 byte = checkpoint penuh) → salin 3 fail ke `D:\docker-data\dreeve\database` → banding SHA256 (ketiga-tiga SAMA) → backup `docker-compose.yml.bak-sebelum-pindah-db` → ubah 2 mount (`app` + `daemon`) ke `D:/docker-data/dreeve/database` → `docker compose up -d`.

**⚠️ Pelajaran:** bila Docker Desktop distart semula, container **auto-naik dgn mount LAMA** (`restart: unless-stopped` guna config container sedia ada, bukan compose baru) dan sempat jalan ~1 minit atas DB lama. Hash banding semula selepas stop = tiada perubahan, jadi tiada data terpecah. Mesti `docker compose up -d` untuk recreate. Selepas recreate: mount sah `D:/docker-data/dreeve/database`, dreeve + daemon healthy, `localhost:8080` = 200, migrasi "Already at the latest version", fail DB lama berhenti berubah.

**Semakan lain:** semua fail mount dalam `deploy/` (Strava) dan folder mount Financial tracker (`dashboard`, `deploy`, `receipts`, `receipt_data`, `statements/raw`) = **pinned, 0 placeholder** (tak perlu "Always keep on this device" lagi). `fintracker-web` = nginx statik, tiada SQLite. Domain awam: `metrain.brodynhq.com/dashboard` masih 302 ke Cloudflare Access (isu terbuka lama, tak berubah); `trainlog.brodynhq.com` **tak resolve** — domain lama, dah digantikan `metrain` (komen dalam `deploy/docker-compose.yml` masih sebut `trainlog`, lapuk).

**Belum selesai:** rename/padam folder DB lama (tunggu 1-2 hari stabil); disable 4 startup HKLM (admin); polisi Cloudflare Access.

## 2026-12-05 — Setup Docker 24 jam di laptop + rebuild image yang hilang

User nak Docker jalan 24 jam kat laptop. **Setting laptop:** sleep/hibernate bila plug in = tak pernah (`powercfg`); `C:\Users\hafiz\.wslconfig` baru (memory=3GB, processors=2, swap=2GB, sebab RAM 7.9GB). Setting lid-close tak wujud dalam power plan laptop ni (tak dapat set). Belum dibuat user: tick "Start Docker Desktop when you sign in", set Active hours Windows Update.

**Jumpa:** image `dreeve-custom:local` + 3 container Dreeve **hilang dari Docker** (cuma `cloudflared`/`nginx` tinggal; container `fintracker-*` projek lain). Data `deploy/storage/database/dreeve.db` (64MB) selamat. `deploy/docker-compose.yml` dah ada `restart: unless-stopped` — tak diubah.

**⚠️ Pelajaran OneDrive (Files On-Demand):** projek ni duduk dalam OneDrive. Sebelum build, `vendor/` ada ~5,300 fail placeholder (belum download) dan `node_modules/` ~1,200. Build pertama dihentikan atas arahan user. Tanda hijau OneDrive **tak jamin** fail dah turun — ada fail ber-atribut `RecallOnDataAccess` yang gagal dibaca ("cloud operation was unsuccessful"). **Cara semak betul:** kira fail dgn atribut `0x400000`/`0x40000`/`0x1000` dalam `deploy/`, `vendor/`, `node_modules/` — mesti 0 sebelum `docker build`. Cadangan (belum diputuskan user): pindah projek keluar OneDrive (`C:\dev\Strava`).

**Rebuild:** `docker build -f docker/app/Dockerfile -t dreeve-custom:local .` (cold build, siap, 569MB) → `docker compose up -d` dalam `deploy/` → `app:cache:render:clear`. 3 container healthy, restart policy `unless-stopped` confirmed. `localhost:8080/dashboard` = HTTP 200.

**Isu baru (belum settle):** `https://metrain.brodynhq.com/dashboard` kini bagi **302 ke login Cloudflare Access** (`*.cloudflareaccess.com`), bukan 200 awam macam sebelum ni. Tunnel `dreeve-cloudflared` connect OK. Ini polisi Cloudflare Zero Trust (Access application) — tetapan dalam dashboard Cloudflare, bukan dalam code/container. Perlu user putuskan: buang/ubah polisi supaya awam, atau memang sengaja.

**Git push ditolak (GH007):** akaun GitHub `brodyn-dev` ada "Block command line pushes that expose my email", jadi commit dgn email peribadi ditolak. Fix: author/committer guna `335613517+brodyn-dev@users.noreply.github.com` (diambil dari `gh api user`). Komputer ni **tiada `user.name`/`user.email` global** — set sendiri atau commit akan gagal (rujuk CLAUDE.md §Git).

**Rutin tamat sesi:** `git status` clean, 3 container healthy, `localhost:8080` = 200. Arkibkan 14 entri 2026-11-25 ke [PROGRESS-ARCHIVE.md](PROGRESS-ARCHIVE.md) (Log Round > ~300 baris; semak: bilangan seksyen sepadan, tiada kandungan hilang). CLAUDE.md dikemas kini (skop projek, peta fail, arahan lazim).

## 2026-12-03 — Rutin tamat sesi: tangkap bug "commit stale dist file" dari merge

User minta "tamat sesi" lepas merge v5.9.3 round sebelum ni. Integrity check (`git status`/`git diff`) jumpa **3 fail uncommitted** (`tailwind.min.css`, `app.min.js`, `admin.min.js`) — rupanya bukan kerja baru, tapi **bug dari commit merge sebelum ni**.

**Punca:** masa resolve conflict merge, 3 fail dist (compiled CSS/JS) tu diresolve guna `git checkout --theirs` (ambik versi upstream) untuk unblock merge dulu — niat asal nak rebuild dari source lepas tu. Rebuild (`tailwindcss`/`webpack`) memang jalan lepas tu dan **betul-betul hasilkan fail moss yang correct** dalam working tree — tapi **tak sempat di-`git add` semula** sebelum `git commit` untuk commit merge. Jadi commit merge (`d8a5ab872`) tersilap bawa compiled CSS **oren asal upstream** (`#f26722`), bukan moss (`#5f7a4d`), walaupun source `tailwind.css` di repo tu sendiri betul.

**Kenapa container live tak terjejas:** `docker build` guna working tree (fail di disk), bukan git commit — so image yang di-deploy tetap betul (moss) sepanjang masa ni. Tapi kalau sesiapa `git clone` fresh atau CI rebuild dari commit tu, mereka akan dapat **theme oren yang salah**.

**Fix:** `git add` + commit fail dist yang betul (moss) dari working tree semasa — commit `9d4fc0c7d`, pushed.

**Pelajaran penting untuk next merge/conflict resolution:** bila resolve conflict compiled/dist file guna `--theirs`/`--ours` untuk unblock dulu, **confirm balik `git status` lepas rebuild** sebelum commit — jangan assume rebuild automatik ter-stage. Lebih selamat: resolve dist file conflict LEPAS rebuild (bukan sebelum), supaya tiada window untuk committed state jadi stale macam ni.

## 2026-12-03 — Merge upstream v5.9.3

User minta "merge upstream" (isu terbuka yang dicatat round sebelum ni). Rujuk [CHANGELOG.md](CHANGELOG.md) untuk senarai penuh — user-facing: letak gambar aktiviti di atas route guna timestamp atau AI, filter admin "Has images", filter gear pada heatmap, fix chart HR distribution. Internal: refactor besar (Input reader #3164, sport-type value object #3162), Symfony 8.1→8.2, **import mutex tukar dari skema custom `KeyValue`/`Mutex.php` ke Symfony Lock component rasmi** (table baru `LockKey`, migration auto-run masa container boot).

**Pra-check risiko (sebelum merge):** `git diff --name-only <last-merge>..upstream/master` (460 fail) vs senarai lengkap semua fail yang kita pernah custom — **cuma 2 overlap**: `docker/app/Dockerfile` dan `top-nav-bar.html.twig` (2 baris, fungsi rename `isAIIntegrationEnabled()`→`isAIChatEnabled()`, tak clash). Semua fail custom lain (tailwind.css, dark-mode.js/css, app-shell.html.twig, 60 sport-type SVG, 6 chart PHP class, dsb) **tak disentuh upstream langsung** — risiko rendah confirmed sebelum mula.

**Merge:** `git merge upstream/master` — auto-merge bersih kecuali 3 fail compiled asset (`tailwind.min.css`, `app.min.js`, `admin.min.js` — expected, kita regenerate dari source lepas merge, bukan isu).

**🐛 Jumpa bug senyap dari auto-merge (penting untuk future merge):** `docker/app/Dockerfile` auto-merge **tiada conflict marker**, tapi hasil dia SALAH — upstream restructure susunan `COPY` layer (untuk cache locality, "ordered least to most frequently changed"), dan git letak `RUN bin/console app:geography:build-countries-asset` custom kita **SEBELUM** semua `COPY` (resources/vendor/src/dll) — maksudnya command tu akan gagal (`bin/console` tak wujud lagi) kalau build terus macam tu. **Punca:** context line di sekeliling RUN step kita dah banyak berubah posisi upstream, git 3-way merge letak based on diff context yang dah tak relevant. **Fix:** pindah RUN step tu ke selepas semua COPY (sebelum ENTRYPOINT), sama logic macam asal (perlukan app code + vendor dulu). **Pelajaran:** lepas merge yang sentuh Dockerfile (atau fail struktur/order-sensitive lain), **jangan percaya auto-merge "tiada conflict" bermaksud betul** — baca balik fail tu manual, check logic/order, bukan cuma check conflict marker.

**Rebuild penuh (checklist "Keputusan tetap" atas):**
1. `npx @tailwindcss/cli` + `webpack` — dari source yang dah merged (moss colors dsb tak terjejas, confirmed tak disentuh upstream)
2. `composer install` (Docker `composer:2`, `--ignore-platform-req=php` juga — base image composer:2 bawa PHP 8.5, requirement kita dah naik ke >=8.6) — regenerate `vendor/` dengan `symfony/lock` baru
3. `docker build` — **cold build ~40 minit** (bukan ~10-20 min biasa) sebab base image `golang:1.27-alpine` (naik dari 1.25) + `frankenphp` **tak ada dalam cache lokal** (`docker builder prune` 25-11-2026 rupanya buang base image layer sekali, bukan build cache je — dicatat di "Isu terbuka")
4. `docker compose up -d --no-deps --force-recreate app daemon` → migration `Version20261201200240` (create table `LockKey`) **auto-run masa container boot**, confirmed `doctrine:migrations:migrate` manual lapor "Already at the latest version"
5. `app:cache:render:clear`

**Verified (browser pane, localhost):** footer tunjuk **v5.9.3**, dashboard (moss + naratif custom utuh), theme switcher (Light default tetap terpilih), Gear page (moss chart bars). `localhost:8080/dashboard` & `https://metrain.brodynhq.com/dashboard` dua-dua HTTP 200.

**Commit:** `d8a5ab872`, pushed.

## 2026-12-03 — Rutin tamat sesi: integrity check + restructure PROGRESS.md

User minta jalankan rutin tamat sesi (CLAUDE.md global).

**Integrity check:** `git status` clean, branch `master` up to date dgn `origin/master`, tiada uncommitted/unpushed changes.

**Koreksi nota lapuk:** entri 26-11-2026 (merge upstream v5.9.2) sebut "belum push, tunggu confirm user" — **confirmed sekarang dah pushed** (commit `ba64ea5dc` + 2 entri log susulan semua sama dengan `origin/master`, working tree clean). Nota tu outdated, dah settle — dikemaskini di bahagian "Status semasa" atas.

**Health check:** `docker ps` — `dreeve` + `dreeve-daemon` healthy, `dreeve-cloudflared` up. `localhost:8080/dashboard` & `https://metrain.brodynhq.com/dashboard` dua-dua confirmed HTTP 200.

**Dikesan baharu (bukan masalah, cuma info untuk next session):** `git fetch upstream` tunjuk `upstream/master` ada commit baru (`21b0ddbf7..17ed93dc2`) + tag `v5.9.3` — belum di-review. Dicatat di "Isu terbuka" atas.

**Restructure PROGRESS.md (ikut CLAUDE.md global — "bukan sekadar tambah entri"):** fail ni dah capai ~470 baris (lebih dari threshold ~300 baris untuk "Log Round"), dan belum ada struktur bahagian atas tetap. Tambah **Status semasa / Keputusan tetap / Isu terbuka** di atas, dan arkibkan semua entri **2026-11-24** (setup awal: pivot fork, Docker/hosting pertama kali, Strava OAuth, branding awal — ~27 entri) ke [PROGRESS-ARCHIVE.md](PROGRESS-ARCHIVE.md) (fail baru, di root — bukan `docs/`, sebab `docs/` dalam repo ni ialah source Astro docs **upstream Dreeve** sendiri, elak konflik semasa `git merge upstream`). Kandungan disalin verbatim, tiada yang hilang (confirmed: 27 entri arkib + semua entri 2026-11-25/26/28 kekal di sini).

**Sync GitHub:** commit + push (lihat commit lepas entri ni untuk hash).

## 2026-11-28 — Sync kedua: update title aktiviti 28-11-2026

User minta "tarik balik data, ada update sikit" lepas sync pagi tadi — rupanya dia edit title aktiviti kat Strava sendiri (**bukan** aktiviti baru). Run `app:import:strava` semula (masih 1037/1037, semua "Updated activity" je, takde "Imported" baru).

**Perubahan:** "Morning Run" (28-11-2026) → **"Circuit Dash KBS X SIC Run 2.0"** (nampak macam nama race/event rasmi). Clear render cache → verify localhost, title baru dah nampak di dashboard + activity detail page.

## 2026-11-28 — Tarik data Strava terbaru (sync biasa)

User minta "tarik data masuk ke dreeve" — run `docker compose exec app bin/console app:import:strava` (3 container semua healthy, up 34 jam sebelum ni).

**Hasil:** 1 aktiviti baru ("Morning Run" 28-11-2026) + update data aktiviti lama (HR/cadence/dll yang Strava kadang kemas kini lepas sync). **Tiada isu** — tak kena rate limit (guna 17/2000 quota harian je), masa ambil 60s je (jauh lebih laju dari backfill besar sebelum ni sebab bukan first-time import).

Lepas import: `app:cache:render:clear` (ikut checklist standard) → verify di `localhost:8080/dashboard` (browser pane) — confirmed "Morning Run 28-11-26" dah muncul paling atas list aktiviti terkini.

**Tak perlu rebuild Docker image** untuk ni — import data je, bukan code/template change.

## 2026-11-26 — Merge upstream v5.9.2 (PHP 8.6, photo ETag caching, dashboard perf fixes)

User share link release upstream (`dreeveapp/dreeve` v5.9.2) dan minta integrate — dengan syarat jelas: custom setup kita (Moss theme, light-default theme, dashboard intro text rewrite, dll) **tak boleh rosak**, prioriti utama.

**Dapatan sebelum merge:** check punca, sebahagian besar feature v5.9.2 (Disc Golf, System dark mode toggle, Total descent, RPE/feel import, multi API key, FIT import laju, refresh dari stored file, fix fullscreen/HR chart) **dah ada** dalam fork kita sebelum ni (pernah auto-merge upstream/master lepas v5.9.1 tapi sebelum tag v5.9.2 keluar). Baki yang betul-betul baru: PHP 8.6 upgrade (#3107), activity photos guna route + ETag sendiri (#3112), buang shadow theme switcher (#3111), performance fixes gear/yearly-stats/peak-power/HR-distribution (#3120), test cleanup besar (#3117, tak affect runtime).

**Merge:** `git merge upstream/master` — **auto-merge bersih, tiada conflict**. Verified manual lepas merge (sebelum commit): `CLAUDE.md`/`PROGRESS.md` tak tersentuh, `docker/app/Dockerfile` custom step (`app:geography:build-countries-asset`) kekal, logo moss `#5F7A4D` kekal, `widget--intro-text.html.twig` (rewrite + numberTag styling) kekal, fallback theme `'light'` (bukan `'system'`) kekal di `app-shell.html.twig` + `dark-mode.js`. Satu-satunya perubahan kat fail yang kita pernah custom ialah `top-nav-bar.html.twig` — upstream buang class `shadow-xs` je dari theme switcher pill (cosmetic upstream punya, tak clash dengan warna Moss kita).

**Rebuild & verify (localhost, browser pane):** `docker build` (base image tukar `frankenphp:1-php8.5-alpine` → `1-php8.6-alpine`) → `docker compose up -d --no-deps --force-recreate app daemon` (dalam folder `deploy/`, bukan root — root `docker-compose.yml` perlukan `.env.local` yang tiada) → `app:cache:render:clear`. Container healthy. Checked: Dashboard (moss colors + intro text utuh), Gear page (perf fix #3120 jalan betul, data tetap tepat), theme switcher (tiada shadow, Light tetap default/selected), Photos page (route baru `/files/activities/<uuid>.jpg` return 200, load lepas ~2s lazy-load — sempat nampak placeholder dulu, bukan bug).

**Settle:** pushed ke `origin/master` (confirmed 2026-12-03 — git status clean & up to date dgn origin).

---

## Indeks arkib

- [PROGRESS-ARCHIVE.md](PROGRESS-ARCHIVE.md) — entri **2026-11-25** (bug theme toggle, design spec Hanken Grotesk, retheme Moss, widget challenges, OG image, logo moss, default Light/Running, rebrand `metrain.brodynhq.com`, backfill 1035/1035) dan **2026-11-24**: pivot keputusan ke fork Dreeve (vs Runnr), setup Docker/hosting pertama kali (`trainlog.brodynhq.com`, Cloudflare Tunnel), Strava OAuth + backfill pertama, custom build pertama (oren refine + Manrope), branding awal ("Hafizz Training Log"), skill global setup.
