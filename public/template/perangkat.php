<!doctype html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Data Perangkat di Gudang | Mas Suryo</title>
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
                            Perangkat Jaringan
                        </h1>
                        <p class="text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                            Data perangkat jaringan yang tidak dipakai di gudang Kominfo
                        </p>
                    </div>
                    <button type="button" onclick="openDevice()" class="btn btn-primary shrink-0 self-start sm:self-auto">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                        </svg>
                        <span>Tambah Perangkat</span>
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
                            <input id="q" type="search" placeholder="Cari nama, SN, kode, lokasi…" class="input py-2! pl-9! text-xs" />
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
                        <select id="fTipe" class="input py-2! text-xs font-semibold sm:w-44">
                            <option value="">Semua Kategori</option>
                            <option value="1">Router</option>
                            <option value="2">Switch</option>
                            <option value="3">Access Point</option>
                            <option value="4">Modem / ONT</option>
                            <option value="5">Server</option>
                            <option value="6">UPS</option>
                        </select>
                        <select id="fKond" class="input py-2! text-xs font-semibold sm:w-44">
                            <option value="">Semua Kondisi</option>
                            <option value="1">Baik</option>
                            <option value="2">Rusak</option>
                            <option value="4">Hilang</option>
                        </select>
                        <select id="fLok" class="input py-2! text-xs font-semibold sm:w-48">
                            <option value="">Semua Lokasi</option>
                            <option>Gudang Kominfo</option>
                            <option>Ruang Server Lt. 8</option>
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
                                        <span class="dt-column-title">Perangkat</span>
                                    </th>
                                    <th data-col="serial" data-sort="">
                                        <span class="dt-column-title">Serial / Kode</span>
                                    </th>
                                    <th data-col="lokasi" data-sort="">
                                        <span class="dt-column-title">Penyimpanan</span>
                                    </th>
                                    <th data-col="kondisi" data-sort="">
                                        <span class="dt-column-title">Kondisi</span>
                                    </th>
                                    <th data-col="tahun" data-sort="">
                                        <span class="dt-column-title">Tahun</span>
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
        <button id="actPasang" data-act="pasang" class="w-full flex items-center gap-2.5 px-3.5 py-2 text-xs font-semibold text-emerald-700 dark:text-emerald-400 hover:bg-emerald-50 dark:hover:bg-emerald-950/50 transition-colors cursor-pointer">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z" />
            </svg>Pasang di PD
        </button>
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

    <!-- [Component] Modal: DeviceForm -->
    <div id="deviceModal" class="modal hidden fixed inset-0 z-50 items-start justify-center overflow-y-auto bg-slate-900/60 dark:bg-slate-950/75 backdrop-blur-xs p-4 pt-8 sm:pt-12" onclick="if (event.target === this) closeModal(this.id);">
        <div class="modal-panel bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-2xl w-full max-w-2xl">
            <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-800 flex items-start justify-between bg-slate-50/70 dark:bg-slate-800/60 rounded-t-2xl">
                <div>
                    <h3 id="mTitle" class="text-lg font-bold text-slate-900 dark:text-white">
                        Tambah Perangkat
                    </h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                        Isi data perangkat, lalu simpan
                    </p>
                </div>
                <button onclick="closeModal('deviceModal')" class="p-2 rounded-xl text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 hover:bg-slate-200/60 dark:hover:bg-slate-700/60 cursor-pointer" aria-label="Tutup">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            <form id="deviceForm">
                <div class="p-6">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="sm:col-span-2">
                            <label class="label">Nama Perangkat
                                <span class="text-rose-500">*</span></label>
                            <input type="text" name="nama" placeholder="Contoh: MikroTik RB4011" class="input" id="m_nama" required />
                        </div>
                        <div>
                            <label class="label">Kategori
                                <span class="text-rose-500">*</span></label>
                            <select id="m_tipe" class="s2" data-nosearch="1">
                                <option value="1">Router</option>
                                <option value="2">Switch</option>
                                <option value="3">Access Point</option>
                                <option value="4">Modem / ONT</option>
                                <option value="5">Server</option>
                                <option value="6">UPS</option>
                            </select>
                        </div>
                        <div>
                            <label class="label">Lokasi
                                <span class="text-rose-500">*</span></label>
                            <select id="m_lok" class="s2" data-tags="1" data-placeholder="Pilih atau ketik lokasi baru…">
                                <option></option>
                                <option>Gudang Kominfo</option>
                                <option>Ruang Server Lt. 8</option>
                                <option>Ruang Aptika</option>
                            </select>
                        </div>
                        <div>
                            <label class="label">Serial Number
                                <span class="text-rose-500">*</span></label>
                            <input type="text" name="sn" placeholder="D9280F441A2B" class="input font-mono" id="m_sn" required />
                        </div>
                        <div>
                            <label class="label">Kode Barang</label>
                            <input type="text" name="bmd" placeholder="1.3.2.10.02.04.012" class="input font-mono" id="m_bmd" />
                        </div>
                        <div>
                            <label class="label">Kondisi
                                <span class="text-rose-500">*</span></label>
                            <select id="m_kond" class="s2" data-nosearch="1">
                                <option value="1">Baik</option>
                                <option value="2">Rusak</option>
                                <option value="4">Hilang</option>
                            </select>
                        </div>
                        <div>
                            <label class="label">Tahun Pengadaan</label>
                            <input type="number" name="tahun" class="input" id="m_tahun" min="2015" max="2030" value="2026" />
                        </div>
                    </div>
                </div>
                <div class="px-6 py-4 border-t border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/60 rounded-b-2xl flex justify-end gap-2">
                    <button type="button" onclick="closeModal('deviceModal')" class="btn btn-ghost">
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
                Hapus perangkat?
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
    <?php include '_include.pemasangan-modal.php'; ?>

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

        const KONDISI_BADGE = {
            1: "bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800/70",
            2: "bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-800/70",
            3: "bg-rose-50 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800/70",
            4: "bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-300 dark:border-slate-700",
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

        /* ---------- warehouse dataset (synced with window.GUDANG_BARANGS) ---------- */
        const LOK = ["Ruang Aptika", "Ruang Server Lt. 8", "Gudang Kominfo"];
        const MODEL = {
            1: ["MikroTik RB4011iGS+RM", "MikroTik CCR2004"],
            2: ["Cisco SG350-28", "TP-Link TL-SG3428"],
            3: ["Ubiquiti U6-Pro", "TP-Link EAP225"],
            4: ["ZTE F670L", "Huawei HG8245H"],
            5: ["Dell PowerEdge R450", "HPE DL380 Gen10"],
            6: ["APC Smart-UPS 1500", "Eaton 5P 1550"],
        };

        const rows = Array.from({ length: 11 }, (_, i) => {
            const katId = (i % 6) + 1;
            const h = (((i + 7) * 2654435761) >>> 0)
                .toString(16)
                .toUpperCase()
                .padStart(8, "0");
            return {
                id: i + 1,
                nama: MODEL[katId][i % 2],
                kategori_barang_id: katId,
                serial: "HE" + h,
                kode: "1.3.2.10.02.04." + String(i + 1).padStart(3, "0"),
                lokasi: LOK[(i * 2) % 3],
                kondisi_id: i % 7 === 0 ? 4 : i % 4 === 0 ? 2 : 1,
                tahun: 2019 + (i % 8),
                perangkat_daerah_id: null,
            };
        });

        window.GUDANG_BARANGS = rows;

        /* ---------- table state ---------- */
        const state = {
            q: "",
            kategori: "",
            kondisi: "",
            lokasi: "",
            sortCol: "nama",
            sortDir: "asc",
            page: 1,
            pageLen: 10,
            expandedId: null,
        };

        /* ---------- cell templates ---------- */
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

        const badge = (kid) =>
            `<span class="badge ${KONDISI_BADGE[kid] || ""}">${escHtml(KONDISI_MAP[kid] || "-")}</span>`;

        const mobileField = (label, val) => `
      <div class="flex flex-col">
        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500">${label}</span>
        <span class="mt-0.5 text-slate-800 dark:text-slate-200">${val}</span>
      </div>`;

        /* ---------- filter + sort + paginate ---------- */
        function getFilteredSorted() {
            const q = state.q.trim().toLowerCase();
            const filtered = rows.filter((r) => {
                if (state.kategori && String(r.kategori_barang_id) !== state.kategori)
                    return false;
                if (state.kondisi && String(r.kondisi_id) !== state.kondisi)
                    return false;
                if (state.lokasi && r.lokasi !== state.lokasi) return false;
                if (q) {
                    const hay =
                        `${r.nama} ${KATEGORI_MAP[r.kategori_barang_id] || ""} ${r.serial} ${r.kode} ${r.lokasi} ${KONDISI_MAP[r.kondisi_id] || ""} ${r.tahun}`.toLowerCase();
                    if (!hay.includes(q)) return false;
                }
                return true;
            });

            const { sortCol, sortDir } = state;
            if (sortCol) {
                const mult = sortDir === "desc" ? -1 : 1;
                filtered.sort((a, b) => {
                    const getVal = (item) => {
                        if (sortCol === "kondisi")
                            return KONDISI_MAP[item.kondisi_id] || "";
                        return item[sortCol] ?? "";
                    };
                    const va = getVal(a),
                        vb = getVal(b);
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
                    ? "Tidak ada perangkat yang cocok"
                    : "Tidak ada data";
                tbody.innerHTML = `<tr class="block md:table-row bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800"><td colspan="6" class="dt-empty">${msg}</td></tr>`;
            } else {
                tbody.innerHTML = pageRows
                    .map((r) => {
                        const isOpen = state.expandedId === r.id;
                        const katNama = KATEGORI_MAP[r.kategori_barang_id] || "-";
                        return `
          <tr data-id="${r.id}" class="mobile-card block md:table-row relative bg-white dark:bg-slate-900 md:bg-transparent md:dark:bg-transparent rounded-2xl md:rounded-none border border-slate-200 dark:border-slate-800 md:border-0 shadow-xs md:shadow-none p-4 md:p-0 cursor-pointer md:cursor-default transition hover:border-slate-300 dark:hover:border-slate-700">
            <!-- Name, Category Icon & Mobile Kondisi Badge -->
            <td class="block md:table-cell pr-9 md:pr-4">
              <div class="flex items-start md:items-center gap-3">
                ${deviceIcon(r.kategori_barang_id)}
                <div class="min-w-0 flex-1">
                  <div class="font-bold text-slate-900 dark:text-slate-100 leading-snug">${escHtml(r.nama)}</div>
                  <div class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">${escHtml(katNama)}</div>
                  <div class="mt-2.5 flex flex-wrap items-center gap-2 md:hidden">
                    <span class="font-mono text-xs text-slate-500 dark:text-slate-400 mt-0.5">${escHtml(r.lokasi)}</span>
                    ${badge(r.kondisi_id)}
                  </div>
                </div>


              </div>
            </td>

            <!-- Desktop-only columns -->
            <td class="hidden md:table-cell">
              <div class="font-mono text-xs font-semibold text-slate-800 dark:text-slate-200">SN: ${escHtml(r.serial)}</div>
              <div class="font-mono text-[11px] text-slate-500 dark:text-slate-400">Kode: ${escHtml(r.kode || "-")}</div>
            </td>
            <td class="hidden md:table-cell text-slate-700 dark:text-slate-300">${escHtml(r.lokasi)}</td>
            <td class="hidden md:table-cell">${badge(r.kondisi_id)}</td>
            <td class="hidden md:table-cell text-slate-700 dark:text-slate-300">${escHtml(r.tahun)}</td>

            <!-- Mobile 1-column expandable details (revealed on row click) -->
            <td class="${isOpen ? "block" : "hidden"} md:hidden mt-3 pt-3 border-t border-slate-100 dark:border-slate-800">
              <div class="grid grid-cols-1 gap-2.5 text-xs">
                ${mobileField("Serial Number", `<span class="font-mono font-semibold">${escHtml(r.serial)}</span>`)}
                ${mobileField("Kode Barang", `<span class="font-mono">${escHtml(r.kode || "-")}</span>`)}
                ${mobileField("Lokasi", escHtml(r.lokasi))}
                ${mobileField("Tahun Pengadaan", escHtml(r.tahun))}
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
                    ? `Tidak ada data (disaring dari ${rows.length} perangkat)`
                    : "Tidak ada data";
            } else {
                const from = startIdx + 1;
                const to = startIdx + pageRows.length;
                const filterNote =
                    totalFiltered < rows.length
                        ? ` (disaring dari ${rows.length})`
                        : "";
                infoEl.textContent = `Menampilkan ${from}–${to} dari ${totalFiltered} perangkat${filterNote}`;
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
                state.kondisi,
                state.lokasi,
            ].filter(Boolean).length;
            const badgeEl = $id("filterBadge");
            badgeEl.textContent = activeCount;
            badgeEl.classList.toggle("hidden", activeCount === 0);
        }

        $id("q").oninput = (e) => {
            state.q = e.target.value;
            state.page = 1;
            renderTable();
        };
        $id("fTipe").onchange = (e) => {
            state.kategori = e.target.value;
            state.page = 1;
            updateFilterBadge();
            renderTable();
        };
        $id("fKond").onchange = (e) => {
            state.kondisi = e.target.value;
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
            ["q", "fTipe", "fKond", "fLok"].forEach(
                (i) => ($id(i).value = ""),
            );
            state.q = state.kategori = state.kondisi = state.lokasi = "";
            state.page = 1;
            updateFilterBadge();
            renderTable();
        };

        /* ---------- row action menu (3 dots) ---------- */
        const menu = $id("rowMenu");
        const closeMenu = () => menu.classList.add("hidden");
        const getRow = (id) => rows.find((x) => x.id === id);

        function openMenu(b) {
            const id = +b.dataset.id;
            const r = getRow(id);
            if (!r) return;

            // Only show "Pasang di PD" if device condition is Baik (1)
            $id("actPasang").classList.toggle("hidden", Number(r.kondisi_id) !== 1);

            menu.dataset.id = id;
            menu.classList.remove("hidden");
            const rect = b.getBoundingClientRect(),
                w = menu.offsetWidth,
                h = menu.offsetHeight;
            menu.style.left =
                Math.max(8, Math.min(rect.right - w, innerWidth - w - 8)) +
                "px";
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
                if (a === "pasang") openPemasanganModal(id);
                else if (a === "edit") openDevice(id);
                else if (a === "del") askDelete(id);
                return;
            }
            closeMenu();
        });

        /* ---------- add / edit modal ---------- */
        const BLANK = {
            nama: "",
            kategori_barang_id: 1,
            serial: "",
            kode: "",
            lokasi: "",
            kondisi_id: 1,
            tahun: 2026,
            perangkat_daerah_id: null,
        };
        let editId = null,
            delId = null,
            nid = rows.length + 1;

        function openDevice(id) {
            const d = Object.assign({}, BLANK, id ? getRow(id) : {});
            editId = id || null;
            $id("mTitle").textContent = editId
                ? "Edit Perangkat"
                : "Tambah Perangkat";
            $id("m_nama").value = d.nama;
            $id("m_sn").value = d.serial;
            $id("m_bmd").value = d.kode;
            $id("m_tahun").value = d.tahun;

            $id("m_tipe")._cs.setValue(String(d.kategori_barang_id));
            $id("m_lok")._cs.setValue(d.lokasi || "");
            $id("m_kond")._cs.setValue(String(d.kondisi_id || 1));

            openModal("deviceModal");
            $id("m_nama").focus();
        }

        $id("deviceForm").onsubmit = (e) => {
            e.preventDefault();
            const lokVal = $id("m_lok").value.trim();
            if (!lokVal) {
                notify({
                    type: "warning",
                    title: "Lokasi wajib diisi",
                    message:
                        "Pilih atau ketik lokasi penyimpanan terlebih dahulu.",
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
                nama: $id("m_nama").value,
                kategori_barang_id: Number($id("m_tipe").value),
                serial: $id("m_sn").value,
                kode: $id("m_bmd").value,
                lokasi: lokVal,
                kondisi_id: Number($id("m_kond").value),
                tahun: +$id("m_tahun").value,
                perangkat_daerah_id: null,
            };
            if (editId) {
                const idx = rows.findIndex((x) => x.id === editId);
                if (idx !== -1) rows[idx] = d;
                notify({
                    type: "success",
                    title: "Perangkat diperbarui",
                    message: d.nama,
                });
            } else {
                rows.unshift(d);
                notify({
                    type: "success",
                    title: "Perangkat ditambahkan",
                    message: d.nama,
                });
            }
            renderTable();
            closeModal("deviceModal");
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
                title: "Perangkat dihapus",
                message: n + " telah dihapus permanen.",
            });
        };

        /* ---------- hook from _include.pemasangan-modal.php ---------- */
        window.onPemasanganSaved = (_newBast, installedItems) => {
            const installedIds = new Set(installedItems.map((it) => it.barang_id));
            for (let i = rows.length - 1; i >= 0; i--) {
                if (installedIds.has(rows[i].id)) {
                    if (state.expandedId === rows[i].id) state.expandedId = null;
                    rows.splice(i, 1);
                }
            }
            renderTable();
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