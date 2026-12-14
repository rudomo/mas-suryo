<script>
    (() => {
        /* ================= Pure JS + Tailwind Custom Select (Select2 replacement) ================= */
        const instances = new Set();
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

        function initCustomSelect(sel) {
            if (sel._cs) return sel._cs;

            const isMultiple = sel.multiple;
            const allowClear = !!sel.dataset.clear && !isMultiple;
            const allowTags = !!sel.dataset.tags;
            const noSearch =
                !!sel.dataset.nosearch && !(allowTags && !isMultiple);
            const placeholder = sel.dataset.placeholder || "Pilih…";

            const initialValues = [...sel.options]
                .filter(
                    (o) =>
                        o.selected &&
                        !(o.value === "" && o.textContent.trim() === ""),
                )
                .map((o) => o.value);
            const initialOptionValues = new Set(
                [...sel.options].map((o) => o.value),
            );

            sel.classList.add("hidden");

            const wrap = document.createElement("div");
            wrap.className = "cs-wrap";
            sel.parentNode.insertBefore(wrap, sel.nextSibling);

            const ctrl = document.createElement("div");
            ctrl.tabIndex = isMultiple ? -1 : 0;
            ctrl.setAttribute("role", "combobox");
            ctrl.setAttribute("aria-expanded", "false");
            ctrl.className = isMultiple
                ? "cs-ctrl-multi"
                : "cs-ctrl-single";

            const drop = document.createElement("div");
            drop.className = "cs-drop hidden";

            let searchInput = null;
            if (!isMultiple && !noSearch) {
                const sWrap = document.createElement("div");
                sWrap.className = "cs-search-wrap";
                searchInput = document.createElement("input");
                searchInput.type = "text";
                searchInput.placeholder = allowTags
                    ? "Cari atau ketik baru…"
                    : "Cari…";
                searchInput.className = "cs-search";
                sWrap.appendChild(searchInput);
                drop.appendChild(sWrap);
            }

            const list = document.createElement("ul");
            list.setAttribute("role", "listbox");
            list.className = "cs-list";
            drop.appendChild(list);

            wrap.append(ctrl, drop);

            let isOpen = false;
            let activeIdx = -1;
            let query = "";
            let inlineInput = null;

            function getItems() {
                const items = [];
                for (const child of sel.children) {
                    if (child.tagName === "OPTGROUP") {
                        const opts = [...child.children].filter(
                            (o) =>
                                !(
                                    o.value === "" &&
                                    o.textContent.trim() === ""
                                ),
                        );
                        items.push({
                            type: "group",
                            label: child.label,
                            opts,
                        });
                    } else if (child.tagName === "OPTION") {
                        if (
                            child.value === "" &&
                            child.textContent.trim() === ""
                        )
                            continue;
                        items.push({ type: "option", opt: child });
                    }
                }
                return items;
            }

            function filteredFlatOptions() {
                const q = query.trim().toLowerCase();
                const all = [...sel.options].filter(
                    (o) =>
                        !(o.value === "" && o.textContent.trim() === ""),
                );
                return q
                    ? all.filter((o) =>
                          o.textContent.toLowerCase().includes(q),
                      )
                    : all;
            }

            function setOpenStyle(open) {
                ctrl.setAttribute("aria-expanded", String(open));
                ctrl.classList.toggle("cs-ctrl-open", open);
            }

            function renderControl() {
                if (!isMultiple) {
                    const selected = [...sel.options].find(
                        (o) =>
                            o.selected &&
                            !(
                                o.value === "" &&
                                o.textContent.trim() === ""
                            ),
                    );
                    const clearBtn =
                        allowClear && selected
                            ? `<button type="button" data-clear-btn class="absolute right-7 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 px-1 font-bold leading-none cursor-pointer" aria-label="Hapus pilihan">&times;</button>`
                            : "";
                    ctrl.innerHTML = `
          <span class="truncate block w-full pointer-events-none ${selected ? "text-slate-800 dark:text-slate-100" : "text-slate-400 dark:text-slate-500"}">${selected ? esc(selected.textContent) : esc(placeholder)}</span>
          ${clearBtn}
          <svg class="w-4 h-4 text-slate-500 dark:text-slate-400 absolute right-2.5 top-1/2 -translate-y-1/2 pointer-events-none transition-transform duration-150 ${isOpen ? "rotate-180" : ""}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
        `;
                } else {
                    const prevVal = inlineInput ? inlineInput.value : "";
                    const hadFocus =
                        inlineInput &&
                        document.activeElement === inlineInput;
                    const selected = [...sel.options].filter(
                        (o) => o.selected,
                    );

                    ctrl.innerHTML = selected
                        .map(
                            (o) => `
          <span class="cs-chip">
            <button type="button" data-remove="${esc(o.value)}" class="cs-chip-remove" aria-label="Hapus ${esc(o.textContent)}">&times;</button>
            <span class="cs-chip-label">${esc(o.textContent)}</span>
          </span>
        `,
                        )
                        .join("");

                    inlineInput = document.createElement("input");
                    inlineInput.type = "text";
                    inlineInput.value = prevVal;
                    inlineInput.placeholder = selected.length
                        ? ""
                        : placeholder;
                    inlineInput.className = "cs-inline-input";
                    ctrl.appendChild(inlineInput);

                    inlineInput.addEventListener("focus", () => open());
                    inlineInput.addEventListener("click", (e) => {
                        e.stopPropagation();
                        open();
                    });

                    inlineInput.addEventListener("input", () => {
                        query = inlineInput.value;
                        activeIdx = 0;
                        if (!isOpen) open();
                        else renderList();
                    });

                    inlineInput.addEventListener("keydown", (e) => {
                        if (
                            e.key === "Backspace" &&
                            inlineInput.value === "" &&
                            selected.length
                        ) {
                            const last = selected[selected.length - 1];
                            last.selected = false;
                            if (last.dataset.customTag) last.remove();
                            sel.dispatchEvent(
                                new Event("change", { bubbles: true }),
                            );
                            renderControl();
                            renderList();
                            inlineInput.focus();
                        } else if (e.key === "Enter") {
                            e.preventDefault();
                            const term = inlineInput.value.trim();
                            const visible = filteredFlatOptions();
                            if (
                                allowTags &&
                                term &&
                                !visible.some(
                                    (o) =>
                                        o.textContent.toLowerCase() ===
                                        term.toLowerCase(),
                                )
                            ) {
                                addTag(term);
                            } else if (visible[activeIdx]) {
                                toggleOption(visible[activeIdx]);
                            } else if (visible.length === 1) {
                                toggleOption(visible[0]);
                            }
                        } else {
                            handleNavKeys(e);
                        }
                    });

                    if (hadFocus) inlineInput.focus();
                }
            }

            function renderList() {
                const q = query.trim().toLowerCase();
                const visibleFlat = filteredFlatOptions();
                if (activeIdx >= visibleFlat.length)
                    activeIdx = visibleFlat.length - 1;

                let html = "";
                let flatCounter = 0;

                for (const item of getItems()) {
                    if (item.type === "group") {
                        const matching = q
                            ? item.opts.filter((o) =>
                                  o.textContent.toLowerCase().includes(q),
                              )
                            : item.opts;
                        if (!matching.length) continue;
                        html += `<li class="cs-group">${esc(item.label)}</li>`;
                        for (const opt of matching) {
                            html += optionRowHtml(
                                opt,
                                flatCounter++,
                                true,
                            );
                        }
                    } else {
                        if (
                            q &&
                            !item.opt.textContent
                                .toLowerCase()
                                .includes(q)
                        )
                            continue;
                        html += optionRowHtml(
                            item.opt,
                            flatCounter++,
                            false,
                        );
                    }
                }

                const trimmed = query.trim();
                if (
                    allowTags &&
                    trimmed &&
                    ![...sel.options].some(
                        (o) =>
                            o.textContent.toLowerCase() ===
                            trimmed.toLowerCase(),
                    )
                ) {
                    html += `<li data-create-tag="${esc(trimmed)}" class="cs-tag-create">
          <span>+ Tambah "${esc(trimmed)}"</span>
          <span class="text-[11px] opacity-75">Enter</span>
        </li>`;
                }

                if (!html) {
                    html = `<li class="px-3 py-2.5 text-xs text-slate-400 dark:text-slate-500 text-center">Tidak ada hasil</li>`;
                }

                list.innerHTML = html;
            }

            function optionRowHtml(opt, idx, indented) {
                const isSel = opt.selected;
                const isHi = idx === activeIdx;
                const classes = ["cs-opt"];
                if (indented) classes.push("cs-opt-indented");
                if (isHi) classes.push("cs-opt-active");
                else if (isSel) classes.push("cs-opt-selected");

                const check =
                    isMultiple && isSel
                        ? `<svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>`
                        : "";
                return `<li role="option" aria-selected="${isSel}" data-opt-val="${esc(opt.value)}" data-idx="${idx}" class="${classes.join(" ")}"><span>${esc(opt.textContent)}</span>${check}</li>`;
            }

            function addTag(label) {
                let opt = [...sel.options].find(
                    (o) => o.value.toLowerCase() === label.toLowerCase(),
                );
                if (!opt) {
                    opt = new Option(label, label, true, true);
                    opt.dataset.customTag = "1";
                    sel.appendChild(opt);
                } else {
                    opt.selected = true;
                }
                query = "";
                if (inlineInput) inlineInput.value = "";
                sel.dispatchEvent(new Event("change", { bubbles: true }));

                if (isMultiple) {
                    renderControl();
                    renderList();
                    inlineInput?.focus();
                } else {
                    sel.value = opt.value;
                    close();
                }
            }

            function toggleOption(opt) {
                if (!opt) return;
                if (isMultiple) {
                    opt.selected = !opt.selected;
                    if (!opt.selected && opt.dataset.customTag)
                        opt.remove();
                    query = "";
                    if (inlineInput) inlineInput.value = "";
                    sel.dispatchEvent(
                        new Event("change", { bubbles: true }),
                    );
                    renderControl();
                    renderList();
                    inlineInput?.focus();
                } else {
                    sel.value = opt.value;
                    sel.dispatchEvent(
                        new Event("change", { bubbles: true }),
                    );
                    close();
                }
            }

            function handleNavKeys(e) {
                const visible = filteredFlatOptions();
                if (e.key === "ArrowDown") {
                    e.preventDefault();
                    if (!isOpen) {
                        open();
                        return;
                    }
                    activeIdx = Math.min(
                        visible.length - 1,
                        activeIdx + 1,
                    );
                    renderList();
                    list.querySelector(
                        `[data-idx="${activeIdx}"]`,
                    )?.scrollIntoView({ block: "nearest" });
                } else if (e.key === "ArrowUp") {
                    e.preventDefault();
                    if (!isOpen) {
                        open();
                        return;
                    }
                    activeIdx = Math.max(0, activeIdx - 1);
                    renderList();
                    list.querySelector(
                        `[data-idx="${activeIdx}"]`,
                    )?.scrollIntoView({ block: "nearest" });
                } else if (e.key === "Escape") {
                    if (isOpen) {
                        e.stopPropagation();
                        close();
                        ctrl.focus();
                    }
                }
            }

            function open() {
                if (isOpen) return;
                instances.forEach((inst) => {
                    if (inst !== api) inst.close();
                });
                isOpen = true;
                query = inlineInput ? inlineInput.value : "";
                const visible = filteredFlatOptions();
                activeIdx = visible.findIndex((o) => o.selected);
                drop.classList.remove("hidden");
                setOpenStyle(true);
                renderControl();
                renderList();
                if (searchInput) {
                    searchInput.value = "";
                    searchInput.focus();
                } else if (inlineInput) {
                    inlineInput.focus();
                }
            }

            function close() {
                if (!isOpen) return;
                isOpen = false;
                query = "";
                if (inlineInput) inlineInput.value = "";
                drop.classList.add("hidden");
                setOpenStyle(false);
                renderControl();
            }

            function setValue(val) {
                const strVal = val != null ? String(val) : "";
                if (isMultiple) {
                    const vals = Array.isArray(val)
                        ? val.map(String)
                        : strVal
                          ? [strVal]
                          : [];
                    [...sel.options].forEach((o) => {
                        o.selected = vals.includes(o.value);
                    });
                } else {
                    if (
                        strVal &&
                        allowTags &&
                        ![...sel.options].some((o) => o.value === strVal)
                    ) {
                        const opt = new Option(strVal, strVal, true, true);
                        opt.dataset.customTag = "1";
                        sel.appendChild(opt);
                    }
                    sel.value = strVal;
                    if (sel.selectedIndex === -1 && sel.options.length)
                        sel.selectedIndex = 0;
                }
                renderControl();
                if (isOpen) renderList();
            }

            function reset() {
                [...sel.options].forEach((o) => {
                    if (
                        o.dataset.customTag &&
                        !initialOptionValues.has(o.value)
                    ) {
                        o.remove();
                    } else {
                        o.selected = initialValues.includes(o.value);
                    }
                });
                if (!isMultiple && !initialValues.length)
                    sel.selectedIndex = 0;
                close();
                renderControl();
            }

            ctrl.addEventListener("click", (e) => {
                const clearBtn = e.target.closest("[data-clear-btn]");
                if (clearBtn) {
                    e.stopPropagation();
                    sel.value = "";
                    sel.dispatchEvent(
                        new Event("change", { bubbles: true }),
                    );
                    renderControl();
                    renderList();
                    return;
                }
                const remBtn = e.target.closest("[data-remove]");
                if (remBtn) {
                    e.stopPropagation();
                    const opt = [...sel.options].find(
                        (o) => o.value === remBtn.dataset.remove,
                    );
                    if (opt) {
                        opt.selected = false;
                        if (opt.dataset.customTag) opt.remove();
                        sel.dispatchEvent(
                            new Event("change", { bubbles: true }),
                        );
                        renderControl();
                        renderList();
                    }
                    return;
                }
                if (isMultiple) {
                    open();
                    inlineInput?.focus();
                } else {
                    isOpen ? close() : open();
                }
            });

            ctrl.addEventListener("keydown", (e) => {
                if (isMultiple) return;
                if (e.key === "Enter" || e.key === " ") {
                    e.preventDefault();
                    if (!isOpen) open();
                    else {
                        const visible = filteredFlatOptions();
                        if (visible[activeIdx])
                            toggleOption(visible[activeIdx]);
                        else close();
                    }
                } else {
                    handleNavKeys(e);
                }
            });

            if (searchInput) {
                searchInput.addEventListener("input", () => {
                    query = searchInput.value;
                    activeIdx = 0;
                    renderList();
                });
                searchInput.addEventListener("keydown", (e) => {
                    if (e.key === "Enter") {
                        e.preventDefault();
                        const term = searchInput.value.trim();
                        const visible = filteredFlatOptions();
                        if (visible[activeIdx]) {
                            toggleOption(visible[activeIdx]);
                        } else if (
                            allowTags &&
                            term &&
                            !visible.some(
                                (o) =>
                                    o.textContent.toLowerCase() ===
                                    term.toLowerCase(),
                            )
                        ) {
                            addTag(term);
                        } else if (visible.length === 1) {
                            toggleOption(visible[0]);
                        }
                    } else {
                        handleNavKeys(e);
                    }
                });
            }

            list.addEventListener("click", (e) => {
                const tagLi = e.target.closest("[data-create-tag]");
                if (tagLi) {
                    addTag(tagLi.dataset.createTag);
                    return;
                }
                const li = e.target.closest("[data-opt-val]");
                if (li) {
                    const opt = [...sel.options].find(
                        (o) => o.value === li.dataset.optVal,
                    );
                    toggleOption(opt);
                }
            });

            document.addEventListener("click", (e) => {
                if (!wrap.contains(e.target)) close();
            });

            const api = {
                open,
                close,
                isOpen: () => isOpen,
                setValue,
                refresh: () => {
                    renderControl();
                    renderList();
                },
                reset,
            };
            sel._cs = api;
            instances.add(api);
            renderControl();
            return api;
        }

        document.querySelectorAll("select.s2").forEach(initCustomSelect);
        window.CustomSelect = { init: initCustomSelect, instances };
    })();
</script>