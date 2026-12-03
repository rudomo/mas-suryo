<!doctype html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Data PIC Perangkat Daerah | Mas Suryo</title>
  <?php include '_include.style.php'; ?>
</head>

<body class="bg-slate-50 dark:bg-slate-950 text-slate-800 dark:text-slate-100 font-sans antialiased selection:bg-brand-700 selection:text-white transition-colors duration-150">
  <div class="min-h-screen flex flex-col lg:flex-row">
    <!-- [Component] Backdrop (mobile sidebar) -->
    <div id="backdrop" onclick="toggleSidebar(false)" class="fixed inset-0 bg-slate-900/60 dark:bg-slate-950/75 backdrop-blur-xs z-30 hidden lg:hidden"></div>

    <?php include '_include.sidebar.php'; ?>

    <div class="flex-1 flex flex-col min-w-0">
      <?php include '_include.header.php'; ?>

      <main class="flex-1 p-4 sm:p-6 lg:p-8 max-w-[1600px] w-full mx-auto">
        <!-- Page Header -->
        <div class="mb-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
          <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white">
              Data PIC Perangkat Daerah
            </h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-0.5">
              Daftar Person In Charge (PIC) penanggung jawab perangkat jaringan di setiap OPD
            </p>
          </div>
          <button type="button" onclick="openPicModal()" class="btn btn-primary shrink-0 self-start sm:self-auto">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
            </svg>
            <span>Tambah PIC</span>
          </button>
        </div>

        <!-- ============ PAGE CONTENT ============ -->
        <!-- [Component] Compact FilterBar (Collapsible Drawer on both Mobile & Desktop — matches bast.php) -->
        <div class="card p-3.5 sm:p-4 mb-5">
          <div class="flex items-center justify-end gap-2.5">
            <div class="relative flex-1 sm:flex-initial sm:w-96 max-w-full">
              <svg class="w-4 h-4 text-slate-400 dark:text-slate-500 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z" />
              </svg>
              <input id="q" type="search" placeholder="Cari nama PIC, NIP, nomor telp, jabatan, atau PD…" class="input py-2! pl-9! text-xs" />
            </div>

            <button type="button" id="filterToggle" onclick="toggleMobileFilters()" aria-expanded="false" aria-controls="filterDrawer" class="btn btn-ghost px-3.5! py-2! shrink-0">
              <svg class="w-4 h-4 text-slate-600 dark:text-slate-300" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
              </svg>
              <span>Filter</span>
              <span id="filterBadge" class="hidden ml-0.5 px-1.5 py-0.5 rounded-full bg-brand-700 text-white text-[10px] font-bold leading-none">0</span>
            </button>
          </div>

          <!-- Collapsible Horizontal Filter Row (Mobile & Desktop) -->
          <div id="filterDrawer" class="hidden flex-col sm:flex-row sm:flex-wrap justify-end items-stretch sm:items-center gap-2.5 mt-3 pt-3 border-t border-slate-100 dark:border-slate-800">
            <select id="fPd" class="input py-2! text-xs font-semibold sm:w-64">
              <option value="">Semua Perangkat Daerah</option>
            </select>
            <button id="fReset" type="button" class="btn btn-ghost py-2! shrink-0">
              Reset
            </button>
          </div>
        </div>

        <!-- [Component] Responsive Table (Cards on Mobile, Table on Desktop — matches bast.php) -->
        <div class="md:bg-white md:dark:bg-slate-900 md:rounded-2xl md:border md:border-slate-200 md:dark:border-slate-800 md:shadow-xs md:overflow-hidden">
          <div class="md:overflow-x-auto">
            <table id="tbl" class="dataTable block md:table">
              <thead class="hidden md:table-header-group">
                <tr>
                  <th data-col="nama" data-sort="asc">
                    <span class="dt-column-title">Nama &amp; NIP</span>
                  </th>
                  <th data-col="telp" data-sort="">
                    <span class="dt-column-title">Nomor Telp</span>
                  </th>
                  <th data-col="jabatan" data-sort="">
                    <span class="dt-column-title">Jabatan</span>
                  </th>
                  <th class="text-right">Aksi</th>
                </tr>
              </thead>
              <tbody id="tblBody" class="block space-y-3 md:space-y-0 md:table-row-group"></tbody>
            </table>
          </div>

          <!-- Pagination & Info Footer -->
          <div class="mt-4 md:mt-0 bg-white dark:bg-slate-900 md:bg-transparent md:dark:bg-transparent rounded-2xl md:rounded-none border border-slate-200 dark:border-slate-800 md:border-0 md:border-t shadow-xs md:shadow-none overflow-hidden">
            <div class="flex flex-wrap gap-3 items-center justify-between px-4 py-3.5 max-sm:justify-center">
              <div id="dtInfo" class="dt-info"></div>
              <div id="dtPaging" class="dt-paging" role="navigation" aria-label="Pagination"></div>
            </div>

            <!-- Page Length Selector -->
            <div class="flex items-center gap-2 px-4 py-2.5 border-t border-slate-200 dark:border-slate-800 text-xs text-slate-500 dark:text-slate-400">
              Tampilkan
              <select id="pageLen" class="input w-auto! py-1! px-2! text-xs">
                <option>5</option>
                <option selected>10</option>
                <option>25</option>
              </select>
              baris
            </div>
          </div>
        </div>
        <!-- ============ /PAGE CONTENT ============ -->
      </main>
    </div>
  </div>

  <!-- [Component] RowActionMenu (floating, positioned by JS) -->
  <div id="rowMenu" class="hidden fixed z-50 w-44 py-1.5 bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 shadow-xl">
    <button data-act="edit" class="w-full flex items-center gap-2.5 px-3.5 py-2 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700/70 transition-colors cursor-pointer">
      <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
      </svg>Edit PIC
    </button>
    <button data-act="delete" class="w-full flex items-center gap-2.5 px-3.5 py-2 text-xs font-semibold text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/50 transition-colors cursor-pointer">
      <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
      </svg>Hapus PIC
    </button>
  </div>

 <!-- [Component] Modal 1: Tambah PIC & Undangan QR Code -->
<div
  id="picModal"
  class="modal hidden fixed inset-0 z-50 items-start justify-center overflow-y-auto bg-slate-900/60 dark:bg-slate-950/75 backdrop-blur-xs p-4 pt-6 sm:pt-12 pb-24"
  onclick="if (event.target === this) closeModal(this.id);"
>
  <div
    class="modal-panel bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-2xl w-full max-w-lg"
  >
    <div
      class="px-6 py-4 border-b border-slate-200 dark:border-slate-800 flex items-start justify-between bg-slate-50/70 dark:bg-slate-800/60 rounded-t-2xl"
    >
      <div>
        <h3
          id="picModalTitle"
          class="text-lg font-bold text-slate-900 dark:text-white"
        >
          Tambah PIC Perangkat Daerah
        </h3>
        <p
          id="picModalSub"
          class="text-xs text-slate-500 dark:text-slate-400 mt-0.5"
        >
          Isi data PIC secara manual atau langsung buat tautan &amp; QR undangan
        </p>
      </div>
      <button
        type="button"
        onclick="closeModal('picModal')"
        class="p-2 rounded-xl text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 hover:bg-slate-200/60 dark:hover:bg-slate-700/60 cursor-pointer"
        aria-label="Tutup"
      >
        <svg
          class="w-5 h-5"
          fill="none"
          stroke="currentColor"
          stroke-width="1.9"
          viewBox="0 0 24 24"
        >
          <path
            stroke-linecap="round"
            stroke-linejoin="round"
            d="M6 18L18 6M6 6l12 12"
          />
        </svg>
      </button>
    </div>

    <!-- State 1: Form Input PIC -->
    <form id="picForm">
      <div class="p-6 space-y-4">
        <div>
          <label class="label"
            >Perangkat Daerah <span class="text-rose-500">*</span></label
          >
          <select
            id="pic_pd_id"
            class="s2"
            data-placeholder="Cari nama atau kode PD…"
          ></select>
        </div>

        <div class="pt-1 border-t border-slate-100 dark:border-slate-800">
          <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">
            Data personal di bawah ini <span class="font-semibold text-slate-700 dark:text-slate-300">opsional</span> — kosongkan jika PIC akan mengisi mandiri lewat QR undangan.
          </p>
        </div>

        <div>
          <label class="label">Nama Lengkap PIC</label>
          <input
            type="text"
            id="pic_nama"
            placeholder="Contoh: Drs. Bambang Sutrisno, M.Si"
            class="input"
          />
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div>
            <label class="label">NIP</label>
            <input
              type="text"
              id="pic_nip"
              placeholder="19780412 200501 1 008"
              class="input font-mono text-xs"
            />
          </div>
          <div>
            <label class="label">Nomor Telepon / WA</label>
            <input
              type="tel"
              id="pic_telp"
              placeholder="081234567890"
              class="input font-mono text-xs"
            />
          </div>
        </div>

        <div>
          <label class="label">Jabatan</label>
          <input
            type="text"
            id="pic_jabatan"
            placeholder="Contoh: Kasubag Umum & Kepegawaian"
            class="input"
          />
        </div>
      </div>

      <div
        class="px-6 py-4 border-t border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/60 rounded-b-2xl flex flex-wrap items-center justify-between gap-2"
      >
        <button
          type="button"
          onclick="closeModal('picModal')"
          class="btn btn-ghost"
        >
          Batal
        </button>
        <div class="flex items-center gap-2 ml-auto">
          <button
            type="button"
            id="btnSavePicOnly"
            onclick="handlePicAction('save')"
            class="btn btn-ghost border border-slate-300 dark:border-slate-700"
          >
            Simpan
          </button>
          <button
            type="button"
            id="btnCreatePicQr"
            onclick="handlePicAction('qr')"
            class="btn btn-primary"
          >
            <svg
              class="w-4 h-4"
              fill="none"
              stroke="currentColor"
              stroke-width="2"
              viewBox="0 0 24 24"
            >
              <path
                stroke-linecap="round"
                stroke-linejoin="round"
                d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"
              />
            </svg>
            <span>Buat QR Undangan</span>
          </button>
        </div>
      </div>
    </form>

    <!-- State 2: QR Code & Copyable Link -->
    <div id="picQrView" class="hidden">
      <div class="p-6 flex flex-col items-center text-center space-y-4">
        <div
          class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-brand-50 dark:bg-brand-950/60 text-brand-700 dark:text-brand-300 border border-brand-200 dark:border-brand-800/70"
        >
          <svg
            class="w-3.5 h-3.5"
            fill="none"
            stroke="currentColor"
            stroke-width="2.2"
            viewBox="0 0 24 24"
          >
            <path
              stroke-linecap="round"
              stroke-linejoin="round"
              d="M5 13l4 4L19 7"
            />
          </svg>
          <span id="qrPicBadge">Undangan PIC Dibuat</span>
        </div>

        <!-- Crisp QR Code Container -->
        <div class="p-4 bg-white rounded-2xl border border-slate-200 shadow-xs">
          <div id="qrCodeBox" class="w-48 h-48 flex items-center justify-center"></div>
        </div>

        <div class="space-y-1 max-w-sm">
          <p class="text-xs font-semibold text-slate-700 dark:text-slate-200">
            Pindai QR atau klik tautan di bawah untuk menyalin
          </p>
          <p class="text-[11px] text-slate-500 dark:text-slate-400">
            Tautan berlaku 3 hari untuk pengisian &amp; konfirmasi data PIC
          </p>
        </div>

        <!-- Click-to-copy Link Box -->
        <button
          type="button"
          id="copyInviteBtn"
          onclick="copyInviteLink()"
          class="w-full group flex items-center justify-between gap-2.5 px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 hover:bg-brand-50 dark:hover:bg-brand-950/50 border border-slate-200 dark:border-slate-700 hover:border-brand-300 dark:hover:border-brand-700 text-left transition cursor-pointer"
          title="Klik untuk menyalin tautan"
        >
          <span
            id="inviteLinkText"
            class="font-mono text-xs text-brand-700 dark:text-brand-400 truncate select-all"
          ></span>
          <span
            class="inline-flex items-center gap-1 px-2 py-1 rounded-lg text-[11px] font-semibold bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-700 group-hover:border-brand-300 group-hover:text-brand-700 dark:group-hover:text-brand-400 shrink-0 transition"
          >
            <svg
              class="w-3.5 h-3.5"
              fill="none"
              stroke="currentColor"
              stroke-width="2"
              viewBox="0 0 24 24"
            >
              <path
                stroke-linecap="round"
                stroke-linejoin="round"
                d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"
              />
            </svg>
            Salin
          </span>
        </button>
      </div>

      <div
        class="px-6 py-4 border-t border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/60 rounded-b-2xl flex items-center justify-between gap-2"
      >
        <button
          type="button"
          onclick="resetPicModalToForm()"
          class="btn btn-ghost"
        >
          + Tambah PIC Lain
        </button>
        <button
          type="button"
          onclick="closeModal('picModal')"
          class="btn btn-primary"
        >
          Selesai
        </button>
      </div>
    </div>
  </div>
</div>

  <!-- [Component] Modal 2: Edit PIC -->
  <div id="editPicModal" class="modal hidden fixed inset-0 z-50 items-start justify-center overflow-y-auto bg-slate-900/60 dark:bg-slate-950/75 backdrop-blur-xs p-4 pt-6 sm:pt-12 pb-24" onclick="if (event.target === this) closeModal(this.id);">
    <div class="modal-panel bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-2xl w-full max-w-lg">
      <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-800 flex items-start justify-between bg-slate-50/70 dark:bg-slate-800/60 rounded-t-2xl">
        <div>
          <h3 class="text-lg font-bold text-slate-900 dark:text-white">Edit Data PIC</h3>
          <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Perbarui identitas dan kontak penanggung jawab</p>
        </div>
        <button type="button" onclick="closeModal('editPicModal')" class="p-2 rounded-xl text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 hover:bg-slate-200/60 dark:hover:bg-slate-700/60 cursor-pointer" aria-label="Tutup">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
          </svg>
        </button>
      </div>

      <form id="editPicForm">
        <div class="p-6 space-y-4">
          <input type="hidden" id="edit_pic_id" />
          <div>
            <label class="label">Perangkat Daerah <span class="text-rose-500">*</span></label>
            <select id="edit_pic_pd_id" class="s2" data-placeholder="Cari nama atau kode PD…"></select>
          </div>
          <div>
            <label class="label">Nama Lengkap PIC <span class="text-rose-500">*</span></label>
            <input type="text" id="edit_pic_nama" class="input" required />
          </div>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label class="label">NIP</label>
              <input type="text" id="edit_pic_nip" class="input font-mono text-xs" />
            </div>
            <div>
              <label class="label">Nomor Telepon / WA <span class="text-rose-500">*</span></label>
              <input type="tel" id="edit_pic_telp" class="input font-mono text-xs" required />
            </div>
          </div>
          <div>
            <label class="label">Jabatan <span class="text-rose-500">*</span></label>
            <input type="text" id="edit_pic_jabatan" class="input" required />
          </div>
        </div>

        <div class="px-6 py-4 border-t border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/60 rounded-b-2xl flex justify-end gap-2">
          <button type="button" onclick="closeModal('editPicModal')" class="btn btn-ghost">Batal</button>
          <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
        </div>
      </form>
    </div>
  </div>

  <!-- [Component] Modal 3: Konfirmasi Hapus PIC -->
  <div id="deleteModal" class="modal hidden fixed inset-0 z-50 items-center justify-center bg-slate-900/60 dark:bg-slate-950/75 backdrop-blur-xs p-4" onclick="if (event.target === this) closeModal(this.id);">
    <div class="modal-panel bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-2xl w-full max-w-md p-6">
      <div class="flex items-start gap-3.5">
        <div class="w-10 h-10 rounded-xl bg-rose-50 dark:bg-rose-950/60 text-rose-600 dark:text-rose-400 flex items-center justify-center shrink-0">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
          </svg>
        </div>
        <div>
          <h3 class="text-base font-bold text-slate-900 dark:text-white">Hapus Data PIC?</h3>
          <p id="deleteMsg" class="text-xs text-slate-500 dark:text-slate-400 mt-1 leading-relaxed"></p>
        </div>
      </div>
      <div class="mt-6 flex justify-end gap-2">
        <button type="button" onclick="closeModal('deleteModal')" class="btn btn-ghost">Batal</button>
        <button type="button" id="confirmDeleteBtn" class="btn btn-danger">Ya, Hapus</button>
      </div>
    </div>
  </div>

  <?php include '_include.modal-script.php'; ?>
  <?php include '_include.notify-script.php'; ?>
  <?php include '_include.select-script.php'; ?>
  <?php include '_include.utilities-script.php'; ?>

  <script>
    /* ================= Helpers ================= */
    const escHtml = (str) =>
      String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');

    const mobileField = (label, valueHtml) =>
      `<div><div class="text-[10px] font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500">${label}</div><div class="text-slate-700 dark:text-slate-200 mt-0.5">${valueHtml}</div></div>`;

    /* ================= Mock Data (aligned with ERD: PERANGKAT_DAERAHS & PICS) ================= */
    const perangkatDaerahs = [
      { id: 1, kode_pd: 'BAPPERIDA', nama: 'Badan Perencanaan Pembangunan, Riset dan Inovasi Daerah' },
      { id: 2, kode_pd: 'DINKES', nama: 'Dinas Kesehatan' },
      { id: 3, kode_pd: 'DINDIK', nama: 'Dinas Pendidikan' },
      { id: 4, kode_pd: 'PONOROGO', nama: 'Kecamatan Ponorogo' },
      { id: 5, kode_pd: 'RSUDHARJONO', nama: 'RSUD Dr. Harjono' },
      { id: 6, kode_pd: 'KOMINFO', nama: 'Dinas Komunikasi dan Informatika' },
      { id: 7, kode_pd: 'BABADAN', nama: 'Kecamatan Babadan' },
      { id: 8, kode_pd: 'DPUPKP', nama: 'Dinas Pekerjaan Umum, Perumahan, dan Kawasan Permukiman' },
    ];

    const rows = [
      { id: 101, perangkat_daerah_id: 1, nama: 'Drs. Bambang Sutrisno, M.Si', nip: '197804122005011008', telp: '081234567801', jabatan: 'Kasubag Umum & Kepegawaian' },
      { id: 102, perangkat_daerah_id: 1, nama: 'Rina Wahyuni, S.Kom', nip: '198911032015032004', telp: '085648120933', jabatan: 'Pranata Komputer Ahli Pertama' },
      { id: 103, perangkat_daerah_id: 2, nama: 'dr. Hendra Kusuma, M.Kes', nip: '198107192009021002', telp: '081335778910', jabatan: 'Kepala Sub Bagian Perencanaan' },
      { id: 104, perangkat_daerah_id: 2, nama: 'Siti Nurhaliza, S.KM', nip: '199205142019032011', telp: '082231009844', jabatan: 'Pengelola Sistem Informasi Kesehatan' },
      { id: 105, perangkat_daerah_id: 3, nama: 'Agus Setiawan, S.Pd., M.Pd', nip: '197609252003121005', telp: '081230998877', jabatan: 'Kasubag Umum & Perlengkapan' },
      { id: 106, perangkat_daerah_id: 4, nama: 'Yusuf Efendi, S.STP', nip: '198702182010011003', telp: '085735112233', jabatan: 'Sekretaris Kecamatan' },
      { id: 107, perangkat_daerah_id: 5, nama: 'Dwi Prasetyo, S.Kom', nip: '199008102014021001', telp: '081330445566', jabatan: 'Kepala Instalasi SIMRS & Jaringan' },
      { id: 108, perangkat_daerah_id: 6, nama: 'Fajar Nugroho, S.T', nip: '198806212011011007', telp: '081216778899', jabatan: 'Kepala Bidang Aplikasi Informatika' },
    ];

    const urlPdId = new URLSearchParams(location.search).get('pd_id') || '';

    const state = {
      q: '',
      pd: urlPdId,
      sortCol: 'nama',
      sortDir: 'asc',
      page: 1,
      pageLen: 10,
      expandedId: null,
    };

    const getPd = (id) => perangkatDaerahs.find((p) => p.id === id);
    const getPic = (id) => rows.find((p) => p.id === id);

    /* ================= Filter Badge & URL Sync (matches bast.php) ================= */
    function updateFilterBadge() {
      const activeCount = [state.pd].filter(Boolean).length;
      const badge = $id('filterBadge');
      badge.textContent = activeCount;
      badge.classList.toggle('hidden', activeCount === 0);
    }

    function syncUrlPdParam() {
      const url = new URL(location.href);
      if (state.pd) {
        url.searchParams.set('pd_id', state.pd);
      } else {
        url.searchParams.delete('pd_id');
      }
      history.replaceState({}, '', url);
    }

    /* ================= Filtering, Sorting & Pagination ================= */
    function getFilteredSorted() {
      const q = state.q.trim().toLowerCase();
      const pdFilterId = Number(state.pd) || null;
      const filtered = rows.filter((r) => {
        if (pdFilterId && r.perangkat_daerah_id !== pdFilterId) return false;
        if (!q) return true;
        const pd = getPd(r.perangkat_daerah_id);
        return `${r.nama} ${r.nip || ''} ${r.telp || ''} ${r.jabatan || ''} ${pd?.nama || ''} ${pd?.kode_pd || ''}`
          .toLowerCase()
          .includes(q);
      });

      const dir = state.sortDir === 'asc' ? 1 : -1;
      filtered.sort((a, b) => {
        const col = state.sortCol;
        return String(a[col] || '').localeCompare(String(b[col] || ''), 'id') * dir;
      });

      return filtered;
    }

    function buildPageNumbers(current, total) {
      if (total <= 7) return Array.from({ length: total }, (_, i) => i + 1);
      const pages = [1];
      if (current > 3) pages.push('...');
      const start = Math.max(2, current - 1);
      const end = Math.min(total - 1, current + 1);
      for (let i = start; i <= end; i++) pages.push(i);
      if (current < total - 2) pages.push('...');
      pages.push(total);
      return pages;
    }

    /* ================= Render Table (matches bast.php) ================= */
    function renderTable() {
      const filtered = getFilteredSorted();
      const totalFiltered = filtered.length;
      const totalPages = Math.max(1, Math.ceil(totalFiltered / state.pageLen));
      if (state.page > totalPages) state.page = totalPages;

      const startIdx = (state.page - 1) * state.pageLen;
      const pageRows = filtered.slice(startIdx, startIdx + state.pageLen);
      const tbody = $id('tblBody');

      if (!pageRows.length) {
        const msg = rows.length ? 'Tidak ada data PIC yang cocok' : 'Belum ada data PIC';
        tbody.innerHTML = `<tr class="block md:table-row bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800"><td colspan="4" class="dt-empty">${msg}</td></tr>`;
      } else {
        tbody.innerHTML = pageRows
          .map((r) => {
            const isOpen = state.expandedId === r.id;
            const pd = getPd(r.perangkat_daerah_id);
            const waNumber = String(r.telp || '').replace(/\D/g, '').replace(/^0/, '62');

            return `
              <tr data-id="${r.id}" class="mobile-card block md:table-row relative bg-white dark:bg-slate-900 md:bg-transparent md:dark:bg-transparent rounded-2xl md:rounded-none border border-slate-200 dark:border-slate-800 md:border-0 shadow-xs md:shadow-none p-4 md:p-0 cursor-pointer md:cursor-default transition hover:border-slate-300 dark:hover:border-slate-700">
                <!-- Nama & NIP -->
                <td class="block md:table-cell pr-9 md:pr-4">
                  <div class="min-w-0">
                    <div class="font-semibold text-slate-900 dark:text-slate-100 leading-snug">${escHtml(r.nama)}</div>
                    <div class="font-mono text-xs text-slate-500 dark:text-slate-400 mt-0.5">${r.nip ? `${escHtml(r.nip)}` : 'NIP. -'}</div>
                    <div class="mt-2 flex flex-wrap items-center gap-1.5 md:hidden">
                      <span class="font-mono text-xs text-slate-500 dark:text-slate-400 mt-0.5">${escHtml(pd?.kode_pd || '-')}</span>
                    </div>
                  </div>
                </td>

                <!-- Nomor Telp -->
                <td class="hidden md:table-cell">
                  <span class="font-mono text-slate-700 dark:text-slate-200">${escHtml(r.telp || '-')}</span>
                </td>

                <!-- Jabatan -->
                <td class="hidden md:table-cell">
                  <div class="text-slate-800 dark:text-slate-200">${escHtml(pd?.nama || '-')}</div>
                  <div class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">${escHtml(r.jabatan || '-')}</div>
                </td>

                <!-- Mobile 1-column expandable details -->
                <td class="${isOpen ? 'block' : 'hidden'} md:hidden mt-3 pt-3 border-t border-slate-100 dark:border-slate-800">
                  <div class="grid grid-cols-1 gap-2.5 text-xs">
                    ${mobileField('Perangkat Daerah', `${escHtml(pd?.nama || '-')} <span class="font-mono text-[11px] text-slate-500">(${escHtml(pd?.kode_pd || '-')})</span>`)}
                    ${mobileField('Jabatan', escHtml(r.jabatan || '-'))}
                    ${mobileField(
                      'Nomor Telepon / WA',
                      r.telp
                        ? `<a href="https://wa.me/${waNumber}" target="_blank" rel="noopener" onclick="event.stopPropagation()" class="font-mono text-brand-700 dark:text-brand-400 underline">${escHtml(r.telp)}</a>`
                        : '-',
                    )}
                  </div>
                </td>

                <!-- Action menu trigger (3 dots — matches bast.php) -->
                <td class="block md:table-cell absolute top-3 right-3 md:static md:text-right">
                  <button type="button" class="act-btn p-1.5 rounded-lg text-slate-500 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-800 dark:hover:text-slate-200 cursor-pointer" data-id="${r.id}" aria-label="Aksi">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v.01M12 12v.01M12 19v.01" />
                    </svg>
                  </button>
                </td>
              </tr>
            `;
          })
          .join('');
      }

      // Info text
      const infoEl = $id('dtInfo');
      if (!totalFiltered) {
        infoEl.textContent = rows.length
          ? `Tidak ada data (disaring dari ${rows.length} PIC)`
          : 'Tidak ada data';
      } else {
        const from = startIdx + 1;
        const to = startIdx + pageRows.length;
        const filterNote = totalFiltered < rows.length ? ` (disaring dari ${rows.length})` : '';
        infoEl.textContent = `Menampilkan ${from}–${to} dari ${totalFiltered} PIC${filterNote}`;
      }

      // Pagination buttons (matches bast.php)
      const pagingEl = $id('dtPaging');
      if (!totalFiltered) {
        pagingEl.innerHTML = '';
      } else {
        const btns = [];
        btns.push(
          `<button type="button" class="dt-paging-button previous" data-page="${state.page - 1}" ${state.page === 1 ? 'disabled' : ''} aria-label="Sebelumnya">‹</button>`,
        );
        for (const p of buildPageNumbers(state.page, totalPages)) {
          if (p === '...') {
            btns.push(`<span class="px-1.5 text-xs text-slate-400 dark:text-slate-500 self-center">…</span>`);
          } else {
            btns.push(
              `<button type="button" class="dt-paging-button ${p === state.page ? 'current' : ''}" data-page="${p}">${p}</button>`,
            );
          }
        }
        btns.push(
          `<button type="button" class="dt-paging-button next" data-page="${state.page + 1}" ${state.page === totalPages ? 'disabled' : ''} aria-label="Berikutnya">›</button>`,
        );
        pagingEl.innerHTML = btns.join('');
      }

      // Sync sort indicators
      document.querySelectorAll('#tbl thead th[data-col]').forEach((th) => {
        th.dataset.sort = th.dataset.col === state.sortCol ? state.sortDir : '';
      });
    }

    /* ================= Sorting, Filters, Mobile Expand & Pagination ================= */
    document.querySelector('#tbl thead').addEventListener('click', (e) => {
      const th = e.target.closest('th[data-col]');
      if (!th) return;
      const col = th.dataset.col;
      if (state.sortCol === col) {
        state.sortDir = state.sortDir === 'asc' ? 'desc' : 'asc';
      } else {
        state.sortCol = col;
        state.sortDir = 'asc';
      }
      state.page = 1;
      renderTable();
    });

    $id('dtPaging').addEventListener('click', (e) => {
      const btn = e.target.closest('button[data-page]');
      if (!btn || btn.disabled) return;
      state.page = +btn.dataset.page;
      renderTable();
    });

    $id('tblBody').addEventListener('click', (e) => {
      if (innerWidth >= 768) return;
      if (e.target.closest('.act-btn') || e.target.closest('a')) return;
      const tr = e.target.closest('tr[data-id]');
      if (!tr) return;
      const id = +tr.dataset.id;
      state.expandedId = state.expandedId === id ? null : id;
      renderTable();
    });

    $id('q').oninput = (e) => {
      state.q = e.target.value;
      state.page = 1;
      renderTable();
    };

    $id('fPd').onchange = (e) => {
      state.pd = e.target.value;
      state.page = 1;
      syncUrlPdParam();
      updateFilterBadge();
      renderTable();
    };

    $id('pageLen').onchange = (e) => {
      state.pageLen = +e.target.value;
      state.page = 1;
      renderTable();
    };

    $id('fReset').onclick = () => {
      ['q', 'fPd'].forEach((i) => ($id(i).value = ''));
      state.q = state.pd = '';
      state.page = 1;
      syncUrlPdParam();
      updateFilterBadge();
      renderTable();
    };

    /* ================= Row Action Menu ================= */
    const menu = $id('rowMenu');
    const closeMenu = () => menu.classList.add('hidden');

    function openMenu(b) {
      const id = +b.dataset.id;
      if (!getPic(id)) return;
      menu.dataset.id = id;
      menu.classList.remove('hidden');
      const rect = b.getBoundingClientRect();
      const w = menu.offsetWidth;
      const h = menu.offsetHeight;
      menu.style.left = Math.max(8, Math.min(rect.right - w, innerWidth - w - 8)) + 'px';
      menu.style.top = (rect.bottom + h + 8 > innerHeight ? rect.top - h - 4 : rect.bottom + 4) + 'px';
    }

    document.addEventListener('click', (e) => {
      const b = e.target.closest('.act-btn');
      const it = e.target.closest('#rowMenu [data-act]');
      if (b) {
        const same = !menu.classList.contains('hidden') && menu.dataset.id === b.dataset.id;
        closeMenu();
        if (!same) openMenu(b);
        return;
      }
      if (it) {
        const act = it.dataset.act;
        const id = +menu.dataset.id;
        closeMenu();
        if (act === 'edit') openEditPicModal(id);
        else if (act === 'delete') openDeleteModal(id);
        return;
      }
      closeMenu();
    });

    addEventListener('scroll', closeMenu, true);
    addEventListener('resize', closeMenu);
    addEventListener('keydown', (e) => e.key === 'Escape' && closeMenu());

    /* ================= Populate PD Selects ================= */
    function populateFilterPdSelect() {
      const sel = $id('fPd');
      if (!sel) return;
      sel.innerHTML =
        `<option value="">Semua Perangkat Daerah</option>` +
        perangkatDaerahs
          .map((p) => `<option value="${p.id}">${escHtml(p.nama)}</option>`)
          .join('');
    }

    function populatePdSelect(selectId) {
      const sel = $id(selectId);
      if (!sel) return;
      sel.innerHTML =
        `<option value=""></option>` +
        perangkatDaerahs
          .map((p) => `<option value="${p.id}">${escHtml(p.nama)} — ${escHtml(p.kode_pd)}</option>`)
          .join('');
      if (sel._cs) sel._cs.refresh();
    }

    /* ================= Modal 1: Tambah PIC + QR Code Generator (PD empty) ================= */
    let currentInviteUrl = '';

    function resetPicModalToForm() {
      $id('picForm').reset();
      $id('picQrView').classList.add('hidden');
      $id('picForm').classList.remove('hidden');
      $id('picModalTitle').textContent = 'Tambah PIC Perangkat Daerah';
      $id('picModalSub').textContent = 'Daftarkan penanggung jawab untuk penerbitan tautan & QR undangan PIC';

      const sel = $id('pic_pd_id');
      sel.disabled = false;
      sel._cs?.setValue('');
      sel.value = '';
    }

    function openPicModal() {
      populatePdSelect('pic_pd_id');
      resetPicModalToForm();
      openModal('picModal');
    }

    function renderQrSvg(text) {
      const size = 25;
      const cells = Array.from({ length: size }, () => Array(size).fill(null));

      const placeFinder = (r0, c0) => {
        for (let r = -1; r <= 7; r++) {
          for (let c = -1; c <= 7; c++) {
            const rr = r0 + r;
            const cc = c0 + c;
            if (rr < 0 || rr >= size || cc < 0 || cc >= size) continue;
            const inOuter = r >= 0 && r <= 6 && c >= 0 && c <= 6;
            const onBorder = r === 0 || r === 6 || c === 0 || c === 6;
            const inCore = r >= 2 && r <= 4 && c >= 2 && c <= 4;
            cells[rr][cc] = inOuter && (onBorder || inCore);
          }
        }
      };

      placeFinder(0, 0);
      placeFinder(0, size - 7);
      placeFinder(size - 7, 0);

      for (let i = 8; i < size - 8; i++) {
        cells[6][i] = i % 2 === 0;
        cells[i][6] = i % 2 === 0;
      }

      let hash = 2166136261;
      for (let i = 0; i < text.length; i++) {
        hash ^= text.charCodeAt(i);
        hash = Math.imul(hash, 16777619);
      }

      let bitStream = hash >>> 0;
      for (let r = 0; r < size; r++) {
        for (let c = 0; c < size; c++) {
          if (cells[r][c] !== null) continue;
          bitStream = (Math.imul(bitStream, 1664525) + 1013904223 + r * 31 + c) >>> 0;
          cells[r][c] = ((bitStream >>> 16) & 1) === 1;
        }
      }

      let rects = '';
      for (let r = 0; r < size; r++) {
        for (let c = 0; c < size; c++) {
          if (cells[r][c]) {
            rects += `<rect x="${c}" y="${r}" width="1" height="1" rx="0.15" />`;
          }
        }
      }

      return `<svg viewBox="0 0 ${size} ${size}" class="w-full h-full text-slate-900" fill="currentColor" shape-rendering="crispEdges">${rects}</svg>`;
    }

    function copyInviteLink() {
      if (!currentInviteUrl) return;
      navigator.clipboard?.writeText(currentInviteUrl);
      notify({
        type: 'success',
        title: 'Tautan disalin',
        message: 'Link undangan PIC siap ditempel ke WhatsApp.',
      });
    }

   function resetPicModalToForm() {
  $id('picForm').reset();
  $id('picQrView').classList.add('hidden');
  $id('picForm').classList.remove('hidden');
  $id('picModalTitle').textContent = 'Tambah PIC Perangkat Daerah';
  $id('picModalSub').textContent =
    'Isi data PIC secara manual atau langsung buat tautan & QR undangan';

  const sel = $id('pic_pd_id');
  sel.disabled = false;
  sel._cs?.setValue('');
  sel.value = '';
}

function handlePicAction(mode) {
  const pdId = Number($id('pic_pd_id').value);
  const pd = getPd(pdId);
  const nama = $id('pic_nama').value.trim();
  const nip = $id('pic_nip').value.trim();
  const telp = $id('pic_telp').value.trim();
  const jabatan = $id('pic_jabatan').value.trim();

  if (!pd) {
    notify({
      type: 'warning',
      title: 'Perangkat Daerah wajib dipilih',
      message: 'Pilih Perangkat Daerah tujuan PIC terlebih dahulu.',
    });
    return;
  }

  // "Simpan" requires at least a name so we don't save an empty row manually
  if (mode === 'save' && !nama) {
    notify({
      type: 'warning',
      title: 'Nama PIC wajib diisi untuk simpan manual',
      message:
        'Isi Nama Lengkap PIC, atau klik "Buat QR Undangan" jika PIC akan mengisi data sendiri.',
    });
    $id('pic_nama').focus();
    return;
  }

  // Add row to table if manual data was entered (or always on 'save')
  if (nama || nip || telp || jabatan) {
    rows.unshift({
      id: Date.now(),
      perangkat_daerah_id: pdId,
      nama: nama || '(Menunggu Konfirmasi PIC)',
      nip,
      telp,
      jabatan,
    });
    state.page = 1;
    renderTable();
  }

  if (mode === 'save') {
    closeModal('picModal');
    notify({
      type: 'success',
      title: 'PIC berhasil disimpan',
      message: `${nama} (${pd.nama})`,
    });
    return;
  }

  // mode === 'qr'
  const token = Array.from(crypto.getRandomValues(new Uint8Array(12)))
    .map((b) => b.toString(16).padStart(2, '0'))
    .join('');
  currentInviteUrl = `${location.origin}/pic/undangan/${token}`;

  $id('qrPicBadge').textContent = nama ? `${nama} • ${pd.nama}` : pd.nama;
  $id('qrCodeBox').innerHTML = renderQrSvg(currentInviteUrl);
  $id('inviteLinkText').textContent = currentInviteUrl;

  $id('picModalTitle').textContent = 'Undangan PIC Siap Dibagikan';
  $id('picModalSub').textContent =
    'Bagikan QR Code atau tautan pengisian data kepada PIC';
  $id('picForm').classList.add('hidden');
  $id('picQrView').classList.remove('hidden');

  notify({
    type: 'success',
    title: 'QR Undangan dibuat',
    message: nama ? `${nama} (${pd.nama})` : `Undangan untuk ${pd.nama}`,
  });
}

// Prevent accidental Enter key submission from bypassing explicit button choice
$id('picForm').onsubmit = (e) => {
  e.preventDefault();
  handlePicAction('save');
};

    /* ================= Modal 2: Edit PIC ================= */
    function openEditPicModal(id) {
      const pic = getPic(id);
      if (!pic) return;

      populatePdSelect('edit_pic_pd_id');
      $id('edit_pic_id').value = pic.id;
      $id('edit_pic_pd_id')._cs?.setValue(String(pic.perangkat_daerah_id));
      $id('edit_pic_pd_id').value = String(pic.perangkat_daerah_id);
      $id('edit_pic_nama').value = pic.nama;
      $id('edit_pic_nip').value = pic.nip || '';
      $id('edit_pic_telp').value = pic.telp || '';
      $id('edit_pic_jabatan').value = pic.jabatan || '';

      openModal('editPicModal');
    }

    $id('editPicForm').onsubmit = (e) => {
      e.preventDefault();
      const id = Number($id('edit_pic_id').value);
      const pic = getPic(id);
      if (!pic) return;

      const pdId = Number($id('edit_pic_pd_id').value);
      const pd = getPd(pdId);
      if (!pd) {
        notify({
          type: 'warning',
          title: 'Perangkat Daerah wajib dipilih',
          message: 'Pilih Perangkat Daerah untuk PIC ini.',
        });
        return;
      }

      pic.perangkat_daerah_id = pdId;
      pic.nama = $id('edit_pic_nama').value.trim();
      pic.nip = $id('edit_pic_nip').value.trim();
      pic.telp = $id('edit_pic_telp').value.trim();
      pic.jabatan = $id('edit_pic_jabatan').value.trim();

      renderTable();
      closeModal('editPicModal');
      notify({
        type: 'success',
        title: 'Data PIC diperbarui',
        message: `${pic.nama} (${pd.nama})`,
      });
    };

    /* ================= Modal 3: Delete PIC ================= */
    let deleteTargetId = null;

    function openDeleteModal(id) {
      const pic = getPic(id);
      if (!pic) return;
      const pd = getPd(pic.perangkat_daerah_id);

      deleteTargetId = id;
      $id('deleteMsg').textContent = `Anda yakin ingin menghapus PIC "${pic.nama}" (${pd?.nama || '-'})? Tindakan ini tidak dapat dibatalkan.`;
      openModal('deleteModal');
    }

    $id('confirmDeleteBtn').onclick = () => {
      const idx = rows.findIndex((p) => p.id === deleteTargetId);
      if (idx !== -1) {
        const [removed] = rows.splice(idx, 1);
        renderTable();
        notify({
          type: 'success',
          title: 'PIC dihapus',
          message: removed.nama,
        });
      }
      closeModal('deleteModal');
    };

    /* ================= Initial Render ================= */
    populateFilterPdSelect();
    populatePdSelect('pic_pd_id');
    populatePdSelect('edit_pic_pd_id');

    if (state.pd && getPd(Number(state.pd))) {
      $id('fPd').value = state.pd;
      toggleMobileFilters();
    } else if (state.pd) {
      state.pd = '';
      syncUrlPdParam();
    }

    updateFilterBadge();
    renderTable();
  </script>
</body>
</html>