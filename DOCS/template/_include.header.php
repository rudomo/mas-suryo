<!-- [Component] Header -->
            <header class="sticky top-0 z-20 bg-white/95 dark:bg-slate-900/95 backdrop-blur-xs border-b border-slate-200 dark:border-slate-800 px-4 sm:px-6 lg:px-8 py-3.5">
                <div class="flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3 flex-1 max-w-xl">
                        <button onclick="toggleSidebar(true)" class="lg:hidden inline-flex items-center justify-center w-10 h-10 shrink-0 rounded-xl border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 cursor-pointer" aria-label="Buka Menu">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                            </svg>
                        </button>
                        <div class="relative flex-1">
                            <svg class="w-4 h-4 text-slate-400 dark:text-slate-500 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z" />
                            </svg>
                            <input type="text" placeholder="Cari…" class="w-full h-10 pl-10 pr-3 text-sm bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-800 dark:text-slate-100 placeholder:text-slate-400 dark:placeholder:text-slate-500 rounded-xl focus:outline-none focus:ring-2 focus:ring-brand-700/20 focus:border-brand-700 dark:focus:border-brand-600 focus:bg-white dark:focus:bg-slate-800 transition" />
                        </div>
                    </div>
                    <div class="flex items-center gap-2.5">
                        <button type="button" onclick="toggleTheme()" class="inline-flex items-center justify-center w-10 h-10 shrink-0 rounded-full border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-700 transition cursor-pointer" aria-label="Ganti Tema" title="Ganti Mode Gelap / Terang">
                            <!-- Sun icon (shown in dark mode) -->
                            <svg class="w-4 h-4 hidden dark:block text-amber-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
                            </svg>
                            <!-- Moon icon (shown in light mode) -->
                            <svg class="w-4 h-4 block dark:hidden" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z" />
                            </svg>
                        </button>
                        <details class="relative group">
						<summary
							aria-label="Suryo Arianto"
							title="Suryo Arianto"
							class="list-none [&::-webkit-details-marker]:hidden relative inline-flex items-center justify-center w-10 h-10 shrink-0 rounded-full border border-slate-200 dark:border-slate-700 bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-slate-200/70 dark:hover:bg-slate-700 transition cursor-pointer select-none"
						>
							<svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
								<path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
							</svg>
							
						</summary>

						<!-- User Dropdown Popover -->
						<div
							role="menu"
							class="absolute right-0 mt-2 w-56 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-xl py-1.5 z-50 origin-top-right
								   group-open:animate-[pop_0.16s_ease-out]">
							<div class="px-3.5 py-2.5 border-b border-slate-100 dark:border-slate-800">
								<div class="flex items-center gap-2">
									<p class="text-sm font-bold text-slate-900 dark:text-white truncate pl-4">
										Suryo Arianto
									</p>
								</div>
								<p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5 pl-4">
									Kominfo Ponorogo
								</p>
							</div>

							<div class="p-1.5">
								<button type="button" role="menuitem" onclick="handleLogout()"
									class="w-full flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-bold text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/50 transition cursor-pointer">
									<svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
										<path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
									</svg>
									<span>Keluar / Logout</span>
								</button>
							</div>
						</div>
					</details>
                    </div>
                </div>
            </header>