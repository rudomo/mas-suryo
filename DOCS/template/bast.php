<!doctype html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Arsip &amp; Cetak BAST | Mas Suryo</title>
    <?php include '_include.style.php'; ?>
    <style>
        #printHost {
            display: none;
        }

        @media print {
            @page {
                size: A4;
                margin: 12mm;
            }

            body>*:not(#printHost) {
                display: none !important;
            }

            #printHost {
                display: block !important;
            }

            #printHost .bast-paper {
                width: auto !important;
                padding: 0 !important;
                margin: 0 !important;
            }

            body {
                background: #fff !important;
            }

            * {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }

        .bast-sign {
            break-inside: avoid;
        }
    </style>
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
                            Berita Acara Serah Terima (BAST)
                        </h1>
                        <p class="text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                            Arsip dokumen penyerahan dan penarikan perangkat jaringan Perangkat Daerah
                        </p>
                    </div>
                    <button type="button" onclick="openPemasanganModal()" class="btn btn-primary shrink-0 self-start sm:self-auto">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                        </svg>
                        <span>Pemasangan Barang</span>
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
                            <input id="q" type="search" placeholder="Cari nomor BAST, PD, PIC, perangkat, serial…" class="input py-2! pl-9! text-xs" />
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
                        <select id="fJenis" class="input py-2! text-xs font-semibold sm:w-44">
                            <option value="">Semua Jenis</option>
                            <option value="penyerahan">Penyerahan</option>
                            <option value="penarikan">Penarikan</option>
                        </select>
                        <select id="fPd" class="input py-2! text-xs font-semibold sm:w-52">
                            <option value="">Semua Perangkat Daerah</option>
                            <option value="1">Bappeda Litbang</option>
                            <option value="2">Dinas Kesehatan</option>
                            <option value="3">Dinas Pendidikan</option>
                            <option value="4">Kecamatan Ponorogo</option>
                            <option value="5">RSUD Dr. Harjono</option>
                        </select>
                        <select id="fStatus" class="input py-2! text-xs font-semibold sm:w-48">
                            <option value="">Semua Status Arsip</option>
                            <option value="uploaded">Sudah Diunggah</option>
                            <option value="pending">Belum Diunggah</option>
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
                                    <th data-col="nomor_bast" data-sort="desc">
                                        <span class="dt-column-title">Nomor &amp; Tanggal BAST</span>
                                    </th>
                                    <th data-col="jenis" data-sort="">
                                        <span class="dt-column-title">Jenis</span>
                                    </th>
                                    <th data-col="perangkat_daerah" data-sort="">
                                        <span class="dt-column-title">Perangkat Daerah &amp; PIC</span>
                                    </th>
                                    <th data-col="perangkat" data-sort="">
                                        <span class="dt-column-title">Perangkat</span>
                                    </th>
                                    <th data-col="status" data-sort="">
                                        <span class="dt-column-title">Status Arsip</span>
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
    <div id="rowMenu" class="hidden fixed z-50 w-48 py-1.5 bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 shadow-xl">
        <button data-act="detail" class="w-full flex items-center gap-2.5 px-3.5 py-2 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700/70 transition-colors cursor-pointer">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
            </svg>Detail BAST
        </button>
        <button data-act="edit" class="w-full flex items-center gap-2.5 px-3.5 py-2 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700/70 transition-colors cursor-pointer">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
            </svg>Edit &amp; Unggah PDF
        </button>
        <div class="my-1 border-t border-slate-100 dark:border-slate-700"></div>
        <button data-act="print" class="w-full flex items-center gap-2.5 px-3.5 py-2 text-xs font-semibold text-sky-700 dark:text-sky-400 hover:bg-sky-50 dark:hover:bg-sky-950/50 transition-colors cursor-pointer">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
            </svg>Pratinjau &amp; Cetak
        </button>
        <button id="actDownloadBast" data-act="download_bast" class="w-full flex items-center gap-2.5 px-3.5 py-2 text-xs font-semibold text-emerald-700 dark:text-emerald-400 hover:bg-emerald-50 dark:hover:bg-emerald-950/50 transition-colors cursor-pointer">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
            </svg>Download BAST
        </button>
    </div>

    <!-- [Component] Modal 1: Detail BAST -->
    <div id="detailModal" class="modal hidden fixed inset-0 z-50 items-center justify-center bg-slate-900/60 dark:bg-slate-950/75 backdrop-blur-xs p-4" onclick="if (event.target === this) closeModal(this.id);">
        <div class="modal-panel bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-2xl w-full max-w-2xl max-h-[92vh] flex flex-col overflow-hidden">
            <div class="px-5 py-3.5 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between gap-3 bg-slate-50/70 dark:bg-slate-800/60">
                <div class="min-w-0">
                    <h3 id="detailModalTitle" class="text-base font-bold text-slate-900 dark:text-white truncate">
                        Detail BAST
                    </h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        Ringkasan metadata dan daftar perangkat terlampir
                    </p>
                </div>
                <button type="button" onclick="closeModal('detailModal')" class="p-2 rounded-xl text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 hover:bg-slate-200/60 dark:hover:bg-slate-700/60 cursor-pointer" aria-label="Tutup">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            <div id="detailBody" class="p-6 overflow-y-auto"></div>
            <div class="px-5 py-3.5 border-t border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/60 flex justify-end gap-2">
                <button type="button" onclick="closeModal('detailModal')" class="btn btn-ghost">
                    Tutup
                </button>
                <button type="button" id="detailPrint" class="btn btn-primary">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                    </svg>
                    Pratinjau &amp; Cetak
                </button>
            </div>
        </div>
    </div>

    <!-- [Component] Modal 2: Edit BAST & Upload Signed PDF -->
    <div id="editModal" class="modal hidden fixed inset-0 z-50 items-center justify-center bg-slate-900/60 dark:bg-slate-950/75 backdrop-blur-xs p-4" onclick="if (event.target === this) closeModal(this.id);">
        <div class="modal-panel bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-2xl w-full max-w-xl max-h-[92vh] flex flex-col overflow-hidden">
            <div class="px-5 py-3.5 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between gap-3 bg-slate-50/70 dark:bg-slate-800/60">
                <div class="min-w-0">
                    <h3 id="editModalTitle" class="text-base font-bold text-slate-900 dark:text-white truncate">
                        Edit BAST
                    </h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        Perbarui nomor, tanggal, PIC, catatan, atau unggah dokumen bertandatangan
                    </p>
                </div>
                <button type="button" onclick="closeModal('editModal')" class="p-2 rounded-xl text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 hover:bg-slate-200/60 dark:hover:bg-slate-700/60 cursor-pointer" aria-label="Tutup">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            <form id="editForm" class="contents">
                <div class="p-6 overflow-y-auto space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="label">Nomor BAST <span class="text-rose-500">*</span></label>
                            <input type="text" id="e_nomor" placeholder="045.2/000/405.28/2026" class="input font-mono" required />
                        </div>
                        <div>
                            <label class="label">Tanggal BAST <span class="text-rose-500">*</span></label>
                            <input type="date" id="e_tanggal" class="input" required />
                        </div>
                        <div>
                            <label class="label">Jenis BAST</label>
                            <input type="text" id="e_jenis" class="input" readonly />
                        </div>
                        <div>
                            <label class="label">Perangkat Daerah</label>
                            <input type="text" id="e_pd" class="input" readonly />
                        </div>
                        <div class="sm:col-span-2">
                            <label class="label">PIC Perangkat Daerah <span class="text-rose-500">*</span></label>
                            <select id="e_pic" class="s2" data-nosearch="1" data-placeholder="Pilih PIC…"></select>
                        </div>
                    </div>

                    <div>
                        <label class="label">Catatan / Detail Lokasi Penempatan</label>
                        <textarea id="e_catatan" rows="2" placeholder="Detail ruangan/rak pemasangan atau catatan BAST…" class="input"></textarea>
                    </div>

                    <!-- Signed PDF Upload / Status Box -->
                    <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 space-y-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-bold text-slate-700 dark:text-slate-200">File Arsip BAST (PDF Bertandatangan)</span>
                            <span id="e_file_badge"></span>
                        </div>
                        <p id="e_file_info" class="font-mono text-[11px] text-slate-500 dark:text-slate-400 break-all"></p>
                        <div class="flex flex-wrap items-center gap-2 pt-1">
                            <label class="btn btn-ghost py-1.5! px-3! text-xs cursor-pointer">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                                </svg>
                                <span id="e_upload_label">Pilih File PDF</span>
                                <input type="file" id="e_upload" accept="application/pdf" class="hidden" />
                            </label>
                            <button type="button" id="e_clear_file" class="hidden btn py-1.5! px-3! text-xs text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/50 border border-rose-200 dark:border-rose-800/70">
                                Hapus File Arsip
                            </button>
                        </div>
                    </div>
                </div>
                <div class="px-5 py-3.5 border-t border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/60 flex justify-end gap-2">
                    <button type="button" onclick="closeModal('editModal')" class="btn btn-ghost">
                        Batal
                    </button>
                    <button type="submit" class="btn btn-primary">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- [Component] Modal 3: BAST Preview + Print / PDF / Upload -->
    <div id="bastModal" class="modal hidden fixed inset-0 z-50 items-center justify-center bg-slate-900/60 dark:bg-slate-950/75 backdrop-blur-xs p-4" onclick="if (event.target === this) closeModal(this.id);">
        <div class="modal-panel bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-2xl w-full max-w-4xl max-h-[92vh] flex flex-col overflow-hidden">
            <div class="px-5 py-3.5 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between gap-3 bg-slate-50/70 dark:bg-slate-800/60">
                <div class="min-w-0">
                    <h3 id="bastModalTitle" class="text-base font-bold text-slate-900 dark:text-white truncate">
                        Pratinjau BAST
                    </h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        Cetak, unduh sebagai PDF, atau unggah dokumen bertandatangan
                    </p>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <button type="button" id="btnPrint" class="btn btn-ghost">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                        </svg>
                        <span class="hidden sm:inline">Cetak</span>
                    </button>
                    <button type="button" id="btnPdf" class="btn btn-primary">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                        </svg>
                        <span class="hidden sm:inline">Unduh PDF</span>
                    </button>
                    <button type="button" onclick="closeModal('bastModal')" class="p-2 rounded-xl text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 hover:bg-slate-200/60 dark:hover:bg-slate-700/60 cursor-pointer" aria-label="Tutup">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            </div>

            <!-- A4 Paper Preview Container -->
            <div class="flex-1 overflow-auto bg-slate-200/70 dark:bg-slate-950 p-4 sm:p-6">
                <div id="bastBody" class="w-[794px] mx-auto shadow-lg"></div>
            </div>

            <!-- Footer: Upload signed PDF -->
            <div class="px-5 py-3.5 border-t border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/60 flex flex-wrap items-center justify-between gap-2">
                <label class="btn btn-ghost text-xs cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                    </svg>
                    <span>Unggah BAST Bertandatangan (PDF)</span>
                    <input type="file" id="b_upload" accept="application/pdf" class="hidden" />
                </label>
                <button type="button" onclick="closeModal('bastModal')" class="btn btn-ghost">
                    Tutup
                </button>
            </div>
        </div>
    </div>

    <?php include '_include.utilities-script.php'; ?>
    <?php include '_include.modal-script.php'; ?>
    <?php include '_include.notify-script.php'; ?>
    <?php include '_include.select-script.php'; ?>
    <?php include '_include.pemasangan-modal.php'; ?>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>

    <script>
        /* ---------- reference lookup tables (exposed to window for shared modals) ---------- */
        window.CURRENT_USER = {
            id: 1,
            name: "Andaru Krido Utomo",
            nip: "198605242019031004",
            jabatan: "Pranata Komputer Terampil",
            instansi: "Dinas Komunikasi, Informatika dan Statistik Kabupaten Ponorogo",
        };

        window.KATEGORI_MAP = {
            1: "Router",
            2: "Switch",
            3: "Access Point",
            4: "Modem / ONT",
            5: "Server",
            6: "UPS",
        };

        window.KONDISI_MAP = {
            1: "Baik",
            2: "Rusak",
            3: "Rusak Total",
            4: "Hilang",
        };

        window.PD_MAP = {
            1: "Bappeda Litbang",
            2: "Dinas Kesehatan",
            3: "Dinas Pendidikan",
            4: "Kecamatan Ponorogo",
            5: "RSUD Dr. Harjono",
        };

        window.PICS = [
            { id: 1, perangkat_daerah_id: 1, nama: "Budi Santoso, S.Kom", nip: "198804122015031002", telp: "081234560001", jabatan: "Kasubbag Umum & Kepegawaian" },
            { id: 2, perangkat_daerah_id: 1, nama: "Rina Wulandari", nip: "199207192019032008", telp: "081234560002", jabatan: "Pengelola Sistem Informasi" },
            { id: 3, perangkat_daerah_id: 2, nama: "dr. Hendra Wijaya", nip: "198311052010011014", telp: "081234560003", jabatan: "Sekretaris Dinas" },
            { id: 4, perangkat_daerah_id: 3, nama: "Siti Aminah, S.Pd", nip: "198509222011012009", telp: "081234560004", jabatan: "Pranata Komputer Ahli Pertama" },
            { id: 5, perangkat_daerah_id: 4, nama: "Agus Prasetyo, S.STP", nip: "199001152012061001", telp: "081234560005", jabatan: "Sekretaris Kecamatan" },
            { id: 6, perangkat_daerah_id: 5, nama: "Eko Nugroho, S.T", nip: "198703302014031003", telp: "081234560006", jabatan: "Kepala Instalasi SIMRS" },
        ];

        const JENIS_BADGE = {
            penyerahan: {
                label: "Penyerahan",
                cls: "bg-sky-50 dark:bg-sky-950/60 text-sky-700 dark:text-sky-300 border border-sky-200 dark:border-sky-800/70",
            },
            penarikan: {
                label: "Penarikan",
                cls: "bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-800/70",
            },
        };

        /* ---------- sample BAST records (supporting 1..N devices per BAST) ---------- */
        const rows = [
            {
                id: 501,
                nomor_bast: "045.2/142/405.28/2026",
                tanggal: "2026-02-14",
                jenis: "penyerahan",
                perangkat_daerah_id: 1,
                pic_id: 1,
                user: CURRENT_USER,
                long_lat: "-7.868512, 111.462014",
                catatan: "Pemasangan router utama & switch distribusi di Ruang Server Lt. 2, serta AP Lobi Lt. 1.",
                file_path: "uploads/bast/bast_501.pdf",
                items: [
                    {
                        barang_id: 11,
                        kode: "1.3.2.10.02.04.011",
                        nama: "MikroTik RB4011iGS+RM",
                        kategori_barang_id: 1,
                        tahun: 2025,
                        serial: "HE9A102B3C",
                        kondisi_id: 1,
                        lokasi_penempatan: "Ruang Server Lt. 2",
                    },
                    {
                        barang_id: 16,
                        kode: "1.3.2.10.02.04.016",
                        nama: "Cisco Catalyst 2960-X 24 Port",
                        kategori_barang_id: 2,
                        tahun: 2024,
                        serial: "FCW2210A41P",
                        kondisi_id: 1,
                        lokasi_penempatan: "Ruang Server Lt. 2",
                    },
                    {
                        barang_id: 17,
                        kode: "1.3.2.10.02.04.017",
                        nama: "Ubiquiti UniFi U6-LR",
                        kategori_barang_id: 3,
                        tahun: 2025,
                        serial: "74ACB98810F2",
                        kondisi_id: 1,
                        lokasi_penempatan: "Lobi Utama Lt. 1",
                    },
                ],
            },
            {
                id: 502,
                nomor_bast: "045.2/189/405.28/2026",
                tanggal: "2026-03-03",
                jenis: "penyerahan",
                perangkat_daerah_id: 2,
                pic_id: 3,
                user: CURRENT_USER,
                long_lat: "-7.871240, 111.465902",
                catatan: "Dipasang pada Rak Jaringan Utama Lt. 1 untuk jaringan sekretariat.",
                file_path: null,
                items: [
                    {
                        barang_id: 12,
                        kode: "1.3.2.10.02.04.012",
                        nama: "Cisco SG350-28 Managed Switch",
                        kategori_barang_id: 2,
                        tahun: 2024,
                        serial: "FCW2145G09K",
                        kondisi_id: 1,
                        lokasi_penempatan: "Rak Jaringan Utama Lt. 1",
                    },
                ],
            },
            {
                id: 503,
                nomor_bast: "045.2/215/405.28/2026",
                tanggal: "2026-04-10",
                jenis: "penyerahan",
                perangkat_daerah_id: 3,
                pic_id: 4,
                user: CURRENT_USER,
                long_lat: "-7.865410, 111.459811",
                catatan: "Pemasangan 2 unit Access Point untuk area Aula Rapat Gedung A & Halaman Tengah.",
                file_path: "uploads/bast/bast_503.pdf",
                items: [
                    {
                        barang_id: 13,
                        kode: "1.3.2.10.02.04.013",
                        nama: "Ubiquiti UniFi U6-Pro",
                        kategori_barang_id: 3,
                        tahun: 2024,
                        serial: "74ACB9412D88",
                        kondisi_id: 2,
                        lokasi_penempatan: "Aula Rapat Gedung A",
                    },
                    {
                        barang_id: 18,
                        kode: "1.3.2.10.02.04.018",
                        nama: "TP-Link EAP225 Outdoor",
                        kategori_barang_id: 3,
                        tahun: 2023,
                        serial: "2208A1C0F412",
                        kondisi_id: 1,
                        lokasi_penempatan: "Halaman Tengah",
                    },
                ],
            },
            {
                id: 504,
                nomor_bast: "045.2/240/405.28/2026",
                tanggal: "2026-05-05",
                jenis: "penarikan",
                perangkat_daerah_id: 5,
                pic_id: 6,
                user: CURRENT_USER,
                long_lat: "-7.882311, 111.471205",
                catatan: "Penarikan router & UPS eks Ruang Server SIMRS lama untuk perbaikan di gudang.",
                file_path: null,
                items: [
                    {
                        barang_id: 19,
                        kode: "1.3.2.10.02.04.019",
                        nama: "MikroTik CCR1009-7G-1C-1S+",
                        kategori_barang_id: 1,
                        tahun: 2021,
                        serial: "914209E11B04",
                        kondisi_id: 2,
                        lokasi_penempatan: "Gudang Kominfo (Eks SIMRS)",
                    },
                    {
                        barang_id: 20,
                        kode: "1.3.2.10.02.04.020",
                        nama: "APC Smart-UPS 1000VA",
                        kategori_barang_id: 6,
                        tahun: 2020,
                        serial: "AS2019448120",
                        kondisi_id: 3,
                        lokasi_penempatan: "Gudang Kominfo (Eks SIMRS)",
                    },
                ],
            },
            {
                id: 505,
                nomor_bast: "045.2/264/405.28/2026",
                tanggal: "2026-05-19",
                jenis: "penyerahan",
                perangkat_daerah_id: 4,
                pic_id: 5,
                user: CURRENT_USER,
                long_lat: "-7.874901, 111.461120",
                catatan: "ONT ditempatkan di meja operator Ruang Pelayanan Terpadu.",
                file_path: null,
                items: [
                    {
                        barang_id: 14,
                        kode: "1.3.2.10.02.04.014",
                        nama: "Huawei HG8245H ONT",
                        kategori_barang_id: 4,
                        tahun: 2023,
                        serial: "485754439B21",
                        kondisi_id: 1,
                        lokasi_penempatan: "Ruang Pelayanan Terpadu",
                    },
                ],
            },
        ];

        const getPic = (id) => PICS.find((p) => p.id === id);
        const getRow = (id) => rows.find((r) => r.id === id);

        /* ---------- table state ---------- */
        const state = {
            q: "",
            jenis: "",
            pd: "",
            status: "",
            sortCol: "nomor_bast",
            sortDir: "desc",
            page: 1,
            pageLen: 10,
            expandedId: null,
        };

        /* ---------- helpers & cell templates ---------- */
        window.escHtml = (s) =>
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

        function fmtTanggal(iso) {
            if (!iso) return "-";
            return new Date(iso + "T00:00:00").toLocaleDateString("id-ID", {
                day: "numeric",
                month: "long",
                year: "numeric",
            });
        }

        const jenisBadge = (jenis) => {
            const j = JENIS_BADGE[jenis] || JENIS_BADGE.penyerahan;
            return `<span class="text-[10px] badge ${j.cls}">${escHtml(j.label)}</span>`;
        };

        const archiveBadge = (filePath) =>
            filePath
                ? `<span class="badge bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800/70">Sudah Diunggah</span>`
                : `<span class="badge bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700">Belum Diunggah</span>`;

        const itemsSummaryHtml = (items) => {
            if (!items?.length) return "-";
            const first = escHtml(items[0].nama);
            const extra =
                items.length > 1
                    ? ` <span class="inline-flex items-center px-1.5 py-0.5 rounded-md text-[11px] font-semibold bg-brand-50 dark:bg-brand-950/60 text-brand-700 dark:text-brand-300">+${items.length - 1} lainnya</span>`
                    : "";
            return `<div class="font-medium text-slate-800 dark:text-slate-200">${first}${extra}</div>
                    <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5 font-mono">SN: ${escHtml(items[0].serial)}${items.length > 1 ? ` (${items.length} unit)` : ""}</div>`;
        };

        const mobileField = (label, val) => `
      <div class="flex flex-col">
        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500">${label}</span>
        <span class="mt-0.5 text-slate-800 dark:text-slate-200">${val}</span>
      </div>`;

        /* ---------- filter + sort + paginate ---------- */
        function getFilteredSorted() {
            const q = state.q.trim().toLowerCase();
            const filtered = rows.filter((r) => {
                if (state.jenis && r.jenis !== state.jenis) return false;
                if (state.pd && String(r.perangkat_daerah_id) !== state.pd)
                    return false;
                if (state.status === "uploaded" && !r.file_path) return false;
                if (state.status === "pending" && r.file_path) return false;
                if (q) {
                    const pic = getPic(r.pic_id);
                    const itemsHay = (r.items || [])
                        .map(
                            (it) =>
                                `${it.nama} ${it.serial} ${it.kode} ${KATEGORI_MAP[it.kategori_barang_id] || ""}`,
                        )
                        .join(" ");
                    const hay =
                        `${r.nomor_bast} ${fmtTanggal(r.tanggal)} ${r.jenis} ${PD_MAP[r.perangkat_daerah_id] || ""} ${pic?.nama || ""} ${r.catatan || ""} ${itemsHay}`.toLowerCase();
                    if (!hay.includes(q)) return false;
                }
                return true;
            });

            const { sortCol, sortDir } = state;
            if (sortCol) {
                const mult = sortDir === "desc" ? -1 : 1;
                filtered.sort((a, b) => {
                    const getVal = (item) => {
                        if (sortCol === "perangkat_daerah")
                            return PD_MAP[item.perangkat_daerah_id] || "";
                        if (sortCol === "perangkat")
                            return item.items?.[0]?.nama || "";
                        if (sortCol === "status")
                            return item.file_path ? "1" : "0";
                        return item[sortCol] ?? "";
                    };
                    return (
                        String(getVal(a)).localeCompare(String(getVal(b)), "id", {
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
            const pageRows = filtered.slice(startIdx, startIdx + state.pageLen);
            const tbody = $id("tblBody");

            if (!pageRows.length) {
                const msg = rows.length
                    ? "Tidak ada dokumen BAST yang cocok"
                    : "Belum ada dokumen BAST";
                tbody.innerHTML = `<tr class="block md:table-row bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800"><td colspan="6" class="dt-empty">${msg}</td></tr>`;
            } else {
                tbody.innerHTML = pageRows
                    .map((r) => {
                        const isOpen = state.expandedId === r.id;
                        const pdNama = PD_MAP[r.perangkat_daerah_id] || "-";
                        const pic = getPic(r.pic_id);
                        const mobileItemsList = (r.items || [])
                            .map(
                                (it) =>
                                    `<div class="py-1 border-b last:border-b-0 border-slate-100 dark:border-slate-800">
                                        <span class="font-semibold">${escHtml(it.nama)}</span>
                                        <span class="font-mono text-[11px] text-slate-500"> • SN: ${escHtml(it.serial)}</span>
                                    </div>`,
                            )
                            .join("");

                        return `
          <tr data-id="${r.id}" class="mobile-card block md:table-row relative bg-white dark:bg-slate-900 md:bg-transparent md:dark:bg-transparent rounded-2xl md:rounded-none border border-slate-200 dark:border-slate-800 md:border-0 shadow-xs md:shadow-none p-4 md:p-0 cursor-pointer md:cursor-default transition hover:border-slate-300 dark:hover:border-slate-700">
            <!-- Nomor & Tanggal BAST -->
            <td class="block md:table-cell pr-9 md:pr-4">
              <div class="min-w-0">
                <div class="font-mono text-xs font-bold text-slate-900 dark:text-slate-100 leading-snug">
                ${escHtml(r.nomor_bast)}
               <span class="md:hidden"> ${jenisBadge(r.jenis)}</span>
                </div>
                <div class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                
                
                ${fmtTanggal(r.tanggal)}
                </div>
                <span class="text-xs font-semibold text-slate-700 dark:text-slate-300 md:hidden">${escHtml(pdNama)}</span>

                <div class="mt-2.5 flex flex-wrap items-center gap-1.5 md:hidden">
                  
                  ${archiveBadge(r.file_path)}
                  
                </div>
              </div>
            </td>

            <!-- Jenis -->
            <td class="hidden md:table-cell">${jenisBadge(r.jenis)}</td>

            <!-- Perangkat Daerah & PIC -->
            <td class="hidden md:table-cell">
              <div class="font-semibold text-slate-800 dark:text-slate-200">${escHtml(pdNama)}</div>
              <div class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">${escHtml(pic?.nama || "-")}</div>
            </td>

            <!-- Perangkat -->
            <td class="hidden md:table-cell">${itemsSummaryHtml(r.items)}</td>

            <!-- Status Arsip -->
            <td class="hidden md:table-cell">${archiveBadge(r.file_path)}</td>

            <!-- Mobile 1-column expandable details -->
            <td class="${isOpen ? "block" : "hidden"} md:hidden mt-3 pt-3 border-t border-slate-100 dark:border-slate-800">
              <div class="grid grid-cols-1 gap-2.5 text-xs">
                ${mobileField("Perangkat Daerah", escHtml(pdNama))}
                ${mobileField("PIC Perangkat Daerah", `${escHtml(pic?.nama || "-")} ${pic?.jabatan ? `<span class="text-slate-500">(${escHtml(pic.jabatan)})</span>` : ""}`)}
                ${mobileField(`Daftar Perangkat (${r.items?.length || 0} unit)`, mobileItemsList || "-")}
                ${mobileField("Catatan", escHtml(r.catatan || "-"))}
                ${mobileField("File Arsip", r.file_path ? `<span class="font-mono text-[11px] text-emerald-600 dark:text-emerald-400">${escHtml(r.file_path)}</span>` : `<span class="text-slate-500">Belum diunggah</span>`)}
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
                    ? `Tidak ada data (disaring dari ${rows.length} BAST)`
                    : "Tidak ada data";
            } else {
                const from = startIdx + 1;
                const to = startIdx + pageRows.length;
                const filterNote =
                    totalFiltered < rows.length
                        ? ` (disaring dari ${rows.length})`
                        : "";
                infoEl.textContent = `Menampilkan ${from}–${to} dari ${totalFiltered} dokumen BAST${filterNote}`;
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
            document.querySelectorAll("#tbl thead th[data-col]").forEach((th) => {
                th.dataset.sort =
                    th.dataset.col === state.sortCol ? state.sortDir : "";
            });
        }

        /* ---------- sorting (desktop) ---------- */
        document.querySelector("#tbl thead").addEventListener("click", (e) => {
            const th = e.target.closest("th[data-col]");
            if (!th) return;
            const col = th.dataset.col;
            if (state.sortCol === col) {
                state.sortDir = state.sortDir === "asc" ? "desc" : "asc";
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

        /* ---------- mobile card click -> expand/collapse ---------- */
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
            const activeCount = [state.jenis, state.pd, state.status].filter(
                Boolean,
            ).length;
            const badge = $id("filterBadge");
            badge.textContent = activeCount;
            badge.classList.toggle("hidden", activeCount === 0);
        }

        $id("q").oninput = (e) => {
            state.q = e.target.value;
            state.page = 1;
            renderTable();
        };
        $id("fJenis").onchange = (e) => {
            state.jenis = e.target.value;
            state.page = 1;
            updateFilterBadge();
            renderTable();
        };
        $id("fPd").onchange = (e) => {
            state.pd = e.target.value;
            state.page = 1;
            updateFilterBadge();
            renderTable();
        };
        $id("fStatus").onchange = (e) => {
            state.status = e.target.value;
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
            ["q", "fJenis", "fPd", "fStatus"].forEach(
                (i) => ($id(i).value = ""),
            );
            state.q = state.jenis = state.pd = state.status = "";
            state.page = 1;
            updateFilterBadge();
            renderTable();
        };

        /* ---------- row action menu (3 dots) ---------- */
        const menu = $id("rowMenu");
        const closeMenu = () => menu.classList.add("hidden");
        let activeId = null;

        function openMenu(b) {
            const id = +b.dataset.id;
            const r = getRow(id);
            if (!r) return;

            $id("actDownloadBast").classList.toggle("hidden", !r.file_path);

            menu.dataset.id = id;
            menu.classList.remove("hidden");
            const rect = b.getBoundingClientRect(),
                w = menu.offsetWidth,
                h = menu.offsetHeight;
            menu.style.left =
                Math.max(8, Math.min(rect.right - w, innerWidth - w - 8)) + "px";
            menu.style.top =
                (rect.bottom + h + 8 > innerHeight
                    ? rect.top - h - 4
                    : rect.bottom + 4) + "px";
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
                if (a === "detail") openDetail(id);
                else if (a === "edit") openEdit(id);
                else if (a === "print") openBast(id);
                else if (a === "download_bast") downloadBast(id);
                return;
            }
            closeMenu();
        });

        /* ---------- Modal 1: Detail BAST ---------- */
        const detailField = (label, val, extraClass = "") =>
            `<div class="${extraClass}"><dt class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">${label}</dt><dd class="mt-0.5 text-slate-800 dark:text-slate-200">${val}</dd></div>`;

        function openDetail(id) {
            const r = getRow(id);
            if (!r) return;
            activeId = id;

            const user = r.user || CURRENT_USER;
            const pic = getPic(r.pic_id);
            const pdNama = PD_MAP[r.perangkat_daerah_id] || "-";

            const who = (nama, nip, jabatan, instansi) =>
                `<div class="font-semibold text-slate-900 dark:text-slate-100">${escHtml(nama)}</div>
                 <div class="font-mono text-xs text-slate-500 dark:text-slate-400">NIP. ${escHtml(nip || "-")}</div>
                 <div class="text-xs text-slate-600 dark:text-slate-300">${escHtml(jabatan || "-")}</div>
                 <div class="text-xs font-medium text-slate-700 dark:text-slate-200 mt-0.5">${escHtml(instansi || "-")}</div>`;

            $id("detailModalTitle").textContent = "Detail BAST " + r.nomor_bast;
            $id("detailBody").innerHTML = `
                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-4 text-sm">
                    ${detailField("Nomor BAST", `<span class="font-mono font-bold">${escHtml(r.nomor_bast)}</span>`)}
                    ${detailField("Tanggal", fmtTanggal(r.tanggal))}
                    ${detailField("Jenis BAST", jenisBadge(r.jenis))}
                    ${detailField("Status Arsip", `${archiveBadge(r.file_path)} ${r.file_path ? `<span class="block font-mono text-[11px] text-slate-500 mt-1">${escHtml(r.file_path)}</span>` : ""}`)}
                    ${detailField("Pihak Kesatu (Diskominfo)", who(user.name, user.nip, user.jabatan, user.instansi || CURRENT_USER.instansi))}
                    ${detailField("Pihak Kedua (Perangkat Daerah)", who(pic?.nama || "-", pic?.nip, pic?.jabatan, pdNama))}
                    ${detailField("Koordinat Area (Long, Lat)", r.long_lat ? `<span class="font-mono text-xs">${escHtml(r.long_lat)}</span>` : "-")}
                    ${detailField("Catatan / Detail Lokasi", escHtml(r.catatan || "-"), "sm:col-span-2")}
                </dl>
                <h4 class="mt-6 mb-2 text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                    Daftar Perangkat (${r.items.length} Unit)
                </h4>
                <ul class="divide-y divide-slate-100 dark:divide-slate-800 border-y border-slate-100 dark:border-slate-800">
                    ${r.items
                    .map(
                        (it) => `
                        <li class="flex items-start justify-between gap-3 py-2.5">
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-slate-900 dark:text-slate-100">${escHtml(it.nama)}</p>
                                <p class="text-xs text-slate-500 dark:text-slate-400">
                                    ${escHtml(KATEGORI_MAP[it.kategori_barang_id] || "-")} • Kode: <span class="font-mono">${escHtml(it.kode || "-")}</span> • ${escHtml(KONDISI_MAP[it.kondisi_id] || "-")}
                                </p>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">Penempatan: ${escHtml(it.lokasi_penempatan || "-")}</p>
                            </div>
                            <span class="font-mono text-xs font-semibold text-slate-700 dark:text-slate-300 shrink-0">${escHtml(it.serial)}</span>
                        </li>`,
                    )
                    .join("")}
                </ul>`;

            openModal("detailModal");
        }

        $id("detailPrint").onclick = () => {
            closeModal("detailModal");
            openBast(activeId);
        };

        /* ---------- Modal 2: Edit BAST & Upload ---------- */
        let pendingFile = null;
        let removeExistingFile = false;

        function syncEditFileUI(currentPath) {
            const badge = $id("e_file_badge");
            const info = $id("e_file_info");
            const clearBtn = $id("e_clear_file");
            const uploadLbl = $id("e_upload_label");

            if (pendingFile) {
                badge.innerHTML = `<span class="badge bg-sky-50 dark:bg-sky-950/60 text-sky-700 dark:text-sky-300 border border-sky-200 dark:border-sky-800/70">Siap Disimpan</span>`;
                info.textContent = `File baru: ${pendingFile.name}`;
                clearBtn.classList.remove("hidden");
                uploadLbl.textContent = "Ganti File PDF";
            } else if (currentPath && !removeExistingFile) {
                badge.innerHTML = archiveBadge(currentPath);
                info.textContent = currentPath;
                clearBtn.classList.remove("hidden");
                uploadLbl.textContent = "Ganti File PDF";
            } else {
                badge.innerHTML = archiveBadge(null);
                info.textContent = "Belum ada dokumen PDF bertandatangan yang diunggah.";
                clearBtn.classList.add("hidden");
                uploadLbl.textContent = "Pilih File PDF";
            }
        }

        function openEdit(id) {
            const r = getRow(id);
            if (!r) return;
            activeId = id;
            pendingFile = null;
            removeExistingFile = false;

            $id("editModalTitle").textContent = "Edit BAST " + r.nomor_bast;
            $id("e_nomor").value = r.nomor_bast;
            $id("e_tanggal").value = r.tanggal;
            $id("e_jenis").value =
                JENIS_BADGE[r.jenis]?.label || "Penyerahan";
            $id("e_pd").value = PD_MAP[r.perangkat_daerah_id] || "-";
            $id("e_catatan").value = r.catatan || "";
            $id("e_upload").value = "";

            const picSel = $id("e_pic");
            const pdPics = PICS.filter(
                (p) => p.perangkat_daerah_id === r.perangkat_daerah_id,
            );
            picSel.innerHTML = pdPics
                .map(
                    (p) =>
                        `<option value="${p.id}">${escHtml(p.nama)} — ${escHtml(p.jabatan)}</option>`,
                )
                .join("");
            picSel._cs?.refresh();
            picSel._cs?.setValue(r.pic_id || pdPics[0]?.id || "");

            syncEditFileUI(r.file_path);
            openModal("editModal");
            $id("e_nomor").focus();
        }

        $id("e_upload").onchange = (e) => {
            const file = e.target.files?.[0];
            if (!file) return;
            pendingFile = file;
            removeExistingFile = false;
            syncEditFileUI(getRow(activeId)?.file_path);
        };

        $id("e_clear_file").onclick = () => {
            pendingFile = null;
            removeExistingFile = true;
            $id("e_upload").value = "";
            syncEditFileUI(null);
        };

        $id("editForm").onsubmit = (e) => {
            e.preventDefault();
            const r = getRow(activeId);
            if (!r) return;

            const newNomor = $id("e_nomor").value.trim();
            const newTanggal = $id("e_tanggal").value;
            const newPicId = Number($id("e_pic").value);

            if (!newNomor || !newTanggal || !newPicId) {
                notify({
                    type: "warning",
                    title: "Data belum lengkap",
                    message: "Nomor BAST, tanggal, dan PIC wajib diisi.",
                });
                return;
            }

            r.nomor_bast = newNomor;
            r.tanggal = newTanggal;
            r.pic_id = newPicId;
            r.catatan = $id("e_catatan").value.trim() || null;

            if (pendingFile) {
                r.file_path = `uploads/bast/${pendingFile.name}`;
            } else if (removeExistingFile) {
                r.file_path = null;
            }

            renderTable();
            closeModal("editModal");
            notify({
                type: "success",
                title: "BAST diperbarui",
                message: `${r.nomor_bast} berhasil disimpan.`,
            });
        };

        /* ---------- Modal 3: A4 BastDocument + Print / PDF / Upload ---------- */
        function bast(r) {
            const user = r.user || CURRENT_USER;
            const pic = getPic(r.pic_id);
            const pdNama = PD_MAP[r.perangkat_daerah_id] || "-";
            const isPenarikan = r.jenis === "penarikan";

            const a = {
                nama: user.name,
                nip: user.nip,
                jabatan: user.jabatan,
                instansi: user.instansi || CURRENT_USER.instansi,
            };
            const p2 = {
                nama: pic?.nama || "-",
                nip: pic?.nip || "-",
                jabatan: pic?.jabatan || "-",
                instansi: pdNama,
            };

            const who = (p, role) => `<div class="grid grid-cols-[110px_1fr] gap-y-0.5">
                <div class="font-semibold">Nama</div><div>: <strong>${escHtml(p.nama)}</strong></div>
                <div class="font-semibold">NIP</div><div>: ${escHtml(p.nip)}</div>
                <div class="font-semibold">Jabatan</div><div>: ${escHtml(p.jabatan)}</div>
                <div class="font-semibold">Instansi</div><div>: ${escHtml(p.instansi)}</div>
                <div class="col-span-2 mt-1">Selanjutnya disebut <strong>${role}</strong></div>
            </div>`;

            const td = "border border-slate-800 py-2 px-2.5 align-top";
            const rowsHtml = (r.items || [])
                .map(
                    (it, i) => `<tr>
                    <td class="${td} text-center">${i + 1}</td>
                    <td class="${td} font-mono">${escHtml(it.kode || "-")}</td>
                    <td class="${td}"><strong>${escHtml(it.nama)}</strong><br><span class="text-[11px] text-slate-600">Kategori: ${escHtml(KATEGORI_MAP[it.kategori_barang_id] || "-")} (${escHtml(it.tahun || "-")})</span></td>
                    <td class="${td} font-mono font-semibold">${escHtml(it.serial)}</td>
                    <td class="${td}">${escHtml(it.lokasi_penempatan || "-")}<br><span class="text-[11px] font-semibold">Status: ${escHtml(KONDISI_MAP[it.kondisi_id] || "-")}</span></td>
                </tr>`,
                )
                .join("");

            const judulDoc = isPenarikan
                ? "Berita Acara Penarikan Peralatan Jaringan"
                : "Berita Acara Serah Terima Peralatan Jaringan";

            const kalimatAksi = isPenarikan
                ? `PIHAK KEDUA telah menyerahkan kembali dan PIHAK KESATU telah melaksanakan <strong>penarikan ke gudang</strong> peralatan infrastruktur jaringan internet dengan rincian sebagai berikut:`
                : `PIHAK KESATU telah melaksanakan <strong>penyerahan dan pemasangan</strong> peralatan infrastruktur jaringan internet dengan rincian sebagai berikut:`;

            const kalimatPenutup = isPenarikan
                ? `Perangkat tersebut telah ditarik kembali ke Gudang Bidang Aptika, Dinas Kominfo Kabupaten Ponorogo untuk pencatatan inventaris dan tindak lanjut pemeliharaan.`
                : `Perangkat tersebut merupakan aset inventaris Bidang Aptika, Dinas Kominfo Kabupaten Ponorogo yang dipinjampakaikan untuk mendukung kelancaran konektivitas jaringan pemerintahan pada Perangkat Daerah terkait.`;

            return `<div id="bastPrintArea" class="bast-paper bg-white text-slate-900 text-[13px] px-[5.5rem] py-10">
                <div class="flex items-center gap-4 pb-4 border-b-4 border-double border-slate-900">
                    <div class="w-[90px] h-[90px] shrink-0 flex items-center justify-center"><img src="src/logo.png" alt="Logo" class="max-w-full max-h-full object-contain" onerror="this.style.display='none'"></div>
                    <div class="flex-1 text-center">
                        <p class="text-[15px] font-bold uppercase tracking-wide">Pemerintah Kabupaten Ponorogo</p>
                        <p class="text-lg font-extrabold uppercase tracking-tight">Dinas Komunikasi, Informatika dan Statistik</p>
                        <p class="text-xs text-slate-700 mt-0.5">Jalan Ir. H. Juanda Nomor 19, Tonatan, Ponorogo, Kabupaten Ponorogo, Jawa Timur 63418</p>
                        <p class="text-[11px] text-slate-600">Laman: kominfo.ponorogo.go.id • Pos-el: kominfo@ponorogo.go.id</p>
                    </div>
                </div>
                <div class="text-center my-6">
                    <h2 class="text-base font-extrabold uppercase underline tracking-wide">${judulDoc}</h2>
                    <p class="text-xs font-mono font-semibold mt-1">Nomor: ${escHtml(r.nomor_bast || "-")}</p>
                </div>
                <p class="leading-relaxed text-justify mb-4">Pada hari ini, tanggal <strong>${fmtTanggal(r.tanggal)}</strong>, bertempat di <strong>${escHtml(pdNama)}</strong>, kami yang bertanda tangan di bawah ini:</p>
                <div class="space-y-4 mb-5 pl-8 text-[13px]">${who(a, "PIHAK KESATU")}${who(p2, "PIHAK KEDUA")}</div>
                <p class="leading-relaxed text-justify mb-4">${kalimatAksi}</p>
                <table class="w-full border-collapse border border-slate-800 text-xs mb-5">
                    <thead>
                        <tr class="bg-slate-100">
                            <th class="${td} text-center w-10">No</th>
                            <th class="${td} text-left">Kode Barang</th>
                            <th class="${td} text-left">Jenis &amp; Merk / Tipe</th>
                            <th class="${td} text-left">Serial Number</th>
                            <th class="${td} text-left">Penempatan / Kondisi</th>
                        </tr>
                    </thead>
                    <tbody>${rowsHtml}</tbody>
                </table>
                ${r.catatan ? `<p class="text-xs text-slate-700 mb-4"><strong>Catatan:</strong> ${escHtml(r.catatan)}</p>` : ""}
                <p class="leading-relaxed text-justify mb-6">${kalimatPenutup}</p>
                <div class="bast-sign grid grid-cols-2 gap-8 text-xs text-center pt-4">
                    <div>
                        <p class="font-semibold">PIHAK KEDUA,</p>
                        <p class="text-slate-600">${isPenarikan ? "Yang Menyerahkan," : "Yang Menerima / Mengetahui,"}</p>
                        <div class="h-20"></div>
                        <p class="font-bold underline">${escHtml(p2.nama)}</p>
                        <p class="text-[11px] text-slate-600">NIP. ${escHtml(p2.nip)}</p>
                    </div>
                    <div>
                        <p class="font-semibold">PIHAK KESATU,</p>
                        <p class="text-slate-600">Tim Teknis Dinas Kominfo Kab. Ponorogo,</p>
                        <div class="h-20"></div>
                        <p class="font-bold underline">${escHtml(a.nama)}</p>
                        <p class="text-[11px] text-slate-600">Bidang Aplikasi Informatika (APTIKA)</p>
                    </div>
                </div>
            </div>`;
        }

        function openBast(id) {
            const r = getRow(id);
            if (!r) return;
            activeId = id;
            $id("bastBody").innerHTML = bast(r);
            $id("bastModalTitle").textContent = "BAST " + (r.nomor_bast || "");
            $id("b_upload").value = "";
            openModal("bastModal");
        }

        $id("btnPrint").onclick = () => {
            const area = $id("bastPrintArea");
            if (!area) return;
            const host = document.createElement("div");
            host.id = "printHost";
            host.innerHTML = area.outerHTML;
            document.body.append(host);
            addEventListener("afterprint", () => host.remove(), { once: true });
            window.print();
        };

        $id("btnPdf").onclick = () => {
            const r = getRow(activeId);
            if (!r) return;
            if (!window.html2pdf) {
                return notify({
                    type: "error",
                    title: "PDF tidak tersedia",
                    message:
                        "Library html2pdf gagal dimuat. Gunakan Cetak lalu pilih Simpan sebagai PDF.",
                });
            }
            const name =
                "BAST-" + (r.nomor_bast || "dokumen").split("/").join("-") + ".pdf";
            const n = notify({
                type: "loading",
                title: "Membuat PDF…",
                message: name,
            });
            html2pdf()
                .set({
                    margin: [6, 0, 6, 0],
                    filename: name,
                    image: { type: "jpeg", quality: 0.98 },
                    html2canvas: { scale: 2, useCORS: true, scrollY: 0 },
                    jsPDF: { unit: "mm", format: "a4", orientation: "portrait" },
                    pagebreak: { mode: ["css", "legacy"], avoid: ".bast-sign" },
                })
                .from($id("bastPrintArea"))
                .save()
                .then(() =>
                    n.update({
                        type: "success",
                        title: "PDF terunduh",
                        message: name,
                        duration: 4000,
                    }),
                )
                .catch(() =>
                    n.update({
                        type: "error",
                        title: "Gagal membuat PDF",
                        message: "Coba gunakan tombol Cetak.",
                        duration: 5000,
                    }),
                );
        };

        $id("b_upload").onchange = (e) => {
            const file = e.target.files?.[0];
            const r = getRow(activeId);
            if (!file || !r) return;

            r.file_path = `uploads/bast/${file.name}`;
            renderTable();
            closeModal("bastModal");
            notify({
                type: "success",
                title: "Dokumen BAST diunggah",
                message: `${file.name} tersimpan ke arsip BAST.`,
            });
        };

        function downloadBast(id) {
            const r = getRow(id);
            if (!r?.file_path) return;

            notify({
                type: "info",
                title: "Mengunduh BAST",
                message: `${r.nomor_bast} (${r.file_path})`,
            });
        }

        /* ---------- hook from _include.pemasangan-modal.php ---------- */
        window.onPemasanganSaved = (newBast) => {
            rows.unshift(newBast);
            state.page = 1;
            renderTable();
        };

        addEventListener("scroll", closeMenu, true);
        addEventListener("resize", closeMenu);
        addEventListener("keydown", (e) => e.key === "Escape" && closeMenu());

        /* ---------- initial render ---------- */
        renderTable();
    </script>
</body>
</html>