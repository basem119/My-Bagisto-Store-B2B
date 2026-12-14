<?php

namespace Webkul\Marketplace\Type;

use Webkul\Product\Type\Configurable;

/**
 * Bound over the core `Configurable` type in MarketplaceServiceProvider (the core
 * class is never edited). Only adds the Marketplace ownership check; see
 * EnforcesMarketplaceOwnership.
 */
class MarketplaceAwareConfigurable extends Configurable
{
    use EnforcesMarketplaceOwnership;
}