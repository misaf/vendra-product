<?php

declare(strict_types=1);

namespace Misaf\VendraProduct\Filament\Clusters\Resources\ProductPrices\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\RawJs;
use Livewire\Component as Livewire;
use Misaf\VendraProduct\Models\ProductPrice;

final class ProductPriceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('currency_code')
                    ->afterStateUpdated(fn (Livewire $livewire) => $livewire->validateOnly('data.currency_code'))
                    ->columnSpanFull()
                    ->default(fn (): string => ProductPrice::defaultCurrencyCode())
                    ->label(__('vendra-product::attributes.currency'))
                    ->live()
                    ->native(false)
                    ->options(fn (): array => ProductPrice::currencyOptions())
                    ->preload()
                    ->required()
                    ->searchable(),

                TextInput::make('price')
                    ->afterStateUpdated(fn (Livewire $livewire) => $livewire->validateOnly('data.price'))
                    ->autofocus()
                    ->columnSpanFull()
                    ->label(__('vendra-product::attributes.price'))
                    ->live(onBlur: true)
                    ->mask(RawJs::make('$money($input)'))
                    ->numeric()
                    ->required()
                    ->stripCharacters(','),

                TextInput::make('compare_at_minor_amount')
                    ->columnSpanFull()
                    ->label(__('vendra-product::attributes.compare_at_minor_amount'))
                    ->integer()
                    ->minValue(1)
                    ->requiredWith(['sale_starts_at', 'sale_ends_at']),

                DateTimePicker::make('sale_starts_at')
                    ->label(__('vendra-product::attributes.sale_starts_at')),

                DateTimePicker::make('sale_ends_at')
                    ->label(__('vendra-product::attributes.sale_ends_at'))
                    ->after(fn (Get $get): ?string => filled($get('sale_starts_at')) ? 'sale_starts_at' : null),
            ]);
    }
}
