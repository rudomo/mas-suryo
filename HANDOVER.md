# MAS SURYO Inventory App — Project Handoff (v14)

> v14 = v13 reconciled against the real repo at `3d24e49` (2026-12-15). Changes vs v13 are marked **[v14]**. **[v14] The git history was reset** (10 commits, first is "restart"); all SHAs in v13 no longer exist.

## 1. Environment & Stack

- **Repo:** `github.com/rudomo/mas-suryo` (Windows/Laragon, `pnpm` + Vite+, `npm run dev`; both `package-lock.json` and `pnpm-lock.yaml` committed, plus `pnpm-workspace.yaml`).
- **Git State:**
    - **[v14]** Latest verified commit: `3d24e49` ("kondisi in gudang frnt"). Recent: `c09be69`, `fe2e7d1`, `537cd47`, `48755ce`, `139de81`, `d1f78f9`, `dfcaac0`, `7e81519` ("clean up"), `8985659` ("restart"). 10 commits total; do not look for older SHAs.
    - **[v14]** The temporary `dd(...)` in `KeycloakController::callback` and the duplicated `/** Normal login ... */` docblock are gone. `grep -rn "dd(" app` prints nothing.
    - `scanner-log-stok.patch` is applied and gone from the repo.
- **Stack:** Laravel 13 (`^13.17`), Inertia v3, Svelte 5 (TS), Tailwind v4, `shadcn-svelte` (`ui/` on `bits-ui`), Wayfinder (`@/routes/...`, `@/actions/...`, gitignored), `spatie/laravel-permission`, `laravel/socialite` + `socialiteproviders/keycloak`, Fortify (no features), `barryvdh/laravel-dompdf` (BAST PDF), `phpoffice/phpword` `^1.4` (kehilangan `.docx`, needs PHP `zip`), `pdfjs-dist` `^6` (legacy build), `barcode-detector` 3.2.5 (pinned) + `zxing-wasm` 3.1.8 (pinned, WASM reader loaded in `lib/kodeScan.ts`) + `@svelte-put/qr`, fonts via `@fontsource-variable/inter` + `jetbrains-mono`.
    - Also present: `laravel/chisel`; dev: `larastan`, `pest` 5, `pint`, `boost`, `pao`, `debugbar`, `sail`. Tooling files tracked: `.opencode/`, `.jsbeautifyrc`.
    - Scripts: `npm run check` = `vp check` (lint/format), `npm run types:check` = `svelte-check`. `composer test` = `pint --test` + `phpstan` + `artisan test`; `composer ci:check` = npm check + types:check + `@test` (GitHub Actions runs it, PHP 8.4 / Node 22).
- **DB & Config:** MySQL (migrations skip `CHECK` on SQLite). Mockups in `public/template/` (`public/DOCS` is gitignored, local-only). Models, migrations, and enums are the source of truth. `config/bast.php`: `penerbit` (`BAST_PENERBIT`, default `"Dinas Komunikasi, Informatika dan Statistik"`), `kota` (`BAST_KOTA`, default `"Ponorogo"`), `teks.penyerahan|penarikan.pembuka|penutup` (paragraph HTML used by `BastPdfService`). Timezone: `Asia/Jakarta` (`APP_TIMEZONE`).
    - **[v14]** `.env.example` now lists `KEYCLOAK_CLIENT_ID`, `KEYCLOAK_CLIENT_SECRET`, `KEYCLOAK_REDIRECT_URI`, `KEYCLOAK_BASE_URL`, `KEYCLOAK_REALM`, `AUTH_PASSWORD_LOGIN`, `BAST_PENERBIT`, `BAST_KOTA`, `APP_TIMEZONE`, and defaults to `DB_CONNECTION=mysql`. Note: `.env.example` sets `AUTH_PASSWORD_LOGIN=true`, while the code default (`config/auth.php`) is `false`.

---

## 2. Start-of-Chat Checklist (Execute First)

1. **Sync Repo:** Ask if latest changes are pushed before cloning/reading. Clone/pull, run `git log --oneline -3`, and run `grep -rn "dd(" app` — must print nothing.
2. **Check `.gitignore`:** **[v14]** Still missing `/storage/tinker-*.php` (only `/storage/tinker.test.php` is ignored). Ask if it was added below `/storage/tinker.test.php`; remind if not.
3. **Prior Work Done/Tested:** Hilang/Ditemukan flow, kehilangan `.docx` (Step 6b), BAST PDF (Stage 7), QR scanner (Stage 10), **[v14]** kode format validation (10b), habis-pakai scan opens stock dialog (10c), PIC portal BAST list/download (Stage 11), Pasang Alat shortcut in Gudang (Stage 12) and Ubah Kondisi in Gudang are complete — only inspect if issues arise.
4. **Plan Next Stage:** Ask open questions for the target stage (Sections 5 & 6), present a plan, and wait for **"go"** before coding.

---

## 3. AI Workflow & Coding Rules

### Process & Environment

- Reply in English. Ask questions first (a few at a time, with recommendations) before assuming, writing code, or adding/changing files. Never guess repo contents; ask if pushed, then read actual files.
- Always send a plan and wait for **"go"** before coding. Work in small steps (`plan` -> `"go"` -> `code` -> `user tests` -> `next`). Larger features: backend first -> user pushes -> frontend. Remind user to push after backend steps and before new stages.
- Remind user to restart `npm run dev` after route/controller additions/removals or `svelte.config.js` edits, and to restart Laragon if PHP serves stale code. User runs `npm run types:check` manually.

### Code Delivery & `.patch` Workflow

- Wrap all code in fenced blocks (never inline in prose). Label as `create new`, `replace`, `add`, or `edit`.
- **1–3 edit blocks:** Show only new/replacement blocks with locations (group adjacent edits to stay `<= 3` blocks; put new logic in new classes; user formats with Prettier/custom icons/`Auth::user()`).
- **> 3 blocks:** Read latest repo file and output full-file replacement.
- **Large file with small edits:** Deliver `.patch` file via `present_files`.
- **`.patch` steps:** Ask if previous patch was pushed -> edit scratch clone -> `git diff > name.patch` -> verify on fresh clone with `git apply --check` -> compile edited `.svelte` files (`npm i svelte@5` in temp dir, `compile()` from `svelte/compiler`; Svelte 5 compiles `lang="ts"` natively, no transpile step needed) -> run `php -l` on edited PHP. Instruct user: `git apply --check name.patch`, `git apply name.patch` (fallback `--ignore-whitespace`), then delete patch.
- End every code response with added/removed/changed files and a **"To test"** list. Provide creation commands: `php artisan make:...` for Laravel files, `type nul > path\to\file` (Windows backslashes) for `.svelte`/`.ts`/config/tinker files.

### Sandbox & Tinker Verification

- Sandbox lacks `vendor`, `node_modules`, and Packagist access (cannot run tests, tinker, `types:check`, Blade, dompdf). Install PHP CLI (`apt-get update && apt-get install -y php-cli`) to run `php -l` on modified PHP/tinker files in a scratch copy before replying. `apt-get update` must run first or the install silently fails; `git clone` of the repo works from the sandbox.
- Verification scripts: `storage/tinker-<name>.php` (`php artisan tinker storage/tinker-<name>.php`). Wrap in `DB::beginTransaction() ... try { ... } finally { DB::rollBack(); }`, print `OK`/`GAGAL`, end by printing `DB::transactionLevel()` (must be `0`). Existing local scripts (not in repo): `tinker-surat-kehilangan.php`, `tinker-pdf-bast.php`.
- **Tinker rules:** Use `\Illuminate\Support\Facades\Storage::fake('local')`; use FQCNs (no `use`); `Schema::disableForeignKeyConstraints()` for fake rows; catch `DistribusiException` for expected refusals and print unexpected exceptions as `!!`; `pasang` requires `Baik` devices (not `Rusak`); use `==` for DB IDs; cast integer-like array keys (e.g., `'405'`) to string before validation; note `afterCommit` file deletions won't show post-rollback.
- **Tinker dev data:** User ID `1` (admin/petugas), PIC ID `11`, PD ID `16` (set `kode_surat = '405.10'` in tx if empty), 3–4 `Baik` gudang devices + 1 extra. Closing BAST via `forceFill` needs `file_path`, `file_nama`, `file_mime`, `file_ukuran` (`basts_closed_check`). Fake `Bast::query()->create([...])` needs `tipe`, `nomor_bast`, `nomor_sementara`, `perangkat_daerah_id`, `pic_id`, `user_id`, `tanggal`, `tempat`, `pihak_dua_nama`, `perangkat_daerah_nama`.
- **Automated tests:** `tests/` holds only the starter-kit Pest tests (auth, dashboard, profile/settings, example). No domain tests exist (BAST, distribusi, hilang, stok, PIC portal); tinker scripts remain the only verification for those. `RefreshDatabase` runs on in-memory SQLite, which skips the MySQL `CHECK` constraints.

### Stack Conventions & Gotchas

- **PHP/SQL:** Single quotes in PHP (Pint); `new class () extends Migration`; remove unused imports; import controllers with `use` in `routes/web.php`. SQL `CHECK`: use `COALESCE(aktif, 0) = 1` (since `NULL` passes `CHECK`). **[v14]** Keep `use` statements alphabetical (Pint `ordered_imports`): the `KodeAsetFormat` import in `PerangkatRequest`/`HabisPakaiRequest` and `JsonResponse` in `PerangkatTerpasangController` are out of order.
- **Svelte 5 / UI:** Double quotes in `.svelte`/`.ts`. Do not edit `ui/` unless necessary. `state_referenced_locally` is suppressed in `svelte.config.js`. Rebind narrowed nullable props/states inside `{#snippet children(...)}` via `{@const target = x}` inside `{#if}` or use optional chaining. Do not spread wide `HTMLInputAttributes` onto `ui/input`. Wrap non-`open` props in `untrack(...)` inside `$effect`.
- **bits-ui & Alerts:** Use `{#snippet child({ props })}` + `{...props}` (no `asChild`). `Button` passes `href`, `target`, `rel`. Direct non-title/description children in `Alert` need `class="col-start-2 justify-self-start"`.
- **Scan Buttons & `SearchableSelect`:** `Button` has `active:not-aria-[haspopup]:translate-y-px`—on small in-field buttons, override with `active:not-aria-[haspopup]:translate-y-0` (exact variant stack so `twMerge` replaces it) and center via `absolute inset-y-0 right-... flex items-center` (never `-translate-y-1/2`). `SearchableSelect` renders in the top layer; its `actions` snippet wrapper closes the popover on `pointerdown` before opening scan dialogs.
- **Icons (`@lucide/svelte/icons/<name>`):** Every dropdown item needs an icon. Ask before adding new icons:
    - Edit: `Pencil`
    - Hapus: `Trash2` (`variant="destructive"`; Gudang uses `Trash`)
    - Lihat: `Eye`
    - Lihat Barang: `Package`
    - Tarik: `corner-up-left` (`Tarik`)
    - Ubah Kondisi / Ganti Berkas: `RefreshCw`
    - Upload: `Plus` / `Upload`
    - Selesaikan: `Check`
    - Hilang: `PackageX`
    - Ditemukan: `PackageCheck`
    - Scan: `ScanLine`
    - Unduh Surat / Cetak PDF: `file-down` (imported as `FileText`)
    - **[v14]** Pasang Alat: `InstallDevice` (custom icon)
- **Forms & Errors:** Use Inertia `<Form {...Controller.method.form(id)}>` for simple forms; `router.post` with `forceFormData` for files/nested arrays. Join multi-line service errors with `"\n"` under one key and render with `whitespace-pre-line`. Error keys: `pasang`, `bast`, `bast_blokir`, `terpasang`, `tarik`, `penarikan`, `hilang`, `ditemukan`, `nomor_surat`, `tambah_perangkat`, `hapus_perangkat`, **[v14]** `kondisi` (Gudang Ubah Kondisi). `bast_blokir` is thrown by `BastFileController::gagal()` for `BastBelumBisaSelesaiException`; `penarikan` is only used by `PenarikanController@hapusItem` (unused route, see Cleanup).
- **Tables & Cards:** Desktop (`lg:block`, BAST detail `md:block`) uses `<Table class="table-fixed">`, `%` widths (`w-16` for Aksi), `px-3 whitespace-normal`, `[overflow-wrap:anywhere]` on IDs, `title` tooltips on truncated names, `whitespace-normal` badges, `overflow-hidden` wrapper. Mobile (`< lg`) uses `rounded-2xl border bg-card p-3 shadow-xs` cards: `<button aria-expanded>` toggles single `expandedId` showing name, subtitle, badge; Aksi menu sits outside button; details in `<dl class="mt-3 grid gap-2.5 border-t pt-3 text-xs">`. BAST list shares one `rowActions` snippet across desktop/mobile.
- **Pages & Dialogs:** `<script module lang="ts"> export const layout = { breadcrumbs: [...] } </script>` (unique `href`s) + `<AppHead title="..." />`. Server-side pagination/sorting/filtering via `router.get` debounced 300ms, resetting to page 1 on filter/sort. Long dialogs: `max-h-[calc(100dvh-2rem)] grid-rows-[auto_minmax(0,1fr)] sm:max-w-2xl`, scrollable body `-m-1 min-h-0 flex-1 space-y-4 overflow-y-auto p-1`, fixed `DialogFooter`. Self-loading dialogs fetch JSON on open with load token, spinner, and error state.
- **SoftDeletes:** `Barang`, `BarangHabisPakai`, `Pic`, `PerangkatDaerah` only. **Not** on `Bast`, `DistribusiBarang`, `PicInvite`, `PerubahanPerangkat`, `BarangHilang`.
- **Layouts:** `app.ts` picks layout by page name: `Welcome` and `master/PrintLabelSheet` none; `pic_portal/*` `PicPortalLayout`; `pic_invite/*` `PicInviteLayout`; `auth/*` `AuthLayout`; `settings/*` `[AppLayout, SettingsLayout]`; everything else `AppLayout`.

---

## 4. Architecture & Domain Rules (Settled)

### Auth, Roles & Permissions

- **Auth:** Keycloak/Kisara only in production (`AUTH_PASSWORD_LOGIN` false by code default; with it false Fortify's `authenticateUsing` always returns `null`); syncs `name`, `email`, `keycloak_skpd`. User/PIC name, NIP, and jabatan are read-only (snapshotted into BASTs). `User` hides `keycloak_id`, so sharing the user via Inertia does not leak it.
- **PICs:** Admin invite links (1–7 days, default 3). One active PIC per user matching Keycloak `skpd` (`PerangkatDaerah::namesMatch()`). Changing PDs soft-deletes old `pics` row; PICs referenced by a BAST cannot be deleted. PIC-only users are confined to `/pic` (`ConfinePicUsers`: role `pic` without `admin`/`teknisi`).
- **Roles (`RolesAndPermissionsSeeder`):**
    - `admin`: All (`Gate::before`).
    - `teknisi`: `barang.view|create|update`, `habis_pakai.view|create|update`, `stok.record`, `distribusi.view|create|update|delete|print`, `bast.view|update|close|delete_draft|print|reupload`, `perangkat_daerah.view` (read-only), `pic.view|invite|revoke_invite`, `kode.print`, `master.view|create|update`, `riwayat_kondisi.view`, `hilang.view|record`. Lacks all `.delete` (except `distribusi.delete`, `bast.delete_draft`), `perangkat_daerah.create|update`, `kode.manage_format`, `bast.file_log`, `bast.view_own`, `hilang.update`, `users.manage`, `roles.manage`. **[v14]** `distribusi.print` is now granted.
    - **[v14]** `pic`: `bast.view_own` only (`PIC_PERMISSIONS`).
    - **Seeded but not enforced anywhere (last checked v13):** `stok.delete`, `users.manage`, `roles.manage`; `riwayat_kondisi.view` appears only in a commented-out menu item. `distribusi.print` enforcement not re-checked. Treat as reserved for the Backlog pages.
    - `DatabaseSeeder` creates a dev user (`suryo@ponorogo.go.id`, password `123`) and `RolesAndPermissionsSeeder` makes `User::first()` admin. It does **not** call `PerangkatDaerahSeeder`; run that seeder separately (reads `database/seeders/data/perangkat_daerah.csv`, idempotent).

### Data Model & Lifecycle

- **Tables:**
    - `basts`: `tipe` (`penyerahan`, `penarikan`, `kehilangan`), `nomor_bast` (unique), `nomor_sementara` (bool), `nomor_urut` (unused `NULL`), `closed_at`/`closed_by` (non-fillable, `forceFill`). `Bast::booted()` blocks deletion and updates on closed BASTs except file columns. Snapshots: `pihak_satu_*` (technician, `NULL` for kehilangan), `pihak_dua_*` (PIC).
    - `distribusi_barangs`: Device stay at PD (`aktif = 1` open, `NULL` closed; unique `(barang_id, aktif)`). `kondisi_serah_id` immutable. Closed stays require `bast_kembali_id`, `tanggal_kembali`, `kondisi_kembali_id`. `bast_tarik_id` links an open stay to its draft/terunggah penarikan.
    - `riwayat_kondisis`: Append-only condition log (`distribusi_barang_id` optional; `perangkat_daerah_id` `NULL` = gudang; `catatan`).
    - `perubahan_perangkats`: Append-only audit log (`ubah`, `hapus_item`, `hapus_bast`, `temukan_draft`).
    - `barang_hilangs`: Loss records (`aktif = 1` missing, `NULL` found; unique `(barang_id, aktif)`), stores copied `lokasi` and optional `kronologi`.
    - `perangkat_daerahs`: `kode_perangkat_daerah`, `kode_surat`, `alamat`, `website`, `email`, `telepon`.
    - `barangs.kode` (required, unique, max 50) & `barang_habis_pakais.kode` (nullable, unique, max 50): Asset QR kode. `UniqueKodeAset` enforces uniqueness across both tables (including soft-deleted). `KodeFormat` generates kodes (`{t:...}` allows letters, digits, `.`, `/`, `-`, `_`; `pemisah` defaults to `.`).
    - **[v14]** `App\Rules\KodeAsetFormat` (`/^[A-Za-z0-9.\/_-]+$/D`; length left to `max:50`; message `"Kode hanya boleh berisi huruf, angka, titik, garis miring, strip, dan garis bawah."`) runs before `UniqueKodeAset` in `PerangkatRequest` and `HabisPakaiRequest`. It is the second rule in `app/Rules/`.
- **Locking Order:** `BAST` -> `stays` / `barang_hilangs` -> `barangs` (`kode_formats` locked before stays when generating S-numbers).
- **BAST Status (`Bast::status()`):**
    - `Draft` (no file) -> `Terunggah` (has file; UI: `"Ada dokumen"`) -> `Selesai` (`closed_at` set) -> `Kadaluarsa`.
    - `Kadaluarsa` applies to: (1) `Selesai` penyerahan whose devices are all closed by `Selesai` penarikan/kehilangan, or (2) `Selesai` kehilangan whose device was found. Penarikan is never `Kadaluarsa`. Use `$bast->sudahSelesai()` (`closed_at !== null`) for frozen checks.
- **Penyerahan & Penarikan:**
    - One submission = one draft (multi-device, never auto-merged).
    - Draft/Terunggah: Editing metadata, removing a device, or changing condition deletes uploaded file `afterCommit` (reverts to `Draft`). Editing `lokasi`/`koordinat`/`catatan` keeps file in all statuses. Changing BAST `tanggal` cascades to `tanggal_serah`/`tanggal_kembali`.
    - Coordinates: UI uses `latitude, longitude`; DB stores `longitude,latitude`.
    - Files: PDF/JPG/PNG `<= 5 MB` on private `local` disk (`bast/`). Re-upload after `Selesai`/`Kadaluarsa` (`bast.reupload`) requires a reason and logs old files in `bast_file_logs` (`admin`-only via `bast.file_log`).
    - `Selesai`: Penyerahan requires all devices currently `Baik` (`bast_blokir`); penarikan/kehilangan exempt.
    - Numbering: Penyerahan/penarikan share counter in `kode_formats` (`Kode Format Bast`, `{t:000.4.6.2}{t:KH}{n}{t:aptika}{t:405.18}{Y}`); deleted draft numbers are never reused.
    - Penarikan (`Tarik`): Pulls `Selesai` penyerahan devices back to gudang using current condition (`Ubah Kondisi` first if damaged). Deleting draft penarikan reopens stays and writes compensating `riwayat_kondisis` rows if condition changed.
    - **Devices on BAST detail:** `BastPerangkatController` (`distribusi.bast.perangkat.data|store|destroy`) + `BastPerangkatService` add/remove devices on a Draft/Terunggah penyerahan or penarikan from `BastDetail.svelte` (`BastPerangkatTambahDialog`, `BastItemHapusDialog`). `data` and `store` need `distribusi.create`; `destroy` needs `bast.delete_draft` (reason in `catatan`). The last device removed takes the BAST with it and redirects to the list. `PerangkatTerpasangController@destroy` (`terpasang.destroy`) still serves the Perangkat Terpasang page; both end up in `BastDraftService::hapusItem` / `hapusItemKembali`.
- **[v14] Gudang device condition (Ubah Kondisi):**
    - `POST gudang/perangkat/{barang}/kondisi` (`perangkat.kondisi`, `barang.update`) -> `PerangkatController@kondisi`, validated by `PerangkatKondisiRequest` (`kondisi_id` must exist and not be `Hilang`; `catatan` **required**, max 1000, trimmed).
    - Controller (in a transaction, `lockForUpdate`) refuses with error key `kondisi` when the device is installed (`!isDiGudang()`), reported missing (`hilangAktif`), or the new kondisi equals the current one. Writes a `riwayat_kondisis` row (`perangkat_daerah_id = NULL`, with `catatan`).
    - Editing a gudang device (`perangkat.update`) **no longer changes kondisi**: `PerangkatRequest` excludes `kondisi_id` on update; only creating a device picks it.
    - UI: `GudangKondisiDialog.svelte`, row action `Ubah Kondisi` (needs `canUpdate`) in `gudang/Perangkat.svelte`.
- **Kehilangan (Missing Devices):**
    - **Gudang:** No letter (`gudang.perangkat.hilang` -> `HilangService::laporGudang`), moves straight to `Log / Barang Hilang`.
    - **PD:** 1 letter = 1 device (`TipeBast::Kehilangan`). Requires `Selesai` penyerahan BAST and PD `kode_surat`. No Pihak Kesatu (`pihak_satu_*` `NULL`); Pihak Dua labelled `"PIC Perangkat Daerah"`.
    - **Numbering:** Manual full number (trimmed, max 100, unique in `basts.nomor_bast`, no regex). While unnumbered (`nomor_sementara = true`), DB holds incremental `S-xxxxx` (e.g., `000.1.7.3/KH/S-00012/405.10/2026` from `Kode Format Kehilangan`), UI displays `"Belum bernomor"` / `"Surat kehilangan (belum bernomor)"`. Clearing number in Edit generates a new `S-number`.
    - **Lifecycle:**
        1. _Report:_ Sets `kondisi = Hilang`, keeps stay open in `Perangkat Terpasang`, locks Edit/Ubah Kondisi/Tarik/Hilang.
        2. _Edit (Draft/Terunggah):_ Edits `tanggal`, `tanggal_hilang` (`<=` signing date, `>=` `tanggal_serah`), `tempat`, `catatan`, `pic_id`, `nomor_surat`. Changing _only_ `nomor_surat` keeps uploaded file.
        3. _Delete (Draft/Terunggah):_ Restores previous condition, logs `hapus_bast`, deletes letter and loss row.
        4. _Ditemukan (Draft/Terunggah):_ `hilang.record` (admin/teknisi); restores device at PD with chosen condition, logs `temukan_draft`, deletes loss row and draft letter.
        5. _Selesai:_ Requires uploaded file **and** real number (`!nomor_sementara`). Closes stay (`tanggal_kembali = tanggal_hilang`, `kondisi_kembali_id = Hilang`), clears `barangs.perangkat_daerah_id`, moves to `Log / Barang Hilang`.
        6. _Ditemukan (Post-Selesai / Gudang):_ `hilang.update` (admin only) from Log page; moves to gudang with chosen condition, sets `aktif = NULL` on `barang_hilangs` (keeps history, no undo).
    - **Word Letter (Step 6b, done):** `distribusi.bast.surat_kehilangan` (`bast.print`), `BastSuratController`, `SuratKehilanganDokumen` (PhpWord on `resources/templates/kehilangan_template.docx`). Uses BAST snapshot PIC/PD and `distribusi_barangs.lokasi_penempatan`. Aborts 422 if template missing or `> 1` device. UI: `"Unduh Surat"` in BAST list Aksi menu and `BastDetail.svelte` (kehilangan only, all statuses; no PDF).

### BAST PDF (Stage 7, done)

- **Files:** `BastPdfController@show` (`distribusi.bast.pdf`, `GET distribusi/bast/{bast}/pdf`, `bast.print`), `BastPdfService` (`data()`, `namaBerkas()`), `resources/views/pdf/bast.blade.php`, `config/bast.php`. Returns 404 for kehilangan; aborts 422 if penerbit PD not found.
- **Output & Preview:** Generated on demand for any status (incl. Draft), streamed inline in new tab (`BAST <Penyerahan|Penarikan> - <kode PD or name> - <Y-m-d>.pdf`). Append `?html=1` in `local` env for HTML preview. Uses CSS 2.1 tables only (no flex/grid).
- **Template Details:** Hard-coded `"Pemerintah Kabupaten Ponorogo"` (in the blade), rest of letterhead (`kop[...]`) from `perangkat_daerahs` matching `config('bast.penerbit')` + base64 `public/images/logo.png` (skips empty contacts). Opening/closing paragraphs and the city line come from `config('bast.teks.*')` / `config('bast.kota')`, not the blade. PIC = **PIHAK KEDUA** (LEFT), technician = **PIHAK KESATU** (RIGHT) under `"Ponorogo, <tanggal>"`; shows Nama, NIP (`-` if empty), Instansi (no jabatan).
    - _Penyerahan:_ Technician `"Yang Menyerahkan"`, PIC `"Yang Menerima"` (`"... pemasangan dan penyerahan ... kepada PIHAK KEDUA ..."`).
    - _Penarikan:_ Technician `"Yang Menerima"`, PIC `"Yang Menyerahkan"` (`"... pelepasan dan penarikan ... dari PIHAK KEDUA ..."`).
    - _Table:_ No, Kode Barang, Jenis & Merk/Tipe (name + kategori + tahun), Serial Number, Penempatan/Kondisi (`kondisi_serah` vs `kondisi_kembali`). Opening uses `"bertempat di <PD name>"` (`basts.tempat` omitted).
    - _UI:_ `"Cetak PDF"` in BAST list (`canPrint && tipe !== "kehilangan"`) and `BastDetail.svelte` (`tampilCetakPdf`).

### QR Scanner (Stage 10, done)

- **Helpers (`lib/kodeScan.ts` & shared components):** `ScanButton.svelte`, `QrScannerDialog.svelte`, `KodeInput.svelte`, `SerialInput.svelte`. `kodeScan.ts` exports `isValidKode`, `isValidSerial`, `findByScan`, `createQrDetector` (lazy-loads `barcode-detector/ponyfill` with the `zxing-wasm` reader).
    - `isValidKode(v)`: `^[A-Za-z0-9./_-]{1,50}$` (use only on `KodeInput`). **[v14]** Now mirrored on the server by `KodeAsetFormat` + `max:50`.
    - `isValidSerial(v)`: printable text, 1–100 chars (use on all search bars/pickers accepting kode, serial, or name).
    - `findByScan(items, scanned, fields)`: exact trimmed case-insensitive match across `fields` (`[]` on empty).
- **`SearchableSelect.svelte`:** Optional `actions` snippet left of chevron (`pr-18` when passed), closes popover on `pointerdown`. `applySearch(text)` auto-selects on single match or opens filtered list.
- **Pickers (`PasangDialog`, `BastPerangkatTambahDialog`):** `findByScan` on kode/serial selects single exact hit (device ID in Pasang & Tambah/penyerahan; `stay_id` in Tambah/penarikan), else `applySearch(scanned)`. `BastPerangkatTambahDialog` includes `keywords: kode`.
- **Search-bar Pattern (runs immediately without 300ms debounce):**

```svelte
<Input bind:value={search} class="h-8 pr-9 pl-9 text-xs md:text-xs" oninput={onSearchInput} />
<div class="absolute inset-y-0 right-0.5 flex items-center">
    <ScanButton
        onscan={(scanned) => {
            search = scanned;
            clearTimeout(searchTimer);
            changed();
        }}
        title="Pindai QR Perangkat"
        validate={isValidSerial}
        rejectedText="QR terdeteksi, tetapi isinya tidak dapat dipakai untuk mencari."
        class="size-7 rounded-lg border-transparent bg-transparent text-muted-foreground shadow-none active:not-aria-[haspopup]:translate-y-0 dark:border-transparent dark:bg-transparent"
    />
</div>
```

- **Coverage (verified in repo):** `gudang/Perangkat` & `gudang/HabisPakai` (search + add/edit `SerialInput`/`KodeInput`), `distribusi/PerangkatTerpasang` (search + `PasangDialog`), `distribusi/Bast` (search), `distribusi/BastDetail` (Tambah Perangkat select), `log/PerangkatHilang` (search), `log/StokMutasi` (search; `Log/StokMutasiController` matches `barang_habis_pakai.kode` inside `withTrashed()`, column hidden in UI). Excluded: Print Label, row-launched dialogs (Tarik/Ubah Kondisi/Hilang/Ditemukan).
- **[v14] Habis Pakai scan (Stage 10c, done):** `gudang/HabisPakai.svelte` keeps `pendingScan`; after the server reload (`onSuccess` of `apply()`), if `canStok` and `findByScan` on `kode` hits exactly 1 row, it calls `openStok(row, "keluar")`. The stock dialog shows a `Tambah | Pakai` toggle (`masuk` | `keluar`, default Pakai) for every mode except `koreksi`; `koreksi` stays in the row menu only. The search stays filtered to the scanned item after close.

---

## 5. Roadmap & Next Stages

**[v14]** Stages 10b, 10c, 11 and 12 are done. No stage is currently planned; pick the next one from the list below (ask open questions first).

### Candidates

- **Cleanup pass (recommended first, small):** see Section 6 (CI/Pint, tinker `.gitignore`, dead code, starter leftovers).
- **Domain tests:** Pest tests for BAST/distribusi/hilang/stok/PIC portal visibility (none exist).
- **Dashboard + Scan lookup (deferred):** read-only `GET /scan/lookup?kode=` (exact trimmed case-insensitive match on `kode`/`serial`; returns `gudang`/`terpasang`/`hilang`/`tidak_ditemukan`/`dihapus` + details for perangkat, or stock info for habis pakai; respects `barang.view`/`habis_pakai.view` and blocks PIC-only users; can also power empty-state hints in `PasangDialog`). `Dashboard.svelte` is still the 44-line starter placeholder.
- **Backlog pages:** Log Perubahan Perangkat & Log Kondisi Perangkat (menu items are commented out in `lib/menu.ts`), User & Role management (prevent deleting users linked to a PIC; would enforce `users.manage`/`roles.manage`).
- **Possible Stage 11 follow-ups (not requested yet):** BAST PDF download for PICs; PIC-side filters beyond tipe/PD.

---

## 6. Open Items & Cleanup Backlog

- **CI health (unverified, cannot run here):**
    - `composer test` / GitHub CI runs `pint --test` and `phpstan`; import order in `PerangkatRequest`, `HabisPakaiRequest`, `PerangkatTerpasangController` looks non-compliant. Run Pint and fix. Also check for imports left unused in `PerangkatTerpasangController` after `pasangOptions()` moved out.
    - Starter test `tests/Feature/Auth/AuthenticationTest.php` posts a password login; it only passes if `AUTH_PASSWORD_LOGIN=true` in the test env (`.env.example` says true, code default is false). Decide: set it in `phpunit.xml`/test setup, or remove the test.
- **Open:**
    - Ensure `perangkat_daerahs` has a row matching `BAST_PENERBIT` per environment (prevents 422 on BAST PDF); `DatabaseSeeder` does not run `PerangkatDaerahSeeder`.
    - Stage 10b leftovers (status unknown, ask): audit of legacy `kode` rows that violate the new rule (rule also applies when editing an unchanged legacy kode); whether `kode_formats.pemisah` (`kode.manage_format` editor) should be restricted to the allowed characters.
- **Cleanup:**
    - Fill missing `kode_perangkat_daerah`/`kode_surat` on older dev PDs.
    - Remove dead code: `HilangService::tambahkan()` (line ~144), multi-device `stay_ids` in `HilangService::laporPd()`, commented `nomorUrut` in `HilangService` (line ~660), unused `basts.nomor_urut` column/fillable/cast (`Bast.php`), stale docblocks in `KodeFormatKehilanganSeeder`/`SuratKehilanganService`/`BastFileService` (`$nomorUrut`).
    - Remove route `DELETE distribusi/penarikan/item/{stay}` (`routes/web.php` line ~169) + `PenarikanController@hapusItem` (no frontend caller; `bast.perangkat.destroy` replaced it) and the `penarikan` error key with it; make `BastController::detail()` private.
    - Remove starter-kit leftovers (all 7 still exist): `AlertError.svelte`, `MultiSelect.svelte`, `TextLink.svelte`, `layouts/app/AppHeaderLayout.svelte`, `components/AppHeader.svelte`, `layouts/auth/AuthCardLayout.svelte`, `layouts/auth/AuthSplitLayout.svelte`; unused import `hilangLogIndex` in `distribusi/Bast.svelte` (line ~58); commented `// use App\Enums\StatusBast;` lines in 5 PHP files (`DistribusiBarangService`, `BastDraftService`, `PerangkatTerpasangController`, `BastFileController`, `BastFileRequest`).
    - Extract shared helpers: list-page query helper (`PER_PAGE_OPTIONS`/sort in ~10 controllers; `changed`/`onSearchInput`/`toggleSort` in 8–10 pages), `lib/format.ts` for the `id-ID` date formatters.
    - Migrate legacy `KH-SEMENTARA-...` dev drafts via Edit.
    - Add UI to fix mistyped `nomor_surat` on `Selesai` kehilangan letters.
    - Add editing for `kondisi_kembali` on draft penarikan.
    - Fix indentation/array formatting flagged by Pint (`PerangkatRequest`, `PicPortalController`).
    - Deduplicate `package-lock.json` vs `pnpm-lock.yaml`.
