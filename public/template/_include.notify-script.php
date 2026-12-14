<script>
    (() => {
        /* ================= notify() — reusable toast component ================= */
        const TYPES = {
            success: {
                color: "text-emerald-400",
                bar: "bg-emerald-400",
                path: "M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z",
            },
            error: {
                color: "text-rose-400",
                bar: "bg-rose-400",
                path: "M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z",
            },
            warning: {
                color: "text-amber-400",
                bar: "bg-amber-400",
                path: "M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z",
            },
            info: {
                color: "text-sky-400",
                bar: "bg-sky-400",
                path: "M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z",
            },
        };
        const POS = {
            "top-right": {
                c: "top-4 right-4 items-end",
                tx: "24px",
                ty: "0",
                top: 1,
            },
            "top-left": {
                c: "top-4 left-4 items-start",
                tx: "-24px",
                ty: "0",
                top: 1,
            },
            "top-center": {
                c: "top-4 left-1/2 -translate-x-1/2 items-center",
                tx: "0",
                ty: "-16px",
                top: 1,
            },
            "bottom-right": {
                c: "bottom-4 right-4 items-end",
                tx: "24px",
                ty: "0",
            },
            "bottom-left": {
                c: "bottom-4 left-4 items-start",
                tx: "-24px",
                ty: "0",
            },
            "bottom-center": {
                c: "bottom-4 left-1/2 -translate-x-1/2 items-center",
                tx: "0",
                ty: "16px",
            },
        };
        const MAX = 5;
        let seq = 0;
        const esc = (s) =>
            String(s == null ? "" : s).replace(
                /[&<>"]/g,
                (c) =>
                    ({
                        "&": "&amp;",
                        "<": "&lt;",
                        ">": "&gt;",
                        '"': "&quot;",
                    })[c],
            );

        function host(pos) {
            let b = document.getElementById("nb-" + pos);
            if (!b) {
                b = document.createElement("div");
                b.id = "nb-" + pos;
                b.className =
                    "fixed z-[70] flex flex-col gap-2.5 pointer-events-none " +
                    POS[pos].c;
                document.body.append(b);
            }
            return b;
        }

        const SPIN =
            '<svg class="w-5 h-5 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"/><path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 018-8v3a5 5 0 00-5 5H4z"/></svg>';
        const XICON =
            '<svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>';

        function markup(o) {
            const t = TYPES[o.type] || TYPES.info,
                load = o.type === "loading";
            const icon = load
                ? SPIN
                : '<svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="' +
                  t.path +
                  '"/></svg>';
            return (
                '<div class="mt-0.5 shrink-0 ' +
                (load ? "text-slate-300" : t.color) +
                '">' +
                icon +
                "</div>" +
                '<div class="flex-1 min-w-0">' +
                (o.title
                    ? '<p class="text-sm font-semibold">' + esc(o.title) + "</p>"
                    : "") +
                (o.message
                    ? '<p class="' +
                      (o.title ? "text-xs text-slate-300 mt-0.5" : "text-sm") +
                      ' leading-relaxed">' +
                      esc(o.message) +
                      "</p>"
                    : "") +
                (o.action
                    ? '<button data-action class="mt-2 text-xs font-bold ' +
                      t.color +
                      ' hover:underline underline-offset-2 cursor-pointer">' +
                      esc(o.action.label) +
                      "</button>"
                    : "") +
                "</div>" +
                (load
                    ? ""
                    : '<button data-close class="text-slate-400 hover:text-white p-0.5 -mr-1 cursor-pointer" aria-label="Tutup">' +
                      XICON +
                      "</button>") +
                (o.duration > 0 && !load
                    ? '<span class="toast-bar absolute left-0 bottom-0 h-0.5 ' +
                      t.bar +
                      (o.progress ? "" : " opacity-0") +
                      '" style="animation:toastBar ' +
                      o.duration +
                      'ms linear forwards"></span>'
                    : "")
            );
        }

        function notify(opts) {
            const o = Object.assign(
                {
                    type: "success",
                    position: "top-right",
                    duration: opts && opts.type === "loading" ? 0 : 4000,
                    progress: true,
                },
                opts,
            );
            if (!POS[o.position]) o.position = "top-right";
            const p = POS[o.position],
                b = host(o.position),
                el = document.createElement("div");
            el.className =
                "toast-item pointer-events-auto relative overflow-hidden flex items-start gap-3 w-[22rem] max-w-[calc(100vw-2rem)] p-4 rounded-2xl bg-slate-900 text-white border border-slate-700/60 shadow-xl";
            el.id = "toast-" + ++seq;
            el.setAttribute("role", o.type === "error" ? "alert" : "status");
            el.style.setProperty("--tx", p.tx);
            el.style.setProperty("--ty", p.ty);
            let cur = o;
            const render = () => {
                el.innerHTML = markup(cur);
            };
            render();
            const close = () => {
                if (!el.isConnected || el.classList.contains("leaving")) return;
                el.classList.add("leaving");
                setTimeout(() => el.remove(), 180);
            };
            el.addEventListener("click", (e) => {
                if (e.target.closest("[data-close]")) close();
                if (e.target.closest("[data-action]")) {
                    cur.action.onClick && cur.action.onClick();
                    close();
                }
            });
            el.addEventListener("animationend", (e) => {
                if (e.target.classList.contains("toast-bar")) close();
            });
            p.top ? b.prepend(el) : b.append(el);
            while (b.children.length > MAX)
                (p.top ? b.lastElementChild : b.firstElementChild).remove();
            return {
                id: el.id,
                close,
                update(n) {
                    cur = Object.assign(
                        {},
                        cur,
                        { duration: cur.duration || 4000 },
                        n,
                    );
                    render();
                },
            };
        }

        window.notify = notify;
    })();
</script>