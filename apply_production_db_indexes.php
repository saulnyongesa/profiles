<?php
/**
 * Safe, Non-Blocking Production Database Indexing Runner
 *
 * Usage:
 *   php apply_production_db_indexes.php
 *
 * Safe to execute on live production: uses InnoDB Online DDL (ALGORITHM=INPLACE, LOCK=NONE).
 * Fully idempotent: safely skips any index that already exists.
 */

if ( php_sapi_name() !== 'cli' && ! defined( 'WP_CLI' ) ) {
    die( "Access denied. Please run this script via CLI.\n" );
}

require_once __DIR__ . '/wp-load.php';

global $wpdb;

echo "=================================================================\n";
echo "STAFF PROFILES WEBSITE - PRODUCTION DATABASE INDEXING RUNNER\n";
echo "Target Host: " . home_url() . "\n";
echo "Database:    " . DB_NAME . "\n";
echo "Timestamp:   " . date( 'Y-m-d H:i:s' ) . "\n";
echo "=================================================================\n\n";

$indexes_to_apply = array(
    // 1. wp_staff_publications
    array(
        'table'   => $wpdb->prefix . 'staff_publications',
        'name'    => 'idx_pub_post_year',
        'columns' => '(post_id, pub_year)',
        'desc'    => 'Covers WHERE post_id = %d ORDER BY pub_year DESC (Profile view)',
    ),
    array(
        'table'   => $wpdb->prefix . 'staff_publications',
        'name'    => 'idx_pub_bib_key',
        'columns' => '(bib_key, post_id)',
        'desc'    => 'Deduplication during BibTeX imports and single-item updates',
    ),
    array(
        'table'   => $wpdb->prefix . 'staff_publications',
        'name'    => 'idx_pub_doi',
        'columns' => '(doi(100))',
        'desc'    => 'Fast lookup for DOIs and citations',
    ),
    array(
        'table'   => $wpdb->prefix . 'staff_publications',
        'name'    => 'idx_pub_year',
        'columns' => '(pub_year)',
        'desc'    => 'Year-based filtering and publication statistics',
    ),

    // 2. wp_postmeta
    array(
        'table'   => $wpdb->postmeta,
        'name'    => 'idx_meta_key_val_post',
        'columns' => '(meta_key(50), meta_value(100), post_id)',
        'desc'    => 'Directory search across department/position/email and email uniqueness',
    ),
    array(
        'table'   => $wpdb->postmeta,
        'name'    => 'idx_post_id_meta_key',
        'columns' => '(post_id, meta_key(100))',
        'desc'    => 'Accelerates batch get_post_meta and update_post_meta for profiles',
    ),

    // 3. wp_posts
    array(
        'table'   => $wpdb->posts,
        'name'    => 'idx_staff_type_status_title',
        'columns' => '(post_type, post_status, post_title(50))',
        'desc'    => 'Eliminates filesort on directory (page-profiles.php) and homepage grid',
    ),
    array(
        'table'   => $wpdb->posts,
        'name'    => 'idx_staff_type_status_name',
        'columns' => '(post_type, post_status, post_name(100))',
        'desc'    => 'Accelerates institutional email slug resolution (/{slug}/)',
    ),
);

$applied_count = 0;
$skipped_count = 0;
$failed_count  = 0;

foreach ( $indexes_to_apply as $idx_def ) {
    $table   = $idx_def['table'];
    $name    = $idx_def['name'];
    $columns = $idx_def['columns'];
    $desc    = $idx_def['desc'];

    $table_exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) );
    if ( ! $table_exists ) {
        echo "[SKIP] Table $table does not exist yet.\n";
        $skipped_count++;
        continue;
    }

    $existing = $wpdb->get_results( $wpdb->prepare( "SHOW INDEX FROM `{$table}` WHERE Key_name = %s", $name ) );
    if ( ! empty( $existing ) ) {
        echo "[OK]   Index `$name` on `$table` already exists. (Skipped)\n";
        $skipped_count++;
        continue;
    }

    echo "[RUN]  Creating `$name` on `$table` $columns...\n";
    echo "       Purpose: $desc\n";

    $start_time = microtime( true );
    $sql        = "ALTER TABLE `{$table}` ADD INDEX `{$name}` {$columns}, ALGORITHM=INPLACE, LOCK=NONE";
    $result     = $wpdb->query( $sql );

    if ( false === $result && ! empty( $wpdb->last_error ) ) {
        echo "       Notice: Retrying with standard algorithm...\n";
        $sql_fallback = "ALTER TABLE `{$table}` ADD INDEX `{$name}` {$columns}";
        $result       = $wpdb->query( $sql_fallback );
    }

    $elapsed = round( ( microtime( true ) - $start_time ) * 1000, 2 );

    if ( false !== $result ) {
        echo "       Success in {$elapsed}ms.\n\n";
        $applied_count++;
    } else {
        echo "       ERROR: " . $wpdb->last_error . "\n\n";
        $failed_count++;
    }
}

echo "=================================================================\n";
echo "SUMMARY: Applied: $applied_count | Already Present: $skipped_count | Failed: $failed_count\n";
echo "=================================================================\n";
