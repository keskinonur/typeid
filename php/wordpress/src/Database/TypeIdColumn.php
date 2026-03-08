<?php

declare(strict_types=1);

namespace TypeId\WordPress\Database;

use TypeId\TypeId;

/**
 * Helpers for custom WordPress database tables with TypeID columns.
 *
 * Usage:
 *   // In your plugin activation hook:
 *   TypeIdColumn::createTable('my_records', [
 *       'name varchar(255) NOT NULL',
 *       'email varchar(255) NOT NULL',
 *   ]);
 *
 *   // Insert with auto-generated TypeID:
 *   $typeId = TypeIdColumn::insert('my_records', 'rec', ['name' => 'John', 'email' => 'john@example.com']);
 */
final class TypeIdColumn
{
    /**
     * Generate CREATE TABLE SQL with a TypeID column.
     *
     * @param string $tableName Table name (without prefix)
     * @param list<string> $additionalColumns Additional column definitions
     * @param string $columnName TypeID column name
     */
    public static function createTable(
        string $tableName,
        array $additionalColumns = [],
        string $columnName = 'typeid',
    ): void {
        global $wpdb;

        $charsetCollate = $wpdb->get_charset_collate();
        $fullTableName = $wpdb->prefix . $tableName;

        $cols = implode(",\n            ", $additionalColumns);
        $extraCols = $cols !== '' ? $cols . ',' : '';

        $sql = "CREATE TABLE {$fullTableName} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            {$columnName} varchar(90) NOT NULL,
            {$extraCols}
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY {$columnName} ({$columnName})
        ) {$charsetCollate};";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);
    }

    /**
     * Insert a row with an auto-generated TypeID.
     *
     * @param string $tableName Table name (without prefix)
     * @param string $prefix TypeID prefix
     * @param array<string, mixed> $data Additional column data
     * @param string $columnName TypeID column name
     * @return string The generated TypeID string
     */
    public static function insert(
        string $tableName,
        string $prefix,
        array $data = [],
        string $columnName = 'typeid',
    ): string {
        global $wpdb;

        $typeId = TypeId::generate($prefix);
        $data[$columnName] = $typeId->toString();

        $wpdb->insert($wpdb->prefix . $tableName, $data);

        return $typeId->toString();
    }

    /**
     * Find a row by TypeID.
     *
     * @return object|null The row or null
     */
    public static function findByTypeId(
        string $tableName,
        string $typeIdString,
        string $columnName = 'typeid',
    ): ?object {
        global $wpdb;

        $fullTableName = $wpdb->prefix . $tableName;

        return $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM {$fullTableName} WHERE {$columnName} = %s LIMIT 1",
                $typeIdString
            )
        );
    }
}
