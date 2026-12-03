<!doctype html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Kategori Barang | Mas Suryo</title>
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
              Kategori Barang
            </h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-0.5">
              Master referensi kategori perangkat jaringan dan barang habis pakai
            </p>
          </div>
          <button type="button" onclick="openKategoriModal()" class="btn btn-primary shrink-0 self-start sm:self-auto">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
            </svg>
            <span>Tambah Kategori</span>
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
              <input id="q" type="search" placeholder="Cari nama kategori atau tipe…" class="input py-2! pl-9! text-xs" />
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
            <select id="fTipe" class="input py-2! text-xs font-semibold sm:w-56">
              <option value="">Semua Tipe Kategori</option>
              <option value="perangkat">Perangkat Jaringan</option>
              <option value="habis_pakai">Barang Habis Pakai</option>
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
                    <span class="dt-column-title">Nama Kategori</span>
                  </th>
                  <th data-col="tipe" data-sort="">
                    <span class="dt-column-title">Tipe</span>
                  </th>
                  <th data-col="used_count" data-sort="">
                    <span class="dt-column-title">Digunakan</span>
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
  <div id="rowMenu" class="hidden fixed z-50 w-40 py-1.5 bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 shadow-xl">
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

  <!-- [Component] Modal: KategoriForm -->
  <div id="kategoriModal" class="modal hidden fixed inset-0 z-50 items-start justify-center overflow-y-auto bg-slate-900/60 dark:bg-slate-950/75 backdrop-blur-xs p-4 pt-8 sm:pt-12" onclick="if (event.target === this) closeModal(this.id);">
    <div class="modal-panel bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-2xl w-full max-w-lg">
      <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-800 flex items-start justify-between bg-slate-50/70 dark:bg-slate-800/60 rounded-t-2xl">
        <div>
          <h3 id="mTitle" class="text-lg font-bold text-slate-900 dark:text-white">
            Tambah Kategori Barang
          </h3>
          <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
            Tentukan tipe dan nama kategori barang
          </p>
        </div>
        <button type="button" onclick="closeModal('kategoriModal')" class="p-2 rounded-xl text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 hover:bg-slate-200/60 dark:hover:bg-slate-700/60 cursor-pointer" aria-label="Tutup">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
          </svg>
        </button>
      </div>

      <form id="kategoriForm">
        <div class="p-6 space-y-4">
          <div>
            <label class="label">Tipe Kategori <span class="text-rose-500">*</span></label>
            <select id="m_tipe" name="tipe" class="s2" data-nosearch="1">
              <option value="perangkat">Perangkat Jaringan</option>
              <option value="habis_pakai">Barang Habis Pakai</option>
            </select>
            <p class="hint">
              Menentukan apakah kategori muncul pada modul Perangkat atau Barang Habis Pakai.
            </p>
          </div>

          <div>
            <label class="label">Nama Kategori <span class="text-rose-500">*</span></label>
            <input type="text" name="nama" id="m_nama" placeholder="Contoh: Firewall / UTM atau Kabel Patchcord" class="input" required />
          </div>
        </div>

        <div class="px-6 py-4 border-t border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/60 rounded-b-2xl flex justify-end gap-2">
          <button type="button" onclick="closeModal('kategoriModal')" class="btn btn-ghost">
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
        Hapus kategori?
      </h3>
      <p id="cName" class="text-sm text-slate-500 dark:text-slate-400 mt-1">
        Tindakan ini tidak dapat dibatalkan.
      </p>
      <div class="flex gap-2 mt-5">
        <button type="button" onclick="closeModal('confirmModal')" class="btn btn-ghost flex-1">
          Tidak
        </button>
        <button type="button" id="cOk" class="btn btn-danger flex-1">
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
    /* ---------- sample dataset (KATEGORI_BARANGS) ---------- */
    const TIPE_META = {
      perangkat: {
        label: "Perangkat Jaringan",
        unit: "perangkat",
        badge: "bg-sky-50 dark:bg-sky-950/60 text-sky-700 dark:text-sky-300 border border-sky-200 dark:border-sky-800/70",
      },
      habis_pakai: {
        label: "Barang Habis Pakai",
        unit: "item",
        badge: "bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800/70",
      },
    };

    const rows = [
      { id: 1, tipe: "perangkat", nama: "Router", icon_id: 1, used_count: 39 },
      { id: 2, tipe: "perangkat", nama: "Switch", icon_id: 2, used_count: 38 },
      { id: 3, tipe: "perangkat", nama: "Access Point", icon_id: 3, used_count: 35 },
      { id: 4, tipe: "perangkat", nama: "Modem / ONT", icon_id: 4, used_count: 37 },
      { id: 5, tipe: "perangkat", nama: "Server", icon_id: 5, used_count: 4 },
      { id: 6, tipe: "perangkat", nama: "UPS", icon_id: 6, used_count: 6 },
      { id: 7, tipe: "habis_pakai", nama: "Kabel & Fiber", icon_id: 1, used_count: 3 },
      { id: 8, tipe: "habis_pakai", nama: "Konektor & Adapter", icon_id: 2, used_count: 3 },
      { id: 9, tipe: "habis_pakai", nama: "Aksesoris Rack", icon_id: 3, used_count: 2 },
      { id: 10, tipe: "habis_pakai", nama: "Kelistrikan", icon_id: 4, used_count: 2 },
      { id: 11, tipe: "habis_pakai", nama: "Alat Kerja & ATK", icon_id: 5, used_count: 1 },
    ];

    /* ---------- table state ---------- */
    const state = {
      q: "",
      tipe: "",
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

    function tipeBadge(tipe) {
      const m = TIPE_META[tipe] || {
        label: tipe || "-",
        badge: "bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-300 dark:border-slate-700",
      };
      return `<span class="badge ${m.badge}">${escHtml(m.label)}</span>`;
    }

    function categoryIcon(r) {
      if (r.tipe === "habis_pakai" && typeof consumableIcon === "function") {
        return consumableIcon(r.icon_id);
      }
      if (typeof deviceIcon === "function") {
        return deviceIcon(r.icon_id);
      }
      return "";
    }

    function usageLabel(r) {
      const unit = TIPE_META[r.tipe]?.unit || "data";
      return `${r.used_count} ${unit}`;
    }

    const mobileField = (label, val) => `
      <div class="flex flex-col">
        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500">${label}</span>
        <span class="mt-0.5 text-slate-800 dark:text-slate-200">${val}</span>
      </div>`;

    /* ---------- filter + sort + paginate ---------- */
    function getFilteredSorted() {
      const q = state.q.trim().toLowerCase();
      const filtered = rows.filter((r) => {
        if (state.tipe && r.tipe !== state.tipe) return false;
        if (q) {
          const tipeLabel = TIPE_META[r.tipe]?.label || r.tipe;
          const hay = `${r.nama} ${tipeLabel} ${r.tipe}`.toLowerCase();
          if (!hay.includes(q)) return false;
        }
        return true;
      });

      const { sortCol, sortDir } = state;
      if (sortCol) {
        const mult = sortDir === "desc" ? -1 : 1;
        filtered.sort((a, b) => {
          const getVal = (item) => {
            if (sortCol === "tipe") return TIPE_META[item.tipe]?.label || item.tipe;
            return item[sortCol] ?? "";
          };
          const va = getVal(a),
            vb = getVal(b);
          if (typeof va === "number" && typeof vb === "number") {
            return (va - vb) * mult;
          }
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

    function renderTable() {
      const filtered = getFilteredSorted();
      const totalFiltered = filtered.length;
      const totalPages = Math.max(1, Math.ceil(totalFiltered / state.pageLen));
      if (state.page > totalPages) state.page = totalPages;

      const startIdx = (state.page - 1) * state.pageLen;
      const pageRows = filtered.slice(startIdx, startIdx + state.pageLen);
      const tbody = $id("tblBody");

      if (!pageRows.length) {
        const msg = rows.length ? "Tidak ada kategori yang cocok" : "Tidak ada data";
        tbody.innerHTML = `<tr class="block md:table-row bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800"><td colspan="4" class="dt-empty">${msg}</td></tr>`;
      } else {
        tbody.innerHTML = pageRows
          .map((r) => {
            const isOpen = state.expandedId === r.id;
            return `
              <tr data-id="${r.id}" class="mobile-card block md:table-row relative bg-white dark:bg-slate-900 md:bg-transparent md:dark:bg-transparent rounded-2xl md:rounded-none border border-slate-200 dark:border-slate-800 md:border-0 shadow-xs md:shadow-none p-4 md:p-0 cursor-pointer md:cursor-default transition hover:border-slate-300 dark:hover:border-slate-700">
                <!-- Name & Mobile Tipe Badge -->
                <td class="block md:table-cell pr-9 md:pr-4">
                  <div class="flex items-start md:items-center gap-3">
                    ${categoryIcon(r)}
                    <div class="min-w-0 flex-1">
                      <div class="font-bold text-slate-900 dark:text-slate-100 leading-snug">${escHtml(r.nama)}</div>
                      <div class="mt-2 flex flex-wrap items-center gap-2 md:hidden">
                        ${tipeBadge(r.tipe)}
                      </div>
                    </div>
                  </div>
                </td>

                <!-- Desktop-only columns -->
                <td class="hidden md:table-cell">${tipeBadge(r.tipe)}</td>
                <td class="hidden md:table-cell">
                  <span class="font-mono text-xs font-semibold text-slate-700 dark:text-slate-300">${escHtml(usageLabel(r))}</span>
                </td>

                <!-- Mobile expandable details -->
                <td class="${isOpen ? "block" : "hidden"} md:hidden mt-3 pt-3 border-t border-slate-100 dark:border-slate-800">
                  <div class="grid grid-cols-1 gap-2.5 text-xs">
                    ${mobileField("Digunakan Pada", `<span class="font-mono font-semibold">${escHtml(usageLabel(r))}</span>`)}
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
          ? `Tidak ada data (disaring dari ${rows.length} kategori)`
          : "Tidak ada data";
      } else {
        const from = startIdx + 1;
        const to = startIdx + pageRows.length;
        const filterNote = totalFiltered < rows.length ? ` (disaring dari ${rows.length})` : "";
        infoEl.textContent = `Menampilkan ${from}–${to} dari ${totalFiltered} kategori${filterNote}`;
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
      const activeCount = [state.tipe].filter(Boolean).length;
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
      state.tipe = e.target.value;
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
      ["q", "fTipe"].forEach((i) => ($id(i).value = ""));
      state.q = state.tipe = "";
      state.page = 1;
      updateFilterBadge();
      renderTable();
    };

    /* ---------- row action menu (3 dots) ---------- */
    const menu = $id("rowMenu");
    const closeMenu = () => menu.classList.add("hidden");
    const getRow = (id) => rows.find((x) => x.id === id);

    function openMenu(b) {
      menu.dataset.id = b.dataset.id;
      menu.classList.remove("hidden");
      const rect = b.getBoundingClientRect(),
        w = menu.offsetWidth,
        h = menu.offsetHeight;
      menu.style.left = Math.max(8, Math.min(rect.right - w, innerWidth - w - 8)) + "px";
      menu.style.top = (rect.bottom + h + 8 > innerHeight ? rect.top - h - 4 : rect.bottom + 4) + "px";
    }

    document.addEventListener("click", (e) => {
      const b = e.target.closest(".act-btn"),
        it = e.target.closest("#rowMenu [data-act]");
      if (b) {
        const same = !menu.classList.contains("hidden") && menu.dataset.id === b.dataset.id;
        closeMenu();
        if (!same) openMenu(b);
        return;
      }
      if (it) {
        const a = it.dataset.act,
          id = +menu.dataset.id;
        closeMenu();
        if (a === "edit") openKategoriModal(id);
        else if (a === "del") askDelete(id);
        return;
      }
      closeMenu();
    });

    /* ---------- add / edit modal ---------- */
    const BLANK = { tipe: "perangkat", nama: "", icon_id: 99, used_count: 0 };
    let editId = null,
      delId = null,
      nid = rows.length + 1;

    function openKategoriModal(id) {
      const existing = id ? getRow(id) : null;
      const d = Object.assign({}, BLANK, existing || {});
      editId = id || null;
      $id("mTitle").textContent = editId ? "Edit Kategori Barang" : "Tambah Kategori Barang";
      $id("m_nama").value = d.nama;
      $id("m_tipe")._cs.setValue(d.tipe);

      openModal("kategoriModal");
      $id("m_nama").focus();
    }

    $id("kategoriForm").onsubmit = (e) => {
      e.preventDefault();
      const tipeVal = $id("m_tipe").value;
      const namaVal = $id("m_nama").value.trim();

      if (!namaVal) {
        notify({
          type: "warning",
          title: "Nama kategori wajib diisi",
          message: "Masukkan nama kategori terlebih dahulu.",
        });
        $id("m_nama").focus();
        return;
      }

      const duplicate = rows.some(
        (r) =>
          r.id !== editId &&
          r.tipe === tipeVal &&
          r.nama.trim().toLowerCase() === namaVal.toLowerCase(),
      );
      if (duplicate) {
        notify({
          type: "warning",
          title: "Kategori sudah terdaftar",
          message: `Kategori "${namaVal}" sudah ada pada tipe ${TIPE_META[tipeVal]?.label || tipeVal}.`,
        });
        $id("m_nama").focus();
        return;
      }

      if (editId) {
        const idx = rows.findIndex((x) => x.id === editId);
        if (idx !== -1) {
          rows[idx] = { ...rows[idx], tipe: tipeVal, nama: namaVal };
        }
        notify({
          type: "success",
          title: "Kategori diperbarui",
          message: namaVal,
        });
      } else {
        rows.unshift({
          id: nid++,
          tipe: tipeVal,
          nama: namaVal,
          icon_id: 99,
          used_count: 0,
        });
        notify({
          type: "success",
          title: "Kategori ditambahkan",
          message: namaVal,
        });
      }

      renderTable();
      closeModal("kategoriModal");
    };

    /* ---------- delete with usage guard & confirmation ---------- */
    function askDelete(id) {
      const r = getRow(id);
      if (!r) return;
      if (r.used_count > 0) {
        notify({
          type: "warning",
          title: "Kategori sedang digunakan",
          message: `"${r.nama}" masih terhubung ke ${usageLabel(r)} dan tidak dapat dihapus.`,
        });
        return;
      }
      delId = id;
      $id("cName").textContent = r.nama + " akan dihapus permanen.";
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
        title: "Kategori dihapus",
        message: n + " telah dihapus permanen.",
      });
    };

    addEventListener("scroll", closeMenu, true);
    addEventListener("resize", closeMenu);
    addEventListener("keydown", (e) => e.key === "Escape" && closeMenu());

    /* ---------- initial render ---------- */
    renderTable();
  </script>
</body>
</html>