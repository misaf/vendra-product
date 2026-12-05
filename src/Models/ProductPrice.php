<?php

declare(strict_types=1);

namespace Misaf\VendraProduct\Models;

use Cknow\Money\Casts\MoneyIntegerCast;
use Cknow\Money\Money;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Number;
use Illuminate\Support\Str;
use Misaf\VendraProduct\Database\Factories\ProductPriceFactory;
use Misaf\VendraSupport\Capabilities\CurrencyIntegration;
use Misaf\VendraSupport\Contracts\ShouldLogActivity;
use Money\Currency;
use Money\Exception\UnknownCurrencyException;
use Throwable;
use Znck\Eloquent\Relations;
use Znck\Eloquent\Traits\BelongsToThrough;

/**
 * @property int $id
 * @property int $product_id
 * @property string $currency_code
 * @property Money $price
 * @property int|null $compare_at_minor_amount
 * @property Carbon|null $sale_starts_at
 * @property Carbon|null $sale_ends_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property Carbon|null $deleted_at
 */
#[Fillable(['product_id', 'currency_code', 'price', 'compare_at_minor_amount', 'sale_starts_at', 'sale_ends_at'])]
#[UseFactory(ProductPriceFactory::class)]
final class ProductPrice extends Model implements ShouldLogActivity
{
    use BelongsToThrough;

    /** @use HasFactory<ProductPriceFactory> */
    use HasFactory;

    use SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'product_id' => 'integer',
            'currency_code' => 'string',
            'price' => MoneyIntegerCast::class.':currency_code',
            'compare_at_minor_amount' => 'integer',
            'sale_starts_at' => 'datetime',
            'sale_ends_at' => 'datetime',
        ];
    }

    public function hasActivePromotion(): bool
    {
        $now = now();

        return $this->compare_at_minor_amount !== null
            && $this->compare_at_minor_amount > (int) $this->price->getAmount()
            && ($this->sale_starts_at === null || $this->sale_starts_at->lessThanOrEqualTo($now))
            && ($this->sale_ends_at === null || $this->sale_ends_at->greaterThan($now));
    }

    public static function defaultCurrencyCode(): string
    {
        $defaultCurrencyCode = Str::upper(CurrencyIntegration::defaultCode());

        if (self::supportsCurrencyCode($defaultCurrencyCode)) {
            return $defaultCurrencyCode;
        }

        $configuredCurrencyCode = Str::upper(Config::string('app.currency', 'USD'));

        return self::supportsCurrencyCode($configuredCurrencyCode) ? $configuredCurrencyCode : 'USD';
    }

    /**
     * @return array<string, string>
     */
    public static function currencyOptions(): array
    {
        $options = [];

        foreach (CurrencyIntegration::options() as $currencyCode => $label) {
            $currencyCode = Str::upper($currencyCode);

            if (self::supportsCurrencyCode($currencyCode)) {
                $options[$currencyCode] = $label;
            }
        }

        if ($options !== []) {
            return $options;
        }

        $defaultCurrencyCode = self::defaultCurrencyCode();

        return [$defaultCurrencyCode => $defaultCurrencyCode];
    }

    /**
     * Get the minor units per major unit, such as 100 for USD, or 1 if unknown.
     */
    public static function minorUnitsPerMajorUnit(string $currencyCode): int
    {
        $currencyCode = Str::upper($currencyCode);

        if ($currencyCode === '') {
            return 1;
        }

        try {
            return 10 ** Money::getCurrencies()->subunitFor(new Currency($currencyCode));
        } catch (Throwable) {
            return 1;
        }
    }

    public static function toMinorUnits(string $currencyCode, float|int|string $amount): int
    {
        return (int) round((float) $amount * self::minorUnitsPerMajorUnit($currencyCode));
    }

    public static function toMajorUnits(string $currencyCode, int $minorUnits): float|int
    {
        $factor = self::minorUnitsPerMajorUnit($currencyCode);

        return $factor === 1 ? $minorUnits : $minorUnits / $factor;
    }

    public static function supportsCurrencyCode(string $currencyCode): bool
    {
        try {
            return Money::isValidCurrency(Str::upper($currencyCode));
        } catch (Throwable) {
            return false;
        }
    }

    public function formattedPrice(): string
    {
        try {
            Money::getCurrencies()->subunitFor($this->price->getCurrency());

            return $this->price->format();
        } catch (UnknownCurrencyException) {
            return Number::format((int) $this->price->getAmount(), locale: 'en').' '.$this->currency_code;
        }
    }

    /**
     * @return Attribute<string, string>
     */
    protected function currencyCode(): Attribute
    {
        return Attribute::make(
            set: fn (string $value): string => Str::upper($value),
        );
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * @return Relations\BelongsToThrough<ProductCategory, $this>
     */
    public function productCategory(): Relations\BelongsToThrough
    {
        return $this->belongsToThrough(ProductCategory::class, Product::class);
    }
}
