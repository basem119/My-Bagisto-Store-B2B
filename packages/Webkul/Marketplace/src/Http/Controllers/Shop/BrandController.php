<?php

namespace Webkul\Marketplace\Http\Controllers\Shop;

use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Webkul\Marketplace\Support\Brand;

class BrandController extends Controller
{
    /**
     * Web app manifest: BagHub name, colours and the 192/512 px app icons.
     */
    public function manifest(): JsonResponse
    {
        return response()
            ->json(Brand::manifest(), 200, ['Content-Type' => 'application/manifest+json'], JSON_UNESCAPED_SLASHES)
            ->setPublic()
            ->setMaxAge(86400);
    }
}
