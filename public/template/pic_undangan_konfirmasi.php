<!doctype html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Konfirmasi Persetujuan PIC | Mas Suryo</title>
  <?php include '_include.style.php'; ?>
</head>

<body class="bg-slate-50 dark:bg-slate-950 text-slate-800 dark:text-slate-100 font-sans antialiased selection:bg-brand-700 selection:text-white transition-colors duration-150 min-h-screen flex flex-col">

  <!-- Minimal Top Brand Header -->
  <header class="border-b border-slate-200 dark:border-slate-800 bg-white/95 dark:bg-slate-900/95 backdrop-blur-xs">
    <div class="max-w-3xl mx-auto px-4 sm:px-6 py-4 flex items-center justify-between gap-3">
      <div class="flex items-center gap-3 min-w-0">
        <div class="w-10 h-10 rounded-xl bg-brand-700 flex items-center justify-center shadow-md shadow-brand-700/20 shrink-0">
          <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M5 12a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v4a2 2 0 01-2 2M5 12a2 2 0 00-2 2v4a2 2 0 002 2h14a2 2 0 002-2v-4a2 2 0 00-2-2m-2-4h.01M17 16h.01" />
          </svg>
        </div>
        <div class="min-w-0">
          <span class="block font-extrabold tracking-tight text-slate-900 dark:text-white text-base leading-tight">
            MAS SURYO
          </span>
          <p class="text-xs text-slate-500 dark:text-slate-400 leading-snug mt-0.5">
            Manajemen Alat, Sarana dan Sumber Daya Jaringan Kominfo Ponorogo
          </p>
        </div>
      </div>

      <button type="button" onclick="toggleTheme()" class="inline-flex items-center justify-center w-9 h-9 shrink-0 rounded-full border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-700 transition cursor-pointer" aria-label="Ganti Tema" title="Ganti Mode Gelap / Terang">
        <svg class="w-4 h-4 hidden dark:block text-amber-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
        </svg>
        <svg class="w-4 h-4 block dark:hidden" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z" />
        </svg>
      </button>
    </div>
  </header>

  <!-- Main Content -->
  <main class="flex-1 flex items-center justify-center p-4 sm:p-6">
    <div id="approvalContainer" class="w-full max-w-xl"></div>
  </main>

  <footer class="py-4 text-center text-[11px] text-slate-400 dark:text-slate-500">
    Dinas Komunikasi, Informatika dan Statistik Kabupaten Ponorogo
  </footer>

  <script>
    function toggleTheme() {
      const isDark = document.documentElement.classList.toggle("dark");
      localStorage.theme = isDark ? "dark" : "light";
    }

    const escHtml = (s) =>
      String(s ?? "").replace(/[&<>"]/g, (c) => ({
        "&": "&amp;",
        "<": "&lt;",
        ">": "&gt;",
        '"': "&quot;",
      })[c]);

    /*
     * Sample payload after Keycloak OIDC callback & session token verification:
     * - keycloak_user: claims mapped from Keycloak ID token / UserInfo
     * - invite: validated row from PIC_UNDANGANS
     */
    const CONTEXT = {
      invite: {
        id: 14,
        perangkat_daerah: {
          id: 2,
          kode_pd: "1.02.01",
          nama: "Dinas Kesehatan Kabupaten Ponorogo",
          alamat: "Jl. Dr. Sutomo No. 12, Ponorogo",
        },
        kedaluwarsa_at: "29 November 2026, 23:59 WIB",
      },
      keycloak_user: {
        sub: "a3f19c82-74b1-4e9d-9c21-8812f0b4d110",
        nama: "dr. Hendra Wijaya",
        nip: "198311052010011014",
        jabatan: "Sekretaris Dinas",
        telp: "081234560003",
      },
    };

    function renderApprovalForm() {
      const { invite, keycloak_user: u } = CONTEXT;
      const pd = invite.perangkat_daerah;

      return `
        <form id="approvalForm" class="card overflow-hidden">
          <!-- Card Header -->
          <div class="p-6 sm:p-7 border-b border-slate-100 dark:border-slate-800">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
              <span class="badge bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800/70">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                Terverifikasi Keycloak SSO
              </span>
              <span class="font-mono text-[11px] text-slate-400 dark:text-slate-500">
                ${escHtml(pd.kode_pd)}
              </span>
            </div>

            <h1 class="text-xl sm:text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white">
              Persetujuan Menjadi PIC
            </h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
              Periksa data identitas dari akun Keycloak Anda dan konfirmasi kesediaan sebagai PIC untuk
              <strong class="text-slate-800 dark:text-slate-200">${escHtml(pd.nama)}</strong>.
            </p>
          </div>

          <!-- Form Body -->
          <div class="p-6 sm:p-7 space-y-5">
            <!-- Target OPD Banner -->
            <div class="p-3.5 rounded-xl bg-brand-50/70 dark:bg-brand-950/40 border border-brand-200 dark:border-brand-800/70">
              <span class="block text-[11px] font-bold uppercase tracking-wider text-brand-800 dark:text-brand-300">
                Instansi / Perangkat Daerah
              </span>
              <p class="text-sm font-bold text-slate-900 dark:text-white mt-0.5">
                ${escHtml(pd.nama)}
              </p>
              <p class="text-xs text-slate-600 dark:text-slate-400 mt-0.5">
                ${escHtml(pd.alamat)}
              </p>
            </div>

            <!-- Keycloak Verified Fields -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div class="sm:col-span-2">
                <label class="label">Nama Lengkap (Keycloak)</label>
                <input type="text" value="${escHtml(u.nama)}" class="input font-semibold" readonly />
              </div>

              <div>
                <label class="label">NIP (Keycloak)</label>
                <input type="text" value="${escHtml(u.nip)}" class="input font-mono" readonly />
              </div>

              <div>
                <label class="label">Jabatan (Keycloak)</label>
                <input type="text" value="${escHtml(u.jabatan)}" class="input" readonly />
              </div>

              <div class="sm:col-span-2">
                <label for="picTelp" class="label">
                  Nomor Telepon / WhatsApp <span class="text-rose-500">*</span>
                </label>
                <input
                  id="picTelp"
                  name="telp"
                  type="tel"
                  value="${escHtml(u.telp)}"
                  placeholder="Contoh: 081234567890"
                  class="input font-mono"
                  required
                />
                <p class="hint">
                  Digunakan untuk koordinasi teknis dan penandatanganan Berita Acara Serah Terima (BAST).
                </p>
              </div>
            </div>

            <!-- Agreement Checkbox -->
            <label class="flex items-start gap-3 p-3.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/40 cursor-pointer select-none">
              <input
                id="agreeCheck"
                type="checkbox"
                required
                class="mt-0.5 w-4 h-4 rounded border-slate-300 dark:border-slate-600 text-brand-700 focus:ring-brand-700/30 cursor-pointer"
              />
              <span class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed">
                Saya menyatakan data di atas benar dan bersedia ditunjuk sebagai <strong>PIC Perangkat Daerah</strong> untuk menerima, memelihara, serta menandatangani BAST perangkat jaringan dari Kominfo Ponorogo.
              </span>
            </label>
          </div>

          <!-- Footer Actions -->
          <div class="px-6 sm:px-7 py-4 border-t border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/60 flex flex-col-reverse sm:flex-row sm:justify-end gap-2.5">
            <a href="pic_undangan.php?status=revoked" class="btn btn-ghost">
              Tolak Undangan
            </a>
            <button type="submit" id="submitBtn" class="btn btn-primary py-2.5! px-5!">
              <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
              </svg>
              <span>Setuju &amp; Simpan sebagai PIC</span>
            </button>
          </div>
        </form>`;
    }

    function renderSuccessState(savedData) {
      return `
        <div class="card p-6 sm:p-8 text-center">
          <div class="w-12 h-12 mx-auto rounded-2xl bg-emerald-50 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400 flex items-center justify-center mb-4">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
            </svg>
          </div>
          <h1 class="text-lg sm:text-xl font-extrabold text-slate-900 dark:text-white">
            Pendaftaran PIC Berhasil
          </h1>
          <p class="text-sm text-slate-500 dark:text-slate-400 mt-1.5 leading-relaxed">
            Anda telah resmi terdaftar sebagai PIC untuk <strong class="text-slate-800 dark:text-slate-200">${escHtml(savedData.pd_nama)}</strong>.
          </p>

          <div class="mt-5 p-4 rounded-xl bg-slate-50 dark:bg-slate-800/70 border border-slate-200 dark:border-slate-700 text-left text-xs space-y-2">
            <div class="flex justify-between gap-3">
              <span class="text-slate-400 dark:text-slate-500">Nama</span>
              <span class="font-semibold text-slate-800 dark:text-slate-200 text-right">${escHtml(savedData.nama)}</span>
            </div>
            <div class="flex justify-between gap-3">
              <span class="text-slate-400 dark:text-slate-500">NIP</span>
              <span class="font-mono font-semibold text-slate-800 dark:text-slate-200">${escHtml(savedData.nip)}</span>
            </div>
            <div class="flex justify-between gap-3">
              <span class="text-slate-400 dark:text-slate-500">Jabatan</span>
              <span class="font-semibold text-slate-800 dark:text-slate-200 text-right">${escHtml(savedData.jabatan)}</span>
            </div>
            <div class="flex justify-between gap-3">
              <span class="text-slate-400 dark:text-slate-500">No. Telp / WA</span>
              <span class="font-mono font-semibold text-slate-800 dark:text-slate-200">${escHtml(savedData.telp)}</span>
            </div>
          </div>

          <p class="text-[11px] text-slate-400 dark:text-slate-500 mt-5">
            Anda dapat menutup halaman ini. Tautan undangan telah ditandai selesai digunakan.
          </p>
        </div>`;
    }

    const container = document.getElementById("approvalContainer");
    container.innerHTML = renderApprovalForm();

    document.getElementById("approvalForm").addEventListener("submit", (e) => {
      e.preventDefault();
      const telpInput = document.getElementById("picTelp");
      const telp = telpInput.value.trim();
      if (!telp) {
        telpInput.classList.add("input-error");
        telpInput.focus();
        return;
      }

      container.innerHTML = renderSuccessState({
        pd_nama: CONTEXT.invite.perangkat_daerah.nama,
        nama: CONTEXT.keycloak_user.nama,
        nip: CONTEXT.keycloak_user.nip,
        jabatan: CONTEXT.keycloak_user.jabatan,
        telp,
      });
    });
  </script>
</body>
</html>