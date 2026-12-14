<?php

namespace Webkul\Marketplace\Type;

use Webkul\Product\Type\Simple;

/**
 * Bound over the core `Simple` type in MarketplaceServiceProvider (the core
 * class is never edited). Only adds the Marketplace ownership check; see
 * EnforcesMarketplaceOwnership.
 */
class MarketplaceAwareSimple extends Simple
{
    use EnforcesMarketplaceOwnership;
}