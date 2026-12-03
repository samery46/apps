@props([
    'version' => 'v1.0.0',
    'clickable' => false,
])

@if ($clickable)
    <div class="border-t border-gray-200 px-4 py-3 dark:border-white/10">
        <a
            href="{{ \App\Filament\Pages\Changelog::getUrl() }}"
            title="Lihat Catatan Versi & Rilis Aplikasi"
            class="flex items-center justify-between gap-2 rounded-lg px-2.5 py-2 text-xs text-gray-600 transition hover:bg-gray-100 hover:text-gray-900 dark:text-gray-400 dark:hover:bg-white/5 dark:hover:text-white"
        >
            <span class="truncate font-medium">{{ config('app.name', 'AppsClub') }}</span>
            <span class="inline-flex shrink-0 items-center rounded-md bg-sky-50 px-2 py-0.5 font-semibold text-sky-700 ring-1 ring-inset ring-sky-600/20 dark:bg-sky-500/10 dark:text-sky-300 dark:ring-sky-400/30">
                {{ $version }}
            </span>
        </a>
    </div>
@else
    <div class="mt-4 flex items-center justify-center">
        <span class="inline-flex items-center gap-1.5 rounded-full bg-gray-100 px-3 py-1 text-xs font-medium text-gray-600 dark:bg-white/5 dark:text-gray-400">
            <span>{{ config('app.name', 'AppsClub') }}</span>
            <span aria-hidden="true">&bull;</span>
            <span class="font-semibold text-sky-700 dark:text-sky-400">{{ $version }}</span>
        </span>
    </div>
@endif
