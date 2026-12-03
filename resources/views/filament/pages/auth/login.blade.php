<div class="fi-simple-page laravel-split-login">
    {{ \Filament\Support\Facades\FilamentView::renderHook(\Filament\View\PanelsRenderHook::SIMPLE_PAGE_START, scopes: $this->getRenderHookScopes()) }}

    <style>
        /* Latar belakang khas Laravel: subtle grid + radial red-coral glow */
        .fi-simple-layout {
            position: relative;
            background-color: #fafafa;
            background-image:
                radial-gradient(ellipse 80% 50% at 50% -10%, rgba(255, 45, 32, 0.11), transparent),
                linear-gradient(to right, rgba(15, 23, 42, 0.04) 1px, transparent 1px),
                linear-gradient(to bottom, rgba(15, 23, 42, 0.04) 1px, transparent 1px);
            background-size: 100% 100%, 36px 36px, 36px 36px;
        }
        html.dark .fi-simple-layout {
            background-color: #09090b;
            background-image:
                radial-gradient(ellipse 80% 50% at 50% -10%, rgba(255, 45, 32, 0.18), transparent),
                linear-gradient(to right, rgba(255, 255, 255, 0.04) 1px, transparent 1px),
                linear-gradient(to bottom, rgba(255, 255, 255, 0.04) 1px, transparent 1px);
            background-size: 100% 100%, 36px 36px, 36px 36px;
        }

        /* Kartu utama Split-Screen tanpa padding luar agar panel kiri menempel penuh */
        .fi-simple-main {
            padding: 0 !important;
            overflow: hidden;
            border-radius: 1rem !important;
            border: 1px solid rgba(15, 23, 42, 0.08);
            box-shadow: 0 25px 50px -12px rgba(15, 23, 42, 0.14) !important;
        }
        html.dark .fi-simple-main {
            border-color: rgba(255, 255, 255, 0.1);
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.65) !important;
        }

        .laravel-split-grid {
            display: grid;
            grid-template-columns: 1fr;
        }
        @media (min-width: 768px) {
            .laravel-split-grid {
                grid-template-columns: 1.05fr 1fr;
            }
        }

        /* Panel Kiri: Showcase khas tema gelap Laravel */
        .laravel-brand-panel {
            position: relative;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding: 2.25rem;
            color: #f4f4f5;
            background-color: #09090b;
            background-image:
                radial-gradient(circle at 15% 15%, rgba(255, 45, 32, 0.28), transparent 52%),
                radial-gradient(circle at 85% 90%, rgba(249, 115, 22, 0.14), transparent 50%),
                linear-gradient(to right, rgba(255, 255, 255, 0.04) 1px, transparent 1px),
                linear-gradient(to bottom, rgba(255, 255, 255, 0.04) 1px, transparent 1px);
            background-size: 100% 100%, 100% 100%, 28px 28px, 28px 28px;
            border-top: 3px solid #FF2D20;
        }
        @media (min-width: 768px) {
            .laravel-brand-panel {
                padding: 2.75rem;
                border-top: none;
                border-left: 4px solid #FF2D20;
            }
        }

        .laravel-brand-header {
            display: flex;
            align-items: center;
            gap: 0.85rem;
        }
        .laravel-brand-logo-box {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 2.75rem;
            height: 2.75rem;
            border-radius: 0.75rem;
            background: rgba(255, 45, 32, 0.14);
            border: 1px solid rgba(255, 45, 32, 0.35);
            color: #FF2D20;
            flex-shrink: 0;
        }
        .laravel-brand-title {
            font-size: 1.125rem;
            font-weight: 700;
            letter-spacing: -0.01em;
            color: #ffffff;
            line-height: 1.2;
        }
        .laravel-brand-subtitle {
            font-size: 0.75rem;
            color: #a1a1aa;
            margin-top: 0.125rem;
        }

        .laravel-brand-hero {
            margin: 2rem 0;
        }
        .laravel-pill-tag {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            padding: 0.25rem 0.7rem;
            border-radius: 9999px;
            font-size: 0.7rem;
            font-weight: 600;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            color: #fca5a5;
            background: rgba(255, 45, 32, 0.12);
            border: 1px solid rgba(255, 45, 32, 0.28);
            margin-bottom: 1rem;
        }
        .laravel-pill-dot {
            width: 6px;
            height: 6px;
            border-radius: 9999px;
            background-color: #FF2D20;
        }
        .laravel-hero-heading {
            font-size: 1.45rem;
            font-weight: 700;
            line-height: 1.3;
            color: #ffffff;
            margin: 0 0 0.75rem 0;
        }
        .laravel-hero-desc {
            font-size: 0.85rem;
            line-height: 1.6;
            color: #a1a1aa;
            margin: 0 0 1.5rem 0;
        }

        .laravel-feature-list {
            display: flex;
            flex-direction: column;
            gap: 0.85rem;
        }
        .laravel-feature-item {
            display: flex;
            align-items: flex-start;
            gap: 0.75rem;
        }
        .laravel-feature-icon {
            width: 1.65rem;
            height: 1.65rem;
            border-radius: 0.5rem;
            background: rgba(255, 255, 255, 0.06);
            border: 1px solid rgba(255, 255, 255, 0.1);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #FF2D20;
            flex-shrink: 0;
            margin-top: 0.1rem;
        }
        .laravel-feature-title {
            font-size: 0.82rem;
            font-weight: 600;
            color: #f4f4f5;
            line-height: 1.3;
        }
        .laravel-feature-sub {
            font-size: 0.74rem;
            color: #a1a1aa;
            margin-top: 0.125rem;
        }

        .laravel-brand-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding-top: 1.25rem;
            border-top: 1px solid rgba(255, 255, 255, 0.08);
            font-size: 0.74rem;
            color: #71717a;
        }
        .laravel-brand-footer strong {
            color: #e4e4e7;
            font-weight: 600;
        }

        /* Panel Kanan: Form Login Filament */
        .laravel-form-panel {
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 2.25rem 1.75rem;
        }
        @media (min-width: 768px) {
            .laravel-form-panel {
                padding: 2.75rem 2.5rem;
            }
        }
        .laravel-form-panel .fi-simple-header {
            align-items: flex-start;
            margin-bottom: 1.5rem;
        }
        .laravel-form-panel .fi-simple-header-heading,
        .laravel-form-panel .fi-simple-header-subheading {
            text-align: left;
        }

        /* Aksen tombol utama Sign In khas merah Laravel hanya di halaman login */
        .laravel-form-panel button[type="submit"].fi-btn {
            background-color: #FF2D20 !important;
            border-color: #FF2D20 !important;
            color: #ffffff !important;
            transition: background-color 0.15s ease, transform 0.15s ease;
        }
        .laravel-form-panel button[type="submit"].fi-btn:hover {
            background-color: #e02418 !important;
        }
        .laravel-form-panel .fi-input-wrp:focus-within {
            --tw-ring-color: rgba(255, 45, 32, 0.65);
        }
    </style>

    <div class="laravel-split-grid">
        {{-- Panel Kiri: Identitas & Theme Khas Laravel --}}
        <aside class="laravel-brand-panel">
            <div>
                <div class="laravel-brand-header">
                    <div class="laravel-brand-logo-box" aria-hidden="true">
                        {{-- Ikon Kubus Geometris Khas Laravel --}}
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 2L2 7l10 5 10-5-10-5z" />
                            <path d="M2 17l10 5 10-5" />
                            <path d="M2 12l10 5 10-5" />
                        </svg>
                    </div>
                    <div>
                        <div class="laravel-brand-title">{{ config('app.name', 'AppsClub') }}</div>
                        <div class="laravel-brand-subtitle">Enterprise Asset &amp; Operations</div>
                    </div>
                </div>

                <div class="laravel-brand-hero">
                    <div class="laravel-pill-tag">
                        <span class="laravel-pill-dot"></span>
                        <span>Multi-Plant Portal</span>
                    </div>

                    <h2 class="laravel-hero-heading">
                        Kelola Aset, Stok &amp; Transaksi Pinjam dalam Satu Platform Terpadu.
                    </h2>
                    <p class="laravel-hero-desc">
                        Sistem operasional terintegrasi untuk pemantauan aset, sirkulasi perangkat IT, stok gudang, dll.
                    </p>

                    <div class="laravel-feature-list">
                        <div class="laravel-feature-item">
                            <div class="laravel-feature-icon" aria-hidden="true">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/>
                                </svg>
                            </div>
                            <div>
                                <div class="laravel-feature-title">Master Aset</div>
                                <div class="laravel-feature-sub">Sinkronisasi nomor aset &amp; cetak kartu fisik</div>
                            </div>
                        </div>

                        <div class="laravel-feature-item">
                            <div class="laravel-feature-icon" aria-hidden="true">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M9 12l2 2 4-4"/>
                                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                                </svg>
                            </div>
                            <div>
                                <!-- <div class="laravel-feature-title">Klaim Aset &amp; Approval Email</div>
                                <div class="laravel-feature-sub">Persetujuan berjenjang aman via Signed URL &amp; BAP PDF</div> -->
                                <div class="laravel-feature-title">Peminjaman Perangkat &amp; Notifikasi Email</div>
                                <div class="laravel-feature-sub">Transaksi peminjaman perangkat IT oleh user untuk keperluan meeting dan lainnya</div>                                
                            </div>
                        </div>

                        <div class="laravel-feature-item">
                            <div class="laravel-feature-icon" aria-hidden="true">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M3 3v18h18"/>
                                    <path d="M18 17V9"/>
                                    <path d="M13 17V5"/>
                                    <path d="M8 17v-3"/>
                                </svg>
                            </div>
                            <div>
                                <div class="laravel-feature-title">Stok Gudang &amp; Mutasi Real-Time</div>
                                <div class="laravel-feature-sub">Pemantauan saldo per plant &amp; ekspor Excel instan</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="laravel-brand-footer">
                <span>Built with <strong>❤️</strong> by : <strong>IT</strong></span>
                <span>&copy; {{ date('Y') }} {{ config('app.name', 'AppsClub') }}</span>
            </div>
        </aside>

        {{-- Panel Kanan: Formulir Login Filament --}}
        <section class="laravel-form-panel">
            <x-filament-panels::header.simple
                :heading="$this->getHeading()"
                :logo="false"
                :subheading="$this->getSubHeading()"
            />

            @if (filament()->hasRegistration())
                <p class="mb-4 text-sm text-gray-500 dark:text-gray-400">
                    {{ __('filament-panels::pages/auth/login.actions.register.before') }}
                    {{ $this->registerAction }}
                </p>
            @endif

            {{ \Filament\Support\Facades\FilamentView::renderHook(\Filament\View\PanelsRenderHook::AUTH_LOGIN_FORM_BEFORE, scopes: $this->getRenderHookScopes()) }}

            <x-filament-panels::form id="form" wire:submit="authenticate">
                {{ $this->form }}

                <x-filament-panels::form.actions
                    :actions="$this->getCachedFormActions()"
                    :full-width="$this->hasFullWidthFormActions()"
                />
            </x-filament-panels::form>

            {{ \Filament\Support\Facades\FilamentView::renderHook(\Filament\View\PanelsRenderHook::AUTH_LOGIN_FORM_AFTER, scopes: $this->getRenderHookScopes()) }}
        </section>
    </div>

    <x-filament-actions::modals />

    {{ \Filament\Support\Facades\FilamentView::renderHook(\Filament\View\PanelsRenderHook::SIMPLE_PAGE_END, scopes: $this->getRenderHookScopes()) }}
</div>
