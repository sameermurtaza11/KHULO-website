<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\PricingEngine;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PriceController extends Controller
{
    public function __invoke(Request $request, PricingEngine $engine): JsonResponse
    {
        $product = Product::active()->where('slug', (string) $request->input('product'))->where('type', 'custom')->firstOrFail();

        $q = $engine->quote($product, self::input($request->all()));

        // Costs and margins never leave the server.
        return response()->json($engine->publicView($q));
    }

    /** Whitelist + normalise the configurator payload (absent keys fall back to the product defaults). */
    public static function input(array $d): array
    {
        $out = [];
        if (array_key_exists('size', $d)) {
            $out['size'] = $d['size'] === 'custom' ? 'custom' : (int) $d['size'];
        }
        if (array_key_exists('custom', $d)) {
            $c = (array) $d['custom'];
            $out['custom'] = ['length' => (int) ($c['length'] ?? 0), 'width' => (int) ($c['width'] ?? 0), 'height' => (int) ($c['height'] ?? 0)];
        }
        foreach (['material', 'qty'] as $k) {
            if (array_key_exists($k, $d)) {
                $out[$k] = (int) $d[$k];
            }
        }
        foreach (['print', 'finish'] as $k) {
            if (array_key_exists($k, $d)) {
                $out[$k] = (string) $d[$k];
            }
        }
        if (array_key_exists('addons', $d)) {
            $out['addons'] = array_values(array_filter((array) $d['addons'], 'is_string'));
        }
        if (array_key_exists('city', $d)) {
            $out['city'] = ! empty($d['city']) ? (string) $d['city'] : null;
        }
        if (array_key_exists('rush', $d)) {
            $out['rush'] = filter_var($d['rush'], FILTER_VALIDATE_BOOLEAN);
        }

        return $out;
    }
}
