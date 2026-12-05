<?php

declare(strict_types=1);

namespace Misaf\VendraProduct\Filament\Clusters\Resources\Products\RelationManagers;

use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Misaf\VendraSupport\Filament\Forms\Components\IsActiveToggle;
use Misaf\VendraSupport\Filament\Tables\Columns\IsActiveIconColumn;

final class ProductReviewsRelationManager extends RelationManager
{
    protected static string $relationship = 'reviews';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('vendra-product::attributes.reviews');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('rating')
                ->label(__('vendra-product::attributes.review_rating'))
                ->integer()
                ->minValue(1)
                ->maxValue(5)
                ->required(),
            KeyValue::make('body')
                ->columnSpanFull()
                ->label(__('vendra-product::attributes.review_body'))
                ->keyLabel(__('vendra-product::attributes.review_locale'))
                ->valueLabel(__('vendra-product::attributes.review_body')),
            IsActiveToggle::make('published')->label(__('vendra-product::attributes.review_published')),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('rating')->label(__('vendra-product::attributes.review_rating'))->numeric(),
                IsActiveIconColumn::make('published')->label(__('vendra-product::attributes.review_published')),
            ])
            ->defaultSort('id', 'desc')
            ->headerActions([CreateAction::make()])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }
}
