<script>
    if (
        localStorage.theme === "dark" ||
        (!("theme" in localStorage) &&
            window.matchMedia("(prefers-color-scheme: dark)").matches)
    ) {
        document.documentElement.classList.add("dark");
    }
</script>
<script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
<style type="text/tailwindcss">
    @custom-variant dark (&:where(.dark, .dark *));

    :root {
        /* Forest Green theme: edit these values to retune the entire page. */
        --brand-50: #f0fdf4;
        --brand-200: #bbf7d0;
        --brand-300: #86efac;
        --brand-400: #4ade80;
        --brand-600: #16a34a;
        --brand-700: #15803d;
        --brand-800: #166534;
        --brand-900: #14532d;
        --brand-950: #052e16;
        --sidebar-bg: #0f172a;
    }

    @theme inline {
        --font-sans: "Inter", sans-serif;
        --font-mono: "JetBrains Mono", monospace;
        --color-brand-50: var(--brand-50);
        --color-brand-200: var(--brand-200);
        --color-brand-300: var(--brand-300);
        --color-brand-400: var(--brand-400);
        --color-brand-600: var(--brand-600);
        --color-brand-700: var(--brand-700);
        --color-brand-800: var(--brand-800);
        --color-brand-900: var(--brand-900);
        --color-brand-950: var(--brand-950);
        --color-sidebar: var(--sidebar-bg);
    }

    @layer components {
        .label {
            @apply block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5;
        }
        .hint {
            @apply text-[11px] text-slate-500 dark:text-slate-400 mt-1;
        }
        .input {
            @apply w-full px-3.5 py-2.5 text-sm bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 text-slate-800 dark:text-slate-100 rounded-xl placeholder:text-slate-400 dark:placeholder:text-slate-500 transition focus:outline-none focus:ring-2 focus:ring-brand-700/20 focus:border-brand-700 dark:focus:border-brand-600 disabled:bg-slate-100 dark:disabled:bg-slate-800/60 disabled:text-slate-500 read-only:bg-slate-50 dark:read-only:bg-slate-800/60;
        }
        .input-error {
            @apply border-rose-400 focus:ring-rose-500/20 focus:border-rose-500;
        }
        .input-ok {
            @apply border-emerald-400 focus:ring-emerald-500/20 focus:border-emerald-500;
        }
        .btn {
            @apply inline-flex items-center justify-center gap-2 px-4 py-2 rounded-xl text-xs font-semibold transition cursor-pointer;
        }
        .btn-primary {
            @apply bg-brand-700 hover:bg-brand-800 text-white shadow-xs;
        }
        .btn-ghost {
            @apply bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700/80;
        }
        .btn-danger {
            @apply bg-rose-600 hover:bg-rose-700 text-white;
        }
        .card {
            @apply bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-xs;
        }
        .badge {
            @apply inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold;
        }
        .sw {
            @apply relative block w-10 h-6 rounded-full bg-slate-300 dark:bg-slate-700 transition peer-checked:bg-brand-700 peer-focus-visible:ring-2 peer-focus-visible:ring-brand-700/30 after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:w-5 after:h-5 after:rounded-full after:bg-white after:shadow-sm after:transition peer-checked:after:translate-x-4;
        }

        /* Custom Select (Pure Tailwind + JS replacement for Select2) */
        .cs-wrap {
            @apply relative w-full;
        }
        .cs-ctrl-single {
            @apply h-[42px] w-full pl-3.5 pr-8 text-sm bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-xl flex items-center cursor-pointer relative transition focus:outline-none focus:border-brand-700 dark:focus:border-brand-600 focus:ring-2 focus:ring-brand-700/20;
        }
        .cs-ctrl-multi {
            @apply min-h-[42px] w-full px-2.5 py-1.5 text-sm bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-xl flex flex-wrap items-center gap-1.5 cursor-text transition focus-within:border-brand-700 dark:focus-within:border-brand-600 focus-within:ring-2 focus-within:ring-brand-700/20;
        }
        .cs-ctrl-open {
            @apply border-brand-700 dark:border-brand-600 ring-2 ring-brand-700/20;
        }
        .cs-drop {
            @apply absolute left-0 right-0 mt-1.5 z-50 bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-xl overflow-hidden text-sm shadow-xl;
        }
        .cs-search-wrap {
            @apply p-2 border-b border-slate-100 dark:border-slate-700 bg-white dark:bg-slate-800;
        }
        .cs-search {
            @apply w-full border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 rounded-lg px-2.5 py-1.5 text-sm text-slate-800 dark:text-slate-100 placeholder:text-slate-400 dark:placeholder:text-slate-500 focus:outline-none focus:border-brand-700 dark:focus:border-brand-600 focus:ring-2 focus:ring-brand-700/20;
        }
        .cs-list {
            @apply max-h-56 overflow-y-auto py-1;
        }
        .cs-group {
            @apply px-3 pt-2 pb-1 text-[11px] font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500 select-none;
        }
        .cs-opt {
            @apply px-3 py-2 cursor-pointer flex items-center justify-between text-slate-700 dark:text-slate-200 hover:bg-brand-700 hover:text-white transition-colors;
        }
        .cs-opt-indented {
            @apply pl-5;
        }
        .cs-opt-selected {
            @apply bg-brand-50 dark:bg-brand-950/70 text-brand-800 dark:text-brand-300 font-medium;
        }
        .cs-opt-active {
            @apply bg-brand-700 text-white;
        }
        .cs-chip {
            @apply inline-flex items-center bg-brand-50 dark:bg-brand-950/70 border border-brand-200 dark:border-brand-800 text-brand-800 dark:text-brand-300 rounded-lg text-xs font-semibold overflow-hidden;
        }
        .cs-chip-remove {
            @apply px-1.5 py-0.5 text-brand-800 dark:text-brand-300 hover:bg-brand-200/70 dark:hover:bg-brand-900 border-r border-brand-200 dark:border-brand-800 leading-none cursor-pointer;
        }
        .cs-chip-label {
            @apply px-2 py-0.5;
        }
        .cs-inline-input {
            @apply flex-1 min-w-[110px] bg-transparent text-sm text-slate-800 dark:text-slate-100 placeholder:text-slate-400 dark:placeholder:text-slate-500 focus:outline-none py-0.5 px-1;
        }
        .cs-tag-create {
            @apply px-3 py-2 cursor-pointer text-brand-700 dark:text-brand-400 font-semibold hover:bg-brand-700 hover:text-white flex items-center justify-between transition-colors;
        }
    }

    @keyframes pop {
        from {
            opacity: 0;
            transform: translateY(8px) scale(0.98);
        }
        to {
            opacity: 1;
            transform: none;
        }
    }
    .modal-panel {
        animation: pop 0.18s ease-out;
    }
    @keyframes toastIn {
        from {
            opacity: 0;
            transform: translate(var(--tx, 0), var(--ty, 0)) scale(0.96);
        }
        to {
            opacity: 1;
            transform: none;
        }
    }
    @keyframes toastOut {
        to {
            opacity: 0;
            transform: scale(0.95);
        }
    }
    @keyframes toastBar {
        from {
            width: 100%;
        }
        to {
            width: 0;
        }
    }
    .toast-item {
        animation: toastIn 0.22s ease-out;
    }
    .toast-item.leaving {
        animation: toastOut 0.18s ease-in forwards;
    }
    .toast-item:hover .toast-bar {
        animation-play-state: paused;
    }
    ::-webkit-scrollbar {
        width: 6px;
        height: 6px;
    }
    ::-webkit-scrollbar-thumb {
        background: #cbd5e1;
        border-radius: 9999px;
    }
    html.dark ::-webkit-scrollbar-thumb {
        background: #334155;
    }

    /* Desktop table & pagination */
    table.dataTable {
        width: 100%;
        border-collapse: collapse;
        text-align: left;
        font-size: 0.875rem;
    }
    @media (min-width: 768px) {
        table.dataTable thead th {
            padding: 0.875rem 1rem;
            background: rgb(248 250 252 / 0.9);
            border-bottom: 1px solid #e2e8f0;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #64748b;
            white-space: nowrap;
            user-select: none;
        }
        html.dark table.dataTable thead th {
            background: rgb(30 41 59 / 0.75);
            border-bottom-color: #1e293b;
            color: #94a3b8;
        }
        table.dataTable tbody td {
            padding: 0.75rem 1rem;
            border-top: 1px solid #e2e8f0;
            vertical-align: middle;
        }
        html.dark table.dataTable tbody td {
            border-top-color: #1e293b;
        }
        table.dataTable tbody tr:hover {
            background: rgb(248 250 252 / 0.8);
        }
        html.dark table.dataTable tbody tr:hover {
            background: rgb(30 41 59 / 0.45);
        }
    }
    th[data-sort] {
        cursor: pointer;
    }
    th[data-sort]:hover {
        color: #334155;
    }
    html.dark th[data-sort]:hover {
        color: #e2e8f0;
    }
    th[data-sort="asc"] .dt-column-title::after {
        content: " \2191";
        color: var(--brand-700);
    }
    th[data-sort="desc"] .dt-column-title::after {
        content: " \2193";
        color: var(--brand-700);
    }
    html.dark th[data-sort="asc"] .dt-column-title::after,
    html.dark th[data-sort="desc"] .dt-column-title::after {
        color: var(--brand-400);
    }
    .dt-empty {
        padding: 2.5rem !important;
        text-align: center;
        color: #94a3b8;
        display: block;
    }
    @media (min-width: 768px) {
        .dt-empty {
            display: table-cell;
        }
    }
    .dt-info {
        font-size: 0.75rem;
        color: #64748b;
    }
    html.dark .dt-info {
        color: #94a3b8;
    }
    .dt-paging {
        display: flex;
        flex-wrap: wrap;
        gap: 0.25rem;
    }
    .dt-paging-button {
        min-width: 2rem;
        height: 2rem;
        padding: 0 0.6rem;
        border-radius: 0.6rem;
        border: 1px solid #e2e8f0;
        background: #fff;
        font-size: 0.75rem;
        font-weight: 600;
        color: #475569;
        cursor: pointer;
        transition: background-color 0.15s;
    }
    html.dark .dt-paging-button {
        border-color: #334155;
        background: #1e293b;
        color: #cbd5e1;
    }
    .dt-paging-button:hover:not(:disabled):not(.current) {
        background: #f1f5f9;
    }
    html.dark .dt-paging-button:hover:not(:disabled):not(.current) {
        background: #334155;
    }
    .dt-paging-button.current {
        background: var(--brand-700);
        border-color: var(--brand-700);
        color: #fff;
    }
    .dt-paging-button:disabled {
        opacity: 0.4;
        cursor: default;
    }
    @media (max-width: 640px) {
        .dt-paging-button:not(.current):not(.previous):not(.next) {
            display: none;
        }
    }
</style>