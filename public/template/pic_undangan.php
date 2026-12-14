<!doctype html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Undangan PIC Perangkat Daerah | Mas Suryo</title>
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
    <div id="inviteCard" class="w-full max-w-lg"></div>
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
     * Sample payload from backend token lookup (PIC_UNDANGANS):
     * status: "valid" | "expired" | "used" | "revoked" | "invalid"
     */
    const INVITE = {
      status: new URLSearchParams(location.search).get("status") || "valid",
      token: "9f8e7d6c5b4a3f2e1d0c9b8a7f6e5d4c",
      perangkat_daerah: {
        kode_pd: "1.02.01",
        nama: "Dinas Kesehatan Kabupaten Ponorogo",
        alamat: "Jl. Dr. Sutomo No. 12, Ponorogo",
      },
      dibuat_oleh: "Andaru Krido Utomo",
      kedaluwarsa_at: "29 November 2026, 23:59 WIB",
      digunakan_at: "28 November 2026, 07:30 WIB",
      dicabut_at: "28 November 2026, 07:15 WIB",
      keycloak_redirect_url: "pic_undangan_konfirmasi.php",
    };

    function renderValidState() {
      const pd = INVITE.perangkat_daerah;
      return `
        <div class="card overflow-hidden">
          <div class="p-6 sm:p-8 border-b border-slate-100 dark:border-slate-800">
            <span class="badge bg-brand-50 dark:bg-brand-950/70 text-brand-800 dark:text-brand-300 border border-brand-200 dark:border-brand-800 mb-3">
              <span class="w-1.5 h-1.5 rounded-full bg-brand-600"></span>
              Undangan Penunjukan PIC
            </span>
            <h1 class="text-xl sm:text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white">
              Registrasi PIC Perangkat Daerah
            </h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1.5 leading-relaxed">
              Anda diundang sebagai Person In Charge (PIC) penanggung jawab perangkat jaringan pada instansi berikut:
            </p>

            <!-- Target Perangkat Daerah Box -->
            <div class="mt-5 p-4 rounded-xl bg-slate-50 dark:bg-slate-800/70 border border-slate-200 dark:border-slate-700/80">
              <div class="flex items-center justify-between gap-2">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500">
                  Perangkat Daerah Tujuan
                </span>
                <span class="font-mono text-[11px] font-semibold px-2 py-0.5 rounded-md bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300">
                  ${escHtml(pd.kode_pd)}
                </span>
              </div>
              <p class="text-base font-bold text-slate-900 dark:text-white mt-1.5">
                ${escHtml(pd.nama)}
              </p>
              <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                ${escHtml(pd.alamat)}
              </p>
            </div>

            <!-- Metadata -->
            <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
              <div class="p-3 rounded-xl border border-slate-100 dark:border-slate-800">
                <span class="block text-[11px] text-slate-400 dark:text-slate-500">Diterbitkan Oleh</span>
                <span class="font-semibold text-slate-800 dark:text-slate-200 mt-0.5 block">${escHtml(INVITE.dibuat_oleh)}</span>
              </div>
              <div class="p-3 rounded-xl border border-slate-100 dark:border-slate-800">
                <span class="block text-[11px] text-slate-400 dark:text-slate-500">Berlaku Hingga</span>
                <span class="font-semibold text-slate-800 dark:text-slate-200 mt-0.5 block">${escHtml(INVITE.kedaluwarsa_at)}</span>
              </div>
            </div>
          </div>

          <div class="p-6 sm:px-8 bg-slate-50/70 dark:bg-slate-800/40">
            <a href="${escHtml(INVITE.keycloak_redirect_url)}" class="btn btn-primary w-full py-3! text-sm font-bold">
              <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
              </svg>
              <span>Masuk dengan Akun Keycloak</span>
            </a>
            <p class="text-[11px] text-slate-500 dark:text-slate-400 text-center mt-3 leading-relaxed">
              Identitas Anda (Nama, NIP, dan Jabatan) akan diverifikasi otomatis melalui SSO Keycloak Pemerintah Kabupaten Ponorogo sebelum persetujuan PIC.
            </p>
          </div>
        </div>`;
    }

    function renderErrorState(status) {
      const states = {
        expired: {
          title: "Undangan Telah Kedaluwarsa",
          desc: `Tautan QR undangan ini telah melewati batas waktu berlaku (${escHtml(INVITE.kedaluwarsa_at)}). Silakan hubungi administrator Kominfo untuk meminta QR undangan baru.`,
          iconBg: "bg-amber-50 dark:bg-amber-950/60 text-amber-600 dark:text-amber-400",
          path: "M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z",
        },
        used: {
          title: "Undangan Sudah Digunakan",
          desc: `Tautan QR ini telah digunakan untuk mendaftarkan PIC pada ${escHtml(INVITE.digunakan_at)} dan tidak dapat dipakai ulang.`,
          iconBg: "bg-sky-50 dark:bg-sky-950/60 text-sky-600 dark:text-sky-400",
          path: "M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z",
        },
        revoked: {
          title: "Undangan Dicabut",
          desc: `Undangan ini telah dibatalkan oleh administrator pada ${escHtml(INVITE.dicabut_at)}.`,
          iconBg: "bg-rose-50 dark:bg-rose-950/60 text-rose-600 dark:text-rose-400",
          path: "M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636",
        },
        invalid: {
          title: "Token Undangan Tidak Valid",
          desc: "Tautan QR yang Anda buka tidak ditemukan atau rusak. Pastikan Anda memindai kode QR resmi dari Kominfo Ponorogo.",
          iconBg: "bg-rose-50 dark:bg-rose-950/60 text-rose-600 dark:text-rose-400",
          path: "M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z",
        },
      };

      const s = states[status] || states.invalid;
      return `
        <div class="card p-6 sm:p-8 text-center">
          <div class="w-12 h-12 mx-auto rounded-2xl ${s.iconBg} flex items-center justify-center mb-4">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" d="${s.path}" />
            </svg>
          </div>
          <h1 class="text-lg sm:text-xl font-extrabold text-slate-900 dark:text-white">
            ${s.title}
          </h1>
          <p class="text-sm text-slate-500 dark:text-slate-400 mt-2 leading-relaxed">
            ${s.desc}
          </p>
        </div>`;
    }

    document.getElementById("inviteCard").innerHTML =
      INVITE.status === "valid" ? renderValidState() : renderErrorState(INVITE.status);
  </script>
</body>
</html>