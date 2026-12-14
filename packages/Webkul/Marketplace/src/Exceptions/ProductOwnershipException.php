<?php

namespace Webkul\Marketplace\Exceptions;

use RuntimeException;

/**
 * Thrown when a product ownership change would break the single-owner
 * invariants (variant owned separately from its parent, unsupported product
 * type for a regular vendor, rejected vendor, ...).
 */
class ProductOwnershipException extends RuntimeException {}
