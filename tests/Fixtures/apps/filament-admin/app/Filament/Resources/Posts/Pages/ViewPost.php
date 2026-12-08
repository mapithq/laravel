<?php

namespace App\Filament\Resources\Posts\Pages;

use App\Filament\Resources\Posts\PostResource;
use App\Services\PublishingService;
use Filament\Actions\Action;
use Filament\Resources\Pages\ViewRecord;

class ViewPost extends ViewRecord
{
    protected static string $resource = PostResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('republish')->action(fn () => $this->republish()),
        ];
    }

    private function republish(): void
    {
        app(PublishingService::class)->publish($this->getRecord());
    }
}
