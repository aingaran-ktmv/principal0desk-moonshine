<?php

declare(strict_types=1);

namespace App\MoonShine\Pages\School;

use MoonShine\Pages\Crud\IndexPage;

class IndexSchoolsPage extends IndexPage
{
    /**
     * Custom page title (optional)
     */
    public function title(): string
    {
        return 'Schools';
    }

    /**
     * Breadcrumbs (optional)
     */
    public function breadcrumbs(): array
    {
        return [
            '#' => $this->title(),
        ];
    }

    /**
     * You can add custom components here if needed
     *
     * Example:
     * protected function topLayer(): array
     * {
     *     return [
     *         ...parent::topLayer(),
     *         // Add custom components
     *     ];
     * }
     */
}
