<?php

declare(strict_types=1);

use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use LaraZeus\SpatieTranslatable\SpatieTranslatablePlugin;
use Misaf\VendraProduct\Database\Factories\ProductFactory;
use Misaf\VendraProduct\Filament\Clusters\Resources\Products\Pages\EditProduct;
use Misaf\VendraProduct\Filament\Clusters\Resources\Products\RelationManagers\ProductReviewsRelationManager;

use function Pest\Livewire\livewire;

it('lets store administrators publish reviews from the product editor', function (): void {
    setUpFilamentAdminTestContext();
    Filament::getPanel('admin')->plugin(SpatieTranslatablePlugin::make()->defaultLocales(['en', 'de']));
    $product = ProductFactory::new()->create();

    $page = livewire(EditProduct::class, ['record' => $product->getKey()])->assertOk();
    expect($page->instance()->getRelationManagers())->toContain(ProductReviewsRelationManager::class);

    $review = $product->reviews()->create(['rating' => 2, 'published' => false]);
    livewire(ProductReviewsRelationManager::class, [
        'ownerRecord' => $product,
        'pageClass' => EditProduct::class,
    ])->callAction(TestAction::make('edit')->table($review), data: [
        'rating' => 4,
        'body' => ['en' => 'Updated review'],
        'published' => true,
    ])->assertHasNoActionErrors();

    $review->refresh();
    expect($review->published)->toBeTrue()
        ->and($review->rating)->toBe(4)
        ->and($review->body)->toBe(['en' => 'Updated review']);
});
