<!doctype html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Dashboard | Mas Suryo</title>
    <?php include '_include.style.php'; ?>
</head>

<body class="bg-slate-50 dark:bg-slate-950 text-slate-800 dark:text-slate-100 font-sans antialiased selection:bg-brand-700 selection:text-white transition-colors duration-150">
    <div class="min-h-screen flex flex-col lg:flex-row">
        <!-- [Component] Backdrop (mobile sidebar) -->
        <div id="backdrop" onclick="toggleSidebar(false)" class="fixed inset-0 bg-slate-900/60 dark:bg-slate-950/75 backdrop-blur-xs z-30 hidden lg:hidden"></div>

        <!-- [Component] Sidebar -->
        <?php include '_include.sidebar.php'; ?>

        <div class="flex-1 flex flex-col min-w-0">
            <?php include '_include.header.php'; ?>

            <main class="flex-1 p-4 sm:p-6 lg:p-8 max-w-[1600px] w-full mx-auto">
                <div class="mb-6">
                    <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white">MAS SURYO</h1>
                    <p class="text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                        Manajemen Alat, Sarana dan Sumber Daya Jaringan Kominfo Ponorogo
                    </p>
                </div>
                <!-- ============ PAGE CONTENT ============ -->
                <!-- [Component] MobileShortcuts (mobile only) -->
                <div class="grid grid-cols-2 gap-3 mb-6 md:hidden">
                    <a href="perangkat.php" class="p-3.5 rounded-2xl bg-brand-700 hover:bg-brand-800 text-white shadow-xs flex items-center gap-3 transition">
                        <span class="w-9 h-9 rounded-xl bg-white/15 flex items-center justify-center shrink-0"><svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                            </svg></span>
                        <span><span class="block text-xs font-bold leading-tight">Gudang Barang</span><span id="mWh" class="block text-[11px] text-brand-200 mt-0.5"></span></span></a>
                    <a href="distribusi.php" class="p-3.5 rounded-2xl bg-slate-900 dark:bg-slate-800 hover:bg-slate-800 dark:hover:bg-slate-700 text-white border border-slate-800 dark:border-slate-700 shadow-xs flex items-center gap-3 transition">
                        <span class="w-9 h-9 rounded-xl bg-white/10 flex items-center justify-center shrink-0"><svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
                            </svg></span>
                        <span><span class="block text-xs font-bold leading-tight">Distribusi Barang</span><span id="mPd" class="block text-[11px] text-slate-300 mt-0.5"></span></span></a>
                </div>
                <!-- [Component] KpiCards (x4) -->
                <div id="kpi" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 sm:gap-5 mb-6"></div>
                <!-- [Component] ChartCards (x3) -->
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
                    <div id="cCond" class="card p-6 lg:col-span-4 flex flex-col justify-between"></div>
                    <div id="cDist" class="card p-6 lg:col-span-4 flex flex-col justify-between"></div>
                    <div id="cStok" class="card p-6 lg:col-span-4 flex flex-col justify-between"></div>
                </div>
                <!-- ============ /PAGE CONTENT ============ -->
            </main>
        </div>
    </div>

    <?php include '_include.utilities-script.php'; ?>
    <?php include '_include.notify-script.php'; ?>

    <script>
        /* ---------- data (edit / replace with API data) ---------- */
        const COND = [
            {
                k: "Baik (Aktif)",
                v: 97,
                hex: "#16a34a",
                dot: "bg-brand-600",
            },
            {
                k: "Stok Gudang (Siap)",
                v: 34,
                hex: "#0ea5e9",
                dot: "bg-sky-500",
            },
            {
                k: "Dalam Perbaikan",
                v: 1,
                hex: "#f59e0b",
                dot: "bg-amber-500",
            },
            { k: "Rusak", v: 17, hex: "#f43f5e", dot: "bg-rose-500" },
        ];
        const DIST = [
            ["Router", 29, 10],
            ["Switch / Hub", 28, 10],
            ["Modem / ONT", 27, 10],
            ["Access Point", 26, 9],
        ]; // [kategori, di PD, di gudang]
        const STOK = [
            ["Kabel UTP Cat6 Belden Original (305m)", 4, "Box", 5],
            ["Kabel Fiber Optic Dropcore 1 Core (1000m)", 6, "Roll", 3],
            ["Konektor RJ45 Cat6 AMP CommScope (100pcs)", 3, "Pack", 5],
            ["Boot pelindung konektor RJ45", 12, "Pack", 5],
            ["Cable Tie 20 cm", 9, "Pack", 5],
        ]; // [nama, qty, satuan, min]
        const LOKASI = 50;

        /* ---------- derived ---------- */
        const sum = (a, f) => a.reduce((t, x) => t + f(x), 0);
        const total = sum(COND, (c) => c.v),
            siap = COND[0].v + COND[1].v,
            rusak = COND[3].v;
        const inPD = sum(DIST, (d) => d[1]),
            inWH = sum(DIST, (d) => d[2]),
            pct = (v) => Math.round((v / total) * 100);
        const low = STOK.filter((s) => s[1] <= s[3]).length;
        $id("mWh").textContent = inWH + " unit tersedia";
        $id("mPd").textContent = inPD + " unit di PD";

        /* ---------- [Component] KpiCards ---------- */
        const KPI = [
            {
                href: "perangkat.php",
                label: "Total Aset",
                icon: '<svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M5 12a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v4a2 2 0 01-2 2M5 12a2 2 0 00-2 2v4a2 2 0 002 2h14a2 2 0 002-2v-4a2 2 0 00-2-2m-2-4h.01M17 16h.01"/></svg>',
                ib: "bg-slate-100 dark:bg-slate-800 text-brand-700 dark:text-brand-400",
                hv: "hover:border-brand-600 dark:hover:border-brand-600",
                val: total,
                badge: '<span class="text-xs font-semibold text-brand-700 dark:text-brand-300 bg-brand-50 dark:bg-brand-950/60 px-2 py-0.5 rounded-full">Alat Jaringan</span>',
                foot: "Alat Jaringan Kominfo",
                act: '<span class="font-semibold text-brand-700 dark:text-brand-400">100% Terdata</span>',
            },
            {
                href: "perangkat.php",
                label: "Stok Gudang",
                icon: '<svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>',
                ib: "bg-slate-100 dark:bg-slate-800 text-sky-600 dark:text-sky-400",
                hv: "hover:border-sky-400 dark:hover:border-sky-600",
                val: inWH,
                badge: '<span class="text-xs font-semibold text-sky-600 dark:text-sky-300 bg-sky-50 dark:bg-sky-950/60 px-2 py-0.5 rounded-full">Alat Siap Dipakai</span>',
                foot: "Daftar barang di Gudang",
                act: '<span class="font-semibold text-sky-600 dark:text-sky-400">Buka →</span>',
            },
            {
                href: "distribusi.php",
                label: "Barang Terdistribusi",
                icon: '<svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>',
                ib: "bg-slate-100 dark:bg-slate-800 text-emerald-600 dark:text-emerald-400",
                hv: "hover:border-emerald-400 dark:hover:border-emerald-600",
                val: inPD,
                badge:
                    '<span class="text-xs font-semibold text-emerald-700 dark:text-emerald-300 bg-emerald-50 dark:bg-emerald-950/60 px-2 py-0.5 rounded-full">Barang di <b class="text-slate-900 dark:text-white">' +
                    LOKASI +
                    "</b> Lokasi</span>",
                foot: "Daftar Distribusi Alat",
                act: '<span class="font-semibold text-emerald-600 dark:text-emerald-400">Buka →</span>',
            },
            {
                href: "kondisi.php",
                label: "Kondisi Alat",
                icon: '<svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>',
                ib: "bg-slate-100 dark:bg-slate-800 text-yellow-600 dark:text-yellow-400",
                hv: "hover:border-rose-400 dark:hover:border-rose-600",
                val: siap,
                badge:
                    '<span class="text-xs font-semibold text-emerald-700 dark:text-emerald-300 bg-emerald-50 dark:bg-emerald-950/60 px-2 py-0.5 rounded-full">Baik</span><span class="text-3xl font-extrabold text-slate-900 dark:text-white ml-1">' +
                    rusak +
                    '</span><span class="text-xs font-semibold text-rose-600 dark:text-rose-300 bg-rose-50 dark:bg-rose-950/60 px-2 py-0.5 rounded-full">Rusak</span>',
                foot: "Log Alat Rusak",
                act: '<span class="font-semibold text-rose-600 dark:text-rose-400">Buka →</span>',
            },
        ];
        $id("kpi").innerHTML = KPI.map(
            (k) =>
                '<a href="' +
                k.href +
                '" class="card p-5 block transition ' +
                k.hv +
                '"><div class="flex items-center justify-between"><span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">' +
                k.label +
                '</span><span class="w-10 h-10 rounded-xl flex items-center justify-center ' +
                k.ib +
                '">' +
                k.icon +
                "</span></div>" +
                '<div class="mt-3 flex items-baseline gap-2 flex-wrap"><span class="text-3xl font-extrabold text-slate-900 dark:text-white">' +
                k.val +
                "</span>" +
                k.badge +
                "</div>" +
                '<div class="mt-3 pt-3 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between text-xs text-slate-500 dark:text-slate-400"><span>' +
                k.foot +
                "</span>" +
                k.act +
                "</div></a>",
        ).join("");

        /* ---------- [Component] ChartCard: Kondisi (donut) ---------- */
        const head = (t, d, extra) =>
            '<div><h2 class="text-base font-bold text-slate-900 dark:text-white">' +
            t +
            '</h2><p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">' +
            d +
            "</p>" +
            (extra || "") +
            "</div>";
        const foot = (l, r) =>
            '<div class="pt-3 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between text-xs"><span class="text-slate-500 dark:text-slate-400">' +
            l +
            "</span>" +
            r +
            "</div>";
        const C = 2 * Math.PI * 40;
        function renderCond() {
            const trackHex = document.documentElement.classList.contains("dark")
                ? "#1e293b"
                : "#f1f5f9";
            let off = 0;
            const arcs = COND.map((c) => {
                const len = (c.v / total) * C,
                    el =
                        '<circle cx="50" cy="50" r="40" fill="none" stroke="' +
                        c.hex +
                        '" stroke-width="14" stroke-dasharray="' +
                        len +
                        " " +
                        C +
                        '" stroke-dashoffset="' +
                        -off +
                        '"/>';
                off += len;
                return el;
            }).join("");
            $id("cCond").innerHTML =
                head("Data Kondisi Barang", "Sebaran status kondisi seluruh perangkat jaringan") +
                '<div class="my-6 flex flex-col items-center gap-5"><div class="relative w-36 h-36"><svg class="w-36 h-36 -rotate-90" viewBox="0 0 100 100"><circle cx="50" cy="50" r="40" fill="none" stroke="' +
                trackHex +
                '" stroke-width="14"/>' +
                arcs +
                "</svg>" +
                '<div class="absolute inset-0 flex flex-col items-center justify-center text-center"><span class="text-xl font-extrabold text-slate-900 dark:text-white">' +
                pct(siap) +
                '%</span><span class="text-[10px] font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Siap / Baik</span></div></div>' +
                '<div class="w-full space-y-2 text-xs">' +
                COND.map(
                    (c) =>
                        '<div class="flex items-center justify-between"><span class="flex items-center gap-2 font-medium text-slate-700 dark:text-slate-300"><span class="w-2.5 h-2.5 rounded-full ' +
                        c.dot +
                        '"></span>' +
                        c.k +
                        '</span><span class="font-bold text-slate-900 dark:text-white">' +
                        c.v +
                        ' <span class="text-slate-400 dark:text-slate-500 font-normal">(' +
                        pct(c.v) +
                        "%)</span></span></div>",
                ).join("") +
                "</div></div>" +
                foot("Total Inventori", '<span class="font-bold text-slate-800 dark:text-slate-200">' + total + " Unit Terdaftar</span>");
        }
        renderCond();

        /* ---------- [Component] ChartCard: Distribusi (stacked bars) ---------- */
        const legend = (a, b) =>
            '<div class="flex flex-wrap items-center gap-4 text-xs mt-3">' +
            [a, b]
                .map(
                    (x) =>
                        '<span class="flex items-center gap-1.5 font-medium text-slate-600 dark:text-slate-400"><span class="w-2.5 h-2.5 rounded-xs ' +
                        x[0] +
                        '"></span>' +
                        x[1] +
                        "</span>",
                )
                .join("") +
            "</div>";
        const maxT = Math.max(...DIST.map((d) => d[1] + d[2]));
        $id("cDist").innerHTML =
            head(
                "Data Distribusi Barang",
                "Perbandingan perangkat di PD vs stok Gudang Kominfo",
                legend(["bg-brand-700", "Terdistribusi di PD"], ["bg-brand-300 dark:bg-brand-400/70", "Stok Gudang"]),
            ) +
            '<div class="space-y-4 my-5">' +
            DIST.map(
                (d) =>
                    '<div><div class="flex items-center justify-between text-xs mb-1.5"><span class="font-semibold text-slate-800 dark:text-slate-200">' +
                    d[0] +
                    '</span><span class="text-slate-600 dark:text-slate-400 font-medium"><b class="text-slate-900 dark:text-white">' +
                    d[1] +
                    '</b> PD • <b class="text-brand-700 dark:text-brand-400">' +
                    d[2] +
                    "</b> Gudang</span></div>" +
                    '<div class="w-full h-3.5 bg-slate-100 dark:bg-slate-800 rounded-full overflow-hidden flex"><div data-w="' +
                    (d[1] / maxT) * 100 +
                    '%" class="bg-brand-700 h-full w-0 transition-all duration-700"></div><div data-w="' +
                    (d[2] / maxT) * 100 +
                    '%" class="bg-brand-300 dark:bg-brand-400/70 h-full w-0 transition-all duration-700"></div></div></div>',
            ).join("") +
            "</div>" +
            foot(
                "Sebaran " + DIST.length + " kategori utama",
                '<a href="distribusi.php" class="text-brand-700 dark:text-brand-400 hover:text-brand-800 dark:hover:text-brand-300 font-semibold">Detail Distribusi →</a>',
            );

        /* ---------- [Component] ChartCard: Habis pakai (progress vs minimum) ---------- */
        /* bar full = 3x minimum; the tick marks the minimum level */
        $id("cStok").innerHTML =
            head(
                "Data Barang Habis Pakai",
                "Ketersediaan stok material instalasi vs batas minimal",
                legend(["bg-brand-600", "Stok Aman"], ["bg-amber-500", "Stok Menipis (≤ Min)"]),
            ) +
            '<div class="space-y-4 my-5">' +
            STOK.map((s) => {
                const ok = s[1] > s[3];
                return (
                    '<div><div class="flex items-center justify-between text-xs mb-1.5 gap-2"><span class="font-semibold text-slate-800 dark:text-slate-200 truncate" title="' +
                    s[0] +
                    '">' +
                    s[0] +
                    '</span><span class="shrink-0 font-medium"><b class="' +
                    (ok ? "text-slate-900 dark:text-white" : "text-rose-600 dark:text-rose-400") +
                    '">' +
                    s[1] +
                    " " +
                    s[2] +
                    '</b> <span class="text-slate-400 dark:text-slate-500">(Min ' +
                    s[3] +
                    ")</span></span></div>" +
                    '<div class="relative w-full h-3.5 bg-slate-100 dark:bg-slate-800 rounded-full overflow-hidden"><div data-w="' +
                    Math.min(100, (s[1] / (s[3] * 3)) * 100) +
                    '%" class="h-full w-0 transition-all duration-700 ' +
                    (ok ? "bg-brand-600" : "bg-amber-500") +
                    '"></div><span class="absolute top-0 bottom-0 left-1/3 w-px bg-slate-400/70 dark:bg-slate-500/70"></span></div></div>'
                );
            }).join("") +
            "</div>" +
            foot(
                low + " item perlu restock",
                '<a href="barang_habis_pakai.php" class="text-brand-700 dark:text-brand-400 hover:text-brand-800 dark:hover:text-brand-300 font-semibold">Kelola Stok →</a>',
            );

        /* grow bars after first paint */
        requestAnimationFrame(() =>
            requestAnimationFrame(() =>
                document.querySelectorAll("[data-w]").forEach((e) => (e.style.width = e.dataset.w)),
            ),
        );
    </script>
</body>
</html>