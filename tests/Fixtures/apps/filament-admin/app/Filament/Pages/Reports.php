<?php

namespace App\Filament\Pages;

use App\Filament\Actions\ExportActions;
use App\Models\Post;
use Filament\Actions\Action;
use Filament\Pages\Page;

class Reports extends Page
{
    protected function getHeaderActions(): array
    {
        return [
            Action::make('purge')->action(fn () => Post::query()->delete()),
            ...ExportActions::make(),
        ];
    }
}
