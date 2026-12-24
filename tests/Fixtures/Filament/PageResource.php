<?php

namespace BrunosCode\FilamentLivePreview\Tests\Fixtures\Filament;

use BrunosCode\FilamentLivePreview\Schema\LivePreview;
use BrunosCode\FilamentLivePreview\Tests\Fixtures\Filament\Pages\EditPage;
use BrunosCode\FilamentLivePreview\Tests\Fixtures\Filament\Pages\ListPages;
use BrunosCode\FilamentLivePreview\Tests\Fixtures\Models\Page;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;

class PageResource extends Resource
{
    protected static ?string $model = Page::class;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            LivePreview::make()->renderer(PageRenderer::class),
            TextInput::make('title')->required()->rule('max:20'),
            FileUpload::make('image')->image(),
            RichEditor::make('body'),
        ]);
    }

    public static function getRelations(): array
    {
        return [SectionsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPages::route('/'),
            'edit' => EditPage::route('/{record}/edit'),
        ];
    }
}
