<?php

namespace Webkul\Marketplace\Type;

use Webkul\Product\Type\Virtual;

/**
 * Bound over the core `Virtual` type in MarketplaceServiceProvider (the core
 * class is never edited). Only adds the Marketplace ownership check; see
 * EnforcesMarketplaceOwnership.
 */
class MarketplaceAwareVirtual extends Virtual
{
    use EnforcesMarketplaceOwnership;
}