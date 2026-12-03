<x-filament-panels::page>
    @php
        $meta = $this->getLatestReleaseMeta();
    @endphp

    <x-filament::section>
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <div class="flex items-center gap-2.5">
                    <span class="text-sm font-medium text-gray-500 dark:text-gray-400">
                        Versi Aktif Saat Ini:
                    </span>
                    <x-filament::badge color="primary" size="md">
                        {{ $meta['version'] }}
                    </x-filament::badge>
                    @if(! empty($meta['date']))
                        <span class="text-xs text-gray-500 dark:text-gray-400">
                            Rilis {{ $meta['date'] }}
                        </span>
                    @endif
                </div>
                @if(! empty($meta['milestone']))
                    <p class="mt-1 text-sm text-gray-700 dark:text-gray-300">
                        <strong>Milestone:</strong> {{ $meta['milestone'] }}
                    </p>
                @endif
            </div>

            <div class="text-xs text-gray-500 dark:text-gray-400">
                Sumber: <code class="rounded bg-gray-100 px-1.5 py-0.5 dark:bg-gray-800">CHANGELOG.md</code>
            </div>
        </div>
    </x-filament::section>

    <x-filament::section>
        <div class="changelog-markdown">
            {!! $this->getChangelogHtml() !!}
        </div>
    </x-filament::section>

    <style>
        .changelog-markdown {
            font-size: 0.925rem;
            line-height: 1.7;
            color: #374151;
        }
        html.dark .changelog-markdown {
            color: #d1d5db;
        }
        .changelog-markdown h1 {
            display: none;
        }
        .changelog-markdown h2 {
            margin-top: 1.75rem;
            margin-bottom: 0.75rem;
            padding-bottom: 0.4rem;
            border-bottom: 1px solid #e5e7eb;
            font-size: 1.25rem;
            font-weight: 700;
            color: #111827;
        }
        .changelog-markdown h2:first-of-type {
            margin-top: 0;
        }
        html.dark .changelog-markdown h2 {
            border-bottom-color: #374151;
            color: #f9fafb;
        }
        .changelog-markdown h3 {
            margin-top: 1.15rem;
            margin-bottom: 0.5rem;
            font-size: 1rem;
            font-weight: 600;
            color: #1f2937;
        }
        html.dark .changelog-markdown h3 {
            color: #e5e7eb;
        }
        .changelog-markdown p {
            margin-bottom: 0.75rem;
        }
        .changelog-markdown blockquote {
            margin: 0.75rem 0 1rem;
            padding: 0.6rem 1rem;
            border-left: 4px solid #0ea5e9;
            background-color: #f0f9ff;
            border-radius: 0.375rem;
            color: #0c4a6e;
        }
        html.dark .changelog-markdown blockquote {
            background-color: rgba(14, 165, 233, 0.12);
            color: #bae6fd;
        }
        .changelog-markdown blockquote p {
            margin-bottom: 0;
        }
        .changelog-markdown ul {
            margin-bottom: 0.85rem;
            padding-left: 1.35rem;
            list-style-type: disc;
        }
        .changelog-markdown ul ul {
            margin-top: 0.3rem;
            margin-bottom: 0.3rem;
            list-style-type: circle;
        }
        .changelog-markdown li {
            margin-bottom: 0.3rem;
        }
        .changelog-markdown code {
            padding: 0.12rem 0.38rem;
            border-radius: 0.25rem;
            background-color: #f3f4f6;
            font-size: 0.84em;
            color: #0369a1;
        }
        html.dark .changelog-markdown code {
            background-color: #1f2937;
            color: #7dd3fc;
        }
        .changelog-markdown hr {
            margin: 1.5rem 0;
            border-color: #e5e7eb;
        }
        html.dark .changelog-markdown hr {
            border-color: #374151;
        }
        .changelog-markdown table {
            width: 100%;
            margin: 1rem 0 1.25rem;
            border-collapse: collapse;
            font-size: 0.85rem;
            display: block;
            overflow-x: auto;
        }
        .changelog-markdown th,
        .changelog-markdown td {
            padding: 0.6rem 0.75rem;
            border: 1px solid #e5e7eb;
            text-align: left;
            vertical-align: top;
        }
        .changelog-markdown th {
            background-color: #f9fafb;
            font-weight: 600;
            color: #111827;
            white-space: nowrap;
        }
        html.dark .changelog-markdown th,
        html.dark .changelog-markdown td {
            border-color: #374151;
        }
        html.dark .changelog-markdown th {
            background-color: #1f2937;
            color: #f9fafb;
        }
        .changelog-markdown a {
            color: #0284c7;
            text-decoration: underline;
        }
        html.dark .changelog-markdown a {
            color: #38bdf8;
        }
    </style>
</x-filament-panels::page>
