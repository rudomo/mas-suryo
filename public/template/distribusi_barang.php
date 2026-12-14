<!doctype html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Distribusi Barang | Mas Suryo</title>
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
                            Distribusi Barang
                        </h1>
                        <p class="text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                            Daftar perangkat jaringan aktif yang terdistribusi di Perangkat Daerah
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
                            <input id="q" type="search" placeholder="Cari perangkat, PD, PIC, serial, kode…" class="input py-2! pl-9! text-xs" />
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
                        <select id="fKat" class="input py-2! text-xs font-semibold sm:w-44">
                            <option value="">Semua Kategori</option>
                            <option value="1">Router</option>
                            <option value="2">Switch</option>
                            <option value="3">Access Point</option>
                            <option value="4">Modem / ONT</option>
                            <option value="5">Server</option>
                            <option value="6">UPS</option>
                        </select>
                        <select id="fPd" class="input py-2! text-xs font-semibold sm:w-52">
                            <option value="">Semua Perangkat Daerah</option>
                            <option value="1">Bappeda Litbang</option>
                            <option value="2">Dinas Kesehatan</option>
                            <option value="3">Dinas Pendidikan</option>
                            <option value="4">Kecamatan Ponorogo</option>
                            <option value="5">RSUD Dr. Harjono</option>
                        </select>
                        <select id="fKond" class="input py-2! text-xs font-semibold sm:w-44">
                            <option value="">Semua Kondisi</option>
                            <option value="1">Baik</option>
                            <option value="2">Rusak</option>
                            <option value="3">Rusak Total</option>
                            <option value="4">Hilang</option>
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
                                    <th data-col="perangkat_daerah" data-sort="">
                                        <span class="dt-column-title">Perangkat Daerah &amp; Penempatan</span>
                                    </th>
                                    <th data-col="pic" data-sort="">
                                        <span class="dt-column-title">PIC</span>
                                    </th>
                                    <th data-col="serial" data-sort="">
                                        <span class="dt-column-title">Serial / Kode</span>
                                    </th>
                                    <th data-col="kondisi" data-sort="">
                                        <span class="dt-column-title">Kondisi</span>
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
        <button data-act="tarik" class="w-full flex items-center gap-2.5 px-3.5 py-2 text-xs font-semibold text-amber-700 dark:text-amber-400 hover:bg-amber-50 dark:hover:bg-amber-950/50 transition-colors cursor-pointer">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6" />
            </svg>Tarik Perangkat
        </button>
        <button data-act="kondisi" class="w-full flex items-center gap-2.5 px-3.5 py-2 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-brand-700 hover:text-white transition-colors cursor-pointer">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>Ubah Kondisi
        </button>
    </div>

    <!-- [Component] Modal: Tarik Perangkat -->
    <div id="tarikModal" class="modal hidden fixed inset-0 z-50 items-start justify-center overflow-y-auto bg-slate-900/60 dark:bg-slate-950/75 backdrop-blur-xs p-4 pt-8 sm:pt-12" onclick="if (event.target === this) closeModal(this.id);">
        <div class="modal-panel bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-2xl w-full max-w-lg">
            <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-800 flex items-start justify-between bg-slate-50/70 dark:bg-slate-800/60 rounded-t-2xl">
                <div>
                    <h3 class="text-lg font-bold text-slate-900 dark:text-white">
                        Tarik Perangkat ke Gudang
                    </h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                        Catat penarikan perangkat dan BAST pengembalian
                    </p>
                </div>
                <button onclick="closeModal('tarikModal')" class="p-2 rounded-xl text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 hover:bg-slate-200/60 dark:hover:bg-slate-700/60 cursor-pointer" aria-label="Tutup">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            <form id="tarikForm">
                <div class="p-6 space-y-4">
                    <div>
                        <label class="label">Nama Perangkat</label>
                        <input type="text" id="t_nama" class="input" readonly />
                    </div>
                    <div>
                        <label class="label">Kondisi Kembali
                            <span class="text-rose-500">*</span></label>
                        <select id="t_kondisi_kembali" class="s2" data-nosearch="1">
                            <option value="1">Baik</option>
                            <option value="2">Rusak</option>
                            <option value="3">Rusak Total</option>
                            <option value="4">Hilang</option>
                        </select>
                    </div>
                    <div>
                        <label class="label">Tanggal Kembali
                            <span class="text-rose-500">*</span></label>
                        <input type="date" id="t_tanggal_kembali" class="input" required />
                    </div>
                    <div>
                        <label class="label">PIC Penyerah (Perangkat Daerah)
                            <span class="text-rose-500">*</span></label>
                        <select id="t_pic" class="s2" data-nosearch="1" data-placeholder="Pilih PIC…"></select>
                    </div>
                </div>
                <div class="px-6 py-4 border-t border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/60 rounded-b-2xl flex justify-end gap-2">
                    <button type="button" onclick="closeModal('tarikModal')" class="btn btn-ghost">
                        Batal
                    </button>
                    <button type="submit" class="btn bg-amber-600 hover:bg-amber-700 text-white shadow-xs">
                        Simpan Penarikan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- [Component] Modal: Ubah Kondisi -->
    <div id="kondisiModal" class="modal hidden fixed inset-0 z-50 items-start justify-center overflow-y-auto bg-slate-900/60 dark:bg-slate-950/75 backdrop-blur-xs p-4 pt-8 sm:pt-12" onclick="if (event.target === this) closeModal(this.id);">
        <div class="modal-panel bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-2xl w-full max-w-lg">
            <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-800 flex items-start justify-between bg-slate-50/70 dark:bg-slate-800/60 rounded-t-2xl">
                <div>
                    <h3 class="text-lg font-bold text-slate-900 dark:text-white">
                        Ubah Kondisi Perangkat
                    </h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                        Perubahan kondisi dicatat dalam riwayat kondisi perangkat
                    </p>
                </div>
                <button onclick="closeModal('kondisiModal')" class="p-2 rounded-xl text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 hover:bg-slate-200/60 dark:hover:bg-slate-700/60 cursor-pointer" aria-label="Tutup">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            <form id="kondisiForm">
                <div class="p-6 space-y-4">
                    <div>
                        <label class="label">Nama Perangkat</label>
                        <input type="text" id="k_nama" class="input" readonly />
                    </div>
                    <div>
                        <label class="label">Kondisi Baru
                            <span class="text-rose-500">*</span></label>
                        <select id="k_kondisi" class="s2" data-nosearch="1">
                            <option value="1">Baik</option>
                            <option value="2">Rusak</option>
                            <option value="3">Rusak Total</option>
                            <option value="4">Hilang</option>
                        </select>
                    </div>
                    <div>
                        <label class="label">Tanggal Perubahan
                            <span class="text-rose-500">*</span></label>
                        <input type="datetime-local" id="k_tanggal_perubahan" class="input" required />
                    </div>
                    <div>
                        <label class="label">Catatan</label>
                        <textarea id="k_catatan" rows="3" placeholder="Keterangan kerusakan, perbaikan, atau tindak lanjut…" class="input"></textarea>
                    </div>
                </div>
                <div class="px-6 py-4 border-t border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/60 rounded-b-2xl flex justify-end gap-2">
                    <button type="button" onclick="closeModal('kondisiModal')" class="btn btn-ghost">
                        Batal
                    </button>
                    <button type="submit" class="btn btn-primary">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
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

        /* ---------- sample active distributions (aktif = 1) ---------- */
        const rows = [
            {
                id: 101,
                barang_id: 11,
                nama: "MikroTik RB4011iGS+RM",
                kategori_barang_id: 1,
                serial: "HE9A102B3C",
                kode: "1.3.2.10.02.04.011",
                kondisi_id: 1,
                perangkat_daerah_id: 1,
                lokasi_penempatan: "Ruang Server Lt. 2",
                long_lat: "-7.868512, 111.462014",
                tanggal_serah: "2026-02-14",
                pic_id: 1,
            },
            {
                id: 102,
                barang_id: 12,
                nama: "Cisco SG350-28 Managed Switch",
                kategori_barang_id: 2,
                serial: "FCW2145G09K",
                kode: "1.3.2.10.02.04.012",
                kondisi_id: 1,
                perangkat_daerah_id: 2,
                lokasi_penempatan: "Rak Jaringan Utama Lt. 1",
                long_lat: "-7.871240, 111.465902",
                tanggal_serah: "2026-03-03",
                pic_id: 3,
            },
            {
                id: 103,
                barang_id: 13,
                nama: "Ubiquiti UniFi U6-Pro",
                kategori_barang_id: 3,
                serial: "74ACB9412D88",
                kode: "1.3.2.10.02.04.013",
                kondisi_id: 2,
                perangkat_daerah_id: 3,
                lokasi_penempatan: "Aula Rapat Gedung A",
                long_lat: "-7.865410, 111.459811",
                tanggal_serah: "2026-04-10",
                pic_id: 4,
            },
            {
                id: 104,
                barang_id: 14,
                nama: "Huawei HG8245H ONT",
                kategori_barang_id: 4,
                serial: "485754439B21",
                kode: "1.3.2.10.02.04.014",
                kondisi_id: 1,
                perangkat_daerah_id: 4,
                lokasi_penempatan: "Ruang Pelayanan Terpadu",
                long_lat: "-7.874901, 111.461120",
                tanggal_serah: "2026-05-19",
                pic_id: 5,
            },
            {
                id: 105,
                barang_id: 15,
                nama: "APC Smart-UPS 1500VA",
                kategori_barang_id: 6,
                serial: "AS2139284710",
                kode: "1.3.2.10.02.04.015",
                kondisi_id: 3,
                perangkat_daerah_id: 5,
                lokasi_penempatan: "Ruang Server IGD",
                long_lat: "-7.882311, 111.471205",
                tanggal_serah: "2026-06-08",
                pic_id: 6,
            },
        ];

        const riwayatKondisis = [];
        const getPic = (id) => PICS.find((p) => p.id === id);
        const getRow = (id) => rows.find((r) => r.id === id);

        /* ---------- table state ---------- */
        const state = {
            q: "",
            kategori: "",
            pd: "",
            kondisi: "",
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

        const kondisiBadge = (kid) =>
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
                if (state.pd && String(r.perangkat_daerah_id) !== state.pd)
                    return false;
                if (state.kondisi && String(r.kondisi_id) !== state.kondisi)
                    return false;
                if (q) {
                    const pic = getPic(r.pic_id);
                    const hay = `${r.nama} ${KATEGORI_MAP[r.kategori_barang_id] || ""} ${PD_MAP[r.perangkat_daerah_id] || ""} ${r.lokasi_penempatan} ${pic?.nama || ""} ${r.serial} ${r.kode} ${KONDISI_MAP[r.kondisi_id] || ""}`.toLowerCase();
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
                        if (sortCol === "pic")
                            return getPic(item.pic_id)?.nama || "";
                        if (sortCol === "kondisi")
                            return KONDISI_MAP[item.kondisi_id] || "";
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
            const totalPages = Math.max(1, Math.ceil(totalFiltered / state.pageLen));
            if (state.page > totalPages) state.page = totalPages;

            const startIdx = (state.page - 1) * state.pageLen;
            const pageRows = filtered.slice(startIdx, startIdx + state.pageLen);
            const tbody = $id("tblBody");

            if (!pageRows.length) {
                const msg = rows.length
                    ? "Tidak ada data distribusi yang cocok"
                    : "Tidak ada perangkat terdistribusi";
                tbody.innerHTML = `<tr class="block md:table-row bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800"><td colspan="6" class="dt-empty">${msg}</td></tr>`;
            } else {
                tbody.innerHTML = pageRows
                    .map((r) => {
                        const isOpen = state.expandedId === r.id;
                        const katNama = KATEGORI_MAP[r.kategori_barang_id] || "-";
                        const pdNama = PD_MAP[r.perangkat_daerah_id] || "-";
                        const pic = getPic(r.pic_id);

                        return `
          <tr data-id="${r.id}" class="mobile-card block md:table-row relative bg-white dark:bg-slate-900 md:bg-transparent md:dark:bg-transparent rounded-2xl md:rounded-none border border-slate-200 dark:border-slate-800 md:border-0 shadow-xs md:shadow-none p-4 md:p-0 cursor-pointer md:cursor-default transition hover:border-slate-300 dark:hover:border-slate-700">
            <!-- Perangkat & Kategori -->
            <td class="block md:table-cell pr-9 md:pr-4">
              <div class="flex items-start md:items-center gap-3">
                ${deviceIcon(r.kategori_barang_id)}
                <div class="min-w-0 flex-1">
                  <div class="font-bold text-slate-900 dark:text-slate-100 leading-snug">${escHtml(r.nama)}</div>
                  <div class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">${escHtml(katNama)}</div>
                  <div class="mt-2.5 flex flex-wrap items-center gap-2 md:hidden">
                    <span class="font-mono text-xs text-slate-500 dark:text-slate-400 mt-0.5">${escHtml(pdNama)}</span>
                    ${kondisiBadge(r.kondisi_id)}
                  </div>
                </div>
              </div>
            </td>

            <!-- Perangkat Daerah & Lokasi Penempatan -->
            <td class="hidden md:table-cell">
              <div class="font-semibold text-slate-800 dark:text-slate-200">${escHtml(pdNama)}</div>
              <div class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">${escHtml(r.lokasi_penempatan || "-")}</div>
            </td>

            <!-- PIC -->
            <td class="hidden md:table-cell">
              <div class="font-medium text-slate-800 dark:text-slate-200">${escHtml(pic?.nama || "-")}</div>
              <div class="text-[11px] text-slate-500 dark:text-slate-400 font-mono">${escHtml(pic?.telp || "")}</div>
            </td>

            <!-- Serial & Kode -->
            <td class="hidden md:table-cell">
              <div class="font-mono text-xs font-semibold text-slate-800 dark:text-slate-200">SN: ${escHtml(r.serial)}</div>
              <div class="font-mono text-[11px] text-slate-500 dark:text-slate-400">Kode: ${escHtml(r.kode || "-")}</div>
            </td>

            <!-- Kondisi -->
            <td class="hidden md:table-cell">${kondisiBadge(r.kondisi_id)}</td>

            <!-- Mobile 1-column expandable details -->
            <td class="${isOpen ? "block" : "hidden"} md:hidden mt-3 pt-3 border-t border-slate-100 dark:border-slate-800">
              <div class="grid grid-cols-1 gap-2.5 text-xs">
                ${mobileField("Perangkat Daerah", escHtml(pdNama))}
                ${mobileField("Lokasi Penempatan", escHtml(r.lokasi_penempatan || "-"))}
                ${mobileField("PIC", `${escHtml(pic?.nama || "-")} ${pic?.telp ? `<span class="font-mono text-slate-500">(${escHtml(pic.telp)})</span>` : ""}`)}
                ${mobileField("Serial Number", `<span class="font-mono font-semibold">${escHtml(r.serial)}</span>`)}
                ${mobileField("Kode Barang", `<span class="font-mono">${escHtml(r.kode || "-")}</span>`)}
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
                    ? `Tidak ada data (disaring dari ${rows.length} distribusi)`
                    : "Tidak ada data";
            } else {
                const from = startIdx + 1;
                const to = startIdx + pageRows.length;
                const filterNote =
                    totalFiltered < rows.length
                        ? ` (disaring dari ${rows.length})`
                        : "";
                infoEl.textContent = `Menampilkan ${from}–${to} dari ${totalFiltered} perangkat terdistribusi${filterNote}`;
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
            const activeCount = [state.kategori, state.pd, state.kondisi].filter(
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
        $id("fKat").onchange = (e) => {
            state.kategori = e.target.value;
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
        $id("fKond").onchange = (e) => {
            state.kondisi = e.target.value;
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
            ["q", "fKat", "fPd", "fKond"].forEach((i) => ($id(i).value = ""));
            state.q = state.kategori = state.pd = state.kondisi = "";
            state.page = 1;
            updateFilterBadge();
            renderTable();
        };

        /* ---------- row action menu (3 dots) ---------- */
        const menu = $id("rowMenu");
        const closeMenu = () => menu.classList.add("hidden");

        function openMenu(b) {
            const id = +b.dataset.id;
            const r = getRow(id);
            if (!r) return;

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
                if (a === "tarik") openTarik(id);
                else if (a === "kondisi") openKondisi(id);
                return;
            }
            closeMenu();
        });

        /* ---------- Modal 1: Tarik Perangkat ---------- */
        let activeId = null;

        function openTarik(id) {
            const r = getRow(id);
            if (!r) return;
            activeId = id;

            $id("t_nama").value = r.nama;
            $id("t_kondisi_kembali")._cs.setValue(r.kondisi_id);
            $id("t_tanggal_kembali").value = new Date().toISOString().slice(0, 10);

            const picSel = $id("t_pic");
            const pdPics = PICS.filter(
                (p) => p.perangkat_daerah_id === r.perangkat_daerah_id,
            );
            picSel.innerHTML = pdPics
                .map(
                    (p) =>
                        `<option value="${p.id}">${escHtml(p.nama)} — ${escHtml(p.jabatan)}</option>`,
                )
                .join("");
            picSel._cs.refresh();
            picSel._cs.setValue(r.pic_id || pdPics[0]?.id || "");

            openModal("tarikModal");
        }

        $id("tarikForm").onsubmit = (e) => {
            e.preventDefault();
            const idx = rows.findIndex((r) => r.id === activeId);
            if (idx === -1) return;

            const r = rows[idx];
            const kondisiKembaliId = Number($id("t_kondisi_kembali").value);
            const tglKembali = $id("t_tanggal_kembali").value;
            const picId = Number($id("t_pic").value);
            const pic = getPic(picId);

            if (!picId) {
                notify({
                    type: "warning",
                    title: "PIC wajib dipilih",
                    message: "Pilih PIC perangkat daerah yang menyerahkan perangkat.",
                });
                return;
            }

            if (kondisiKembaliId !== r.kondisi_id) {
                riwayatKondisis.push({
                    barang_id: r.barang_id,
                    perangkat_daerah_id: r.perangkat_daerah_id,
                    user_id: CURRENT_USER.id,
                    kondisi_sebelum_id: r.kondisi_id,
                    kondisi_sesudah_id: kondisiKembaliId,
                    tanggal_perubahan: tglKembali + " 00:00:00",
                    distribusi_barang_id: r.id,
                    catatan: "Perubahan kondisi saat penarikan ke gudang",
                });
            }

            rows.splice(idx, 1);
            if (state.expandedId === activeId) state.expandedId = null;

            renderTable();
            closeModal("tarikModal");
            notify({
                type: "success",
                title: "Perangkat ditarik ke gudang",
                message: `${r.nama} dikembalikan oleh ${pic?.nama || "-"} (${KONDISI_MAP[kondisiKembaliId]}) pada ${tglKembali}.`,
            });
        };

        /* ---------- Modal 2: Ubah Kondisi ---------- */
        function openKondisi(id) {
            const r = getRow(id);
            if (!r) return;
            activeId = id;

            $id("k_nama").value = r.nama;
            $id("k_kondisi")._cs.setValue(r.kondisi_id);

            const now = new Date();
            now.setMinutes(now.getMinutes() - now.getTimezoneOffset());
            $id("k_tanggal_perubahan").value = now.toISOString().slice(0, 16);
            $id("k_catatan").value = "";

            openModal("kondisiModal");
        }

        $id("kondisiForm").onsubmit = (e) => {
            e.preventDefault();
            const r = getRow(activeId);
            if (!r) return;

            const kondisiBaruId = Number($id("k_kondisi").value);
            const tglPerubahan = $id("k_tanggal_perubahan").value;
            const catatan = $id("k_catatan").value.trim();

            if (kondisiBaruId === r.kondisi_id) {
                notify({
                    type: "warning",
                    title: "Kondisi tidak berubah",
                    message: `Perangkat sudah berstatus ${KONDISI_MAP[r.kondisi_id]}.`,
                });
                return;
            }

            const kondisiSebelum = KONDISI_MAP[r.kondisi_id];
            riwayatKondisis.push({
                barang_id: r.barang_id,
                perangkat_daerah_id: r.perangkat_daerah_id,
                user_id: CURRENT_USER.id,
                kondisi_sebelum_id: r.kondisi_id,
                kondisi_sesudah_id: kondisiBaruId,
                tanggal_perubahan: tglPerubahan,
                distribusi_barang_id: r.id,
                catatan,
            });

            r.kondisi_id = kondisiBaruId;

            renderTable();
            closeModal("kondisiModal");
            notify({
                type: "success",
                title: "Kondisi diperbarui",
                message: `${r.nama}: ${kondisiSebelum} → ${KONDISI_MAP[kondisiBaruId]}`,
            });
        };

        /* ---------- hook from _include.pemasangan-modal.php ---------- */
        window.onPemasanganSaved = (newBast, installedItems) => {
            installedItems.forEach((it, i) => {
                rows.unshift({
                    id: Date.now() + i,
                    barang_id: it.barang_id,
                    nama: it.nama,
                    kategori_barang_id: it.kategori_barang_id,
                    serial: it.serial,
                    kode: it.kode,
                    kondisi_id: it.kondisi_id,
                    perangkat_daerah_id: newBast.perangkat_daerah_id,
                    lokasi_penempatan: newBast.catatan || "-",
                    long_lat: newBast.long_lat,
                    tanggal_serah: newBast.tanggal,
                    pic_id: newBast.pic_id,
                });
            });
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