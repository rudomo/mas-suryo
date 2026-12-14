<!doctype html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Barang Habis Pakai | Mas Suryo</title>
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
                <div class="mb-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white">
                            Barang Habis Pakai
                        </h1>
                        <p class="text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                            Stok material jaringan, konektor, kabel, dan perlengkapan habis pakai di gudang Kominfo
                        </p>
                    </div>
                    <button type="button" onclick="openItem()" class="btn btn-primary shrink-0 self-start sm:self-auto">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                        </svg>
                        <span>Tambah Barang</span>
                    </button>
                </div>

                <!-- ============ PAGE CONTENT ============ -->
                <!-- [Component] Compact FilterBar (Collapsible Drawer on both Mobile & Desktop) -->
                <div class="card p-3.5 sm:p-4 mb-5">
                    <div class="flex items-center justify-end gap-2.5">
                        <div class="relative flex-1 sm:flex-initial sm:w-96 max-w-full">
                            <svg class="w-4 h-4 text-slate-400 dark:text-slate-500 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z" />
                            </svg>
                            <input id="q" type="search" placeholder="Cari nama barang, kategori, lokasi…" class="input py-2! pl-9! text-xs" />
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
                        <select id="fKat" class="input py-2! text-xs font-semibold sm:w-48">
                            <option value="">Semua Kategori</option>
                            <option value="1">Kabel &amp; Fiber</option>
                            <option value="2">Konektor &amp; Adapter</option>
                            <option value="3">Aksesoris Rack</option>
                            <option value="4">Kelistrikan</option>
                            <option value="5">Alat Kerja &amp; ATK</option>
                        </select>
                        <select id="fStat" class="input py-2! text-xs font-semibold sm:w-44">
                            <option value="">Semua Status</option>
                            <option>Tersedia</option>
                            <option>Menipis</option>
                            <option>Habis</option>
                        </select>
                        <select id="fLok" class="input py-2! text-xs font-semibold sm:w-48">
                            <option value="">Semua Lokasi</option>
                            <option>Gudang Kominfo</option>
                            <option>Rak A1 - Kabel</option>
                            <option>Lemari B2 - Konektor</option>
                            <option>Ruang Aptika</option>
                        </select>
                        <button id="fReset" type="button" class="btn btn-ghost py-2! shrink-0">
                            Reset
                        </button>
                    </div>
                </div>

                <!-- [Component] Responsive Table (Cards on Mobile, Table on Desktop) -->
                <div class="md:bg-white md:dark:bg-slate-900 md:rounded-2xl md:border md:border-slate-200 md:dark:border-slate-800 md:shadow-xs md:overflow-hidden">
                    <div class="md:overflow-x-auto">
                        <table id="tbl" class="dataTable block md:table">
                            <thead class="hidden md:table-header-group">
                                <tr>
                                    <th data-col="nama" data-sort="asc">
                                        <span class="dt-column-title">Barang</span>
                                    </th>
                                    <th data-col="jumlah" data-sort="">
                                        <span class="dt-column-title">Stok</span>
                                    </th>
                                    <th data-col="minimal" data-sort="">
                                        <span class="dt-column-title">Minimal</span>
                                    </th>
                                    <th data-col="lokasi_simpan" data-sort="">
                                        <span class="dt-column-title">Lokasi Simpan</span>
                                    </th>
                                    <th data-col="status" data-sort="">
                                        <span class="dt-column-title">Status</span>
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
        <button data-act="tambah" class="w-full flex items-center gap-2.5 px-3.5 py-2 text-xs font-semibold text-emerald-700 dark:text-emerald-400 hover:bg-emerald-50 dark:hover:bg-emerald-950/50 transition-colors cursor-pointer">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
            </svg>Tambah
        </button>
        <button data-act="pakai" class="w-full flex items-center gap-2.5 px-3.5 py-2 text-xs font-semibold text-amber-700 dark:text-amber-400 hover:bg-amber-50 dark:hover:bg-amber-950/50 transition-colors cursor-pointer">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M20 12H4" />
            </svg>Pakai
        </button>
        <div class="my-1 border-t border-slate-100 dark:border-slate-700"></div>
        <button data-act="edit" class="w-full flex items-center gap-2.5 px-3.5 py-2 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-brand-700 hover:text-white transition-colors cursor-pointer">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
            </svg>Edit
        </button>
        <div class="my-1 border-t border-slate-100 dark:border-slate-700"></div>
        <button data-act="del" class="w-full flex items-center gap-2.5 px-3.5 py-2 text-xs font-semibold text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/50 transition-colors cursor-pointer">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
            </svg>Hapus
        </button>
    </div>

    <!-- [Component] Modal: StockAdjust (Tambah / Pakai) -->
    <div id="stockModal" class="modal hidden fixed inset-0 z-50 items-start justify-center overflow-y-auto bg-slate-900/60 dark:bg-slate-950/75 backdrop-blur-xs p-4 pt-8 sm:pt-12" onclick="if (event.target === this) closeModal(this.id);">
        <div class="modal-panel bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-2xl w-full max-w-md">
            <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-800 flex items-start justify-between bg-slate-50/70 dark:bg-slate-800/60 rounded-t-2xl">
                <div>
                    <h3 id="sTitle" class="text-lg font-bold text-slate-900 dark:text-white">
                        Tambah Stok
                    </h3>
                    <p id="sSub" class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                        Masukkan jumlah barang masuk
                    </p>
                </div>
                <button onclick="closeModal('stockModal')" class="p-2 rounded-xl text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 hover:bg-slate-200/60 dark:hover:bg-slate-700/60 cursor-pointer" aria-label="Tutup">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            <form id="stockForm">
                <div class="p-6 space-y-4">
                    <div>
                        <label class="label">Nama Barang</label>
                        <input type="text" id="s_nama" class="input" readonly />
                    </div>
                    <div>
                        <label id="s_qty_label" class="label">Jumlah Tambah
                            <span class="text-rose-500">*</span></label>
                        <div class="flex">
                            <input type="number" id="s_qty" placeholder="0" class="input rounded-r-none font-mono" min="0.01" step="any" required />
                            <span id="s_satuan" class="px-3.5 inline-flex items-center border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs font-semibold text-slate-600 dark:text-slate-300 rounded-r-xl border-l-0">Pcs</span>
                        </div>
                        <p id="s_hint" class="hint"></p>
                    </div>
                </div>
                <div class="px-6 py-4 border-t border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/60 rounded-b-2xl flex justify-end gap-2">
                    <button type="button" onclick="closeModal('stockModal')" class="btn btn-ghost">
                        Batal
                    </button>
                    <button type="submit" id="sSubmit" class="btn btn-primary">
                        Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- [Component] Modal: ItemForm -->
    <div id="itemModal" class="modal hidden fixed inset-0 z-50 items-start justify-center overflow-y-auto bg-slate-900/60 dark:bg-slate-950/75 backdrop-blur-xs p-4 pt-8 sm:pt-12" onclick="if (event.target === this) closeModal(this.id);">
        <div class="modal-panel bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-2xl w-full max-w-2xl">
            <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-800 flex items-start justify-between bg-slate-50/70 dark:bg-slate-800/60 rounded-t-2xl">
                <div>
                    <h3 id="mTitle" class="text-lg font-bold text-slate-900 dark:text-white">
                        Tambah Barang Habis Pakai
                    </h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                        Isi data stok barang habis pakai, lalu simpan
                    </p>
                </div>
                <button onclick="closeModal('itemModal')" class="p-2 rounded-xl text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 hover:bg-slate-200/60 dark:hover:bg-slate-700/60 cursor-pointer" aria-label="Tutup">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            <form id="itemForm">
                <div class="p-6">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="sm:col-span-2">
                            <label class="label">Nama Barang
                                <span class="text-rose-500">*</span></label>
                            <input type="text" name="nama" placeholder="Contoh: Konektor RJ45 Cat6 Belden" class="input" id="m_nama" required />
                        </div>
                        <div>
                            <label class="label">Kategori Barang
                                <span class="text-rose-500">*</span></label>
                            <select id="m_kat" name="kategori_barang_id" class="s2" data-nosearch="1">
                                <option value="1">Kabel &amp; Fiber</option>
                                <option value="2">Konektor &amp; Adapter</option>
                                <option value="3">Aksesoris Rack</option>
                                <option value="4">Kelistrikan</option>
                                <option value="5">Alat Kerja &amp; ATK</option>
                            </select>
                        </div>
                        <div>
                            <label class="label">Satuan
                                <span class="text-rose-500">*</span></label>
                            <select id="m_satuan" name="satuan" class="s2" data-tags="1" data-placeholder="Pilih atau ketik satuan baru…">
                                <option></option>
                                <option>Pcs</option>
                                <option>Box</option>
                                <option>Roll</option>
                                <option>Meter</option>
                                <option>Pack</option>
                                <option>Unit</option>
                                <option>Set</option>
                            </select>
                        </div>
                        <div>
                            <label class="label">Jumlah Stok
                                <span class="text-rose-500">*</span></label>
                            <input type="number" name="jumlah" id="m_jumlah" placeholder="0" class="input font-mono" min="0" step="any" required />
                        </div>
                        <div>
                            <label class="label">Stok Minimal
                                <span class="text-rose-500">*</span></label>
                            <input type="number" name="minimal" id="m_minimal" placeholder="0" class="input font-mono" min="0" step="any" required />
                        </div>
                        <div class="sm:col-span-2">
                            <label class="label">Lokasi Simpan
                                <span class="text-rose-500">*</span></label>
                            <select id="m_lok" name="lokasi_simpan" class="s2" data-tags="1" data-placeholder="Pilih atau ketik lokasi simpan baru…">
                                <option></option>
                                <option>Gudang Kominfo</option>
                                <option>Rak A1 - Kabel</option>
                                <option>Lemari B2 - Konektor</option>
                                <option>Ruang Aptika</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="px-6 py-4 border-t border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/60 rounded-b-2xl flex justify-end gap-2">
                    <button type="button" onclick="closeModal('itemModal')" class="btn btn-ghost">
                        Batal
                    </button>
                    <button type="submit" class="btn btn-primary">
                        Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- [Component] Modal: Confirm -->
    <div id="confirmModal" class="modal hidden fixed inset-0 z-50 items-center justify-center bg-slate-900/60 dark:bg-slate-950/75 backdrop-blur-xs p-4" onclick="if (event.target === this) closeModal(this.id);">
        <div class="modal-panel bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-2xl w-full max-w-sm p-6 text-center">
            <div class="w-12 h-12 mx-auto rounded-full bg-rose-50 dark:bg-rose-950/60 text-rose-600 dark:text-rose-400 flex items-center justify-center mb-3">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
                </svg>
            </div>
            <h3 class="text-base font-bold text-slate-900 dark:text-white">
                Hapus barang?
            </h3>
            <p id="cName" class="text-sm text-slate-500 dark:text-slate-400 mt-1">
                Tindakan ini tidak dapat dibatalkan.
            </p>
            <div class="flex gap-2 mt-5">
                <button onclick="closeModal('confirmModal')" class="btn btn-ghost flex-1">
                    Tidak
                </button>
                <button id="cOk" class="btn btn-danger flex-1">
                    Ya, Hapus
                </button>
            </div>
        </div>
    </div>

    <?php include '_include.utilities-script.php'; ?>
    <?php include '_include.modal-script.php'; ?>
    <?php include '_include.notify-script.php'; ?>
    <?php include '_include.select-script.php'; ?>

    <script>
        /* ---------- lookup & sample dataset ---------- */
        const KATEGORI_MAP = {
            1: "Kabel & Fiber",
            2: "Konektor & Adapter",
            3: "Aksesoris Rack",
            4: "Kelistrikan",
            5: "Alat Kerja & ATK",
        };

        // const CONSUMABLE_ICONS = {
        //     // 1: Kabel & Fiber (cable / spool)
        //     1: `<svg class="w-4 h-4 text-sky-600 dark:text-sky-400" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1" /></svg>`,
        //     // 2: Konektor & Adapter (plug)
        //     2: `<svg class="w-4 h-4 text-indigo-600 dark:text-indigo-400" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 3v2m6-2v2M9 5h6a2 2 0 012 2v4a5 5 0 01-5 5h0a5 5 0 01-5-5V7a2 2 0 012-2zm3 11v5" /></svg>`,
        //     // 3: Aksesoris Rack (screw / nut / hardware)
        //     3: `<svg class="w-4 h-4 text-teal-600 dark:text-teal-400" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" /><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /></svg>`,
        //     // 4: Kelistrikan (lightning bolt)
        //     4: `<svg class="w-4 h-4 text-amber-600 dark:text-amber-400" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z" /></svg>`,
        //     // 5: Alat Kerja & ATK (wrench / tools)
        //     5: `<svg class="w-4 h-4 text-violet-600 dark:text-violet-400" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14.7 6.3a1 1 0 000 1.4l1.6 1.6a1 1 0 001.4 0l3.77-3.77a6 6 0 01-7.94 7.94l-6.91 6.91a2.12 2.12 0 01-3-3l6.91-6.91a6 6 0 017.94-7.94l-3.76 3.76z" /></svg>`,
        // };

        // const DEFAULT_CONSUMABLE_ICON = `<svg class="w-4 h-4 text-brand-700 dark:text-brand-400" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" /></svg>`;

        // function consumableIcon(katId) {
        //     const svg = CONSUMABLE_ICONS[Number(katId)] || DEFAULT_CONSUMABLE_ICON;
        //     return `<div class="w-9 h-9 rounded-xl bg-slate-100 dark:bg-slate-800 flex items-center justify-center shrink-0">${svg}</div>`;
        // }

        const STATUS_BADGE = {
            Tersedia:
                "bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800/70",
            Menipis:
                "bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-800/70",
            Habis:
                "bg-rose-50 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800/70",
        };

        const rows = [
            {
                id: 1,
                kategori_barang_id: 1,
                nama: "Kabel UTP Cat6 Belden (305m)",
                satuan: "Box",
                minimal: 2,
                jumlah: 8,
                lokasi_simpan: "Rak A1 - Kabel",
            },
            {
                id: 2,
                kategori_barang_id: 2,
                nama: "Konektor RJ45 Cat6 AMP (100 pcs)",
                satuan: "Pack",
                minimal: 3,
                jumlah: 2,
                lokasi_simpan: "Lemari B2 - Konektor",
            },
            {
                id: 3,
                kategori_barang_id: 1,
                nama: "Patch Cord Fiber Optic LC-LC 3m",
                satuan: "Pcs",
                minimal: 10,
                jumlah: 24,
                lokasi_simpan: "Rak A1 - Kabel",
            },
            {
                id: 4,
                kategori_barang_id: 2,
                nama: "Fast Connector SC/UPC",
                satuan: "Pcs",
                minimal: 20,
                jumlah: 0,
                lokasi_simpan: "Lemari B2 - Konektor",
            },
            {
                id: 5,
                kategori_barang_id: 3,
                nama: "Cable Ties 20cm Hitam (100 pcs)",
                satuan: "Pack",
                minimal: 5,
                jumlah: 14,
                lokasi_simpan: "Gudang Kominfo",
            },
            {
                id: 6,
                kategori_barang_id: 3,
                nama: "Cage Nut & Baut Rack M6 (50 set)",
                satuan: "Pack",
                minimal: 2,
                jumlah: 5,
                lokasi_simpan: "Gudang Kominfo",
            },
            {
                id: 7,
                kategori_barang_id: 4,
                nama: "Kabel Power C13-C14 1.8m",
                satuan: "Pcs",
                minimal: 5,
                jumlah: 4,
                lokasi_simpan: "Gudang Kominfo",
            },
            {
                id: 8,
                kategori_barang_id: 1,
                nama: "Kabel Dropcore FO 1 Core (1000m)",
                satuan: "Roll",
                minimal: 1,
                jumlah: 3,
                lokasi_simpan: "Rak A1 - Kabel",
            },
            {
                id: 9,
                kategori_barang_id: 5,
                nama: "Label Tape Brother 12mm Putih",
                satuan: "Roll",
                minimal: 3,
                jumlah: 6,
                lokasi_simpan: "Ruang Aptika",
            },
            {
                id: 10,
                kategori_barang_id: 2,
                nama: "Barrel / Coupler RJ45 Cat6",
                satuan: "Pcs",
                minimal: 10,
                jumlah: 10,
                lokasi_simpan: "Lemari B2 - Konektor",
            },
            {
                id: 11,
                kategori_barang_id: 4,
                nama: "Stop Kontak PDU 6 Lubang Rackmount",
                satuan: "Unit",
                minimal: 2,
                jumlah: 0,
                lokasi_simpan: "Gudang Kominfo",
            },
        ];

        const getStatus = (r) => {
            if (Number(r.jumlah) <= 0) return "Habis";
            if (Number(r.jumlah) <= Number(r.minimal)) return "Menipis";
            return "Tersedia";
        };

        const fmtNum = (n) => {
            const num = Number(n);
            return Number.isFinite(num)
                ? num.toLocaleString("id-ID", { maximumFractionDigits: 2 })
                : "0";
        };

        /* ---------- table state ---------- */
        const state = {
            q: "",
            kategori: "",
            status: "",
            lokasi: "",
            sortCol: "nama",
            sortDir: "asc",
            page: 1,
            pageLen: 10,
            expandedId: null,
        };

        /* ---------- cell templates ---------- */
        const escHtml = (s) =>
            String(s ?? "").replace(
                /[&<>"]/g,
                (c) =>
                    ({
                        "&": "&amp;",
                        "<": "&lt;",
                        ">": "&gt;",
                        '"': "&quot;",
                    })[c],
            );
        const statusBadge = (st) =>
            `<span class="badge ${STATUS_BADGE[st] || ""}">${escHtml(st)}</span>`;
        const mobileField = (label, val) => `
      <div class="flex flex-col">
        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500">${label}</span>
        <span class="mt-0.5 text-slate-800 dark:text-slate-200">${val}</span>
      </div>`;

        /* ---------- filter + sort + paginate ---------- */
        function getFilteredSorted() {
            const q = state.q.trim().toLowerCase();
            const filtered = rows.filter((r) => {
                const st = getStatus(r);
                const katNama = KATEGORI_MAP[r.kategori_barang_id] || "";
                if (
                    state.kategori &&
                    String(r.kategori_barang_id) !== state.kategori
                )
                    return false;
                if (state.status && st !== state.status) return false;
                if (state.lokasi && r.lokasi_simpan !== state.lokasi)
                    return false;
                if (q) {
                    const hay =
                        `${r.nama} ${katNama} ${r.satuan} ${r.lokasi_simpan} ${st} ${r.jumlah} ${r.minimal}`.toLowerCase();
                    if (!hay.includes(q)) return false;
                }
                return true;
            });

            const { sortCol, sortDir } = state;
            if (sortCol) {
                const mult = sortDir === "desc" ? -1 : 1;
                filtered.sort((a, b) => {
                    const va =
                        sortCol === "status" ? getStatus(a) : a[sortCol];
                    const vb =
                        sortCol === "status" ? getStatus(b) : b[sortCol];
                    if (typeof va === "number" && typeof vb === "number")
                        return (va - vb) * mult;
                    return (
                        String(va).localeCompare(String(vb), "id", {
                            numeric: true,
                            sensitivity: "base",
                        }) * mult
                    );
                });
            }
            return filtered;
        }

        function buildPageNumbers(current, total) {
            if (total <= 7)
                return Array.from({ length: total }, (_, i) => i + 1);
            const pages = [1];
            if (current > 3) pages.push("...");
            const start = Math.max(2, current - 1);
            const end = Math.min(total - 1, current + 1);
            for (let i = start; i <= end; i++) pages.push(i);
            if (current < total - 2) pages.push("...");
            pages.push(total);
            return pages;
        }

        function renderTable() {
            const filtered = getFilteredSorted();
            const totalFiltered = filtered.length;
            const totalPages = Math.max(
                1,
                Math.ceil(totalFiltered / state.pageLen),
            );
            if (state.page > totalPages) state.page = totalPages;

            const startIdx = (state.page - 1) * state.pageLen;
            const pageRows = filtered.slice(
                startIdx,
                startIdx + state.pageLen,
            );
            const tbody = $id("tblBody");

            if (!pageRows.length) {
                const msg = rows.length
                    ? "Tidak ada barang yang cocok"
                    : "Tidak ada data";
                tbody.innerHTML = `<tr class="block md:table-row bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800"><td colspan="6" class="dt-empty">${msg}</td></tr>`;
            } else {
                tbody.innerHTML = pageRows
                    .map((r) => {
                        const isOpen = state.expandedId === r.id;
                        const st = getStatus(r);
                        const katNama =
                            KATEGORI_MAP[r.kategori_barang_id] ||
                            `Kategori #${r.kategori_barang_id}`;
                        return `
          <tr data-id="${r.id}" class="mobile-card block md:table-row relative bg-white dark:bg-slate-900 md:bg-transparent md:dark:bg-transparent rounded-2xl md:rounded-none border border-slate-200 dark:border-slate-800 md:border-0 shadow-xs md:shadow-none p-4 md:p-0 cursor-pointer md:cursor-default transition hover:border-slate-300 dark:hover:border-slate-700">
            <!-- Name, Category Icon & Mobile Status Badge -->
            <td class="block md:table-cell pr-9 md:pr-4">
              <div class="flex items-start md:items-center gap-3">
                ${consumableIcon(r.kategori_barang_id)}
                <div class="min-w-0 flex-1">
                  <div class="font-bold text-slate-900 dark:text-slate-100 leading-snug">${escHtml(r.nama)}</div>
                  <div class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">${escHtml(katNama)}</div>
                  <div class="mt-2.5 flex items-center gap-2 md:hidden">
                    ${statusBadge(st)}
                    <span class="font-mono text-xs font-semibold text-slate-700 dark:text-slate-300">${fmtNum(r.jumlah)} ${escHtml(r.satuan)}</span>
                  </div>
                </div>
              </div>
            </td>

            <!-- Desktop-only columns -->
            <td class="hidden md:table-cell">
              <span class="font-mono text-xs font-bold text-slate-900 dark:text-slate-100">${fmtNum(r.jumlah)}</span>
              <span class="text-xs text-slate-500 dark:text-slate-400 ml-1">${escHtml(r.satuan)}</span>
            </td>
            <td class="hidden md:table-cell">
              <span class="font-mono text-xs text-slate-700 dark:text-slate-300">${fmtNum(r.minimal)}</span>
              <span class="text-xs text-slate-400 dark:text-slate-500 ml-1">${escHtml(r.satuan)}</span>
            </td>
            <td class="hidden md:table-cell text-slate-700 dark:text-slate-300">${escHtml(r.lokasi_simpan)}</td>
            <td class="hidden md:table-cell">${statusBadge(st)}</td>

            <!-- Mobile 1-column expandable details (revealed on row click) -->
            <td class="${isOpen ? "block" : "hidden"} md:hidden mt-3 pt-3 border-t border-slate-100 dark:border-slate-800">
              <div class="grid grid-cols-1 gap-2.5 text-xs">
                ${mobileField("Jumlah Stok", `<span class="font-mono font-semibold">${fmtNum(r.jumlah)} ${escHtml(r.satuan)}</span>`)}
                ${mobileField("Stok Minimal", `<span class="font-mono">${fmtNum(r.minimal)} ${escHtml(r.satuan)}</span>`)}
                ${mobileField("Lokasi Simpan", escHtml(r.lokasi_simpan))}
              </div>
            </td>

            <!-- Action menu trigger -->
            <td class="block md:table-cell absolute top-3 right-3 md:static md:text-right">
              <button type="button" class="act-btn p-1.5 rounded-lg text-slate-500 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-800 dark:hover:text-slate-200 cursor-pointer" data-id="${r.id}" aria-label="Aksi">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 5v.01M12 12v.01M12 19v.01"/></svg>
              </button>
            </td>
          </tr>`;
                    })
                    .join("");
            }

            // Info text
            const infoEl = $id("dtInfo");
            if (!totalFiltered) {
                infoEl.textContent = rows.length
                    ? `Tidak ada data (disaring dari ${rows.length} barang)`
                    : "Tidak ada data";
            } else {
                const from = startIdx + 1;
                const to = startIdx + pageRows.length;
                const filterNote =
                    totalFiltered < rows.length
                        ? ` (disaring dari ${rows.length})`
                        : "";
                infoEl.textContent = `Menampilkan ${from}–${to} dari ${totalFiltered} barang${filterNote}`;
            }

            // Pagination buttons
            const pagingEl = $id("dtPaging");
            if (!totalFiltered) {
                pagingEl.innerHTML = "";
            } else {
                const btns = [];
                btns.push(
                    `<button type="button" class="dt-paging-button previous" data-page="${state.page - 1}" ${state.page === 1 ? "disabled" : ""} aria-label="Sebelumnya">‹</button>`,
                );
                for (const p of buildPageNumbers(state.page, totalPages)) {
                    if (p === "...") {
                        btns.push(
                            `<span class="px-1.5 text-xs text-slate-400 dark:text-slate-500 self-center">…</span>`,
                        );
                    } else {
                        btns.push(
                            `<button type="button" class="dt-paging-button ${p === state.page ? "current" : ""}" data-page="${p}">${p}</button>`,
                        );
                    }
                }
                btns.push(
                    `<button type="button" class="dt-paging-button next" data-page="${state.page + 1}" ${state.page === totalPages ? "disabled" : ""} aria-label="Berikutnya">›</button>`,
                );
                pagingEl.innerHTML = btns.join("");
            }

            // Sync sort indicators
            document
                .querySelectorAll("#tbl thead th[data-col]")
                .forEach((th) => {
                    th.dataset.sort =
                        th.dataset.col === state.sortCol
                            ? state.sortDir
                            : "";
                });
        }

        /* ---------- sorting (desktop) ---------- */
        document
            .querySelector("#tbl thead")
            .addEventListener("click", (e) => {
                const th = e.target.closest("th[data-col]");
                if (!th) return;
                const col = th.dataset.col;
                if (state.sortCol === col) {
                    state.sortDir =
                        state.sortDir === "asc" ? "desc" : "asc";
                } else {
                    state.sortCol = col;
                    state.sortDir = "asc";
                }
                state.page = 1;
                renderTable();
            });

        /* ---------- pagination click ---------- */
        $id("dtPaging").addEventListener("click", (e) => {
            const btn = e.target.closest("button[data-page]");
            if (!btn || btn.disabled) return;
            state.page = +btn.dataset.page;
            renderTable();
        });

        /* ---------- mobile card click -> expand/collapse rest of data ---------- */
        $id("tblBody").addEventListener("click", (e) => {
            if (innerWidth >= 768) return;
            if (e.target.closest(".act-btn")) return;
            const tr = e.target.closest("tr[data-id]");
            if (!tr) return;
            const id = +tr.dataset.id;
            state.expandedId = state.expandedId === id ? null : id;
            renderTable();
        });

        /* ---------- filters ---------- */
        function updateFilterBadge() {
            const activeCount = [
                state.kategori,
                state.status,
                state.lokasi,
            ].filter(Boolean).length;
            const badge = $id("filterBadge");
            badge.textContent = activeCount;
            badge.classList.toggle("hidden", activeCount === 0);
        }

        $id("q").oninput = (e) => {
            state.q = e.target.value;
            state.page = 1;
            renderTable();
        };
        $id("fKat").onchange = (e) => {
            state.kategori = e.target.value;
            state.page = 1;
            updateFilterBadge();
            renderTable();
        };
        $id("fStat").onchange = (e) => {
            state.status = e.target.value;
            state.page = 1;
            updateFilterBadge();
            renderTable();
        };
        $id("fLok").onchange = (e) => {
            state.lokasi = e.target.value;
            state.page = 1;
            updateFilterBadge();
            renderTable();
        };
        $id("pageLen").onchange = (e) => {
            state.pageLen = +e.target.value;
            state.page = 1;
            renderTable();
        };
        $id("fReset").onclick = () => {
            ["q", "fKat", "fStat", "fLok"].forEach(
                (i) => ($id(i).value = ""),
            );
            state.q = state.kategori = state.status = state.lokasi = "";
            state.page = 1;
            updateFilterBadge();
            renderTable();
        };

        /* ---------- row action menu (3 dots) ---------- */
        const menu = $id("rowMenu");
        const closeMenu = () => menu.classList.add("hidden");
        function openMenu(b) {
            menu.dataset.id = b.dataset.id;
            menu.classList.remove("hidden");
            const r = b.getBoundingClientRect(),
                w = menu.offsetWidth,
                h = menu.offsetHeight;
            menu.style.left =
                Math.max(8, Math.min(r.right - w, innerWidth - w - 8)) +
                "px";
            menu.style.top =
                (r.bottom + h + 8 > innerHeight
                    ? r.top - h - 4
                    : r.bottom + 4) + "px";
        }
        document.addEventListener("click", (e) => {
            const b = e.target.closest(".act-btn"),
                it = e.target.closest("#rowMenu [data-act]");
            if (b) {
                const same =
                    !menu.classList.contains("hidden") &&
                    menu.dataset.id === b.dataset.id;
                closeMenu();
                if (!same) openMenu(b);
                return;
            }
            if (it) {
                const a = it.dataset.act,
                    id = +menu.dataset.id;
                closeMenu();
                if (a === "tambah") openStock(id, "tambah");
                else if (a === "pakai") openStock(id, "pakai");
                else if (a === "edit") openItem(id);
                else if (a === "del") askDelete(id);
                return;
            }
            closeMenu();
        });

        /* ---------- add / edit modal ---------- */
        const BLANK = {
            kategori_barang_id: 1,
            nama: "",
            satuan: "Pcs",
            minimal: 0,
            jumlah: 0,
            lokasi_simpan: "",
        };
        const getRow = (id) => rows.find((x) => x.id === id);
        let editId = null,
            delId = null,
            nid = rows.length + 1;

        function openItem(id) {
            const d = Object.assign({}, BLANK, id ? getRow(id) : {});
            editId = id || null;
            $id("mTitle").textContent = editId
                ? "Edit Barang Habis Pakai"
                : "Tambah Barang Habis Pakai";
            $id("m_nama").value = d.nama;
            $id("m_jumlah").value = d.jumlah;
            $id("m_minimal").value = d.minimal;

            $id("m_kat")._cs.setValue(d.kategori_barang_id);
            $id("m_satuan")._cs.setValue(d.satuan);
            $id("m_lok")._cs.setValue(d.lokasi_simpan || "");

            openModal("itemModal");
            $id("m_nama").focus();
        }

        $id("itemForm").onsubmit = (e) => {
            e.preventDefault();
            const satuanVal = $id("m_satuan").value.trim();
            if (!satuanVal) {
                notify({
                    type: "warning",
                    title: "Satuan wajib diisi",
                    message: "Pilih atau ketik satuan terlebih dahulu.",
                });
                $id("m_satuan")._cs.open();
                return;
            }

            const lokVal = $id("m_lok").value.trim();
            if (!lokVal) {
                notify({
                    type: "warning",
                    title: "Lokasi wajib diisi",
                    message:
                        "Pilih atau ketik lokasi simpan terlebih dahulu.",
                });
                $id("m_lok")._cs.open();
                return;
            }

            const fLok = $id("fLok");
            if (![...fLok.options].some((o) => o.value === lokVal)) {
                fLok.appendChild(new Option(lokVal, lokVal));
            }

            const d = {
                id: editId || nid++,
                kategori_barang_id: Number($id("m_kat").value),
                nama: $id("m_nama").value.trim(),
                satuan: satuanVal,
                minimal: parseFloat($id("m_minimal").value) || 0,
                jumlah: parseFloat($id("m_jumlah").value) || 0,
                lokasi_simpan: lokVal,
            };

            if (editId) {
                const idx = rows.findIndex((x) => x.id === editId);
                if (idx !== -1) rows[idx] = d;
                notify({
                    type: "success",
                    title: "Barang diperbarui",
                    message: d.nama,
                });
            } else {
                rows.unshift(d);
                notify({
                    type: "success",
                    title: "Barang ditambahkan",
                    message: d.nama,
                });
            }
            renderTable();
            closeModal("itemModal");
        };

        /* ---------- tambah / pakai stock modal ---------- */
        let stockId = null,
            stockMode = "tambah";

        function openStock(id, mode) {
            const item = getRow(id);
            if (!item) return;
            stockId = id;
            stockMode = mode;

            const isTambah = mode === "tambah";
            $id("sTitle").textContent = isTambah
                ? "Tambah Stok Barang"
                : "Pakai Barang";
            $id("sSub").textContent = isTambah
                ? "Tambahkan jumlah barang baru ke stok"
                : "Kurangi stok barang yang digunakan";
            $id("s_nama").value = item.nama;
            $id("s_qty_label").innerHTML =
                `${isTambah ? "Jumlah Tambah" : "Jumlah Pakai"} <span class="text-rose-500">*</span>`;
            $id("s_satuan").textContent = item.satuan;
            $id("s_qty").value = "";
            $id("s_qty").max = isTambah ? "" : item.jumlah;
            $id("s_hint").textContent =
                `Stok saat ini: ${fmtNum(item.jumlah)} ${item.satuan}`;

            const btn = $id("sSubmit");
            btn.textContent = isTambah ? "Tambah" : "Pakai";
            btn.className = isTambah
                ? "btn btn-primary"
                : "btn bg-amber-600 hover:bg-amber-700 text-white shadow-xs";

            openModal("stockModal");
            $id("s_qty").focus();
        }

        $id("stockForm").onsubmit = (e) => {
            e.preventDefault();
            const item = getRow(stockId);
            if (!item) return;

            const qty = parseFloat($id("s_qty").value);
            if (!Number.isFinite(qty) || qty <= 0) {
                notify({
                    type: "warning",
                    title: "Jumlah tidak valid",
                    message: "Masukkan jumlah lebih dari 0.",
                });
                return;
            }

            if (stockMode === "pakai" && qty > item.jumlah) {
                notify({
                    type: "error",
                    title: "Stok tidak mencukupi",
                    message: `Sisa stok ${item.nama} hanya ${fmtNum(item.jumlah)} ${item.satuan}.`,
                });
                return;
            }

            const delta = stockMode === "tambah" ? qty : -qty;
            item.jumlah =
                Math.round((Number(item.jumlah) + delta) * 10000) / 10000;

            renderTable();
            closeModal("stockModal");
            notify({
                type: "success",
                title:
                    stockMode === "tambah"
                        ? "Stok ditambahkan"
                        : "Barang dipakai",
                message: `${item.nama} (${stockMode === "tambah" ? "+" : "-"}${fmtNum(qty)} ${item.satuan}) • Sisa: ${fmtNum(item.jumlah)} ${item.satuan}`,
            });
        };

        /* ---------- delete with yes/no confirmation ---------- */
        function askDelete(id) {
            delId = id;
            $id("cName").textContent =
                getRow(id).nama + " akan dihapus permanen.";
            openModal("confirmModal");
        }

        $id("cOk").onclick = () => {
            const idx = rows.findIndex((x) => x.id === delId);
            const n = idx !== -1 ? rows[idx].nama : "";
            if (idx !== -1) rows.splice(idx, 1);
            if (state.expandedId === delId) state.expandedId = null;
            renderTable();
            closeModal("confirmModal");
            notify({
                type: "error",
                title: "Barang dihapus",
                message: n + " telah dihapus permanen.",
            });
        };

        addEventListener("scroll", closeMenu, true);
        addEventListener("resize", closeMenu);
        addEventListener(
            "keydown",
            (e) => e.key === "Escape" && closeMenu(),
        );

        /* ---------- initial render ---------- */
        renderTable();
    </script>
</body>
</html>