<!doctype html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Mutasi Stok Barang Habis Pakai | Mas Suryo</title>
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
              Log Pemakaian Barang Habis Pakai
            </h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-0.5">
              Log otomatis riwayat penambahan (masuk) dan pemakaian (keluar) stok habis pakai
            </p>
          </div>
          <span id="totalBadge" class="self-start sm:self-auto inline-flex items-center px-3 py-1.5 rounded-xl text-xs font-semibold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700 shrink-0">
            0 Mutasi Tercatat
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
              <input id="q" type="search" placeholder="Cari barang habis pakai, kategori, atau pencatat…" class="input py-2! pl-9! text-xs" />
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
            <select id="fBhp" class="input py-2! text-xs font-semibold sm:w-56">
              <option value="">Semua Barang Habis Pakai</option>
            </select>

            <select id="fTipe" class="input py-2! text-xs font-semibold sm:w-40">
              <option value="">Semua Tipe Mutasi</option>
              <option value="masuk">Stok Masuk (+)</option>
              <option value="keluar">Stok Keluar (-)</option>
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
                  <th data-col="tanggal" data-sort="desc">
                    <span class="dt-column-title">Tanggal</span>
                  </th>
                  <th data-col="barang" data-sort="">
                    <span class="dt-column-title">Barang Habis Pakai</span>
                  </th>
                  <th data-col="tipe" data-sort="">
                    <span class="dt-column-title">Tipe Mutasi</span>
                  </th>
                  <th data-col="jumlah" data-sort="" class="text-right">
                    <span class="dt-column-title">Jumlah</span>
                  </th>
                  <th data-col="user" data-sort="">
                    <span class="dt-column-title">Dicatat Oleh</span>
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
    /* ================= Reference Lookup Tables (ERD: KATEGORI_BARANGS, BARANG_HABIS_PAKAIS, USERS) ================= */
    const KATEGORI_BHP_MAP = {
      10: "Kabel & Konektor",
      11: "Perlengkapan Fiber Optik",
      12: "Aksesoris Jaringan",
    };

    const BARANG_HABIS_PAKAIS = [
      { id: 1, kategori_barang_id: 10, nama: "Kabel UTP Cat6 Belden", satuan: "Box", lokasi_simpan: "Rak B1" },
      { id: 2, kategori_barang_id: 10, nama: "Konektor RJ45 Cat6 AMP", satuan: "Pack", lokasi_simpan: "Laci A2" },
      { id: 3, kategori_barang_id: 11, nama: "Patchcord FO SC-LC Duplex 3m", satuan: "Pcs", lokasi_simpan: "Rak B2" },
      { id: 4, kategori_barang_id: 11, nama: "Pigtail FO SC-UPC Singlemode", satuan: "Pcs", lokasi_simpan: "Rak B2" },
      { id: 5, kategori_barang_id: 12, nama: "Cable Ties 20cm Hitam", satuan: "Pack", lokasi_simpan: "Laci A4" },
      { id: 6, kategori_barang_id: 12, nama: "Label Sticker Port Jaringan", satuan: "Roll", lokasi_simpan: "Laci A1" },
    ];

    const USERS_MAP = {
      1: "Andaru Krido Utomo",
      2: "Dimas Pratama, S.Kom",
      3: "Rizky Aditya",
    };

    /* ================= Mock Data (ERD: STOK_MUTASIS) ================= */
    const rows = [
      { id: 1001, barang_habis_pakai_id: 1, tipe: "masuk", jumlah: 5, tanggal: "2026-11-02", user_id: 1 },
      { id: 1002, barang_habis_pakai_id: 2, tipe: "masuk", jumlah: 10, tanggal: "2026-11-02", user_id: 1 },
      { id: 1003, barang_habis_pakai_id: 1, tipe: "keluar", jumlah: 1, tanggal: "2026-11-05", user_id: 2 },
      { id: 1004, barang_habis_pakai_id: 2, tipe: "keluar", jumlah: 2, tanggal: "2026-11-05", user_id: 2 },
      { id: 1005, barang_habis_pakai_id: 3, tipe: "keluar", jumlah: 4, tanggal: "2026-11-10", user_id: 3 },
      { id: 1006, barang_habis_pakai_id: 4, tipe: "masuk", jumlah: 25, tanggal: "2026-11-12", user_id: 1 },
      { id: 1007, barang_habis_pakai_id: 5, tipe: "keluar", jumlah: 3, tanggal: "2026-11-15", user_id: 2 },
      { id: 1008, barang_habis_pakai_id: 6, tipe: "masuk", jumlah: 12, tanggal: "2026-11-18", user_id: 1 },
      { id: 1009, barang_habis_pakai_id: 3, tipe: "keluar", jumlah: 2, tanggal: "2026-11-21", user_id: 3 },
      { id: 1010, barang_habis_pakai_id: 1, tipe: "keluar", jumlah: 1.5, tanggal: "2026-11-25", user_id: 1 },
      { id: 1011, barang_habis_pakai_id: 4, tipe: "keluar", jumlah: 6, tanggal: "2026-11-27", user_id: 2 },
    ];

    const getBhp = (id) => BARANG_HABIS_PAKAIS.find((b) => b.id === id);

    /* ================= State & URL Query Params ================= */
    const params = new URLSearchParams(location.search);
    const initialBhpId = params.get("bhp_id") || "";

    const state = {
      q: "",
      bhpId: initialBhpId,
      tipe: "",
      dari: "",
      sampai: "",
      sortCol: "tanggal",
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

    const formatTanggal = (iso) => {
      if (!iso) return "-";
      const [y, m, d] = iso.split("-");
      const bulan = ["Jan", "Feb", "Mar", "Apr", "Mei", "Jun", "Jul", "Agu", "Sep", "Okt", "Nov", "Des"];
      return `${Number(d)} ${bulan[Number(m) - 1] || m} ${y}`;
    };

    const formatDecimal = (val) =>
      Number(val).toLocaleString("id-ID", { maximumFractionDigits: 2 });

    const mobileField = (label, val) => `
      <div class="flex flex-col">
        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500">${label}</span>
        <span class="mt-0.5 text-slate-800 dark:text-slate-200">${val}</span>
      </div>`;

    const tipeBadge = (tipe) =>
      tipe === "masuk"
        ? `<span class="badge bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800/70">Stok Masuk</span>`
        : `<span class="badge bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-800/70">Stok Keluar</span>`;

    const qtyBadge = (tipe, jumlah, satuan) => {
      const sign = tipe === "masuk" ? "+" : "-";
      const cls =
        tipe === "masuk"
          ? "text-emerald-700 dark:text-emerald-400"
          : "text-amber-700 dark:text-amber-400";
      return `<span class="font-mono font-bold ${cls}">${sign}${formatDecimal(jumlah)} ${escHtml(satuan || "")}</span>`;
    };

    /* ================= Populate Filter Dropdown ================= */
    function initFilters() {
      const bhpSel = $id("fBhp");
      bhpSel.innerHTML =
        `<option value="">Semua Barang Habis Pakai</option>` +
        BARANG_HABIS_PAKAIS.map(
          (b) => `<option value="${b.id}">${escHtml(b.nama)} (${escHtml(b.satuan)})</option>`,
        ).join("");

      if (state.bhpId) {
        bhpSel.value = state.bhpId;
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
        if (state.bhpId && String(r.barang_habis_pakai_id) !== state.bhpId) return false;
        if (state.tipe && r.tipe !== state.tipe) return false;
        if (state.dari && r.tanggal < state.dari) return false;
        if (state.sampai && r.tanggal > state.sampai) return false;
        if (q) {
          const bhp = getBhp(r.barang_habis_pakai_id);
          const kat = bhp ? KATEGORI_BHP_MAP[bhp.kategori_barang_id] || "" : "";
          const user = USERS_MAP[r.user_id] || "";
          const hay = `${bhp?.nama || ""} ${bhp?.satuan || ""} ${kat} ${r.tipe} ${r.tanggal} ${user}`.toLowerCase();
          if (!hay.includes(q)) return false;
        }
        return true;
      });

      const { sortCol, sortDir } = state;
      if (sortCol) {
        const mult = sortDir === "desc" ? -1 : 1;
        filtered.sort((a, b) => {
          if (sortCol === "jumlah") {
            const valA = a.tipe === "masuk" ? a.jumlah : -a.jumlah;
            const valB = b.tipe === "masuk" ? b.jumlah : -b.jumlah;
            return (valA - valB) * mult;
          }
          const getVal = (item) => {
            if (sortCol === "barang") return getBhp(item.barang_habis_pakai_id)?.nama || "";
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
          ? "Tidak ada riwayat mutasi stok yang cocok"
          : "Belum ada catatan mutasi stok";
        tbody.innerHTML = `<tr class="block md:table-row bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800"><td colspan="5" class="dt-empty">${msg}</td></tr>`;
      } else {
        tbody.innerHTML = pageRows
          .map((r) => {
            const isOpen = state.expandedId === r.id;
            const bhp = getBhp(r.barang_habis_pakai_id);
            const katNama = bhp ? KATEGORI_BHP_MAP[bhp.kategori_barang_id] || "-" : "-";
            const userNama = USERS_MAP[r.user_id] || "-";

            return `
              <tr data-id="${r.id}" class="mobile-card block md:table-row relative bg-white dark:bg-slate-900 md:bg-transparent md:dark:bg-transparent rounded-2xl md:rounded-none border border-slate-200 dark:border-slate-800 md:border-0 shadow-xs md:shadow-none p-4 md:p-0 cursor-pointer md:cursor-default transition hover:border-slate-300 dark:hover:border-slate-700">
                <!-- Tanggal (Desktop) -->
                <td class="hidden md:table-cell whitespace-nowrap">
                  <div class="font-medium text-slate-800 dark:text-slate-200">${formatTanggal(r.tanggal)}</div>
                  <div class="font-mono text-[11px] text-slate-400 dark:text-slate-500">${escHtml(r.tanggal)}</div>
                </td>

                <!-- Barang Habis Pakai (Mobile primary + Desktop) -->
                <td class="block md:table-cell">
                  <div class="flex items-start justify-between gap-2 md:block">
                    <div class="min-w-0">
                      <div class="font-bold md:font-semibold text-slate-900 dark:text-slate-100 leading-snug">${escHtml(bhp?.nama || "-")}</div>
                      <div class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">${escHtml(katNama)}</div>
                    </div>
                    <div class="md:hidden shrink-0 text-right">
                      ${qtyBadge(r.tipe, r.jumlah, bhp?.satuan)}
                    </div>
                  </div>
                  <div class="mt-2.5 flex flex-wrap items-center gap-2 md:hidden">
                    ${tipeBadge(r.tipe)}
                    <span class="text-xs text-slate-500 dark:text-slate-400">${formatTanggal(r.tanggal)}</span>
                  </div>
                </td>

                <!-- Tipe Mutasi (Desktop) -->
                <td class="hidden md:table-cell">
                  ${tipeBadge(r.tipe)}
                </td>

                <!-- Jumlah (Desktop) -->
                <td class="hidden md:table-cell md:text-right whitespace-nowrap">
                  ${qtyBadge(r.tipe, r.jumlah, bhp?.satuan)}
                </td>

                <!-- Dicatat Oleh (Desktop) -->
                <td class="hidden md:table-cell text-slate-700 dark:text-slate-300">
                  ${escHtml(userNama)}
                </td>

                <!-- Mobile Expandable Details -->
                <td class="${isOpen ? "block" : "hidden"} md:hidden mt-3 pt-3 border-t border-slate-100 dark:border-slate-800">
                  <div class="grid grid-cols-1 gap-2.5 text-xs">
                    ${mobileField("Tanggal Mutasi", `${formatTanggal(r.tanggal)} <span class="font-mono text-slate-500">(${escHtml(r.tanggal)})</span>`)}
                    ${mobileField("Lokasi Penyimpanan", escHtml(bhp?.lokasi_simpan || "-"))}
                    ${mobileField("Dicatat Oleh", escHtml(userNama))}
                  </div>
                </td>
              </tr>
            `;
          })
          .join("");
      }

      // Header badge
      $id("totalBadge").textContent = `${rows.length} Mutasi Tercatat`;

      // Info text
      const infoEl = $id("dtInfo");
      if (!totalFiltered) {
        infoEl.textContent = rows.length
          ? `Tidak ada data (disaring dari ${rows.length} mutasi stok)`
          : "Tidak ada data";
      } else {
        const from = startIdx + 1;
        const to = startIdx + pageRows.length;
        const filterNote = totalFiltered < rows.length ? ` (disaring dari ${rows.length})` : "";
        infoEl.textContent = `Menampilkan ${from}–${to} dari ${totalFiltered} mutasi stok${filterNote}`;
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
        state.sortDir = col === "tanggal" ? "desc" : "asc";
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
      const activeCount = [state.bhpId, state.tipe, state.dari, state.sampai].filter(Boolean).length;
      const badge = $id("filterBadge");
      badge.textContent = activeCount;
      badge.classList.toggle("hidden", activeCount === 0);
    }

    $id("q").oninput = (e) => {
      state.q = e.target.value;
      state.page = 1;
      renderTable();
    };
    $id("fBhp").onchange = (e) => {
      state.bhpId = e.target.value;
      state.page = 1;
      updateFilterBadge();
      renderTable();
    };
    $id("fTipe").onchange = (e) => {
      state.tipe = e.target.value;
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
      ["q", "fBhp", "fTipe", "fDari", "fSampai"].forEach((id) => ($id(id).value = ""));
      state.q = state.bhpId = state.tipe = state.dari = state.sampai = "";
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