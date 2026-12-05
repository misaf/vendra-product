<?php

declare(strict_types=1);

use Misaf\VendraProduct\Actions\DuplicateProductAction;
use Misaf\VendraProduct\Database\Factories\ProductFactory;
use Misaf\VendraProduct\Models\Product;
use Misaf\VendraProduct\Models\ProductPrice;

beforeEach(function (): void {
    makeCurrentTestTenant();
});

it('duplicates a product with a copy suffix through the domain action', function (): void {
    $product = ProductFactory::new()->create([
        'name' => ['en' => 'T-Shirt', 'de' => 'T-Shirt'],
        'slug' => ['en' => 't-shirt', 'de' => 't-shirt'],
        'featured_rank' => 5,
    ]);

    $product->productPrices()->create([
        'currency_code' => ProductPrice::defaultCurrencyCode(),
        'price' => 1500,
        'compare_at_minor_amount' => 2000,
        'sale_starts_at' => '2026-01-01 09:00:00',
        'sale_ends_at' => '2026-01-15 18:00:00',
    ]);

    $duplicate = resolve(DuplicateProductAction::class)->execute($product);

    expect($duplicate)->toBeInstanceOf(Product::class)
        ->and($duplicate->getKey())->not->toBe($product->getKey())
        ->and($duplicate->getTranslations('name'))->toBe([
            'en' => 'T-Shirt Copy',
            'de' => 'T-Shirt Copy',
        ])
        ->and($duplicate->getTranslations('slug'))->toBe([
            'en' => 't-shirt-copy',
            'de' => 't-shirt-copy',
        ])
        ->and($duplicate->token)->not->toBe($product->token)
        ->and($duplicate->featured_rank)->toBeNull();

    $duplicatePrice = $duplicate->productPrices()->sole();

    expect((int) $duplicatePrice->price->getAmount())->toBe(1500)
        ->and($duplicatePrice->compare_at_minor_amount)->toBe(2000)
        ->and($duplicatePrice->sale_starts_at?->toDateTimeString())->toBe('2026-01-01 09:00:00')
        ->and($duplicatePrice->sale_ends_at?->toDateTimeString())->toBe('2026-01-15 18:00:00');
});

it('increments the suffix when a previous duplicate exists', function (): void {
    $product = ProductFactory::new()->create([
        'name' => ['en' => 'T-Shirt', 'de' => 'T-Shirt'],
        'slug' => ['en' => 't-shirt', 'de' => 't-shirt'],
    ]);

    resolve(DuplicateProductAction::class)->execute($product);
    $second = resolve(DuplicateProductAction::class)->execute($product);

    expect($second->getTranslations('name'))->toBe([
        'en' => 'T-Shirt Copy 2',
        'de' => 'T-Shirt Copy 2',
    ])
        ->and($second->getTranslations('slug'))->toBe([
            'en' => 't-shirt-copy-2',
            'de' => 't-shirt-copy-2',
        ]);
});

it('leaves the original prices untouched', function (): void {
    $product = ProductFactory::new()->create();

    $product->productPrices()->create([
        'currency_code' => ProductPrice::defaultCurrencyCode(),
        'price' => 1000,
    ]);

    resolve(DuplicateProductAction::class)->execute($product);

    expect($product->refresh()->productPrices()->count())->toBe(1);
});
