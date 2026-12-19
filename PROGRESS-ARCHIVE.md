# PROGRESS-ARCHIVE.md

Arkib entri lama dari [PROGRESS.md](PROGRESS.md) — dipindah supaya "Log Round" di PROGRESS.md tak terlalu panjang. Entri di sini kekal reverse chronological (terbaru atas), sama format asal. Rujuk balik fail ni bila perlu context setup awal projek (fork, Docker, hosting pertama kali, dll).

**Nota lokasi:** disimpan di root (bukan dalam `docs/`) sebab `docs/` dalam repo ni ialah source Astro docs site **upstream Dreeve** sendiri — letak fail kita kat sana berisiko bercampur/konflik semasa `git merge upstream/master`.

---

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

## 2026-11-25 — Rebrand domain ke metrain.brodynhq.com + percubaan Oracle gagal (ditangguh)

**Konteks:** user nak web "sentiasa available" tanpa laptop kena on 24/7, + nak branding baru (bukan "My Strava Dashboard"/"trainlog"). Explore banyak pilihan hosting (Oracle Free, Hetzner VPS, Vercel, fon Android) — rujuk perbincangan panjang sesi ni untuk reasoning penuh setiap pilihan.

**Settle (DONE, live sekarang):**
- Domain production bertukar dari `trainlog.brodynhq.com` → **`metrain.brodynhq.com`** (percuma, subdomain brodynhq.com sedia ada, bukan beli domain baru macam `metrain.stream`/`.com` yang sempat dipertimbang — `.stream` khususnya **tak digalakkan** sebab reputasi "TLD spam")
- Cloudflare Tunnel (`dreeve-trainlog`): route `metrain.brodynhq.com` → `http://app:8080` ditambah, route `trainlog.brodynhq.com` lama **dibuang** (confirmed: `metrain` HTTP 200, `trainlog` dah mati HTTP 000)
- `deploy/.env` → `APP_URL=https://metrain.brodynhq.com` (confirmed via `og:url` meta tag), container `app` di-recreate + `app:cache:render:clear`
- WhatsApp/Facebook preview **di-prime** via Facebook Sharing Debugger ("Scrape Again") untuk URL baru — confirmed preview penuh keluar (avatar, stats, logo moss)
- Docker build cache dibersihkan (`docker builder prune`) — balikkan **6.65GB** ruang disk, tiada kesan ke image/container yang jalan
- Confirmed repo `brodyn-dev/hafizz-training-log` di GitHub **PUBLIC** — checked git history, tiada secret (`.env`, token) pernah ter-commit, selamat

**⚠️ BELUM settle — Oracle Cloud Always Free (untuk hosting 24/7 tanpa laptop):**
- Cuba signup **2 kali**, dua-dua **gagal** dengan error generic "unable to complete sign up" (lepas verification kad passed/green check pun) — common issue Oracle, bukan salah user
- **Dua-dua kad kena verification hold kecil** — hold sementara (ikut Oracle, auto-release 3-5 hari bekerja), bukan caj sebenar, tapi **jangan cuba lagi dalam masa terdekat** (elak hold ke-3)
- **Keputusan: tangguh dulu** topik hosting 24/7 ni sepenuhnya (pertimbangan kos). Setup sekarang (laptop + Cloudflare Tunnel, percuma) **kekal dipakai** — cukup untuk share link dengan kawan/profile, asalkan laptop on waktu nak share
- **Next session:** JANGAN push topik Oracle/VPS lagi melainkan user sendiri bawa balik topik tu. Kalau user nak cuba Oracle semula lepas ni — boleh cuba signup sekali lagi (pernah dilaporkan berjaya lepas cooldown beberapa hari), guna home region **Singapore (Singapore)** (bukan "Singapore West")
- Pilihan lain yang **dah dinilai & ditolak**: Vercel (serverless, tak support Docker/persistent DB/daemon), host kat fon Android (Docker tak jalan tanpa root, perlu re-engineer seluruh deployment tanpa Docker — effort besar, tak berbaloi)

## 2026-11-25 — Reword naratif dashboard "intro text" + buang kotak nombor

User rasa teks naratif dashboard ("Since I began working out...") rasa macam template AI-generated je, minta rewrite. Guna skill **no-ai-slop** untuk edit, + web research pattern Spotify Wrapped/Strava Year in Sport untuk idea (kesimpulan research: recap yang bagus pair 1 stat dengan 1 playful hook, bukan cram banyak fakta+emoji dalam 1 ayat — approach ni yang jadi asas rewrite).

**Mockup dulu** (guna `visualize` widget, 2 pusingan) sebelum sentuh code — user approve lepas tengok perbandingan A (kotak nombor sedia ada) vs B (tanpa kotak, bold+warna accent): **pilih B**, sebab nak "senang baca, mudah di mata dekat di hati" untuk pelawat link share — kotak border+background rasa lebih macam dashboard-data daripada cerita yang mengalir.

**Fix** (`templates/html/dashboard/widget/widget--intro-text.html.twig`):
- Reword 4 perenggan: buang filler ("and adventure"), pecah ayat ke-2 yang asalnya cram 4 fakta+3 emoji dalam 1 ayat panjang jadi 2 ayat, buang emoji dekoratif yang tak terikat terus dengan fakta (🎉 🐣), tukar "Powered by..." (passive) ke ayat direct/active voice. Emoji yang kekal (🌍🌕🏔🍕) semua terus terikat dengan perbandingan spesifik, bukan sekadar hiasan.
- Semua 14 placeholder Twig (nombor yang auto-update ikut data Strava sebenar) **tak disentuh** — cuma reword ayat sekeliling dia.
- Tukar styling nombor: `numberTagOpen`/`numberTagClose` (dulu nama `kbdTagOpen`/`kdbTagClose`, ada typo) dari `<kbd>` pill (bg-gray-100, border, rounded) → `<span>` bold+`text-primary` (moss) je, tanpa kotak.
- **Jumpa & fix bug kecil** masa tengok code: perenggan ke-3 ("On average...") rupanya **tiada `mb-3`** (margin-bottom) dalam code asal — akan rapat terus dengan perenggan ke-4 tanpa jarak. Ditambah supaya 4-4 perenggan ada jarak konsisten.

Rebuild: `docker build` image custom → `docker compose up -d --no-deps --force-recreate app` → `app:cache:render:clear`. **Verified** di localhost (screenshot browser pane) — 4 perenggan jelas berjarak, nombor moss bold tanpa kotak, teks baru nampak natural bukan template-ish.

**Settle:** sudah di-commit/push (confirmed masuk dalam git log semasa, tiada unpushed changes).

## 2026-11-25 — Default theme ke Light (bukan ikut sistem) untuk share link

User share link `trainlog.brodynhq.com` kat orang lain, risau kalau PC/phone mereka auto dark mode (OS-level), orang tu akan nampak dark mode walaupun user suka design **light mode**. Mahu: pelawat pertama kali (takde preference tersimpan) **default Light**, tapi kalau mereka explicit tukar sendiri ke Dark/System di toggle, pilihan tu tetap dihormati (persist).

**Punca:** dua tempat guna fallback `'system'` bila `localStorage.getItem('theme')` kosong (first-time visitor) — ni yang sebabkan ikut `prefers-color-scheme` OS:
- `templates/html/layout/app-shell.html.twig:18` — inline script set `data-theme` attribute awal page load (elak flash tema salah)
- `public/js/layout/dark-mode.js` `syncCheckedState()` — tentukan radio button "Light/System/Dark" mana yang checked di toggle dropdown

**Fix:** tukar fallback default kat 2 tempat tu dari `'system'` → `'light'`. Logic `setPreference()` (bila user explicit klik toggle) tak disentuh — so pilihan "System" dan "Dark" masih berfungsi macam biasa bila user pilih sendiri, cuma **default awal** je yang berubah.

**Rebuild:** `webpack` (JS je) → `docker build` image custom → `docker compose up -d --no-deps --force-recreate app` → `app:cache:render:clear`.

**Verified di localhost** (guna browser pane, emulate OS dark mode + localStorage kosong macam first-time visitor):
- `data-theme` attribute = `"light"` walaupun `prefers-color-scheme: dark` = true, toggle dropdown pun tunjuk "Light" selected — confirmed default dah betul
- Explicit klik "Dark" di toggle → persist lepas reload (`localStorage.theme = "dark"`, `data-theme = "dark"` kekal) — confirmed pilihan explicit user tetap dihormati

**Settle:** sudah pushed ke public domain, Cloudflare + browser cache dah di-purge dalam round-round lepas ni.

## 2026-11-25 — Backfill aktiviti SIAP 100% (1035/1035) + fix bug custom image

User minta "tarik baki data aktiviti" — jalankan `docker compose exec app bin/console app:import:strava` (containers semua healthy sebelum ni).

**Jumpa bug baru (bukan rate limit):** proses import terhenti kat aktiviti #876/1035 dengan error `CountryGeographyAssets.php`: fail asset `/var/www/resources/countries/index.json.zst` **hilang/tak wujud** dalam container. Root cause: fail ni di-generate oleh step `make build-countries-asset` (command `bin/console app:geography:build-countries-asset`, download data **Natural Earth**) yang automatik jalan dalam proses build **image rasmi** Dreeve — tapi **tercicir** masa kita custom-build `dreeve-custom:local` (sejak retheme Moss, mula guna `build:` bukan `image:` di `docker-compose.yml`), sebab Dockerfile custom kita tak ada step tu.

**Fix:** run terus `bin/console app:geography:build-countries-asset` dalam container (tak perlu rebuild image) → generate semula asset (239 negara, 4246 polygon, 4.0MB). Lepas tu sambung `app:import:strava` — kali ni **siap penuh tanpa kena rate limit** (habiskan 193/2000 daily quota je, 15 min window pun jauh dari limit), ambil masa ~15 minit (905s).

**Confirmed:** dashboard tunjuk **"1 035 activities"** — backfill yang tertangguh sejak beberapa hari (876→1035) dah settle 100%.

**Permanent fix (settle sekali gus):** tambah `RUN bin/console app:geography:build-countries-asset` terus dalam `docker/app/Dockerfile` (lepas `COPY . /var/www/` + `mkdir` var/cache & var/log, sebelum install Shoutrrr) — so setiap kali rebuild image custom lepas ni, asset tu **automatik** terbina dalam image, tak perlu ingat run manual lagi. Rebuild & verify: `docker build -f docker/app/Dockerfile -t dreeve-custom:local .` confirmed step baru jalan ("Wrote 239 countries...") → `docker compose up -d --no-deps --force-recreate app` → confirmed fail wujud dalam container + dashboard HTTP 200.

## 2026-11-25 — Penutup sesi panjang: semua settle & pushed

**Status akhir:** working tree clean, semua commit (lihat log git) pushed ke `origin/master`. Docker image `dreeve-custom:local` live kat container `dreeve` (sama container untuk localhost:8080 & public `trainlog.brodynhq.com`) dah termasuk SEMUA perubahan sesi ni. Cloudflare cache dah di-purge terakhir kali (logo moss confirmed live via curl).

**Ringkasan apa yang berlaku sepanjang sesi ni (kronologi, paling lama dulu):**
1. Fix bug Theme toggle (Light/System/Dark) — highlight UI tak sync, root cause: sync checked state cuma jalan sekali masa page load.
2. Lengkapkan design spec Hallmark yang tercicir — font Hanken Grotesk (heading/nombor) + tabular-nums.
3. Fix width widget "Challenge consistency" (`w-full` kat table) — tapi kemudian **dikoreksi**: root cause sebenar width widget tu setting 50% default, bukan CSS bug.
4. Setup "Most recent challenges" widget — scrape manual trophy-case HTML (Strava tak bagi API untuk ni).
5. **Retheme penuh ke Moss** — accent + neutral gray scale (bukan swap accent je), sweep semua hardcoded warna (chart PHP classes, sport-type icons, map color, logo).
6. Default sport-type tabs dashboard ke "Running" (bukan Cycling) — tambah `aria-selected` di 7 widget template.
7. Tambah OG image untuk share link `/dashboard` (avatar+stats+moss bar) — reuse `OpenGraphImageCanvas` yang sedia ada untuk activity.
8. Recolor logo Dreeve (favicon/PWA icon/badge) ke moss — sekali koreksi kesilapan sendiri (3 fail badge disangka logo Strava, rupanya logo Dreeve sendiri).

**Pattern yang berulang sepanjang sesi (penting untuk next session, rujuk checklist "Keputusan tetap" di atas):**
- **Setiap kali** ubah CSS/JS/PHP source → kena: rebuild (`tailwindcss cli` / `webpack` / docker build) → `docker compose up -d --no-deps --force-recreate app` (JANGAN tanpa `--no-deps`, boleh kacau import) → **`bin/console app:cache:render:clear`** (render cache Dreeve keyed by app version, tak auto-invalidate bila kita custom-build tanpa bump version) → verify.
- **Static asset (CSS/JS/logo)** cache di browser + Cloudflare (`?v5.9.1` tak berubah bila kita custom-build) — lepas deploy, **mesti** purge Cloudflare (dashboard → Caching → Purge Everything) + clear cache browser tempatan (private tab) untuk nampak perubahan.
- **Testing locally**: browser cache sendiri pun selalu stale — guna trick "buang `<link>` lama, create baru dengan `?bust=timestamp`" untuk force fresh fetch semasa verify kat localhost.
- **OG image/social share baru**: lepas wire route baru, Facebook/WhatsApp kena **crawl pertama kali berjaya** sebelum preview jalan — guna `developers.facebook.com/tools/debug/` → "Scrape Again" untuk prime crawl pertama tu.

**Untuk sambung kerja lepas ni:**
- Backfill aktiviti Strava settle 100% sejak round atas (1035/1035, kemudian 1037/1037 lepas sync 28-11-2026) — tak perlu buat apa-apa lagi.
- Kalau nak ubah warna/theme lagi, atau widget/feature baru — ikut checklist rebuild di "Keputusan tetap" atas.
- Kalau jumpa hex warna lama (`#E8552A`, `#F26722`, `#fc5200`) dalam code, **jangan terus assume** itu "brand Strava yang tak boleh sentuh" — render/check visual dulu (pelajaran dari insiden logo hari ni).

## 2026-11-25 — Recolor logo Dreeve ke moss + koreksi kesilapan awal

User tanya: kalau tukar logo ke moss, risiko hilang kat dark mode? Jawapan: tak, sebab accent dipilih mid-lightness (bukan match background gelap), confirmed via kira contrast ratio (~4.6:1 light, ~3.9:1 dark) — prinsip sama macam oren asal yang dah consistent kekal visible dua-dua mode.

**Fix:**
- `logo.svg`, `logo-square.svg` (favicon + app logo) — fc5200 → moss `#5F7A4D`.
- 5 fail PWA manifest icon PNG (`icon-192/512.png` + maskable variants) — recolor guna PHP GD script (jalan dalam container, sebab host takde PHP), teknik **blend-ratio guna channel Blue** (orange B=0, putih B=255, kira `t=B/255` per pixel, recompute `moss + t*(putih-moss)`) supaya edge anti-aliasing tetap smooth, bukan banding kasar.

**⚠️ Koreksi kesilapan sendiri (penting):** masa moss retheme awal hari ni, saya **sengaja TAK tukar** `#fc5200` dalam 3 fail badge SVG (`svg-dreeve-badge`, `svg-pb-badge`, `svg-zwift-badge`), ingat tu logo rasmi Strava (ikut brand guideline, elak ubah logo Strava). **Rupanya salah** — lepas render `logo.svg` (path SAMA persis dengan yang dalam badge), confirmed tu **logo chart-icon Dreeve sendiri**, cuma kebetulan guna hex oren yang sama dengan brand Strava (`fc5200`) dari zaman asal sebelum rebrand. Confirmed takde mention "Strava" langsung dalam 3 fail badge tu. **Dah betulkan** — 3 fail tu pun kini moss.

**Pelajaran:** jangan assume warna = jenama berdasarkan hex value je (contoh fc5200 = "mesti Strava punya") — kena **render/visual check** bentuk sebenar dulu sebelum putuskan "untouchable".

Commit `00ffaaefa`, pushed. Verified: favicon nav bar + OG image logo kini moss, edges clean tiada artifact.

## 2026-11-25 — Tambah OG image untuk share link /dashboard

User share link dashboard kat WhatsApp, preview cuma teks je (takde gambar) — rujuk balik nota lama (entri "Fix APP_URL", kini dalam [arkib](PROGRESS-ARCHIVE.md)): OG image auto-generate Dreeve **memang wujud**, tapi **cuma wired untuk `/activities/{id}` & `/activities/collections/{id}`**, bukan `/dashboard`.

**Fix:** buat route baru `/dashboard/og-image.png` (ikut pattern `activity_og_image` yang sedia ada):
- `src/Domain/Dashboard/DashboardOpenGraphImage.php` — reuse `OpenGraphImageCanvas` yang sama, guna avatar + nama athlete + App Subtitle ("Hafizz's Training Log") sebagai headline + 3 stat (Activities/Distance/Moving time, dari query `FindActivityTotals` yang sama dengan page description).
- `src/Controller/File/Dashboard/DashboardOgImageRequestHandler.php` — serve PNG, public, cache 1 jam.
- `DashboardRequestHandler.php` — wire `imagePath` guna route baru tu.

**Verified:** `curl /dashboard/og-image.png` → HTTP 200 image/png, confirmed di localhost & public domain sekali gus (route baru, bukan static asset lama yang kena purge cache). Commit `664c64682`, pushed.

**Nota:** logo Dreeve dalam gambar OG masih oren (`assets/images/manifest/icon-512.png`) — tu fail raster/gambar sebenar, bukan CSS token, so tak ikut moss retheme. Boleh regenerate kalau user nak match betul-betul (rujuk "Isu terbuka" atas).

**⚠️ Penting untuk user:** WhatsApp/social app **cache preview link** kat server mereka sendiri bila link di-share kali pertama. Chat lama yang dah ada (tiada gambar) takkan update retroactively — kena **hantar link tu semula sebagai mesej baru** untuk nampak gambar.

**Update — settle:** hantar semula pun masih tak keluar gambar (server confirmed 100% betul via curl + User-Agent WhatsApp). Root cause sebenar: **WhatsApp/Facebook tak pernah berjaya crawl URL ni langsung** (confirmed via Facebook Sharing Debugger: "This URL hasn't been shared on Facebook before"), bukan isu cache lama. **Fix:** `developers.facebook.com/tools/debug/` → paste URL → klik "Scrape Again" → trigger crawl pertama yang berjaya (confirmed preview penuh keluar di debugger tool) → share balik di WhatsApp, **terus jadi**. Pelajaran: lepas setup OG image/metadata baru untuk route baru, guna Facebook Sharing Debugger dulu untuk "prime" crawl pertama sebelum expect WhatsApp/social share preview jalan terus.

## 2026-11-25 — Setup "Most recent challenges" widget (manual trophy-case scrape)

User compare dashboard kita dengan `demo.dreeve.app`, tanya kenapa widget **"Most recent challenges"** (badge Strava challenges) takde, ingatkan API limitation atau setting toggle.

**Punca sebenar:** Strava **tak expose data Challenges melalui API rasmi langsung** (sama pattern dengan Club endpoints yang dah dibuang). Dreeve punya cara: **scrape HTML page "trophy case" Strava** (`strava.com/athletes/[ID]/trophy-case`) yang user kena copy-paste MANUAL sekali ke fail `deploy/storage/files/strava-challenge-history.html` (default dia placeholder kosong — confirmed tak pernah diisi sebelum ni).

**Fix (settle):**
1. User view-source page trophy-case (bukan Inspect — kena raw HTML), copy semua, paste ke fail tu (guna Notepad, bukan double-click sebab tu buka browser)
2. Run `bin/console app:import:strava` — ni command yang SAMA dengan import aktiviti biasa, tapi dia include step `ImportChallenges` yang parse fail HTML tu & download gambar badge ke `storage/files/challenges/`
3. `app:cache:render:clear` untuk refresh paparan

**Confirmed berjaya:** 70+ challenge berjaya imported dengan gambar badge sebenar, widget "Most recent challenges" + sidebar nav item baru "Challenges (56)" dah muncul di dashboard (localhost, tak perlu rebuild docker image sebab ni cuma data runtime, bukan code change).

**Nota penting untuk masa depan:** fail `strava-challenge-history.html` ni **static snapshot** — kalau nak update challenges baru lepas ni (dapat badge baru di Strava), kena ulang proses copy-paste manual ni + run import semula. Tiada cara automatik sebab Strava tak bagi API untuk benda ni.

Widget **FTP history** dan **Zwift stats** pun sama pattern conditional-render (auto-hide bila takde data) — kemungkinan besar memang kosong untuk user ni sebab tak track power/FTP dan tak guna Zwift, bukan bug.

## 2026-11-25 — Retheme penuh ke Moss (bukan sekadar tukar accent)

User tanya balik pasal rebrand lama — bila compare dengan demo Dreeve, nampak "sama je" sebab refine oren (`#E8552A`) terlalu rapat dengan oren asal (`#F26722`). User minta cuba kaler lain, mockup light+dark dulu (guna `visualize` widget), pilih **Moss**, dan explicit minta: *"bukan sekadar tukar kaler je... dia theme. the whole vibe tu tukar"* — confirmed ini teknik sebenar dalam skill **Hallmark** (load skill terus kali ni, bukan guna prinsip manual je macam dulu): neutral palette (grey/background/border) kena ikut hue bias sama dengan accent, bukan grey generic Tailwind ditampal warna atas.

**Pilihan akhir:** Moss `#5F7A4D` (accent), + neutral gray scale moss-tinted (hue ~128-132, chroma rendah supaya "smart & senang baca", bukan terlalu sage/farm-editorial).

**Fix (`public/css/tailwind.css` + `public/css/theme/dark-mode.css`):**
- `--color-primary`/`--color-primary-soft` → moss.
- **Override `--color-gray-50` hingga `--color-gray-900`** (light default dalam `tailwind.css` + dark dalam `dark-mode.css` punya `[data-theme=dark]` + `.no-dark` block) — sebab Dreeve guna Tailwind punya `bg-gray-*`/`text-gray-*`/`border-gray-*` utility class MERATA dalam semua template, override kat satu tempat ni automatik cascade ke seluruh app tanpa kena edit setiap template.

**Sweep hardcoded accent lain (rupanya banyak tempat tak baca `--color-primary` CSS var langsung):**
- `map-colors.js` (warna route Leaflet), `scroll-to.css` (decimal RGB), `OpenGraphImageCanvas.php` (bar OG image), badge SVG icons, **60 fail sport-type activity icon** (`templates/svg/sport-types/*.svg` — rupanya ni TAK pernah disentuh masa rebrand oren asal pun, confirmed via git blame, jadi dah lama inconsistent)
- **6 kelas chart PHP** (Eddington, Weekly/Rolling stats, FTP history, Rewind, Segment effort, Athlete weight) — warna chart (ECharts) di-generate server-side dalam PHP sebagai literal RGB/hex (`rgba(227,73,2,...)`, `#E34902`), **BUKAN** baca CSS variable — ni kenapa chart masih oren walaupun CSS token dah tukar. Pelajaran penting untuk rebrand akan datang: chart color kena check kat PHP punya chart-builder classes, bukan assume semua ikut CSS token.
- **Sengaja TAK tukar** `#fc5200` (3 fail badge SVG) — tu warna rasmi logo mark Strava sendiri (bukan accent kita), required kekal ikut Strava Brand Guidelines (rujuk [CLAUDE.md](CLAUDE.md)).

**Verified:** localhost light + dark mode, termasuk chart & sidebar active state. Commit `0927dbf75`, pushed.

## 2026-11-25 — Default dashboard sport-type tabs ke Running (bukan Cycling)

User punya main sport ialah **running**, tapi widget dashboard yang ada tab Cycling/Running/Walking/dll (Weekly stats, Monthly stats, Yearly stats, Distance breakdown, Rolling stats, Peak power outputs, FTP history) semua **default kat Cycling** sebab Cycling paling kiri. Annoying bila share link — orang nampak data cycling dulu, kena klik tukar ke Running.

**Punca:** Shared JS component `public/js/components/tabs.js` punya logic: `$tabs.find(tab => aria-selected === 'true') ?? $tabs[0]` — kalau takde satu pun tab marked `aria-selected="true"` di server-side HTML, dia default ke tab PERTAMA dalam DOM. Order tu ikut `ActivityType` enum punya declaration order (`Ride` sebelum `Run` sebelum `Walk`...), so Cycling sentiasa first.

**Fix:** tambah `aria-selected="{{ activityType == 'Run' ? 'true' : 'false' }}"` kat setiap `<a role="tab">` dalam 7 widget template (yang ada activityType tab tanpa "All" option). **Sengaja hardcode 'Run'** (bukan buat configurable) — ni personal preference untuk fork single-user ni, bukan general Dreeve feature.

**Scope:** widget dengan "All" tab dah ada (day-time-stats, gear-stats, weekday-stats) **TAK disentuh** — "All" dah reasonable default untuk diorang, bukan isu yang user complain.

Verified di localhost — Weekly/Monthly stats confirmed default ke "Running" tab + chart terus tunjuk data Running. Commit `05985cfa3`, pushed.

## 2026-11-25 — Koreksi: "Challenge consistency" width BUKAN bug, ni widget setting

User still tanya lepas hard refresh kenapa width card tu "masih sama" — rupanya fix `w-full` (entry bawah ni) **tak address root cause sebenar**.

**Punca sebenar:** Setiap widget dashboard Dreeve ada setting **width** (33%/50%/66%/100%) yang user boleh ubah sendiri kat **Admin → Settings → Dashboard** (route `/admin/settings/dashboard`). Default config untuk `challengeConsistency` dalam `src/Domain/Dashboard/DashboardLayout.php:52` ialah **`width: 50`** (sepatutnya duduk sebelah widget 50% lain, tapi user punya layout tiada widget sebelah dia, so nampak macam "tak penuh").

**Status:** `w-full` kat `<table>` (commit `014f30091`) tak salah/berbahaya — cuma tak cukup, sebab parent card (widget wrapper) dah memang sengaja 50% width ikut config widget tu, bukan isu table shrink. **Betul punya fix: user ubah sendiri width widget tu ke 100% melalui Admin UI** — bukan code change. Takde code rollback diperlukan (perubahan `w-full` tu masih valid/harmless untuk bila-bila widget tu betul-betul dikonfigur full width).

**Pelajaran:** lepas ni, sebelum terus assume "CSS bug" untuk isu layout/width widget dashboard, check dulu `src/Domain/Dashboard/DashboardLayout.php` punya default `width` config & Admin → Settings → Dashboard punya per-widget width setting — mungkin ia "as designed", bukan bug.

## 2026-11-25 — Fix bug: widget "Challenge consistency" table tak full width

User perasan table kat widget "Challenge consistency" (dashboard) tak stretch sampai tepi card, lain dari widget Yearly Stats di atas dia yang full width.

**Punca:** `templates/html/dashboard/widget/widget--challenge-consistency.html.twig` — `<table>` tu tak ada class `w-full`, unlike semua table widget lain (contoh `widget--yearly-stats.html.twig` yang ada `class="w-full ..."`). Table tanpa `w-full` auto shrink ikut content, bukan stretch ikut card.

**Fix:** tambah `w-full` kat table tu. Ni **pre-existing bug upstream Dreeve**, bukan dari rebrand kita.

Rebuild: docker image → recreate `app` → `app:cache:render:clear` (ikut checklist yang dah ditambah). Verified di localhost — table dah full width match Yearly Stats. Commit `014f30091`, pushed.

## 2026-11-25 — Lengkapkan design spec yang tercicir (Hanken Grotesk + tabular-nums)

User tanya: "redesign ni dah follow skill no-ai-slop dan hallmark?" — jawapan jujur lepas check code: **tak sepenuhnya**.

- `no-ai-slop` — skill untuk tulisan/teks, bukan design visual. Tak relevan untuk kerja rebrand CSS/font ni.
- `hallmark` — prinsip dia (elak gradient/neon, elak font banned-list, 1 accent + neutral) digunakan secara **manual/konsep** masa fasa "approve design direction", **bukan** invoke skill tu penuh. Approved spec sendiri sebut font patut **Manrope (body) + Hanken Grotesk (heading/nombor besar)** + `tabular-nums` untuk semua figure — tapi commit build sebenar (`08ac56830`) cuma apply Manrope untuk SEMUA (termasuk heading), dan `tabular-nums` yang jumpa dalam code rupanya dah sedia ada dari upstream Dreeid (bukan kita yang tambah).

**Fix (lengkapkan 2 item yang tercicir):**
- `public/css/tailwind.css` — tambah `--font-heading: "Hanken Grotesk", ui-sans-serif, system-ui` + base-layer rule `h1,h2,h3,h4,h5,h6 { font-family: var(--font-heading) }` (automatik cover semua widget title/heading, tak perlu edit setiap template).
- `templates/html/layout/app-shell.html.twig` — tambah import Google Fonts Hanken Grotesk sekali dengan Manrope.
- `templates/html/dashboard/widget/widget--intro-text.html.twig` — tambah class `font-heading tabular-nums` kat `kbdTagOpen` (chip nombor macam "3 684 km", "805 active days" dalam naratif dashboard).
- **Scope sengaja dihadkan** kat heading (global) + chip naratif dashboard — TAK retrofit semua 25 widget dashboard (rolling-stats, eddington, dll) sebab terlalu luas untuk 1 session, risiko tinggi tanpa test menyeluruh. Boleh extend lepas ni kalau user nak.
- Rebuild: `tailwindcss cli --minify` → docker build image → recreate container `app` je.
- Commit `dfc607960`, pushed.

**🐛 Jumpa isu baru masa verify — Dreeve "Render cache":**
- Lepas rebuild+recreate container, perubahan **TAK nampak** di browser walaupun fail/image dah betul. Punca: Dreeve ada cache HTML page sendiri (`app:cache:render:clear` command), keyed by app VERSION — sebab kita tak bump version (masih 5.9.1) bila buat custom build, Dreeve ingat takde apa berubah & terus serve HTML lama.
- **Fix:** run `docker compose exec app bin/console app:cache:render:clear` lepas setiap custom rebuild yang ubah template/CSS/JS. Dah masuk "Keputusan tetap" (checklist rebuild) di atas.

**⚠️ Isu cache LAIN (root cause known, accepted tradeoff):**
- Static asset URL (`css/dist/tailwind.min.css?v5.9.1`, `js/dist/app.min.js?v5.9.1`) guna cache-bust ikut **app version**, bukan content-hash. Version tak bergerak bila kita custom-build sendiri → browser & Cloudflare cache **1 tahun** (`immutable`) walaupun content dah tukar. **Ni akan ulang setiap kali** kita custom-build CSS/JS tanpa bump app version — accept as known tradeoff (single-user project, purge manual okay), tak worth effort tukar ke content-hash versioning dalam upstream Dreeve.

## 2026-11-25 — Fix bug: Theme toggle (Light/System/Dark) tak sync visual

User report: button Theme di profile dropdown "tak berfungsi seperti sepatutnya".

**Diagnosis (confirmed via test berulang kali di browser, localhost & live):**
- Theme sebenarnya **BERFUNGSI** — klik Light/Dark/System betul-betul tukar warna app & simpan ke `localStorage`.
- **Bug sebenar:** highlight (kotak oren) pada icon yang dipilih **tak sync** — lepas klik atau lepas reload, kadang tunjuk takde satu pun terpilih, kadang tunjuk pilihan lain dari yang sepatutnya. Punca: `public/js/layout/dark-mode.js` cuma set radio button `checked` **sekali sahaja** masa page load — tak refresh balik bila dropdown dibuka semula.
- Ni bug asal upstream Dreeve punya code, bukan sesuatu yang kita rosakkan masa rebrand.

**Fix:**
- `public/js/components/overlay/dropdown.js` — dispatch custom event `dropdown:opened` bila mana-mana popover dropdown dibuka.
- `public/js/layout/dark-mode.js` — extract logic sync checked state ke method `syncCheckedState()`, panggil balik setiap kali `dropdown:opened` event fired (bukan sekali je masa load).
- Rebuild: `webpack` (JS je, tak sentuh CSS/PHP) → `docker build` image `dreeve-custom:local` baru → `docker compose up -d --no-deps --force-recreate app` (elak kacau `daemon`/import, ikut pelajaran insiden container-recreate sebelum ni).
- **Verified fix** di `localhost:8080` (bypass Cloudflare cache): theme toggle sync betul lepas klik, lepas reopen dropdown, dan lepas full page reload — semua 3 skenario confirmed consistent.
- Commit `694fbf7b4`, pushed ke `origin/master`.

**Cloudflare CDN cache — SETTLE:**
- Punca awal: public URL serve app.min.js LAMA sebab cache-bust guna app version (`?v5.9.1`) bukan content-hash — version tak berubah, Cloudflare cache 1 tahun (`immutable`).
- User dah purge cache (Cloudflare dashboard → Caching → Purge Everything). **Confirmed via curl:** live `app.min.js` kini byte-for-byte sama dengan fail fixed tempatan (md5 match), `Age` header reset (fresh fetch dari origin).
- **Fully resolved** — tak perlu further action.

## 2026-11-24 — Round 3: pivot ke fork open-source + hosting settle

- **Strava subscription:** user dah ada subscription setahun — tak ada cost tambahan untuk API.
- **Pivot keputusan besar:** instead of build dari kosong, user nak **fork/adopt projek open-source sedia ada** dan customize untuk data dia, lepas tu tambah feature yang patut.
- **Hosting settle (override cadangan awal "private/password"):** web ni **public via shareable link** (senang nak send kat kawan) — bukan private/password-protected. Kena **responsive** — compatible view kat desktop & phone.
- Checked 2 kandidat base projek (license + stack confirmed):
  - **Dreeve** (dulu "Statistics for Strava") — PHP/Symfony, Docker, **AGPL-3.0**, 2.2k⭐, sangat lengkap (dashboard, monthly calendar, Eddington number, heatmap, gear, rewind, PWA, MCP server untuk Claude). AGPL = kalau share access ke orang lain lepas modify, kena sedia source code kat mereka (network copyleft) — tak masalah besar untuk personal project public repo.
  - **Runnr** — Next.js/TypeScript, Prisma, **MIT license**, PWA-capable, tapi lebih ringkas (tak ada Eddington/heatmap/calendar out-of-box), live demo di Vercel, hanya 1⭐ (kecil/kurang teruji).
- Belum settle: base projek mana nak fork (Dreeve vs Runnr), dan git workflow (proper GitHub fork vs copy code je).

## 2026-11-24 — Settle base projek + install skill Hallmark

- **Base projek untuk fork: Dreeve** (bukan Runnr) — dah ada semua feature yang dipilih (dashboard, calendar, Eddington number) + PWA + MCP server.
- **Git workflow: proper GitHub fork** — tak buat lagi (perlu akaun GitHub user bila nak push).
- Install skill **Hallmark** (nutlope/hallmark, 60.2k⭐, MIT) — anti-"AI slop" design skill, global di `~\.claude\skills\hallmark`. Security scan: Socket 0 alerts, Snyk Low Risk, tapi Gen risk assessment "Med Risk" (sebab ada browser automation/puppeteer capability) — install ni perlu approval explicit user sebab auto mode classifier sekat installer automatik pada mulanya.
- Nota: browser-based check Hallmark (`sloplint --render`) perlukan `npm i -g puppeteer-core` + Chrome — belum di-install, so static check je available buat masa ni.

## 2026-11-24 — Strava API Brand Guidelines dicatat

- User share Strava API Brand Guidelines rasmi (developers.strava.com/guidelines). Rules penuh dah masuk [CLAUDE.md](CLAUDE.md) section "Peraturan/arahan tetap projek".
- **Impact serta-merta:** nama Application yang diisi kat strava.com/settings/api tadi — `"My Strava Dashboard"` — ada perkataan "Strava" terus dalam nama, berisiko langgar rule "must not use the Strava name in your application name". **Cadangan: tukar nama** (contoh guna nama projek "Dreeve" sendiri, atau nama neutral lain), bukan "My Strava Dashboard". Boleh edit field tu di Strava settings bila-bila, tak perlu buat app baru.
- User dah create Strava API app: Client ID `300302`, Category "Performance", icon custom (assets/app-icon.png) dah diupload. **Nota: Application Name masih kena disemak/tukar** dari "My Strava Dashboard" ke nama neutral — belum confirm dah tukar ke belum.
- Strava app skrg "Standard Tier": 1 athlete, 200 req/15min, 2000/hari. Boleh "Upgrade" untuk naik ke 10 athlete/400 req kalau perlu nanti (tak perlu buat masa ni sebab single-player).

## 2026-11-24 — Fork Dreeve siap & pushed

- Confirm akaun GitHub user: **brodyn-dev**.
- `gh repo fork dreeveapp/dreeve --clone=false` → fork jadi di **github.com/brodyn-dev/dreeve**.
- Remote disetup dalam folder projek ni: `origin` = fork brodyn-dev, `upstream` = dreeveapp/dreeve asal (untuk pull update upstream lepas ni).
- Checkout `origin/master` → semua codebase Dreeve (PHP/Symfony) kini dalam folder projek ni, sekali dengan CLAUDE.md/PROGRESS.md/assets/ yang kita dah buat (tiada collision nama fail).
- Commit + push: CLAUDE.md, PROGRESS.md, assets/app-icon.png, skills-lock.json berjaya push ke `origin/master` (commit `cf69e7b01`).
- **`.env.local` dah dicipta** (kosong, placeholder) — fail ni **ignored by git** (dalam `.gitignore` sedia ada: `/.env.local`), tempat selamat untuk simpan STRAVA_CLIENT_ID/SECRET/REFRESH_TOKEN sebenar. User kena isi sendiri terus dalam fail (bukan hantar value kat chat).

## 2026-11-24 — Custom build SIAP: design baru dah LIVE di app sebenar

Sambung dari design direction yang approved — kali ni betul-betul apply ke app (bukan mockup je). Dilakukan masa Strava API block (daily rate limit), so zero risiko kacau import.

**Apa yang ditukar (source, bukan runtime config):**
- `public/css/tailwind.css` — `--color-primary: #F26722` → **`#E8552A`**, `--font-sans: Inter` → **`Manrope`**
- `public/css/theme/dark-mode.css` — `--color-primary-soft` (light mode) dikemaskini match warna baru
- `public/css/components/scroll-to.css` — hardcoded `rgba(242,103,34,...)` → `rgba(232,85,42,...)` (ni rupanya literal RGB decimal, bukan hex — Hallmark reminder: selalu grep format RGB jugak bila cari warna, bukan hex je)
- `public/js/features/maps/map-colors.js` — `PRIMARY_COLOR` (warna route/polyline map) ikut sama
- `templates/svg/badge/svg-dreeve-badge.html.twig` — embeddable badge SVG, semua icon stroke/fill
- `src/Application/PageMetadata/OpenGraphImageCanvas.php` — bar bawah gambar OG auto-generate (dulu literal `0xFC5200`, warna brand **Strava** — sengaja tukar ke warna kita sendiri, elak visual association dgn Strava)
- `templates/html/layout/app-shell.html.twig` — `theme-color` meta, + `<link>` Google Fonts Manrope
- `templates/html/navigation/top-nav-bar.html.twig` — buang `hidden md:block` pada subtitle (fix asal: subtitle sentiasa nampak di phone)

**Bug besar jumpa & fix (penting untuk masa depan):**
- `docker/app/docker-entrypoint.sh` dan `bin/console` ada **CRLF line ending** (dari checkout Windows) → rosakkan shebang line bila jalan dalam Linux container (`exec ... no such file or directory`, `env: can't execute 'php'`). **Punca**: git checkout di Windows convert LF→CRLF automatik untuk fail text (bukan isu dalam git history asal). **Fix jangka panjang**: tambah `.gitattributes` (`*.sh text eol=lf`, `bin/* text eol=lf`) supaya tak berulang.

**Cara build (sejak Dreeve ship sebagai published image, bukan build dari source):**
1. `npm install` (Node dah ada local, PHP/Composer takde)
2. `npx @tailwindcss/cli -i public/css/tailwind.css -o public/css/dist/tailwind.min.css --minify` (+ versi unminified)
3. `node_modules/.bin/webpack --config webpack.config.js`
4. `docker run --rm -v "$(pwd):/app" composer:2 install --no-dev --ignore-platform-req=ext-{bcmath,gd,intl,zstd}` (generate `vendor/` guna Docker, sebab PHP/Composer takde kat host)
5. `docker build -f docker/app/Dockerfile -t dreeve-custom:local .`
6. `deploy/docker-compose.yml`: tukar `image: robiningelbrecht/dreeve:latest` → **`image: dreeve-custom:local`** (app + daemon)
7. `docker compose up -d`

**Confirmed working:** local (`localhost:8080`) & public (`trainlog.brodynhq.com`) dua-dua HTTP 200, warna baru di CSS served, font Manrope loaded, subtitle navbar tiada `hidden` class lagi. Commit `08ac56830`, pushed.

**Belum/boleh buat lepas ni:**
- Backfill import masih tergantung (Strava daily limit) — retry lepas ~8am MYT
- Kalau Dreeve keluar versi baru (`dreeveapp/dreeve` upstream update), kena re-build image custom ni semula (bukan auto-update macam guna published image) — ingat proses di atas

## 2026-11-24 — Design direction APPROVED (belum apply ke app sebenar)

User tengok mockup (bukan app sebenar, Artifact preview je — [link mockup](https://claude.ai/artifact/MaYaLhgoSUXDdaWVMVhZRJ)) dan **approve** arah design ni untuk custom build nanti:

- **Mode:** Light (bukan dark asal Dreeve) — light mode sebenarnya **dah wujud** dalam app asal (toggle Settings → Theme), cuma kita nak custom palette lagi premium dari default-nya
- **Warna/accent:** Teruskan dengan **oren** (refine dari oren asal Dreeve, versi light: `#e8552a` atas latar putih/light neutral `#f3f4f6`) — bukan pilih Brass/Moss/Petrol yang dicadang
- **Font:** **Manrope** (body) + **Hanken Grotesk** (heading/nombor besar) — ganti Inter+Space Grotesk asal (yang rupanya "overused AI default" ikut Hallmark). Dua-dua Google Fonts, percuma
- **Nombor:** semua figure (stat card, chip jarak) guna `font-variant-numeric: tabular-nums` untuk digit align kemas
- **Layout/posisi/fungsi:** **TIDAK berubah langsung** — user explicit nak warna/font/feel je, bukan struktur

**Asas keputusan:** guna prinsip skill **Hallmark** (anti-AI-slop design, dah install global) — elak purple-blue gradient, elak "near-black+neon pop", elak font banned-list (Inter, Roboto, dll), guna 1 accent je + neutral dengan hue bias deliberate.

**Belum settle:** macam mana nak apply ni ke app SEBENAR. Ingat — kita run dari **published Docker image**, bukan build dari source. Untuk betul-betul ubah warna/font Dreeve, kena:
1. Edit `tokens`/Tailwind config + template yang relevan dalam fork kita
2. Switch `deploy/docker-compose.yml` dari `image:` ke `build:` (guna `docker/app/Dockerfile` yang dah ada dalam repo — tapi **tiada composer install/npm build step** dalam Dockerfile tu, kena figure out macam mana asset compile — mungkin kena tambah build stage sendiri)
3. Rebuild (anggaran 10-20 minit first time) — **buat ni lepas backfill import siap**, elak ulang insiden container-recreate-interrupt-import macam hari ni (3 kali berlaku)

**Next session:** teruskan guna panduan Hallmark penuh (bukan cuma prinsip manual) untuk custom build sebenar, lepas backfill 1034 aktiviti siap (cron 2:30am patut dah selesaikan baki).

## 2026-11-24 — Fix APP_URL untuk WhatsApp/social link preview

- User nak share link `/dashboard` kat WhatsApp, tanya pasal preview (title/image).
- **Jumpa bug:** `og:url` tunjuk `http://localhost:8080/dashboard` (salah) sebab `APP_URL` dalam `deploy/.env` masih localhost dari setup awal. **Fixed** → `APP_URL=https://trainlog.brodynhq.com`, container `app`+`daemon` di-recreate (selamat, tiada import aktif waktu tu — jam 9:46 malam, cron baru 2:30 pagi).
- **Confirmed:** `og:description` auto-personalized dengan baik — `"Hafizz Dzulkifli · 646 activities · 2,689 km · 648 h"` (dari `PageMetadataRenderer.php`, cache-aware).
- **Nota penting:** sistem auto-generate OG image (avatar+nama+stats, 1200×630) **wujud** dalam Dreeve, tapi **cuma wired untuk route `/activities/{id}` & `/activities/collections/{id}`** — bukan `/dashboard`. Share link `/dashboard` takkan ada gambar preview; share link satu aktiviti individu akan ada.
- **Belum settle (optional, rendah prioriti):** Strava API app punya "Authorization Callback Domain" masih `localhost` — tak masalah buat masa ni (refresh token dah ada, tak perlu redo OAuth), tapi kalau perlu reconnect Strava suatu hari nanti, kena tukar setting tu ke `brodynhq.com` dulu (ikut APP_URL baru).

## 2026-11-24 — Backfill import: BELUM siap (kena Strava DAILY rate limit, bukan "habis")

- User lari petang/malam ni → run manual import, aktiviti baru terus masuk (1034→1035 total Strava).
- Run seterusnya lompat 646→876/1035, lepas tu run #3 "0 aktiviti baru, 11 saat" — **mulanya saya silap sangka ni maksud backlog dah habis**. Betul-betul check log penuh: sebenarnya kena **"You reached the daily Strava API rate limit. You will need to import the rest of your data tomorrow"** — run tu terus abort awal, bukan scan habis.
- **Status sebenar:** 876/1035 (baki ~159 lagi belum masuk), block oleh Strava daily quota (bukan 15-min window biasa).
- **Nota penting untuk esok:** had harian Strava biasanya reset ~tengah malam UTC (~8 pagi waktu Malaysia). Cron `30 2 * * *` (2:30 pagi MYT = ~18:30 UTC hari sebelum) **kemungkinan masih kena block** sebab belum sempat reset lagi waktu tu. Kalau macam tu, tak rosak apa-apa — tunggu lepas ~8 pagi MYT, retry manual (`docker compose exec app bin/console app:import:strava`) patut berjaya sambung baki.

## 2026-11-24 — Penutup sesi: semua clear, sistem OK

**Status akhir sesi ni:**
- ✅ 3 container Docker jalan: `dreeve` (healthy), `dreeve-daemon` (healthy), `dreeve-cloudflared`
- ✅ Public URL **https://trainlog.brodynhq.com/dashboard** — confirmed HTTP 200 (external curl)
- ✅ Local URL **http://localhost:8080/dashboard** — confirmed HTTP 200
- ✅ Git: working tree clean, semua commit pushed ke `origin/master` (github.com/brodyn-dev/hafizz-training-log), tiada unpushed changes
- ✅ Secrets selamat: `deploy/.env` (Strava Client ID/Secret/Refresh Token, Cloudflare Tunnel token, admin password hash, APP_SECRET) confirmed **gitignored**, tak pernah masuk git history
- ⏳ Backfill import ~600+/1034 aktiviti — baki akan sambung **automatik** via scheduled cron (`30 2 * * *`, 2:30 pagi) — tak perlu buat apa-apa

**Untuk sambung kerja lepas ni (chat baru pun boleh):**
1. Baca PROGRESS.md ni dari atas (CLAUDE.md dah arahkan macam tu)
2. Check `docker ps` — patut semua 3 container masih "Up" (kalau laptop/Docker Desktop tak dimatikan)
3. Check progress import kalau nak tahu dah berapa banyak masuk (`docker compose exec app bin/console` ada command relevant, atau tengok terus di dashboard "Activities" count)
4. Benda yang belum settle/boleh explore lepas ni: custom UI/design (Hallmark), tambah Garmin connector (kalau nak), rename nama fail assets/app-icon.png jadi lebih descriptive, consider domain `nadianalytics.com` ke tidak untuk projek lain

## 2026-11-24 — Dreeve berjaya jalan (containers healthy)

- Docker Desktop install berjaya (WSL2 backend, All-users install). Sempat jumpa isu "WSL needs updating" → fix dengan `wsl --update`, restart Docker Desktop app.
- `docker compose up -d` di `deploy/` berjaya — container `dreeve` & `dreeve-daemon` status **healthy**.
- **Nota penting (nearly tersilap):** generate `ADMIN_PASSWORD_HASH` guna `echo "<password>" | docker compose exec -T app bin/console security:hash-password --no-interaction -` (bukan interactive prompt — ada isu `stty`/hidden-input dalam container Alpine). User accidentally generate hash guna password contoh yang saya bagi dulu (`PasswordAwak123`) — **dibetulkan**, generate semula dengan password sebenar.
- **Bug ditangkap & dibetulkan:** hash password yang diisi ke `.env` **tak di-wrap dalam single quote** pada percubaan pertama → Docker Compose interpolate `$` dalam hash jadi variable (`"RIMAkS" variable is not set` warning) → hash jadi corrupt. Dibetulkan dengan wrap `ADMIN_PASSWORD_HASH='...'` — recreate container, warning hilang.
- `curl localhost:8080` → HTTP 302 (redirect ke login page) — app jalan betul.
- **Update:** Login admin + Strava OAuth flow berjaya — "You're connected". Refresh token sebenar dah diisi ke `deploy/.env`, container di-restart, healthy.
- **Update:** Import run #1 siap — 250/1034 aktiviti imported, 0 error/skip, exit code 0 (~46 min, kena rate-limit breather sekali). Import jalan dalam batch (ikut rate limit Strava), bukan semua sekali — kena run `app:import:strava` berulang kali, atau setup auto-schedule di admin panel (**Settings > Scheduled actions**, stravaApi mode). Import run #2 sedang jalan di background.
- **Next:** teruskan run import sampai 1034/1034, setup scheduled action untuk auto-import, check map visibility setting di strava.com/settings/privacy.
- **Update branding (selesai):** "App subtitle" (Settings → Appearance) diisi **"Hafizz's Training Log"** — keluar public di navbar ("Dreeve | Hafizz's Training Log"), tak perlu login untuk nampak. Profile picture URL (Settings → General) diisi dengan URL foto Strava (`https://dgalywyvr863hv.cloudfront.net/pictures/athletes/24457623/10602771/4/large.jpg`) — confirmed berjaya save.
- **Update import:** batch #2 jalan — 416/1034 aktiviti (ikut dashboard "Activities 416"), masih proceed ikut rate limit Strava.

## 2026-11-24 — Hosting siap! Public URL jalan

- Subdomain final settle: **`trainlog.brodynhq.com`** (brainstorm: training→gains→grind [reject, nama Grindr]→trainlog, padan dengan nama app Strava "Hafizz Training Log").
- Service `cloudflared` ditambah ke `deploy/docker-compose.yml`, token di `deploy/.env` (`CLOUDFLARE_TUNNEL_TOKEN`, gitignored).
- User buat tunnel "dreeve-trainlog" di Cloudflare Zero Trust dashboard sendiri (Networking → Tunnels → Create Tunnel → Docker), copy token, docker compose up -d.
- Nota: masa `docker compose up -d` untuk start cloudflared, container `app` ter-**recreate**, sebabkan import batch #3 yang sedang jalan kena SIGKILL (exit 137). Di-resume semula — Dreeve resumable by design, tak ada data loss.
- Route ditambah di Cloudflare: Published application, hostname `trainlog.brodynhq.com` → Service URL `http://app:8080`. DNS CNAME auto-created oleh Cloudflare.
- **Confirmed public & jalan:** `curl https://trainlog.brodynhq.com/dashboard` dan `http://` versi dua-dua return **HTTP 200** dari luar. SSL automatik dari Cloudflare.
- **Scheduled actions diaktifkan:** "Import Strava data" (cron `30 2 * * *`, daily 2:30am) di-tick & save di Admin → Settings → Scheduled actions. Daemon container di-restart (`docker compose restart daemon` je, bukan `up -d`, supaya tak ganggu import manual yang masih jalan di container `app`). Lepas ni, aktiviti baru akan auto-import setiap hari tanpa perlu run command manual.
- ⚠️ Tunnel token sempat ter-paste dalam chat — token **dah di-rotate** di Cloudflare dashboard. Nota teknikal: lepas rotate, Overview page Cloudflare tak terus tunjuk token baru — kena klik "Add a replica" untuk bukak balik screen install (pilih OS "Docker") yang papar token semasa.
- **Pelajaran penting (lock mutex + docker recreate):**
  - `docker compose up -d` (tanpa `--no-deps`) boleh **recreate container `app`** walaupun kita cuma nak ubah service lain (contoh `cloudflared`) — ini SIGKILL proses `docker compose exec app ...` yang sedang jalan (import). Guna `docker compose up -d --no-deps --force-recreate <service>` untuk elak ni.
  - `docker compose restart daemon` (walaupun tak recreate container `app`) pun boleh sebabkan import gagal dengan error **"Cannot heartbeat: lock importData does not exist"** — rupanya lock mutex import dikongsi/reset bila daemon restart. Import kena di-resume manual lepas ni (resumable by design, takde data hilang, cuma kena re-run).
  - Import ter-interrupt 3 kali sepanjang proses (recreate app, restart daemon, recreate app lagi semasa fix token) — setiap kali resume semula dari mana ia berhenti (591 → terus) tanpa masalah.
  - **Root cause lock mechanism (confirmed dari source `Mutex.php`):** lock import disimpan dalam DB table `KeyValue` dengan heartbeat timestamp, auto-expire (jadi "stale") lepas **20 minit** (`STALE_THRESHOLD_IN_SECONDS = 1200`) tanpa heartbeat. Bila proses import kena SIGKILL (container recreate), `register_shutdown_function` yang patut release lock **tak sempat jalan**, so lock tertinggal "hidup" sampai 20 minit. Percubaan resume serta-merta lepas SIGKILL akan dapat mesej **"Postponing Strava import, another process is importing data"** — ni **expected & self-healing**, bukan error — tunggu ~20 minit dari interruption terakhir, retry akan jalan normal. Tak perlu manual clear apa-apa.
  - **Keputusan:** 2 percubaan retry manual lepas interruption masih kena "Postponing" (lock belum stale). Decide **biar cron auto-import (2:30am) handle** sambungan backfill — time tu lock dah pasti stale, tak perlu polling/retry manual lagi malam ni.

## 2026-11-24 — Status semasa: tunggu restart lepas install Docker Desktop

- User tengah install **Docker Desktop** (All-users installation, WSL 2 backend, tanpa Windows Containers) — installer berjaya lepas enable "Virtual Machine Platform". User akan **restart laptop** sekarang.
- **NEXT STEP lepas restart:**
  1. Buka Docker Desktop sekali (first-run setup, biar dia settle)
  2. Verify Docker jalan: `docker --version` / `docker compose version`
  3. Isi `deploy/.env` — `STRAVA_CLIENT_ID` + `STRAVA_CLIENT_SECRET` (dari strava.com/settings/api, app "Hafizz Training Log", Client ID = `300302`). **Jangan isi `STRAVA_REFRESH_TOKEN`** — biar `replace-me`.
  4. `cd deploy && docker compose up -d`
  5. Generate admin password hash: `docker compose exec app bin/console security:hash-password` → masukkan hasil ke `ADMIN_PASSWORD_HASH` dalam `deploy/.env` (ingat: kalau ada `$` dalam hash, guna single-quote atau double setiap `$` — rujuk docs/getting-started/installation.mdx)
  6. `docker compose up -d` sekali lagi (recreate container untuk apply .env baru)
  7. Buka `http://localhost:8080` → login admin → ikut OAuth flow Strava (first-launch) untuk dapat refresh token sebenar
  8. Check Strava privacy setting (strava.com/settings/privacy) — "Hide your activity maps from others completely" kena OFF
  9. Run import: `docker compose exec app bin/console app:import:strava`
- Semua fail setup (docker-compose.yml, .gitignore) dah commit & push ke fork. `deploy/.env` sengaja TAK commit (gitignored, ada secret).

## 2026-11-24 — Betulkan approach deployment (koreksi penting)

- **Koreksi:** `.env.local` di root repo (yang kita buat awal) **salah konteks** — tu untuk contributor Dreeve run test suite/dev dari source, bukan untuk deploy/run app sebenar. Dah **dibuang**.
- **Cara betul (ikut docs/src/content/docs/getting-started/installation.mdx):** Dreeve dijalankan dari **published Docker image** (`robiningelbrecht/dreeve:latest`), bukan build dari source kita punya. Fork `hafizz-training-log` tetap berguna untuk **customize code** lepas ni, tapi untuk run & guna app, tak perlu build dari source.
- Setup baru kat folder **`deploy/`** (dalam projek ni, tapi berasingan logic dari source Dreeve):
  - `deploy/docker-compose.yml` — dari template rasmi (2 container: `app` + `daemon`, port 8080)
  - `deploy/.env` — **gitignored**, dah isi `IMPORT_MODE=stravaApi`, `APP_URL=http://localhost:8080`, `TZ=Asia/Kuala_Lumpur`, `APP_SECRET` (random generated). **Tinggal isi:** `STRAVA_CLIENT_ID`, `STRAVA_CLIENT_SECRET` (dari strava.com/settings/api), dan `ADMIN_PASSWORD_HASH` (generate lepas container jalan kali pertama).
  - ⚠️ **PENTING:** `STRAVA_REFRESH_TOKEN` — JANGAN guna value "Refresh Token" yang Strava settings page tunjuk (confirmed dari docs: "tak akan jalan"). Biar `replace-me` — token sebenar diperoleh lepas buat OAuth flow kat `localhost:8080` first-launch.
  - Authorization Callback Domain kat Strava settings (`localhost`, tanpa port) — **dah betul** ikut requirement docs ("Do not include a port number").
  - Nota tambahan dari docs: check Strava privacy setting (strava.com/settings/privacy) — "Hide your activity maps from others completely" kena **OFF** supaya map aktiviti boleh nampak dalam Dreeve.
- `.gitignore` ditambah: `/deploy/.env`, `/deploy/build`, `/deploy/storage`, `/deploy/watch`, `/deploy/backups`.
- **Blocker semasa: Docker Desktop TAK installed** kat laptop ni (`docker` command not found, Docker Desktop.exe pun takde). Kena install dulu sebelum boleh `docker compose up -d`. Prerequisite rasmi Dreeve: Docker + Docker Compose je (boleh guna fail aktiviti .fit/.gpx/.tcx sebagai alternatif kalau tak nak guna Strava API pun, tapi kita dah pilih stravaApi mode).
- Strava API Application di-rename ke **"Hafizz Training Log"** (compliant — tiada perkataan "Strava" dalam nama). Nota: ni nama OAuth app je, berlainan dari nama software "Dreeve" (engine/codebase) — tak perlu match.
- Repo GitHub di-rename dari `brodyn-dev/dreeve` → **`brodyn-dev/hafizz-training-log`**. Confirmed fork relationship dengan `dreeveapp/dreeve` (upstream) masih intact lepas rename. Local remote `origin` URL dah disync.

## 2026-11-24 — Semua skill dijadikan global

- User nak guna `grill-me`, `grilling`, `grill-with-docs`, `no-ai-slop` untuk **semua projek depan**, bukan Strava je — reinstall semua dengan `-g` ke `~\.claude\skills\`.
- Buang copy project-local (`.claude/skills/` dalam folder Strava ni) sebab dah redundant dengan global.
- **Sekarang semua 5 skill (grill-me, grilling, grill-with-docs, no-ai-slop, hallmark) global** — available di semua projek/session Claude Code user.

## 2026-11-24 — Round 1 grilling settle (semua "yes")

- **Skop pengguna:** single-player — untuk user sendiri je, tak buka untuk orang lain log in.
- **Apa "progress" bermaksud:** dashboard umum (jarak/pace/elevation ikut bulan/tahun) + goal tracker khusus.
- **Tech stack:** Next.js (full-stack, satu codebase).
- **Data storage:** simpan dalam DB sendiri (SQLite/Postgres) — bukan tarik live setiap kali.
- **Hosting:** deploy public tapi private/password-protected (boleh check dari phone).
- Skill `grill-me`, `grilling`, `grill-with-docs`, `no-ai-slop` di-install ke `.claude/skills/` untuk bantu scoping & writing projek ni.
- Research projek Strava tracker sedia ada (Statistics for Strava/Dreeve, Runnr, zest, Goal Visualizer, Endurain) siap. Table stakes: dashboard, route map (Leaflet), gear tracking, PR/best-effort, calendar/monthly view, distance-over-time chart. Differentiator idea: Eddington number, geo heatmap semua route, Rewind year-in-review, race time prediction.
- **FAKTA PENTING (disahkan via web search 2026-11-24):** Strava API dah jadi paid sejak pertengahan 2026 — Standard tier (≤10 athlete, cukup untuk single-player) kena **subscription Strava ~$11.99/bulan atau $79.99/tahun**. Existing developer pun kena subscribe lepas 30 Jun 2026. Club endpoints dibuang, Explore Segments dihadkan ke Extended Access je. Ni cost real yang user kena confirm terima sebelum teruskan dengan Strava API langsung.

## 2026-11-24 — Projek baru mula

- Folder projek baru dicipta, kosong (tak ada code lagi).
- Setup awal: CLAUDE.md + PROGRESS.md dicipta.
- Git repo di-init local (belum ada remote — tunggu user ready nak push).
- Tujuan projek belum ditentukan lagi (user belum specify sama ada ni analisis data Strava peribadi, integrasi API untuk Nadi Analytics, atau lain-lain). Update section ni bila dah jelas.

### Next steps (sejarah, dah settle)
- Tentukan skop/tujuan sebenar projek. → settle: fork Dreeve.
- Mula struktur code bila skop dah jelas. → settle: lihat entri lepas ni.
