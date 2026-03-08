<?php

declare(strict_types=1);

namespace TypeId\WordPress;

use TypeId\WordPress\PostMeta\TypeIdPostMeta;
use TypeId\WordPress\WooCommerce\TypeIdOrderId;

/**
 * WordPress plugin bootstrap for TypeID.
 *
 * Usage in your plugin file:
 *   TypeIdPlugin::init([
 *       'post'    => 'post',
 *       'page'    => 'page',
 *       'product' => 'prod',
 *   ]);
 *
 * With WooCommerce:
 *   TypeIdPlugin::initWooCommerce('order');
 */
final class TypeIdPlugin
{
    /**
     * Register TypeID auto-assignment for post types.
     *
     * @param array<string, string> $postTypePrefixes Map of post_type => typeid_prefix
     * @param string $metaKey Meta key to store the TypeID
     */
    public static function init(array $postTypePrefixes, string $metaKey = '_typeid'): void
    {
        foreach ($postTypePrefixes as $postType => $prefix) {
            TypeIdPostMeta::register($postType, $prefix, $metaKey);
        }
    }

    /**
     * Register TypeID for WooCommerce orders.
     */
    public static function initWooCommerce(string $prefix = 'order'): void
    {
        TypeIdOrderId::register($prefix);
    }
}
