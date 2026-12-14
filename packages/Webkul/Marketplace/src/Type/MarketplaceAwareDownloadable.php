<?php

namespace Webkul\Marketplace\Type;

use Webkul\Product\Type\Downloadable;

/**
 * Bound over the core `Downloadable` type in MarketplaceServiceProvider (the core
 * class is never edited). Only adds the Marketplace ownership check; see
 * EnforcesMarketplaceOwnership.
 */
class MarketplaceAwareDownloadable extends Downloadable
{
    use EnforcesMarketplaceOwnership;
}