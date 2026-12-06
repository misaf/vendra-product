<?php

declare(strict_types=1);

namespace Misaf\VendraProduct\Enums;

enum ProductReviewPolicyEnum: string
{
    case Create = 'create-product-review';
    case Delete = 'delete-product-review';
    case DeleteAny = 'delete-any-product-review';
    case Update = 'update-product-review';
    case View = 'view-product-review';
    case ViewAny = 'view-any-product-review';
}
