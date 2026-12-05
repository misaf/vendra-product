## Vendra Product

The `misaf/vendra-product` package owns products, product categories, and pricing and the Filament admin UI for products, categories, and prices.

### Translatable Persistence

- Making a persisted model field translatable is an explicit domain choice unless this package already requires it.
- Every field listed in a model's `$translatable` array must definitely use a JSON database column. Keep its model traits/casts, factories, validation, Filament locale UI, API serialization, and tests translation-aware.
- A field not listed in `$translatable` must use the appropriate scalar database type and must not use Spatie Translatable, translatable slug traits, locale switchers, translated callbacks, or translation-shaped array data.

### Vendra Transitive API Policy

- Treat a Vendra dependency intentionally exposed through the public API of a directly required Vendra platform package as part of the supported public contract of that package.
- Do not add a redundant direct Composer requirement solely because source code imports a type from that exposed dependency.
- Apply this only to Vendra platform packages listed under `require`; never extend it to `require-dev`, `suggest`, incidental implementation dependencies, or third-party packages. Removing or replacing an exposed dependency is a breaking change; keep `self.version` alignment across the Vendra package graph.

- Register every table whose migration calls `TenantSchema::addTenantColumn()` with `TenantTableRegistry` in this package's service provider, preserving configured table names and connections, so `vendra-tenant:enable {tenant}` can retrofit schemas migrated before tenancy was enabled.
- Creating a product counts against the store plan's `PlanLimit::ProductsPerStore`: the provider registers the `TenantUsageRegistry` counter, `ProductLifecycleObserver::creating` refuses a product past the limit on every path, `CreateProduct` shows the refusal as a notification, and `Actions\Concerns\DisablesAtProductLimit` disables `CreateProductPageAction` and `DuplicateProductTableAction` with the refusal as a tooltip at the cap. `ProductLifecycleObserver::created()` reports each add with `recordAdded()`.

- Keep product domain code inside `packages/vendra-product` using the `Misaf\VendraProduct` namespace.
- Use this package for models, migrations, factories, seeders, policies, permission enums, observers, Filament resources, translations, config, and package bootstrapping.
- Keep API Platform serialization and API routes in `misaf/vendra-product-api`.
- `Services\ProductPurchaseQuoter::quote()` owns purchase eligibility and catalog pricing (active category, stock, the newest price in the currency, since prices are append-only history) and returns a `Data\ProductPurchaseQuote` or an `Enums\ProductPurchaseRefusalEnum` case per request, loading products in one query. Checkout callers reuse it rather than re-deriving the rules; keep cart, order, and API types out of it.
- The product form stores an optional `featured_rank` independently of the catalog position. Duplicated products start with no featured rank.
- Price records can carry a compare-at amount in minor units and optional sale dates. A promotion is active when the compare-at amount exceeds the selling price and the current time falls in the start-inclusive, end-exclusive window. The selling price continues to drive purchase quotes.
- Take stock with `Actions\DeductProductStockAction` (locks products in id order, rechecks under the lock, all or nothing, throws `Exceptions\InsufficientProductStockException`, switches `in_stock` off with the last unit) and return it with `Actions\RestockProductsAction`. Never decrement `quantity` inline.
- Duplicate products only through `Actions\DuplicateProductAction`, which copies the record with unique copy names and slugs, prices, media, attribute selections, and tags in one transaction. `DuplicateProductTableAction` delegates to it; do not rebuild the copy in Filament hooks.
- Follow the concrete models and neighboring files in this package; do not apply translation, media, slug, sorting, or soft-delete patterns unless the affected model already uses them.
- Tenant awareness is owned by `misaf/vendra-support` via `Misaf\VendraSupport\Tenancy\TenantAwareness`, which derives purely from the bound `TenantResolver`. Installing a tenant provider (e.g. `misaf/vendra-tenant`) makes the app tenant-aware; without one the default null resolver keeps it disabled. The module defines no `tenant_aware` config.
- Keep the module tenant-agnostic: it must build and run with or without a tenant provider. Never reference a concrete provider such as `Misaf\VendraTenant` anywhere — models, migrations, factories, seeders, or fixtures. Let `BelongsToTenant` assign `tenant_id`; do not set it manually.
- Keep Filament resources thin by delegating forms to `Schemas/*Form.php` and tables to `Tables/*Table.php`.
- Because the package resources declare a `$cluster`, keep their complete resource trees under `src/Filament/Clusters/Resources/`, use the matching `Misaf\VendraProduct\Filament\Clusters\Resources` namespace, and keep plugin discovery aligned. Any future resource without a cluster must instead live under `src/Filament/Resources/`.
- Keep cluster resources ungrouped and assign `$navigationSort` from their package-specific `NavigationPriority` cases; never hardcode numeric resource sort values.
- Provide separate singular and plural resource labels in `en`, `de`, and `fa`: model labels use the singular key, while navigation and plural model labels use the plural key. Keep navigation labels at 24 characters or fewer.
- Follow Laravel comment style: document with PHPDoc (array shapes, generics, `@see`) and reserve inline comments for genuinely complex logic. Match the surrounding file and do not add comments that restate the code.
- Tag-consuming models must use `Misaf\VendraSupport\Capabilities\HasOptionalTags` as the single source of their `tags()` relationship and pivot metadata. Keep the package tag-agnostic: define a stable package-owned tag type, use `TagIntegration` for availability and UI integration, never import the concrete Vendra Tagger model/provider or define the relationship through Spatie `HasTags`, and keep Tagger in Composer `suggest` rather than `require`.
- Keep product tags isolated with `Product::TAG_TYPE` (`product`). Only render tag form/table components when `TagIntegration::isAvailable()` is true.
- Add or update Pest tests for policy coverage, config/navigation behavior, translation parity, model contracts, and user-visible Filament behavior.
- Keep tests purposeful and prevent unnecessary ones: cover behavior, contracts, and edge cases — not framework internals or trivially typed code. Do not duplicate coverage a focused test already proves, and do not add throwaway verification scripts when a test fits.
- Keep Pest architecture tests in `tests/ArchTest.php`: the `php`, `security`, and `laravel` presets plus a tenant-agnostic expectation, e.g. `arch()->expect('Misaf\VendraProduct')->not->toUse('Misaf\VendraTenant')`.

- Demo seeders declare their factory dependencies in `FACTORIES`; the shared base uses bundled fixtures when any declared factory is unavailable, including standalone Composer installs. Keep factories in development autoloading.

- `Support\ProductStockRestorer` binds `Misaf\VendraSupport\Contracts\StockRestorer`, supplies Product’s morph alias, and delegates restoration to `RestockProductsAction`. It preserves tenant scoping, restores soft-deleted products, and leaves `in_stock` unchanged. Product imports no Order or Order API types.

- Generate square category renditions and a 2400-pixel product rendition through the existing media-library conversions. Cap responsive widths at the converted image width.
