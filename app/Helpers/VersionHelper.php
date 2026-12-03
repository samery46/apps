<?php

namespace App\Helpers;

use Illuminate\Support\Str;

class VersionHelper
{
    protected static ?string $cachedVersion = null;

    /**
     * Ambil versi rilis terbaru dari CHANGELOG.md (Single Source of Truth),
     * dengan fallback ke config('app.version').
     */
    public static function current(): string
    {
        if (static::$cachedVersion !== null) {
            return static::$cachedVersion;
        }

        $meta = static::latestReleaseMeta();
        static::$cachedVersion = $meta['version'];

        return static::$cachedVersion;
    }

    /**
     * Ekstrak metadata rilis terbaru (versi, tanggal, milestone) dari CHANGELOG.md.
     *
     * @return array{version: string, date: ?string, milestone: ?string}
     */
    public static function latestReleaseMeta(): array
    {
        $fallback = 'v' . ltrim((string) config('app.version', '1.2.1'), 'v');
        $path = base_path('CHANGELOG.md');

        if (! is_file($path)) {
            return [
                'version'   => $fallback,
                'date'      => null,
                'milestone' => null,
            ];
        }

        $content = file_get_contents($path) ?: '';
        $version = $fallback;
        $date = null;
        $milestone = null;

        if (preg_match('/^##\s+\[([^\]]+)\](?:\s*-\s*([^\r\n]+))?/m', $content, $matches)) {
            $version = 'v' . ltrim(trim($matches[1]), 'v');
            $date = isset($matches[2]) ? trim($matches[2]) : null;
        }

        if (preg_match('/^>\s*\*\*Milestone:\*\*\s*\*?([^*\r\n]+)\*?/m', $content, $milestoneMatch)) {
            $milestone = trim($milestoneMatch[1]);
        }

        return [
            'version'   => $version,
            'date'      => $date,
            'milestone' => $milestone,
        ];
    }

    /**
     * Render seluruh isi CHANGELOG.md menjadi HTML yang aman untuk panel Filament.
     */
    public static function changelogHtml(): string
    {
        $path = base_path('CHANGELOG.md');

        if (! is_file($path)) {
            return '<p>Berkas <code>CHANGELOG.md</code> belum tersedia.</p>';
        }

        $markdown = file_get_contents($path) ?: '';

        // Hilangkan tautan skema file:// lokal agar tidak memunculkan link mati di browser web
        $markdown = preg_replace('/\[([^\]]+)\]\(file:\/\/[^)]+\)/', '$1', $markdown) ?? $markdown;

        return Str::markdown($markdown, [
            'html_input'         => 'strip',
            'allow_unsafe_links' => false,
        ]);
    }
}
