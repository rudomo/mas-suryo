<!doctype html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Log Kondisi Perangkat | Mas Suryo</title>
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
              Log Kondisi Perangkat
            </h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-0.5">
              Jejak audit perubahan status fisik perangkat jaringan di gudang maupun Perangkat Daerah
            </p>
          </div>
          <span id="totalBadge" class="self-start sm:self-auto inline-flex items-center px-3 py-1.5 rounded-xl text-xs font-semibold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700 shrink-0">
            0 Perubahan Tercatat
          </span>
        </div>

        <!-- ============ PAGE CONTENT ============ -->
        <!-- [Component] Compact FilterBar (Collapsible Drawer on both Mobile & Desktop) -->
        <div class="card p-3.5 sm:p-4 mb-5">
          <div class="flex items-center justify-end gap-2.5">
            <div class="relative flex-1 sm:flex-initial sm:w-96 max-w-full">
              <svg class="w-4 h-4 text-slate-400 dark:text-slate-500 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z" />
              </svg>
              <input id="q" type="search" placeholder="Cari perangkat, serial, kode, OPD, catatan…" class="input py-2! pl-9! text-xs" />
            </div>

            <button type="button" id="filterToggle" onclick="toggleMobileFilters()" aria-expanded="false" aria-controls="filterDrawer" class="btn btn-ghost px-3.5! py-2! shrink-0">
              <svg class="w-4 h-4 text-slate-600 dark:text-slate-300" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
              </svg>
              <span>Filter</span>
              <span id="filterBadge" class="hidden ml-0.5 px-1.5 py-0.5 rounded-full bg-brand-700 text-white text-[10px] font-bold leading-none">0</span>
            </button>
          </div>

          <!-- Collapsible Horizontal Filter Row -->
          <div id="filterDrawer" class="hidden flex-col sm:flex-row sm:flex-wrap justify-end items-stretch sm:items-center gap-2.5 mt-3 pt-3 border-t border-slate-100 dark:border-slate-800">
            <select id="fBarang" class="input py-2! text-xs font-semibold sm:w-52">
              <option value="">Semua Perangkat</option>
            </select>

            <select id="fPd" class="input py-2! text-xs font-semibold sm:w-52">
              <option value="">Semua Lokasi / OPD</option>
              <option value="gudang">Gudang Kominfo</option>
            </select>

            <select id="fKond" class="input py-2! text-xs font-semibold sm:w-44">
              <option value="">Semua Kondisi Akhir</option>
              <option value="1">Baik</option>
              <option value="2">Rusak</option>
              <option value="3">Rusak Total</option>
              <option value="4">Hilang</option>
            </select>

            <select id="fSumber" class="input py-2! text-xs font-semibold sm:w-48">
              <option value="">Semua Sumber</option>
              <option value="distribusi">Terkait Distribusi / BAST</option>
              <option value="manual">Pencatatan Manual</option>
            </select>

            <div class="flex items-center gap-1.5">
              <input id="fDari" type="date" title="Dari tanggal" aria-label="Dari tanggal" class="input py-2! text-xs sm:w-36" />
              <span class="text-xs text-slate-400">s/d</span>
              <input id="fSampai" type="date" title="Sampai tanggal" aria-label="Sampai tanggal" class="input py-2! text-xs sm:w-36" />
            </div>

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
                  <th data-col="tanggal_perubahan" data-sort="desc">
                    <span class="dt-column-title">Waktu </span>
                  </th>
                  <th data-col="barang" data-sort="">
                    <span class="dt-column-title">Perangkat</span>
                  </th>
                  <th data-col="kondisi_sesudah" data-sort="">
                    <span class="dt-column-title">Kondisi</span>
                  </th>
                  <th data-col="perangkat_daerah" data-sort="">
                    <span class="dt-column-title">Lokasi</span>
                  </th>
                  <th data-col="user" data-sort="">
                    <span class="dt-column-title">Catatan</span>
                  </th>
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

  <?php include '_include.utilities-script.php'; ?>

  <script>
    /* ================= Reference Lookup Tables (ERD: BARANGS, KONDISIS, PERANGKAT_DAERAHS, USERS) ================= */
    const KONDISI_MAP = {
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

    const BARANGS = [
      { id: 11, nama: "MikroTik RB4011iGS+RM", serial: "HE9A102B3C", kode: "1.3.2.10.02.04.011" },
      { id: 12, nama: "Cisco SG350-28 Managed Switch", serial: "FCW2145G09K", kode: "1.3.2.10.02.04.012" },
      { id: 13, nama: "Ubiquiti UniFi U6-Pro", serial: "74ACB9412D88", kode: "1.3.2.10.02.04.013" },
      { id: 14, nama: "Huawei HG8245H ONT", serial: "485754439B21", kode: "1.3.2.10.02.04.014" },
      { id: 15, nama: "APC Smart-UPS 1500VA", serial: "AS2139284710", kode: "1.3.2.10.02.04.015" },
      { id: 16, nama: "MikroTik CCR1009-7G-1C-1S+", serial: "9B1204EFA211", kode: "1.3.2.10.02.04.016" },
    ];

    const PD_LIST = [
      { id: 1, kode_pd: "BAPPERIDA", nama: "Bappeda Litbang" },
      { id: 2, kode_pd: "DINKES", nama: "Dinas Kesehatan" },
      { id: 3, kode_pd: "DINDIK", nama: "Dinas Pendidikan" },
      { id: 4, kode_pd: "PONOROGO", nama: "Kecamatan Ponorogo" },
      { id: 5, kode_pd: "RSUDHARJONO", nama: "RSUD Dr. Harjono" },
    ];

    const USERS_MAP = {
      1: "Andaru Krido Utomo",
      2: "Dimas Pratama, S.Kom",
      3: "Rizky Aditya",
    };

    /* ================= Mock Data (ERD: RIWAYAT_KONDISIS) ================= */
    const rows = [
      {
        id: 501,
        barang_id: 13,
        perangkat_daerah_id: 3,
        user_id: 1,
        kondisi_sebelum_id: 1,
        kondisi_sesudah_id: 2,
        tanggal_perubahan: "2026-10-18 10:25:00",
        distribusi_barang_id: 103,
        catatan: "Port PoE intermittently putus setelah pemadaman listrik gedung aula",
      },
      {
        id: 502,
        barang_id: 15,
        perangkat_daerah_id: 5,
        user_id: 2,
        kondisi_sebelum_id: 1,
        kondisi_sesudah_id: 2,
        tanggal_perubahan: "2026-10-24 14:10:00",
        distribusi_barang_id: 105,
        catatan: "Baterai drop, alarm overload berbunyi saat beban puncak IGD",
      },
      {
        id: 503,
        barang_id: 15,
        perangkat_daerah_id: 5,
        user_id: 1,
        kondisi_sebelum_id: 2,
        kondisi_sesudah_id: 3,
        tanggal_perubahan: "2026-11-04 09:40:00",
        distribusi_barang_id: 105,
        catatan: "Modul inverter terbakar saat pengecekan lanjutan, tidak dapat diperbaiki",
      },
      {
        id: 504,
        barang_id: 16,
        perangkat_daerah_id: null,
        user_id: 1,
        kondisi_sebelum_id: 2,
        kondisi_sesudah_id: 1,
        tanggal_perubahan: "2026-11-11 15:30:00",
        distribusi_barang_id: null,
        catatan: "Selesai penggantian PSU internal dan flashing RouterOS di gudang teknis",
      },
      {
        id: 505,
        barang_id: 12,
        perangkat_daerah_id: 2,
        user_id: 3,
        kondisi_sebelum_id: 1,
        kondisi_sesudah_id: 2,
        tanggal_perubahan: "2026-11-19 11:05:00",
        distribusi_barang_id: 102,
        catatan: "Port 21–24 mati akibat induksi petir pada jalur kabel outdoor",
      },
      {
        id: 506,
        barang_id: 14,
        perangkat_daerah_id: null,
        user_id: 2,
        kondisi_sebelum_id: 2,
        kondisi_sesudah_id: 1,
        tanggal_perubahan: "2026-11-26 13:50:00",
        distribusi_barang_id: null,
        catatan: "Adaptor daya diganti baru, redaman optik RX -18.4 dBm normal",
      },
    ];

    const getBarang = (id) => BARANGS.find((b) => b.id === id);
    const getPd = (id) => PD_LIST.find((p) => p.id === id);

    /* ================= State & URL Query Params ================= */
    const params = new URLSearchParams(location.search);
    const initialBarangId = params.get("barang_id") || "";
    const initialPdId = params.get("pd_id") || "";

    const state = {
      q: "",
      barangId: initialBarangId,
      pdId: initialPdId,
      kondisi: "",
      sumber: "",
      dari: "",
      sampai: "",
      sortCol: "tanggal_perubahan",
      sortDir: "desc",
      page: 1,
      pageLen: 10,
      expandedId: null,
    };

    /* ================= Helpers ================= */
    const escHtml = (s) =>
      String(s ?? "")
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#39;");

    const formatDateTime = (dt) => {
      if (!dt) return { dateStr: "-", timeStr: "" };
      const [datePart, timePart = ""] = dt.split(" ");
      const [y, m, d] = datePart.split("-");
      const bulan = ["Jan", "Feb", "Mar", "Apr", "Mei", "Jun", "Jul", "Agu", "Sep", "Okt", "Nov", "Des"];
      return {
        dateStr: `${Number(d)} ${bulan[Number(m) - 1] || m} ${y}`,
        timeStr: timePart.slice(0, 5),
      };
    };

    const kondisiBadge = (kid) =>
      `<span class="badge ${KONDISI_BADGE[kid] || ""}">${escHtml(KONDISI_MAP[kid] || "-")}</span>`;

    const transitionHtml = (beforeId, afterId) => `
      <div class="inline-flex flex-wrap items-center gap-1.5">
        ${kondisiBadge(beforeId)}
        <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" />
        </svg>
        ${kondisiBadge(afterId)}
      </div>`;

    const mobileField = (label, val) => `
      <div class="flex flex-col">
        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500">${label}</span>
        <span class="mt-0.5 text-slate-800 dark:text-slate-200">${val}</span>
      </div>`;

    /* ================= Populate Filter Dropdowns ================= */
    function initFilters() {
      const barangSel = $id("fBarang");
      barangSel.innerHTML =
        `<option value="">Semua Perangkat</option>` +
        BARANGS.map(
          (b) => `<option value="${b.id}">${escHtml(b.nama)} (${escHtml(b.kode)})</option>`,
        ).join("");

      const pdSel = $id("fPd");
      pdSel.innerHTML =
        `<option value="">Semua Lokasi / OPD</option>` +
        `<option value="gudang">Gudang Kominfo</option>` +
        PD_LIST.map(
          (p) => `<option value="${p.id}">${escHtml(p.nama)}</option>`,
        ).join("");

      if (state.barangId || state.pdId) {
        if (state.barangId) barangSel.value = state.barangId;
        if (state.pdId) pdSel.value = state.pdId;
        const drawer = $id("filterDrawer");
        const toggle = $id("filterToggle");
        drawer?.classList.remove("hidden");
        drawer?.classList.add("flex");
        toggle?.setAttribute("aria-expanded", "true");
      }
      updateFilterBadge();
    }

    /* ================= Filtering, Sorting & Pagination ================= */
    function getFilteredSorted() {
      const q = state.q.trim().toLowerCase();
      const filtered = rows.filter((r) => {
        if (state.barangId && String(r.barang_id) !== state.barangId) return false;
        if (state.pdId === "gudang" && r.perangkat_daerah_id !== null) return false;
        if (state.pdId && state.pdId !== "gudang" && String(r.perangkat_daerah_id) !== state.pdId) return false;
        if (state.kondisi && String(r.kondisi_sesudah_id) !== state.kondisi) return false;
        if (state.sumber === "distribusi" && r.distribusi_barang_id === null) return false;
        if (state.sumber === "manual" && r.distribusi_barang_id !== null) return false;

        const dateOnly = r.tanggal_perubahan.slice(0, 10);
        if (state.dari && dateOnly < state.dari) return false;
        if (state.sampai && dateOnly > state.sampai) return false;

        if (q) {
          const brg = getBarang(r.barang_id);
          const pd = r.perangkat_daerah_id ? getPd(r.perangkat_daerah_id)?.nama || "" : "Gudang Kominfo";
          const kSebelum = KONDISI_MAP[r.kondisi_sebelum_id] || "";
          const kSesudah = KONDISI_MAP[r.kondisi_sesudah_id] || "";
          const user = USERS_MAP[r.user_id] || "";
          const hay = `${brg?.nama || ""} ${brg?.serial || ""} ${brg?.kode || ""} ${pd} ${kSebelum} ${kSesudah} ${user} ${r.catatan || ""}`.toLowerCase();
          if (!hay.includes(q)) return false;
        }
        return true;
      });

      const { sortCol, sortDir } = state;
      if (sortCol) {
        const mult = sortDir === "desc" ? -1 : 1;
        filtered.sort((a, b) => {
          const getVal = (item) => {
            if (sortCol === "barang") return getBarang(item.barang_id)?.nama || "";
            if (sortCol === "kondisi_sesudah") return KONDISI_MAP[item.kondisi_sesudah_id] || "";
            if (sortCol === "perangkat_daerah")
              return item.perangkat_daerah_id ? getPd(item.perangkat_daerah_id)?.nama || "" : "Gudang Kominfo";
            if (sortCol === "user") return USERS_MAP[item.user_id] || "";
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
      if (total <= 7) return Array.from({ length: total }, (_, i) => i + 1);
      const pages = [1];
      if (current > 3) pages.push("...");
      const start = Math.max(2, current - 1);
      const end = Math.min(total - 1, current + 1);
      for (let i = start; i <= end; i++) pages.push(i);
      if (current < total - 2) pages.push("...");
      pages.push(total);
      return pages;
    }

    /* ================= Render Table ================= */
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
          ? "Tidak ada riwayat kondisi yang cocok"
          : "Belum ada catatan perubahan kondisi perangkat";
        tbody.innerHTML = `<tr class="block md:table-row bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800"><td colspan="5" class="dt-empty">${msg}</td></tr>`;
      } else {
        tbody.innerHTML = pageRows
          .map((r) => {
            const isOpen = state.expandedId === r.id;
            const brg = getBarang(r.barang_id);
            const pd = r.perangkat_daerah_id ? getPd(r.perangkat_daerah_id) : null;
            const userNama = USERS_MAP[r.user_id] || "-";
            const { dateStr, timeStr } = formatDateTime(r.tanggal_perubahan);

            const lokasiHtml = pd
              ? `<div class="font-semibold text-slate-800 dark:text-slate-200">${escHtml(pd.nama)}</div>
                 <div class="font-mono text-[11px] text-slate-500 dark:text-slate-400">${escHtml(pd.kode_pd)}</div>`
              : `<span class="badge bg-sky-50 dark:bg-sky-500/15 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700">Gudang Kominfo</span>`;
            const sumberBadge = r.distribusi_barang_id
              ? `<span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold bg-sky-50 dark:bg-sky-950/60 text-sky-700 dark:text-sky-300 border border-sky-200 dark:border-sky-800/70">Distribusi #${r.distribusi_barang_id}</span>`
              : `<span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400 border border-slate-200 dark:border-slate-700">Manual</span>`;

            return `
              <tr data-id="${r.id}" class="mobile-card block md:table-row relative bg-white dark:bg-slate-900 md:bg-transparent md:dark:bg-transparent rounded-2xl md:rounded-none border border-slate-200 dark:border-slate-800 md:border-0 shadow-xs md:shadow-none p-4 md:p-0 cursor-pointer md:cursor-default transition hover:border-slate-300 dark:hover:border-slate-700">
                <!-- Waktu Perubahan (Desktop) -->
                <td class="hidden md:table-cell whitespace-nowrap">
                  <div class="font-medium text-slate-800 dark:text-slate-200">${dateStr}</div>
                  <div class="font-mono text-[11px] text-slate-500 dark:text-slate-400">${timeStr} WIB</div>
                </td>

                <!-- Perangkat (Mobile primary + Desktop) -->
                <td class="block md:table-cell">
                  <div class="min-w-0">
                    <div class="font-bold md:font-semibold text-slate-900 dark:text-slate-100 leading-snug">${escHtml(brg?.nama || "-")}</div>
                    <div class="font-mono text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                      ${escHtml(brg?.kode || "-")} 
                    </div>

                    <div class="mt-1.5 flex items-center gap-2 text-[11px] text-slate-500 dark:text-slate-400 md:hidden">
                      <span>${dateStr}, ${timeStr}</span>
                      <span>•</span>
                      <span>${pd ? escHtml(pd.nama) : "Gudang Kominfo"}</span>
                    </div>
                    <div class="mt-2.5 flex flex-wrap items-center gap-2 md:hidden">
                      ${transitionHtml(r.kondisi_sebelum_id, r.kondisi_sesudah_id)}
                    </div>
                  </div>
                </td>

                <!-- Perubahan Kondisi (Desktop) -->
                <td class="hidden md:table-cell whitespace-nowrap">
                  ${transitionHtml(r.kondisi_sebelum_id, r.kondisi_sesudah_id)}
                </td>

                <!-- Lokasi / Perangkat Daerah (Desktop) -->
                <td class="hidden md:table-cell">
                  ${lokasiHtml}
                </td>

                <!-- Catatan & Pencatat (Desktop) -->
                <td class="hidden md:table-cell max-w-md">
                  <div class="text-slate-700 dark:text-slate-200 leading-snug">${escHtml(r.catatan || "-")}</div>
                  <div class="mt-1 flex flex-wrap items-center gap-2 text-[11px] text-slate-500 dark:text-slate-400">
                    <span>Oleh: <strong class="font-semibold text-slate-600 dark:text-slate-300">${escHtml(userNama)}</strong></span>
                  
                  </div>
                </td>

                <!-- Mobile Expandable Details -->
                <td class="${isOpen ? "block" : "hidden"} md:hidden mt-3 pt-3 border-t border-slate-100 dark:border-slate-800">
                  <div class="grid grid-cols-1 gap-2.5 text-xs">
                    ${mobileField("Catatan Perubahan", escHtml(r.catatan || "-"))}
                    ${mobileField("Lokasi Saat Kejadian", pd ? `${escHtml(pd.nama)} (${escHtml(pd.kode_pd)})` : "Gudang Kominfo")}
                    ${mobileField("Sumber & Pencatat", `${escHtml(userNama)} ${sumberBadge}`)}
                  </div>
                </td>
              </tr>
            `;
          })
          .join("");
      }

      // Header badge
      $id("totalBadge").textContent = `${rows.length} Perubahan Tercatat`;

      // Info text
      const infoEl = $id("dtInfo");
      if (!totalFiltered) {
        infoEl.textContent = rows.length
          ? `Tidak ada data (disaring dari ${rows.length} riwayat kondisi)`
          : "Tidak ada data";
      } else {
        const from = startIdx + 1;
        const to = startIdx + pageRows.length;
        const filterNote = totalFiltered < rows.length ? ` (disaring dari ${rows.length})` : "";
        infoEl.textContent = `Menampilkan ${from}–${to} dari ${totalFiltered} riwayat kondisi${filterNote}`;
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
            btns.push(`<span class="px-1.5 text-xs text-slate-400 dark:text-slate-500 self-center">…</span>`);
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
        th.dataset.sort = th.dataset.col === state.sortCol ? state.sortDir : "";
      });
    }

    /* ================= Events ================= */
    document.querySelector("#tbl thead").addEventListener("click", (e) => {
      const th = e.target.closest("th[data-col]");
      if (!th) return;
      const col = th.dataset.col;
      if (state.sortCol === col) {
        state.sortDir = state.sortDir === "asc" ? "desc" : "asc";
      } else {
        state.sortCol = col;
        state.sortDir = col === "tanggal_perubahan" ? "desc" : "asc";
      }
      state.page = 1;
      renderTable();
    });

    $id("dtPaging").addEventListener("click", (e) => {
      const btn = e.target.closest("button[data-page]");
      if (!btn || btn.disabled) return;
      state.page = +btn.dataset.page;
      renderTable();
    });

    $id("tblBody").addEventListener("click", (e) => {
      if (innerWidth >= 768) return;
      const tr = e.target.closest("tr[data-id]");
      if (!tr) return;
      const id = +tr.dataset.id;
      state.expandedId = state.expandedId === id ? null : id;
      renderTable();
    });

    function updateFilterBadge() {
      const activeCount = [state.barangId, state.pdId, state.kondisi, state.sumber, state.dari, state.sampai].filter(Boolean).length;
      const badge = $id("filterBadge");
      badge.textContent = activeCount;
      badge.classList.toggle("hidden", activeCount === 0);
    }

    $id("q").oninput = (e) => {
      state.q = e.target.value;
      state.page = 1;
      renderTable();
    };
    $id("fBarang").onchange = (e) => {
      state.barangId = e.target.value;
      state.page = 1;
      updateFilterBadge();
      renderTable();
    };
    $id("fPd").onchange = (e) => {
      state.pdId = e.target.value;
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
    $id("fSumber").onchange = (e) => {
      state.sumber = e.target.value;
      state.page = 1;
      updateFilterBadge();
      renderTable();
    };
    $id("fDari").onchange = (e) => {
      state.dari = e.target.value;
      state.page = 1;
      updateFilterBadge();
      renderTable();
    };
    $id("fSampai").onchange = (e) => {
      state.sampai = e.target.value;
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
      ["q", "fBarang", "fPd", "fKond", "fSumber", "fDari", "fSampai"].forEach((id) => ($id(id).value = ""));
      state.q = state.barangId = state.pdId = state.kondisi = state.sumber = state.dari = state.sampai = "";
      state.page = 1;
      updateFilterBadge();
      renderTable();
    };

    /* ================= Init ================= */
    initFilters();
    renderTable();
  </script>
</body>
</html>