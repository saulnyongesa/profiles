-- =============================================================================
-- STAFF PROFILES WEBSITE - PRODUCTION DATABASE INDEXING
-- Engine: InnoDB (Online DDL: ALGORITHM=INPLACE, LOCK=NONE)
-- Non-blocking: Reads and writes continue unimpeded during index creation.
-- Note: Replace `wp_` if you use a custom WordPress $table_prefix.
-- =============================================================================

-- 1. Table: wp_staff_publications
-- Covers primary profile view query: WHERE post_id = %d ORDER BY pub_year DESC
ALTER TABLE wp_staff_publications
    ADD INDEX idx_pub_post_year (post_id, pub_year), ALGORITHM=INPLACE, LOCK=NONE;

-- Fast deduplication during BibTeX imports and manual entry
ALTER TABLE wp_staff_publications
    ADD INDEX idx_pub_bib_key (bib_key, post_id), ALGORITHM=INPLACE, LOCK=NONE;

-- Fast DOI lookups and year-based filtering
ALTER TABLE wp_staff_publications
    ADD INDEX idx_pub_doi (doi(100)), ALGORITHM=INPLACE, LOCK=NONE;

ALTER TABLE wp_staff_publications
    ADD INDEX idx_pub_year (pub_year), ALGORITHM=INPLACE, LOCK=NONE;

-- 2. Table: wp_postmeta
-- Covers email uniqueness checks and directory searches by meta_key + meta_value
ALTER TABLE wp_postmeta
    ADD INDEX idx_meta_key_val_post (meta_key(50), meta_value(100), post_id), ALGORITHM=INPLACE, LOCK=NONE;

-- Accelerates batch get_post_meta and update_post_meta for profile records
ALTER TABLE wp_postmeta
    ADD INDEX idx_post_id_meta_key (post_id, meta_key(100)), ALGORITHM=INPLACE, LOCK=NONE;

-- 3. Table: wp_posts
-- Eliminates filesort on directory (page-profiles.php) and homepage grid (front-page.php)
ALTER TABLE wp_posts
    ADD INDEX idx_staff_type_status_title (post_type, post_status, post_title(50)), ALGORITHM=INPLACE, LOCK=NONE;

-- Accelerates institutional email slug lookups (e.g. /john.doe/)
ALTER TABLE wp_posts
    ADD INDEX idx_staff_type_status_name (post_type, post_status, post_name(100)), ALGORITHM=INPLACE, LOCK=NONE;
