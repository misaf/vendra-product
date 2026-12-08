# Vendra Product

Tenant-aware product management for Vendra applications.

## Features

- Product categories
- Products
- Product prices per currency
- Optional per-product ordering for the featured storefront collection
- Optional compare-at prices and sale dates on price records
- A per-store product cap from the reseller's plan (`products_per_store`)
- Filament resources on the `admin` panel

## Requirements

PHP 8.4+ and Laravel 13, with Filament 5 for panel integration.
See [`composer.json`](composer.json) for dependency constraints.

Optional integrations

- `misaf/vendra-attribute` — enables reusable product attributes and values through the shared support resolver
- `misaf/vendra-currency` — enables management of the active currencies used by pricing forms and demo seeders
- `misaf/vendra-tagger` — enables assigning `product`-typed tags through the shared support resolver

## Installation

```bash
composer require misaf/vendra-product
php artisan vendor:publish --tag=vendra-product-migrations
php artisan migrate
```

Optional configuration and translations:

```bash
php artisan vendor:publish --tag=vendra-product-config
php artisan vendor:publish --tag=vendra-product-translations
```

The service provider and Filament plugin are auto-registered.

## Usage

Create a category and its products through the Filament Catalog resources.
Add prices for the currencies in which customers can buy them. An optional
featured position controls storefront collection order. With Vendra Attribute
and Tagger installed, the corresponding fields are available in the product form.

## Further reading

[Catalog examples, optional integrations, and regenerating images](docs/catalog-management.md)

## Development checks

From the Vendra monorepo root, run `php artisan test --parallel --compact --testsuite=vendra-product`.

## License

MIT. See [LICENSE](LICENSE).
