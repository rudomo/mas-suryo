<!doctype html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Kode Aset & Cetak Label | Mas Suryo</title>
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
              Kode Aset &amp; Cetak Label
            </h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-0.5">
              Riwayat penerbitan nomor seri label aset baru dan pengaturan format penomoran
            </p>
          </div>

          <div class="flex flex-wrap items-center gap-2 self-start sm:self-auto shrink-0">
            <button type="button" onclick="openFormatModal()" class="btn btn-ghost border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900">
              <svg class="w-4 h-4 text-slate-600 dark:text-slate-300" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
              </svg>
              <span>Edit Format</span>
            </button>

            <button type="button" onclick="openPrintModal()" class="btn btn-primary">
              <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
              </svg>
              <span>Cetak Label</span>
            </button>
          </div>
        </div>

        <!-- ============ PAGE CONTENT ============ -->
        <!-- [Component] Simple Single-Input Filter Bar -->
        <div class="card p-3.5 sm:p-4 mb-5">
          <div class="flex items-center justify-end">
            <div class="relative w-full sm:w-96 max-w-full">
              <svg class="w-4 h-4 text-slate-400 dark:text-slate-500 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z" />
              </svg>
              <input id="q" type="search" placeholder="Cari rentang kode aset, tanggal, atau pencetak…" class="input py-2! pl-9! text-xs" />
            </div>
          </div>
        </div>

        <!-- [Component] Responsive Log Table (No Row Actions / No Re-print) -->
        <div class="md:bg-white md:dark:bg-slate-900 md:rounded-2xl md:border md:border-slate-200 md:dark:border-slate-800 md:shadow-xs md:overflow-hidden">
          <div class="md:overflow-x-auto">
            <table id="tbl" class="dataTable block md:table">
              <thead class="hidden md:table-header-group">
                <tr>
                  <th data-col="printed_at" data-sort="desc">
                    <span class="dt-column-title">Waktu Cetak</span>
                  </th>
                  <th data-col="kode_awal" data-sort="">
                    <span class="dt-column-title">Rentang Kode Aset</span>
                  </th>
                  <th data-col="jumlah" data-sort="" class="text-right">
                    <span class="dt-column-title">Jumlah Label</span>
                  </th>
                  <th data-col="user" data-sort="">
                    <span class="dt-column-title">Dicetak Oleh</span>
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

  <!-- [Component] Modal 1: Cetak Label Baru -->
  <div
    id="printModal"
    class="modal hidden fixed inset-0 z-50 items-start justify-center overflow-y-auto bg-slate-900/60 dark:bg-slate-950/75 backdrop-blur-xs p-4 pt-6 sm:pt-12 pb-24"
    onclick="if (event.target === this) closeModal(this.id);"
  >
    <div class="modal-panel bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-2xl w-full max-w-md">
      <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-800 flex items-start justify-between bg-slate-50/70 dark:bg-slate-800/60 rounded-t-2xl">
        <div>
          <h3 class="text-lg font-bold text-slate-900 dark:text-white">Cetak Label Kode Aset</h3>
          <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
            Nomor urut otomatis melanjutkan dari nomor terakhir
          </p>
        </div>
        <button type="button" onclick="closeModal('printModal')" class="p-2 rounded-xl text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 hover:bg-slate-200/60 dark:hover:bg-slate-700/60 cursor-pointer" aria-label="Tutup">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
          </svg>
        </button>
      </div>

      <form id="printForm">
        <div class="p-6 space-y-4">
          <div>
            <label for="print_qty" class="label">Jumlah Label yang Dicetak <span class="text-rose-500">*</span></label>
            <input
              type="number"
              id="print_qty"
              min="1"
              max="500"
              step="1"
              value="10"
              required
              class="input font-mono text-base font-bold"
            />
            <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">
              Maksimal 500 label dalam satu kali proses cetak (1–500).
            </p>
          </div>

          <!-- Live Sequence Preview Box -->
          <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-800/70 border border-slate-200 dark:border-slate-700 space-y-2">
            <div class="flex items-center justify-between text-[11px] font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500">
              <span>Pratinjau Rentang Nomor</span>
              <span id="previewSeqInfo" class="font-mono text-slate-500 dark:text-slate-400"></span>
            </div>
            <div class="flex flex-col sm:flex-row sm:items-center gap-1.5 sm:gap-2 font-mono text-xs font-bold text-slate-900 dark:text-white">
              <span id="previewStartCode" class="px-2.5 py-1 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-brand-700 dark:text-brand-400"></span>
              <span class="text-slate-400 text-center sm:text-left">s/d</span>
              <span id="previewEndCode" class="px-2.5 py-1 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-brand-700 dark:text-brand-400"></span>
            </div>
          </div>

          <div class="flex items-start gap-2.5 p-3 rounded-xl bg-amber-50/80 dark:bg-amber-950/40 border border-amber-200/80 dark:border-amber-800/60 text-xs text-amber-800 dark:text-amber-300">
            <svg class="w-4 h-4 shrink-0 mt-0.5 text-amber-600 dark:text-amber-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <p class="leading-relaxed">
              Nomor yang sudah dicetak tidak dapat dicetak ulang untuk mencegah duplikasi stiker fisik aset.
            </p>
          </div>
        </div>

        <div class="px-6 py-4 border-t border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/60 rounded-b-2xl flex justify-end gap-2">
          <button type="button" onclick="closeModal('printModal')" class="btn btn-ghost">Batal</button>
          <button type="submit" class="btn btn-primary">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
            </svg>
            <span>Cetak Sekarang</span>
          </button>
        </div>
      </form>
    </div>
  </div>

  <!-- [Component] Modal 2: Edit Format Kode Aset -->
  <div
    id="formatModal"
    class="modal hidden fixed inset-0 z-50 items-start justify-center overflow-y-auto bg-slate-900/60 dark:bg-slate-950/75 backdrop-blur-xs p-4 pt-6 sm:pt-12 pb-24"
    onclick="if (event.target === this) closeModal(this.id);"
  >
    <div class="modal-panel bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-2xl w-full max-w-lg">
      <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-800 flex items-start justify-between bg-slate-50/70 dark:bg-slate-800/60 rounded-t-2xl">
        <div>
          <h3 class="text-lg font-bold text-slate-900 dark:text-white">Edit Format Kode Aset</h3>
          <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
            Atur pola awalan, pemisah, tahun, dan jumlah digit nomor urut
          </p>
        </div>
        <button type="button" onclick="closeModal('formatModal')" class="p-2 rounded-xl text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 hover:bg-slate-200/60 dark:hover:bg-slate-700/60 cursor-pointer" aria-label="Tutup">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
          </svg>
        </button>
      </div>

      <form id="formatForm">
        <div class="p-6 space-y-4">
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label for="fmt_prefix" class="label">Prefix Instansi / Aset <span class="text-rose-500">*</span></label>
              <input
                type="text"
                id="fmt_prefix"
                maxlength="20"
                placeholder="Contoh: AST-KMF"
                required
                class="input font-mono text-xs uppercase"
              />
            </div>

            <div>
              <label for="fmt_sep" class="label">Pemisah (Separator)</label>
              <select id="fmt_sep" class="input font-mono text-xs font-semibold">
                <option value="-">Tanda Hubung (-)</option>
                <option value="/">Garis Miring (/)</option>
                <option value=".">Titik (.)</option>
                <option value="">Tanpa Pemisah</option>
              </select>
            </div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label for="fmt_year" class="label">Sertakan Tahun</label>
              <select id="fmt_year" class="input text-xs font-semibold">
                <option value="YYYY">Tahun 4 Digit (2026)</option>
                <option value="YY">Tahun 2 Digit (26)</option>
                <option value="none">Tanpa Tahun</option>
              </select>
            </div>

            <div>
              <label for="fmt_digits" class="label">Panjang Digit Nomor Urut</label>
              <select id="fmt_digits" class="input font-mono text-xs font-semibold">
                <option value="3">3 Digit (001)</option>
                <option value="4">4 Digit (0001)</option>
                <option value="5">5 Digit (00001)</option>
                <option value="6">6 Digit (000001)</option>
              </select>
            </div>
          </div>

          <div>
            <label for="fmt_next_seq" class="label">Nomor Urut Berikutnya <span class="text-rose-500">*</span></label>
            <input
              type="number"
              id="fmt_next_seq"
              min="1"
              step="1"
              required
              class="input font-mono text-xs font-semibold"
            />
            <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">
              Nomor urut awal yang akan dipakai pada pencetakan berikutnya.
            </p>
          </div>

          <!-- Live Format Example Box -->
          <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-800/70 border border-slate-200 dark:border-slate-700">
            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500">
              Hasil Contoh Kode Aset
            </div>
            <div id="formatLivePreview" class="mt-1.5 font-mono text-sm font-bold text-brand-700 dark:text-brand-400"></div>
          </div>
        </div>

        <div class="px-6 py-4 border-t border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/60 rounded-b-2xl flex justify-end gap-2">
          <button type="button" onclick="closeModal('formatModal')" class="btn btn-ghost">Batal</button>
          <button type="submit" class="btn btn-primary">Simpan Format</button>
        </div>
      </form>
    </div>
  </div>

  <?php include '_include.modal-script.php'; ?>
  <?php include '_include.notify-script.php'; ?>
  <?php include '_include.utilities-script.php'; ?>

  <script>
    /* ================= Reference Lookup (USERS) ================= */
    const USERS_MAP = {
      1: "Andaru Krido Utomo",
      2: "Dimas Pratama, S.Kom",
      3: "Rizky Aditya",
    };
    const CURRENT_USER_ID = 1;

    /* ================= Code Format Configuration ================= */
    const codeFormat = {
      prefix: "AST-KMF",
      sep: "-",
      yearMode: "YYYY",
      digits: 4,
      nextSeq: 156,
    };

    function formatAssetCode(seq, cfg = codeFormat) {
      const parts = [];
      const cleanPrefix = String(cfg.prefix || "").trim().toUpperCase();
      if (cleanPrefix) parts.push(cleanPrefix);

      const nowYear = String(new Date().getFullYear());
      if (cfg.yearMode === "YYYY") parts.push(nowYear);
      else if (cfg.yearMode === "YY") parts.push(nowYear.slice(-2));

      parts.push(String(seq).padStart(Number(cfg.digits) || 4, "0"));
      return parts.join(cfg.sep ?? "-");
    }

    /* ================= Mock Print Log Data ================= */
    const rows = [
      { id: 1, printed_at: "2026-11-02 09:15", kode_awal: "AST-KMF-2026-0001", kode_akhir: "AST-KMF-2026-0050", jumlah: 50, user_id: 1 },
      { id: 2, printed_at: "2026-11-06 14:20", kode_awal: "AST-KMF-2026-0051", kode_akhir: "AST-KMF-2026-0080", jumlah: 30, user_id: 2 },
      { id: 3, printed_at: "2026-11-11 10:05", kode_awal: "AST-KMF-2026-0081", kode_akhir: "AST-KMF-2026-0100", jumlah: 20, user_id: 1 },
      { id: 4, printed_at: "2026-11-18 13:42", kode_awal: "AST-KMF-2026-0101", kode_akhir: "AST-KMF-2026-0125", jumlah: 25, user_id: 3 },
      { id: 5, printed_at: "2026-11-24 15:10", kode_awal: "AST-KMF-2026-0126", kode_akhir: "AST-KMF-2026-0155", jumlah: 30, user_id: 2 },
    ];

    /* ================= State ================= */
    const state = {
      q: "",
      sortCol: "printed_at",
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

    const formatWaktu = (dt) => {
      if (!dt) return { dateLabel: "-", timeLabel: "" };
      const [datePart, timePart = ""] = dt.split(" ");
      const [y, m, d] = datePart.split("-");
      const bulan = ["Jan", "Feb", "Mar", "Apr", "Mei", "Jun", "Jul", "Agu", "Sep", "Okt", "Nov", "Des"];
      return {
        dateLabel: `${Number(d)} ${bulan[Number(m) - 1] || m} ${y}`,
        timeLabel: timePart ? `${timePart} WIB` : "",
      };
    };

    const mobileField = (label, val) => `
      <div class="flex flex-col">
        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500">${label}</span>
        <span class="mt-0.5 text-slate-800 dark:text-slate-200">${val}</span>
      </div>`;

    /* ================= Filtering, Sorting & Pagination ================= */
    function getFilteredSorted() {
      const q = state.q.trim().toLowerCase();
      const filtered = q
        ? rows.filter((r) => {
            const user = USERS_MAP[r.user_id] || "";
            const { dateLabel } = formatWaktu(r.printed_at);
            const hay = `${r.kode_awal} ${r.kode_akhir} ${r.jumlah} ${r.printed_at} ${dateLabel} ${user}`.toLowerCase();
            return hay.includes(q);
          })
        : [...rows];

      const { sortCol, sortDir } = state;
      if (sortCol) {
        const mult = sortDir === "desc" ? -1 : 1;
        filtered.sort((a, b) => {
          if (sortCol === "jumlah") {
            return (a.jumlah - b.jumlah) * mult;
          }
          const getVal = (item) => {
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
          ? "Tidak ada riwayat cetak label yang cocok"
          : "Belum ada riwayat cetak label kode aset";
        tbody.innerHTML = `<tr class="block md:table-row bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800"><td colspan="4" class="dt-empty">${msg}</td></tr>`;
      } else {
        tbody.innerHTML = pageRows
          .map((r) => {
            const isOpen = state.expandedId === r.id;
            const userNama = USERS_MAP[r.user_id] || "-";
            const { dateLabel, timeLabel } = formatWaktu(r.printed_at);
            const rangeHtml =
              r.kode_awal === r.kode_akhir
                ? `<span class="font-mono font-semibold text-slate-900 dark:text-slate-100">${escHtml(r.kode_awal)}</span>`
                : `<span class="font-mono font-semibold text-slate-900 dark:text-slate-100">${escHtml(r.kode_awal)}</span> <span class="text-slate-400 mx-1">s/d</span> <span class="font-mono font-semibold text-slate-900 dark:text-slate-100">${escHtml(r.kode_akhir)}</span>`;

            return `
              <tr data-id="${r.id}" class="mobile-card block md:table-row relative bg-white dark:bg-slate-900 md:bg-transparent md:dark:bg-transparent rounded-2xl md:rounded-none border border-slate-200 dark:border-slate-800 md:border-0 shadow-xs md:shadow-none p-4 md:p-0 cursor-pointer md:cursor-default transition hover:border-slate-300 dark:hover:border-slate-700">
                <!-- Waktu Cetak (Desktop) -->
                <td class="hidden md:table-cell whitespace-nowrap">
                  <div class="font-medium text-slate-800 dark:text-slate-200">${escHtml(dateLabel)}</div>
                  <div class="font-mono text-[11px] text-slate-400 dark:text-slate-500">${escHtml(timeLabel)}</div>
                </td>

                <!-- Rentang Kode Aset (Mobile primary + Desktop) -->
                <td class="block md:table-cell">
                  <div class="flex items-start justify-between gap-2 md:block">
                    <div class="min-w-0 text-xs sm:text-sm leading-snug break-all">
                      ${rangeHtml}
                    </div>
                    <div class="md:hidden shrink-0">
                      <span class="badge bg-brand-50 dark:bg-brand-950/60 text-brand-700 dark:text-brand-300 border border-brand-200 dark:border-brand-800/70 font-mono">
                        ${r.jumlah} Label
                      </span>
                    </div>
                  </div>
                  <div class="mt-2 flex flex-wrap items-center gap-2 text-xs text-slate-500 dark:text-slate-400 md:hidden">
                    <span>${escHtml(dateLabel)}${timeLabel ? ` • ${escHtml(timeLabel)}` : ""}</span>
                  </div>
                </td>

                <!-- Jumlah Label (Desktop) -->
                <td class="hidden md:table-cell md:text-right whitespace-nowrap">
                  <span class="badge bg-brand-50 dark:bg-brand-950/60 text-brand-700 dark:text-brand-300 border border-brand-200 dark:border-brand-800/70 font-mono">
                    ${r.jumlah} Label
                  </span>
                </td>

                <!-- Dicetak Oleh (Desktop) -->
                <td class="hidden md:table-cell text-slate-700 dark:text-slate-300">
                  ${escHtml(userNama)}
                </td>

                <!-- Mobile Expandable Details -->
                <td class="${isOpen ? "block" : "hidden"} md:hidden mt-3 pt-3 border-t border-slate-100 dark:border-slate-800">
                  <div class="grid grid-cols-1 gap-2.5 text-xs">
                    ${mobileField("Waktu Cetak", `${escHtml(dateLabel)} <span class="font-mono text-slate-500">(${escHtml(timeLabel)})</span>`)}
                    ${mobileField("Dicetak Oleh", escHtml(userNama))}
                  </div>
                </td>
              </tr>
            `;
          })
          .join("");
      }

      // Info text
      const infoEl = $id("dtInfo");
      if (!totalFiltered) {
        infoEl.textContent = rows.length
          ? `Tidak ada data (disaring dari ${rows.length} riwayat cetak)`
          : "Tidak ada data";
      } else {
        const from = startIdx + 1;
        const to = startIdx + pageRows.length;
        const filterNote = totalFiltered < rows.length ? ` (disaring dari ${rows.length})` : "";
        infoEl.textContent = `Menampilkan ${from}–${to} dari ${totalFiltered} riwayat cetak${filterNote}`;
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

    /* ================= Modal 1: Cetak Label ================= */
    function updatePrintPreview() {
      const qty = Math.max(1, Math.min(500, Math.floor(Number($id("print_qty").value) || 1)));
      const startSeq = codeFormat.nextSeq;
      const endSeq = startSeq + qty - 1;
      $id("previewStartCode").textContent = formatAssetCode(startSeq);
      $id("previewEndCode").textContent = formatAssetCode(endSeq);
      $id("previewSeqInfo").textContent = `${qty} label`;
    }

    function openPrintModal() {
      $id("print_qty").value = 10;
      updatePrintPreview();
      openModal("printModal");
      setTimeout(() => $id("print_qty")?.select(), 40);
    }

    $id("print_qty").oninput = updatePrintPreview;

    $id("printForm").onsubmit = (e) => {
      e.preventDefault();
      const qty = Math.floor(Number($id("print_qty").value));
      if (!qty || qty < 1 || qty > 500) {
        notify({
          type: "warning",
          title: "Jumlah label tidak valid",
          message: "Masukkan jumlah antara 1 hingga 500 label.",
        });
        return;
      }

      const startSeq = codeFormat.nextSeq;
      const endSeq = startSeq + qty - 1;
      const kodeAwal = formatAssetCode(startSeq);
      const kodeAkhir = formatAssetCode(endSeq);

      const now = new Date();
      const pad2 = (n) => String(n).padStart(2, "0");
      const timestamp = `${now.getFullYear()}-${pad2(now.getMonth() + 1)}-${pad2(now.getDate())} ${pad2(now.getHours())}:${pad2(now.getMinutes())}`;

      rows.unshift({
        id: Date.now(),
        printed_at: timestamp,
        kode_awal: kodeAwal,
        kode_akhir: kodeAkhir,
        jumlah: qty,
        user_id: CURRENT_USER_ID,
      });

      codeFormat.nextSeq = endSeq + 1;
      state.page = 1;
      renderTable();
      closeModal("printModal");

      notify({
        type: "success",
        title: `${qty} label siap dicetak`,
        message: `${kodeAwal} s/d ${kodeAkhir}`,
      });
    };

    /* ================= Modal 2: Edit Format ================= */
    function updateFormatLivePreview() {
      const draftCfg = {
        prefix: $id("fmt_prefix").value,
        sep: $id("fmt_sep").value,
        yearMode: $id("fmt_year").value,
        digits: Number($id("fmt_digits").value) || 4,
      };
      const seq = Math.max(1, Math.floor(Number($id("fmt_next_seq").value) || 1));
      $id("formatLivePreview").textContent = formatAssetCode(seq, draftCfg);
    }

    function openFormatModal() {
      $id("fmt_prefix").value = codeFormat.prefix;
      $id("fmt_sep").value = codeFormat.sep;
      $id("fmt_year").value = codeFormat.yearMode;
      $id("fmt_digits").value = String(codeFormat.digits);
      $id("fmt_next_seq").value = codeFormat.nextSeq;
      updateFormatLivePreview();
      openModal("formatModal");
    }

    ["fmt_prefix", "fmt_sep", "fmt_year", "fmt_digits", "fmt_next_seq"].forEach((id) => {
      $id(id).addEventListener("input", updateFormatLivePreview);
      $id(id).addEventListener("change", updateFormatLivePreview);
    });

    $id("formatForm").onsubmit = (e) => {
      e.preventDefault();
      const prefix = $id("fmt_prefix").value.trim().toUpperCase();
      const nextSeq = Math.floor(Number($id("fmt_next_seq").value));

      if (!prefix) {
        notify({
          type: "warning",
          title: "Prefix wajib diisi",
          message: "Masukkan awalan kode aset, misalnya AST-KMF.",
        });
        return;
      }
      if (!nextSeq || nextSeq < 1) {
        notify({
          type: "warning",
          title: "Nomor urut tidak valid",
          message: "Nomor urut berikutnya minimal 1.",
        });
        return;
      }

      codeFormat.prefix = prefix;
      codeFormat.sep = $id("fmt_sep").value;
      codeFormat.yearMode = $id("fmt_year").value;
      codeFormat.digits = Number($id("fmt_digits").value) || 4;
      codeFormat.nextSeq = nextSeq;

      closeModal("formatModal");
      notify({
        type: "success",
        title: "Format kode aset diperbarui",
        message: `Contoh berikutnya: ${formatAssetCode(codeFormat.nextSeq)}`,
      });
    };

    /* ================= Events ================= */
    document.querySelector("#tbl thead").addEventListener("click", (e) => {
      const th = e.target.closest("th[data-col]");
      if (!th) return;
      const col = th.dataset.col;
      if (state.sortCol === col) {
        state.sortDir = state.sortDir === "asc" ? "desc" : "asc";
      } else {
        state.sortCol = col;
        state.sortDir = col === "printed_at" ? "desc" : "asc";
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

    $id("q").oninput = (e) => {
      state.q = e.target.value;
      state.page = 1;
      renderTable();
    };

    $id("pageLen").onchange = (e) => {
      state.pageLen = +e.target.value;
      state.page = 1;
      renderTable();
    };

    /* ================= Init ================= */
    renderTable();
  </script>
</body>
</html>