<?php

declare(strict_types=1);

namespace Misaf\VendraProduct\Tests\Feature;

use Illuminate\Database\Eloquent\Relations\MorphToMany;
use LogicException;
use Misaf\VendraProduct\Database\Factories\ProductFactory;
use Misaf\VendraProduct\Models\Product;
use Misaf\VendraSupport\Capabilities\NullTagResolver;
use Misaf\VendraSupport\Capabilities\TagIntegration;
use Misaf\VendraSupport\Contracts\TagResolver;
use Misaf\VendraSupport\Support\TagRelationship;

it('keeps product tags unavailable without a tag provider', function (): void {
    app()->instance(TagResolver::class, new NullTagResolver);

    expect(fn (): MorphToMany => (new Product)->tags())
        ->toThrow(LogicException::class, 'Install a tag provider to use tags.');
});

it('builds a typed polymorphic tag relation through the support contract', function (): void {
    $resolver = $this->mock(TagResolver::class);
    $resolver->shouldReceive('available')->andReturnTrue();
    $resolver->shouldReceive('relationship')->andReturn(new TagRelationship(ProductTestTag::class));

    $relation = (new Product)->tags();

    expect($relation->getRelated())->toBeInstanceOf(ProductTestTag::class)
        ->and($relation->getTable())->toBe('taggables')
        ->and($relation->getForeignPivotKeyName())->toBe('taggable_id')
        ->and($relation->getRelatedPivotKeyName())->toBe('tag_id')
        ->and($relation->toBase()->wheres)->toContainEqual([
            'type' => 'Basic',
            'column' => 'tags.type',
            'operator' => '=',
            'value' => Product::TAG_TYPE,
            'boolean' => 'and',
        ]);
});

it('syncs a single tag name', function (): void {
    makeCurrentTestTenant();

    $product = ProductFactory::new()->create();

    $product->syncTags('Summer');

    expect($product->tags()->count())->toBe(1)
        ->and($product->tags()->first()?->getAttribute('name'))->toBe('Summer');
})->skip(fn (): bool => ! TagIntegration::isAvailable(), 'no tag provider is installed');

it('keeps product tags unavailable when no tag resolver is registered', function (): void {
    app()->offsetUnset(TagResolver::class);

    expect(TagIntegration::isAvailable())->toBeFalse()
        ->and(fn (): MorphToMany => (new Product)->tags())
        ->toThrow(LogicException::class, 'Install a tag provider to use tags.');
});
