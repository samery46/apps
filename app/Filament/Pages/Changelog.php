<?php

namespace App\Filament\Pages;

use App\Helpers\VersionHelper;
use Filament\Pages\Page;

class Changelog extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-document-text';

    protected static ?string $navigationGroup = 'Setting';

    protected static ?string $navigationLabel = 'Catatan Versi';

    protected static ?string $title = 'Catatan Versi & Rilis Aplikasi';

    protected static ?string $slug = 'changelog';

    protected static ?int $navigationSort = 99;

    protected static string $view = 'filament.pages.changelog';

    public function getCurrentVersion(): string
    {
        return VersionHelper::current();
    }

    /**
     * @return array{version: string, date: ?string, milestone: ?string}
     */
    public function getLatestReleaseMeta(): array
    {
        return VersionHelper::latestReleaseMeta();
    }

    public function getChangelogHtml(): string
    {
        return VersionHelper::changelogHtml();
    }
}
