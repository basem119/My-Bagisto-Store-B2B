<?php

namespace Webkul\Marketplace\Enums;

/**
 * Distinguishes the single Platform vendor (centrally managed Bagisto
 * products) from regular Marketplace vendors.
 */
enum VendorType: string
{
    /**
     * The one Platform vendor. It has no members, no vendor portal, no
     * status lifecycle and never takes a commission split: it represents
     * products the platform itself manages in Bagisto.
     */
    case SYSTEM = 'system';

    case REGULAR = 'regular';
}
