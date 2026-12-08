<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CommentResource\Pages\ManageComments;
use App\Models\Comment;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables\Actions\BulkAction;
use Filament\Tables\Actions\DeleteAction;
use Filament\Tables\Table;

class CommentResource extends Resource
{
    protected static ?string $model = Comment::class;

    protected static ?string $slug = 'feedback';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Form $form): Form
    {
        return $form->schema([Textarea::make('body')]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->actions([DeleteAction::make()])
            ->bulkActions([
                BulkAction::make('approve')->action(fn () => Comment::query()->update(['approved' => true])),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageComments::route('/')];
    }
}
