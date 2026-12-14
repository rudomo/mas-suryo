<!-- [Component] Shared Modal: Pemasangan Barang & Buat BAST -->
<div id="pemasanganModal" class="modal hidden fixed inset-0 z-50 items-start justify-center overflow-y-auto bg-slate-900/60 dark:bg-slate-950/75 backdrop-blur-xs p-4 pt-6 sm:pt-10 pb-24" onclick="if (event.target === this) closeModal(this.id);">
    <div class="modal-panel bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-2xl w-full max-w-2xl">
        <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-800 flex items-start justify-between bg-slate-50/70 dark:bg-slate-800/60 rounded-t-2xl">
            <div>
                <h3 class="text-lg font-bold text-slate-900 dark:text-white">
                    Pemasangan Barang &amp; BAST
                </h3>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                    Catat pemasangan perangkat di Perangkat Daerah dan buat dokumen BAST
                </p>
            </div>
            <button type="button" onclick="closeModal('pemasanganModal')" class="p-2 rounded-xl text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 hover:bg-slate-200/60 dark:hover:bg-slate-700/60 cursor-pointer" aria-label="Tutup">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <form id="pemasanganForm">
            <div class="p-6 space-y-4">
                <div class="pb-4 border-b border-slate-100 dark:border-slate-800">
                    <label class="label">Daftar Perangkat <span class="text-rose-500">*</span></label>
                    <select id="pm_barangs" class="s2" multiple data-placeholder="Cari nama perangkat atau serial number…"></select>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1.5">
                        Menampilkan perangkat di gudang yang belum terdistribusi dan berstatus kondisi <strong>Baik</strong>.
                    </p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="label">Tanggal Pemasangan <span class="text-rose-500">*</span></label>
                        <input type="date" id="pm_tanggal" class="input" required />
                    </div>
                    <div>
                        <label class="label">Perangkat Daerah <span class="text-rose-500">*</span></label>
                        <select id="pm_pd" class="s2" data-placeholder="Pilih Perangkat Daerah…"></select>
                    </div>
                   <div>
                        <label class="label">PIC Perangkat Daerah <span class="text-rose-500">*</span></label>
                        <select id="pm_pic" class="s2" data-nosearch="1" data-placeholder="Pilih PIC…"></select>
                    </div>
                    <div>
                        <label class="label">Koordinat Area (Optional)</label>
                        <div class="relative">
                            <input
                                type="text"
                                id="pm_long_lat"
                                placeholder="-7.868512, 111.462014"
                                class="input h-[42px] pr-10! font-mono text-xs"
                            />
                            <button
                                type="button"
                                id="pm_gps_btn"
                                onclick="fillCurrentLongLat()"
                                title="Ambil koordinat GPS saat ini"
                                aria-label="Ambil koordinat GPS saat ini"
                                class="absolute right-1.5 top-1/2 -translate-y-1/2 w-8 h-8 rounded-lg flex items-center justify-center text-slate-500 dark:text-slate-400 hover:text-brand-700 dark:hover:text-brand-400 hover:bg-slate-100 dark:hover:bg-slate-800 transition cursor-pointer">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>

                <div>
                    <label class="label">Catatan / Detail Lokasi Penempatan</label>
                    <textarea id="pm_catatan" rows="2" placeholder="Detail ruangan/rak pemasangan (misal: Ruang Server Lt. 2, Rak Utama) atau catatan instalasi…" class="input"></textarea>
                </div>
            </div>

            <div class="px-6 py-4 border-t border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/60 rounded-b-2xl flex justify-end gap-2">
                <button type="button" onclick="closeModal('pemasanganModal')" class="btn btn-ghost">
                    Batal
                </button>
                <button type="submit" class="btn btn-primary">
                    Simpan Pemasangan
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    /* Shared warehouse stock pool (perangkat_daerah_id == null) for Pemasangan modal */
    window.GUDANG_BARANGS = window.GUDANG_BARANGS || [
        { id: 21, kode: "1.3.2.10.02.04.021", nama: "MikroTik CCR2004-1G-12S+2XS", kategori_barang_id: 1, tahun: 2025, serial: "HE9B88210A", kondisi_id: 1, perangkat_daerah_id: null },
        { id: 22, kode: "1.3.2.10.02.04.022", nama: "Cisco Catalyst 2960-X 48 Port", kategori_barang_id: 2, tahun: 2025, serial: "FCW2319L08M", kondisi_id: 1, perangkat_daerah_id: null },
        { id: 23, kode: "1.3.2.10.02.04.023", nama: "Ubiquiti UniFi U6-Enterprise", kategori_barang_id: 3, tahun: 2025, serial: "74ACB9901C44", kondisi_id: 1, perangkat_daerah_id: null },
        { id: 24, kode: "1.3.2.10.02.04.024", nama: "Huawei OptiXstar HG8145X6", kategori_barang_id: 4, tahun: 2025, serial: "48575443FF12", kondisi_id: 1, perangkat_daerah_id: null },
        { id: 25, kode: "1.3.2.10.02.04.025", nama: "APC Smart-UPS 2200VA RM", kategori_barang_id: 6, tahun: 2024, serial: "AS2401992811", kondisi_id: 1, perangkat_daerah_id: null },
        { id: 26, kode: "1.3.2.10.02.04.026", nama: "Dell PowerEdge R250 Rack Server", kategori_barang_id: 5, tahun: 2024, serial: "DPE2509912X", kondisi_id: 2, perangkat_daerah_id: null },
    ];

    function ensureCustomSelect(sel) {
        if (!sel) return null;
        return sel._cs || window.CustomSelect?.init(sel) || null;
    }

    function syncPemasanganPics(pdId) {
        const picSel = $id("pm_pic");
        const pdPics = (window.PICS || []).filter(
            (p) => String(p.perangkat_daerah_id) === String(pdId),
        );
        picSel.innerHTML = pdPics
            .map(
                (p) =>
                    `<option value="${p.id}">${escHtml(p.nama)} — ${escHtml(p.jabatan)}</option>`,
            )
            .join("");
        const cs = ensureCustomSelect(picSel);
        cs?.refresh();
        if (pdPics[0]) {
            cs?.setValue(pdPics[0].id);
        }
    }

    function openPemasanganModal(preselectedBarangId = null) {
        $id("pm_tanggal").value = new Date().toISOString().slice(0, 10);
        $id("pm_long_lat").value = "";
        $id("pm_catatan").value = "";

        // Populate Perangkat Daerah select
        const pdSel = $id("pm_pd");
        const pdEntries = Object.entries(window.PD_MAP || {});
        pdSel.innerHTML = pdEntries
            .map(([id, nama]) => `<option value="${id}">${escHtml(nama)}</option>`)
            .join("");
        const pdCs = ensureCustomSelect(pdSel);
        pdCs?.refresh();
        if (pdEntries[0]) {
            pdCs?.setValue(pdEntries[0][0]);
            syncPemasanganPics(pdEntries[0][0]);
        }

        // Populate available devices: not distributed (perangkat_daerah_id == null) AND kondisi == Baik (1)
        const barangSel = $id("pm_barangs");
        const available = (window.GUDANG_BARANGS || []).filter(
            (b) => b.perangkat_daerah_id == null && Number(b.kondisi_id) === 1,
        );
        barangSel.innerHTML = available
            .map((b) => {
                const kat = (window.KATEGORI_MAP || {})[b.kategori_barang_id] || "-";
                return `<option value="${b.id}">${escHtml(b.nama)} — ${escHtml(kat)} (SN: ${escHtml(b.serial)})</option>`;
            })
            .join("");
        const barangCs = ensureCustomSelect(barangSel);
        barangCs?.refresh();

        if (preselectedBarangId != null) {
            barangCs?.setValue([String(preselectedBarangId)]);
        } else {
            barangCs?.setValue([]);
        }

        openModal("pemasanganModal");
    }

    $id("pm_pd")?.addEventListener("change", (e) => {
        syncPemasanganPics(e.target.value);
    });

    $id("pemasanganForm")?.addEventListener("submit", (e) => {
        e.preventDefault();
        const tanggal = $id("pm_tanggal").value;
        const pdId = Number($id("pm_pd").value);
        const picId = Number($id("pm_pic").value);
        const longLat = $id("pm_long_lat").value.trim();
        const catatan = $id("pm_catatan").value.trim();
        const selectedIds = Array.from($id("pm_barangs").selectedOptions).map((o) =>
            Number(o.value),
        );

        if (!tanggal || !pdId || !picId) {
            notify({
                type: "warning",
                title: "Data belum lengkap",
                message: "Tanggal, Perangkat Daerah, dan PIC wajib diisi.",
            });
            return;
        }

        if (!selectedIds.length) {
            notify({
                type: "warning",
                title: "Perangkat belum dipilih",
                message: "Pilih minimal satu perangkat yang akan dipasang.",
            });
            return;
        }

        // Mark selected warehouse devices as distributed
        const installedItems = [];
        selectedIds.forEach((bid) => {
            const item = (window.GUDANG_BARANGS || []).find((b) => b.id === bid);
            if (item) {
                item.perangkat_daerah_id = pdId;
                installedItems.push({
                    barang_id: item.id,
                    kode: item.kode,
                    nama: item.nama,
                    kategori_barang_id: item.kategori_barang_id,
                    tahun: item.tahun,
                    serial: item.serial,
                    kondisi_id: item.kondisi_id,
                    lokasi_penempatan: catatan || "-",
                });
            }
        });

        // Simulate server-side auto-generated nomor_bast
        const year = tanggal.slice(0, 4) || new Date().getFullYear();
        const seq = String(Math.floor(300 + Math.random() * 699)).padStart(3, "0");
        const newBast = {
            id: Date.now(),
            nomor_bast: `045.2/${seq}/405.28/${year}`,
            tanggal,
            jenis: "penyerahan",
            perangkat_daerah_id: pdId,
            pic_id: picId,
            user: window.CURRENT_USER,
            long_lat: longLat || null,
            catatan: catatan || null,
            file_path: null,
            items: installedItems,
        };

        if (typeof window.onPemasanganSaved === "function") {
            window.onPemasanganSaved(newBast, installedItems);
        }

        closeModal("pemasanganModal");
        notify({
            type: "success",
            title: "Pemasangan berhasil disimpan",
            message: `${installedItems.length} perangkat dipasang di ${(window.PD_MAP || {})[pdId] || "-"} (${newBast.nomor_bast}).`,
        });
    });

    function fillCurrentLongLat() {
    const input = $id("pm_long_lat");
    const btn = $id("pm_gps_btn");
    if (!navigator.geolocation) {
        notify({
            type: "error",
            title: "GPS tidak didukung",
            message: "Browser tidak mendukung fitur geolocation.",
        });
        return;
    }

    btn.disabled = true;
    btn.classList.add("animate-pulse", "text-brand-700", "dark:text-brand-400");

    navigator.geolocation.getCurrentPosition(
        (pos) => {
            const lat = pos.coords.latitude.toFixed(6);
            const lng = pos.coords.longitude.toFixed(6);
            input.value = `${lat}, ${lng}`;
            btn.disabled = false;
            btn.classList.remove("animate-pulse", "text-brand-700", "dark:text-brand-400");
            notify({
                type: "success",
                title: "Koordinat diperoleh",
                message: `${lat}, ${lng} (akurasi ±${Math.round(pos.coords.accuracy)}m)`,
            });
        },
        (err) => {
            btn.disabled = false;
            btn.classList.remove("animate-pulse", "text-brand-700", "dark:text-brand-400");
            const reasons = {
                1: "Izin lokasi ditolak oleh browser.",
                2: "Informasi lokasi tidak tersedia.",
                3: "Permintaan lokasi melebihi batas waktu.",
            };
            notify({
                type: "warning",
                title: "Gagal mengambil lokasi",
                message: reasons[err.code] || "Pastikan GPS aktif dan halaman diakses via HTTPS.",
            });
        },
        { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 },
    );
}
</script>