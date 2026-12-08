<?php

namespace App\Filament\Actions;

use App\Models\Post;
use Filament\Actions\Action;

class ExportActions
{
    public static function make(): array
    {
        return [
            Action::make('export')->action(fn () => Post::query()->update(['exported' => true])),
        ];
    }
}
