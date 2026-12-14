<script>
    const $id = (i) => document.getElementById(i);

    function toggleTheme() {
        const isDark = document.documentElement.classList.toggle("dark");
        localStorage.theme = isDark ? "dark" : "light";
        if (typeof renderCond === "function") renderCond();
    }

    function toggleSidebar(o) {
        $id("sidebar")?.classList.toggle("-translate-x-full", !o);
        $id("backdrop")?.classList.toggle("hidden", !o);
    }

    function toggleMobileFilters() {
        const drawer = $id("filterDrawer");
        const btn = $id("filterToggle");
        if (!drawer || !btn) return;
        const isClosed = drawer.classList.contains("hidden");
        drawer.classList.toggle("hidden", !isClosed);
        drawer.classList.toggle("flex", isClosed);
        btn.setAttribute("aria-expanded", String(isClosed));
    }
    
    

        /* ---------- Consumable Category Icons (Barang Habis Pakai) ---------- */
    const CONSUMABLE_ICONS = {
        // 1: Kabel & Fiber (cable / link)
        1: `<svg class="w-4 h-4 text-sky-600 dark:text-sky-400" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1" /></svg>`,
        // 2: Konektor & Adapter (plug)
        2: `<svg class="w-4 h-4 text-indigo-600 dark:text-indigo-400" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 3v2m6-2v2M9 5h6a2 2 0 012 2v4a5 5 0 01-5 5h0a5 5 0 01-5-5V7a2 2 0 012-2zm3 11v5" /></svg>`,
        // 3: Aksesoris Rack (hardware / gear)
        3: `<svg class="w-4 h-4 text-teal-600 dark:text-teal-400" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" /><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /></svg>`,
        // 4: Kelistrikan (lightning bolt)
        4: `<svg class="w-4 h-4 text-amber-600 dark:text-amber-400" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z" /></svg>`,
        // 5: Alat Kerja & ATK (wrench / tools)
        5: `<svg class="w-4 h-4 text-violet-600 dark:text-violet-400" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14.7 6.3a1 1 0 000 1.4l1.6 1.6a1 1 0 001.4 0l3.77-3.77a6 6 0 01-7.94 7.94l-6.91 6.91a2.12 2.12 0 01-3-3l6.91-6.91a6 6 0 017.94-7.94l-3.76 3.76z" /></svg>`,
    };

    const DEFAULT_CONSUMABLE_ICON = `<svg class="w-4 h-4 text-brand-700 dark:text-brand-400" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" /></svg>`;

    function consumableIcon(katId) {
        const svg = CONSUMABLE_ICONS[Number(katId)] || DEFAULT_CONSUMABLE_ICON;
        return `<div class="hidden md:flex w-9 h-9 rounded-xl bg-slate-100 dark:bg-slate-800 text-violet-600 dark:text-violet-400 items-center justify-center shrink-0">${svg}</div>`;
    }
    /* ---------- Perangkat Category Icons ---------- */
    /* ---------- Perangkat Category Icons ---------- */
    const DEVICE_ICON_BASE = "bg-slate-100 dark:bg-slate-800";
    const DEVICE_ICONS = {
        // 1: Router (modem-router from icon.html)
        1: {
            bg: `${DEVICE_ICON_BASE} text-sky-600 dark:text-sky-400`,
            svg: '<path stroke-linecap="round" stroke-linejoin="round" d="M4 14h16a2 2 0 012 2v2a2 2 0 01-2 2H4a2 2 0 01-2-2v-2a2 2 0 012-2zm3-4V5m10 5V5M7 17h.01M11 17h.01M15 17h3" />',
        },
        // 2: Switch (switch-hub from icon.html)
        2: {
            bg: `${DEVICE_ICON_BASE} text-indigo-600 dark:text-indigo-400`,
            svg: '<rect x="3" y="8" width="18" height="8" rx="2" stroke-linecap="round" stroke-linejoin="round" /><path stroke-linecap="round" stroke-linejoin="round" d="M7 12h.01M10 12h.01M13 12h.01M16 12h.01M6 5l2 3m10-3l-2 3" />',
        },
        // 3: Access Point (access-point from icon.html)
        3: {
            bg: `${DEVICE_ICON_BASE} text-teal-600 dark:text-teal-400`,
            svg: '<path stroke-linecap="round" stroke-linejoin="round" d="M8.111 16.404a5.5 5.5 0 017.778 0M12 20h.01m-7.08-7.071c3.904-3.905 10.236-3.905 14.141 0M1.394 9.393c5.857-5.857 15.355-5.857 21.213 0" />',
        },
        // 4: Modem / ONT (port-ethernet from icon.html)
        4: {
            bg: `${DEVICE_ICON_BASE} text-emerald-600 dark:text-emerald-400`,
            svg: '<rect x="4" y="4" width="16" height="16" rx="3" stroke-linecap="round" stroke-linejoin="round" /><path stroke-linecap="round" stroke-linejoin="round" d="M8 10h8v5h-2v2h-4v-2H8v-5zm2 0v2m2-2v2m2-2v2" />',
        },
        // 5: Server (server-rack from icon.html)
        5: {
            bg: `${DEVICE_ICON_BASE} text-violet-600 dark:text-violet-400`,
            svg: '<path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M5 12a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v4a2 2 0 01-2 2M5 12a2 2 0 00-2 2v4a2 2 0 002 2h14a2 2 0 002-2v-4a2 2 0 00-2-2m-2-4h.01M17 16h.01" />',
        },
        // 6: UPS (ups-baterai from icon.html)
        6: {
            bg: `${DEVICE_ICON_BASE} text-amber-600 dark:text-amber-400`,
            svg: '<rect x="4" y="6" width="16" height="13" rx="2" stroke-linecap="round" stroke-linejoin="round" /><path stroke-linecap="round" stroke-linejoin="round" d="M8 6V4h2v2m4 0V4h2v2m-4 4l-2 3h4l-2 3" />',
        },
    };

    const DEVICE_TYPE_ALIAS = {
        router: 1,
        switch: 2,
        "access point": 3,
        "modem / ont": 4,
        server: 5,
        ups: 6,
    };

function deviceIcon(kategoriOrTipe) {
        const raw = String(kategoriOrTipe ?? "").trim();
        const asNum = Number(raw);
        const key =
            Number.isInteger(asNum) && DEVICE_ICONS[asNum]
                ? asNum
                : DEVICE_TYPE_ALIAS[raw.toLowerCase()] || 5;
        const item = DEVICE_ICONS[key] || DEVICE_ICONS[5];
        return `<div class="hidden md:flex w-9 h-9 rounded-xl ${item.bg} items-center justify-center shrink-0">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">${item.svg}</svg>
        </div>`;
    }

    (() => {
        const page = location.pathname.split("/").pop() || "dashboard.php";
        document.querySelectorAll("#sidebar nav a").forEach((a) => {
            if (a.getAttribute("href") === page) {
                a.classList.remove(
                    "text-slate-300",
                    "text-slate-400",
                    "hover:bg-slate-800/80",
                    "hover:bg-slate-800/60",
                    "hover:text-white",
                );
                a.classList.add(
                    "bg-brand-700",
                    "hover:bg-brand-700",
                    "text-white",
                    "shadow-md",
                    "shadow-brand-700/20",
                );
                a.closest("details")?.setAttribute("open", "");
            }
        });
    })();
</script>