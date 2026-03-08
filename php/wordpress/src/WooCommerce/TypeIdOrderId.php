<?php

declare(strict_types=1);

namespace TypeId\WordPress\WooCommerce;

use TypeId\TypeId;
use TypeId\TypeIdInterface;

/**
 * Assign TypeIDs to WooCommerce orders.
 *
 * Usage:
 *   TypeIdOrderId::register('order');
 *
 * Then:
 *   $typeId = TypeIdOrderId::get($orderId);
 *   $order = TypeIdOrderId::findOrder('order_01h455vb4pex5vsknk084sn02q');
 */
final class TypeIdOrderId
{
    private const META_KEY = '_typeid';

    /**
     * Register TypeID auto-assignment for new WooCommerce orders.
     */
    public static function register(string $prefix = 'order'): void
    {
        add_action('woocommerce_new_order', function (int $orderId) use ($prefix): void {
            $order = wc_get_order($orderId);
            if (!$order) {
                return;
            }

            $typeId = TypeId::generate($prefix);
            $order->update_meta_data(self::META_KEY, $typeId->toString());
            $order->save();
        });
    }

    /**
     * Get the TypeID for a WooCommerce order.
     */
    public static function get(int $orderId): ?TypeIdInterface
    {
        $order = wc_get_order($orderId);
        if (!$order) {
            return null;
        }

        $value = $order->get_meta(self::META_KEY, true);
        if (empty($value) || !is_string($value)) {
            return null;
        }

        return TypeId::parse($value);
    }

    /**
     * Find a WooCommerce order by its TypeID.
     *
     * @return \WC_Order|null
     */
    public static function findOrder(string $typeIdString): ?object
    {
        $orders = wc_get_orders([
            'meta_key' => self::META_KEY,
            'meta_value' => $typeIdString,
            'limit' => 1,
        ]);

        return !empty($orders) ? $orders[0] : null;
    }
}
