<?php

declare(strict_types=1);

namespace Misaf\VendraProduct\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Config;
use LogicException;
use Misaf\VendraMultimedia\Concerns\HasDefaultMediaConversions;
use Misaf\VendraMultimedia\Support\ResponsiveImageWidths;
use Misaf\VendraMultimedia\Support\StorefrontImageVariants;
use Misaf\VendraProduct\Database\Factories\ProductFactory;
use Misaf\VendraProduct\Observers\ProductLifecycleObserver;
use Misaf\VendraProduct\Observers\ProductObserver;
use Misaf\VendraSupport\Capabilities\AttributeIntegration;
use Misaf\VendraSupport\Capabilities\HasOptionalTags;
use Misaf\VendraSupport\Contracts\ShouldLogActivity;
use Misaf\VendraSupport\Tenancy\BelongsToTenant;
use Spatie\EloquentSortable\Sortable;
use Spatie\EloquentSortable\SortableTrait;
use Spatie\Image\Enums\Constraint;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Sluggable\HasTranslatableSlug;
use Spatie\Sluggable\SlugOptions;
use Spatie\Translatable\HasTranslations;

/**
 * @property int $id
 * @property int $tenant_id
 * @property int $product_category_id
 * @property array<string, string> $name
 * @property array<string, string> $description
 * @property array<string, string> $slug
 * @property string $token
 * @property int $quantity
 * @property int $stock_threshold
 * @property bool $in_stock
 * @property int $position
 * @property int|null $featured_rank
 * @property bool $available_soon
 * @property Carbon|null $availability_date
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property Carbon|null $deleted_at
 * @property-read int|null $published_reviews_count
 * @property-read float|string|null $published_reviews_avg_rating
 */
#[Fillable(['product_category_id', 'name', 'description', 'slug', 'quantity', 'stock_threshold', 'in_stock', 'position', 'featured_rank', 'available_soon', 'availability_date'])]
#[Hidden(['tenant_id'])]
#[ObservedBy([ProductObserver::class, ProductLifecycleObserver::class])]
#[UseFactory(ProductFactory::class)]
final class Product extends Model implements HasMedia, ShouldLogActivity, Sortable
{
    use BelongsToTenant;
    use HasDefaultMediaConversions, InteractsWithMedia {
        HasDefaultMediaConversions::registerMediaConversions insteadof InteractsWithMedia;
        HasDefaultMediaConversions::registerMediaConversions as private registerDefaultMediaConversions;
    }

    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    use HasOptionalTags;
    use HasTranslatableSlug;
    use HasTranslations;
    use SoftDeletes;
    use SortableTrait;

    public const string TAG_TYPE = 'product';

    public const string MEDIA_COLLECTION = 'products';

    /**
     * @var list<string>
     */
    public array $translatable = ['name', 'description', 'slug'];

    /**
     * Pin the sortable behavior regardless of the global config.
     *
     * @var array{order_column_name: string, sort_when_creating: bool}
     */
    public array $sortable = [
        'order_column_name' => 'position',
        'sort_when_creating' => true,
    ];

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->registerDefaultMediaConversions($media);

        $this->addMediaConversion(StorefrontImageVariants::COUNTER_DISPLAY)
            ->performOnCollections(self::MEDIA_COLLECTION)
            ->withResponsiveImages()
            ->withWidthCalculator(new ResponsiveImageWidths([2400]))
            ->width(2400, [Constraint::PreserveAspectRatio, Constraint::DoNotUpsize])
            ->format('webp');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'tenant_id' => 'integer',
            'product_category_id' => 'integer',
            'name' => 'array',
            'description' => 'array',
            'slug' => 'array',
            'token' => 'string',
            'quantity' => 'integer',
            'stock_threshold' => 'integer',
            'in_stock' => 'boolean',
            'position' => 'integer',
            'featured_rank' => 'integer',
            'available_soon' => 'boolean',
            'availability_date' => 'datetime',
        ];
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    #[Scope]
    protected function inActiveCategory(Builder $query): Builder
    {
        return $query->whereHas('productCategory', fn (Builder $query): Builder => $query->active());
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    #[Scope]
    protected function inStock(Builder $query): Builder
    {
        return $query->where('in_stock', true);
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    #[Scope]
    protected function outOfStock(Builder $query): Builder
    {
        return $query->where('in_stock', false);
    }

    protected static function booted(): void
    {
        self::creating(function (self $product): void {
            $product->token = self::generateToken();
        });
    }

    public function detachStaleAttributeValueSelections(): void
    {
        if (AttributeIntegration::valueModel() === null) {
            return;
        }

        $selectedAttributeValues = $this->selectedAttributeValues();

        $staleAttributeValueIds = $selectedAttributeValues
            ->where(function (Builder $query): void {
                $query
                    ->where('attributable_type', '!=', (new ProductCategory)->getMorphClass())
                    ->orWhere('attributable_id', '!=', $this->product_category_id);
            })
            ->pluck($selectedAttributeValues->getRelated()->getQualifiedKeyName());

        if ($staleAttributeValueIds->isNotEmpty()) {
            $this->selectedAttributeValues()->detach($staleAttributeValueIds->all());
        }
    }

    private static function generateToken(): string
    {
        $tokenCharacters = self::tokenCharacters();
        $tokenLength = self::tokenLength();
        $maxIndex = mb_strlen($tokenCharacters) - 1;

        for ($attempt = 0; $attempt < 10; $attempt++) {
            $token = '';

            for ($i = 0; $i < $tokenLength; $i++) {
                $token .= $tokenCharacters[random_int(0, $maxIndex)];
            }

            if (! self::withTrashed()->where('token', $token)->exists()) {
                return $token;
            }
        }

        return $token;
    }

    private static function tokenCharacters(): string
    {
        $tokenCharacters = Config::string('vendra-product.token_generator_characters', '123456789');

        return $tokenCharacters === '' ? '123456789' : $tokenCharacters;
    }

    private static function tokenLength(): int
    {
        return max(Config::integer('vendra-product.token_generator_length', 9), 9);
    }

    /**
     * @return BelongsTo<ProductCategory, $this>
     */
    public function productCategory(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class);
    }

    /** @return HasMany<ProductReview, $this> */
    public function reviews(): HasMany
    {
        return $this->hasMany(ProductReview::class);
    }

    /** @return HasMany<ProductReview, $this> */
    public function publishedReviews(): HasMany
    {
        return $this->reviews()->published();
    }

    /**
     * @return HasMany<ProductPrice, $this>
     */
    public function productPrices(): HasMany
    {
        return $this->hasMany(ProductPrice::class);
    }

    /**
     * @return HasOne<ProductPrice, $this>
     */
    public function latestProductPrice(): HasOne
    {
        return $this->hasOne(ProductPrice::class)->latestOfMany();
    }

    /**
     * @return HasOne<ProductPrice, $this>
     */
    public function oldestProductPrice(): HasOne
    {
        return $this->hasOne(ProductPrice::class)->oldestOfMany();
    }

    /**
     * @return MorphMany<Media, $this>
     */
    public function multimedia(): MorphMany
    {
        return $this->media();
    }

    /**
     * Get the attribute values inherited from the product's category.
     *
     * @return HasMany<Model, $this>
     */
    public function attributeValues(): HasMany
    {
        $attributeValueModel = AttributeIntegration::valueModel();

        throw_if($attributeValueModel === null, LogicException::class, 'Install misaf/vendra-attribute to use product attribute values.');

        return $this
            ->hasMany($attributeValueModel, 'attributable_id', 'product_category_id')
            ->where('attributable_type', (new ProductCategory)->getMorphClass());
    }

    /**
     * @return MorphToMany<Model, $this>
     */
    public function selectedAttributeValues(): MorphToMany
    {
        $attributeValueModel = AttributeIntegration::valueModel();

        throw_if($attributeValueModel === null, LogicException::class, 'Install misaf/vendra-attribute to use product attribute values.');

        return $this
            ->morphToMany(
                $attributeValueModel,
                'selectable',
                'attribute_value_selections',
                relatedPivotKey: 'attribute_value_id',
            )
            ->withTimestamps();
    }

    protected function tagType(): string
    {
        return self::TAG_TYPE;
    }

    public function getSlugOptions(): SlugOptions
    {
        return SlugOptions::create()
            ->generateSlugsFrom('name')
            ->saveSlugsTo('slug')
            ->preventOverwrite();
    }
}
