<?php

declare(strict_types=1);

namespace TypeId\WordPress\PostMeta;

use TypeId\Exception\TypeIdException;
use TypeId\TypeId;
use TypeId\TypeIdInterface;

/**
 * Auto-assign TypeIDs to WordPress posts via post meta.
 *
 * Usage:
 *   TypeIdPostMeta::register('post', 'post');
 *   TypeIdPostMeta::register('product', 'prod');
 *
 * Then retrieve:
 *   $typeId = TypeIdPostMeta::get($postId);
 */
final class TypeIdPostMeta
{
    /**
     * Register TypeID auto-assignment for a post type.
     */
    public static function register(string $postType, string $prefix, string $metaKey = '_typeid'): void
    {
        add_action('save_post_' . $postType, function (int $postId) use ($prefix, $metaKey): void {
            // Don't overwrite existing TypeID
            $existing = get_post_meta($postId, $metaKey, true);
            if (!empty($existing)) {
                return;
            }

            $typeId = TypeId::generate($prefix);
            update_post_meta($postId, $metaKey, $typeId->toString());
        });

        register_meta('post', $metaKey, [
            'type' => 'string',
            'single' => true,
            'show_in_rest' => true,
            'sanitize_callback' => function (string $value): string {
                try {
                    TypeId::parse($value);
                    return $value;
                } catch (TypeIdException) {
                    return '';
                }
            },
        ]);
    }

    /**
     * Get the TypeID for a post.
     */
    public static function get(int $postId, string $metaKey = '_typeid'): ?TypeIdInterface
    {
        $value = get_post_meta($postId, $metaKey, true);

        if (empty($value) || !is_string($value)) {
            return null;
        }

        return TypeId::parse($value);
    }

    /**
     * Find a post by its TypeID.
     *
     * @return int|null Post ID or null if not found
     */
    public static function findByTypeId(string $typeIdString, string $metaKey = '_typeid'): ?int
    {
        $posts = get_posts([
            'meta_key' => $metaKey,
            'meta_value' => $typeIdString,
            'posts_per_page' => 1,
            'post_type' => 'any',
            'post_status' => 'any',
            'fields' => 'ids',
        ]);

        return !empty($posts) ? (int) $posts[0] : null;
    }
}
