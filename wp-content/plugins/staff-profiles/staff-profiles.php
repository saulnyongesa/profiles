<?php
/**
 * Plugin Name: Staff Profiles Website
 * Plugin URI:  https://softzqualabs.co.ke
 * Description: Open-source WordPress staff profile directory system with custom post type, configurable institutional email domain validation, dynamic email-prefix slug URLs, BibTeX (.bib) parser with APA 7th citations, two-step profile onboarding, tabbed editor portal, and role-based access control.
 * Version:     2.4.0
 * Author:      Saul N. Mupalia
 * Author URI:  https://softzqualabs.co.ke
 * License:     GPL-2.0-or-later
 * Text Domain: staff-profiles
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'SP_STAFF_VERSION', '2.4.0' );
define( 'SP_STAFF_DB_VERSION', '2.4.0' );
define( 'SP_STAFF_PATH', plugin_dir_path( __FILE__ ) );
define( 'SP_STAFF_URL', plugin_dir_url( __FILE__ ) );

require_once SP_STAFF_PATH . 'includes/institution-settings.php';
require_once SP_STAFF_PATH . 'includes/frontend-forms.php';

/* ==========================================================================
   1. DATABASE TABLE INITIALIZATION & ACTIVATION
   ========================================================================== */

function sp_setup_database_tables() {
    global $wpdb;
    $table_name      = $wpdb->prefix . 'staff_publications';
    $charset_collate = $wpdb->get_charset_collate();

    $sql = "CREATE TABLE IF NOT EXISTS $table_name (
        id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
        post_id BIGINT(20) UNSIGNED NOT NULL,
        bib_key VARCHAR(100) DEFAULT '',
        entry_type VARCHAR(50) DEFAULT 'article',
        title TEXT NOT NULL,
        authors TEXT DEFAULT '',
        pub_year VARCHAR(20) DEFAULT '',
        journal TEXT DEFAULT '',
        volume VARCHAR(50) DEFAULT '',
        issue VARCHAR(50) DEFAULT '',
        pages VARCHAR(50) DEFAULT '',
        publisher VARCHAR(255) DEFAULT '',
        doi VARCHAR(255) DEFAULT '',
        url TEXT DEFAULT '',
        formatted_apa TEXT NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY post_id (post_id),
        KEY idx_pub_post_year (post_id, pub_year),
        KEY idx_pub_bib_key (bib_key, post_id),
        KEY idx_pub_year (pub_year)
    ) $charset_collate;";

    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    dbDelta( $sql );
    update_option( 'sp_staff_db_version', SP_STAFF_DB_VERSION );
}

function sp_maybe_upgrade_database() {
    if ( get_option( 'sp_staff_db_version' ) !== SP_STAFF_DB_VERSION ) {
        sp_setup_database_tables();
    }
}
add_action( 'plugins_loaded', 'sp_maybe_upgrade_database' );

function sp_plugin_activate() {
    sp_setup_database_tables();
    sp_register_staff_profile_cpt();
    sp_staff_custom_rewrite_rules();
    sp_register_staff_role();
    flush_rewrite_rules();

    if ( ! sp_is_setup_complete() ) {
        set_transient( 'sp_activation_redirect', 1, 60 );
    }
}
register_activation_hook( __FILE__, 'sp_plugin_activate' );

/* ==========================================================================
   2. CUSTOM POST TYPE & HARD-CROPPED IMAGE SIZE
   ========================================================================== */

function sp_register_staff_profile_cpt() {
    // 180x180 centered hard crop
    add_image_size( 'sp_staff_headshot', 180, 180, array( 'center', 'center' ) );

    $labels = array(
        'name'               => _x( 'Staff Profiles', 'Post type general name', 'staff-profiles' ),
        'singular_name'      => _x( 'Staff Profile', 'Post type singular name', 'staff-profiles' ),
        'menu_name'          => _x( 'Staff Directory', 'Admin Menu text', 'staff-profiles' ),
        'name_admin_bar'     => _x( 'Staff Profile', 'Add New on Toolbar', 'staff-profiles' ),
        'add_new'            => __( 'Add New Profile', 'staff-profiles' ),
        'add_new_item'       => __( 'Add New Staff Profile', 'staff-profiles' ),
        'new_item'           => __( 'New Staff Profile', 'staff-profiles' ),
        'edit_item'          => __( 'Edit Staff Profile', 'staff-profiles' ),
        'view_item'          => __( 'View Staff Profile', 'staff-profiles' ),
        'all_items'          => __( 'All Staff Profiles', 'staff-profiles' ),
        'search_items'       => __( 'Search Profiles', 'staff-profiles' ),
        'not_found'          => __( 'No staff profiles found.', 'staff-profiles' ),
        'not_found_in_trash' => __( 'No staff profiles found in Trash.', 'staff-profiles' ),
    );

    $args = array(
        'labels'             => $labels,
        'public'             => true,
        'publicly_queryable' => true,
        'show_ui'            => true,
        'show_in_menu'       => true,
        'query_var'          => true,
        'rewrite'            => false,
        'capability_type'    => 'post',
        'has_archive'        => true,
        'hierarchical'       => false,
        'menu_position'      => 20,
        'menu_icon'          => 'dashicons-id-alt',
        'supports'           => array( 'title', 'thumbnail', 'author', 'revisions' ),
        'show_in_rest'       => false,
    );

    register_post_type( 'staff_profile', $args );
}
add_action( 'init', 'sp_register_staff_profile_cpt' );

/* ==========================================================================
   3. DYNAMIC EMAIL-TO-SLUG & URL REWRITES (/<username>/ or /index.php/<username>/)
   ========================================================================== */

/**
 * Check if an institutional email is already assigned to another staff_profile post.
 */
function sp_is_institutional_email_taken( $email, $exclude_post_id = 0 ) {
    $clean_email = sanitize_email( strtolower( trim( (string) $email ) ) );
    if ( empty( $clean_email ) ) {
        return false;
    }
    global $wpdb;
    $sql = $wpdb->prepare(
        "SELECT pm.post_id FROM {$wpdb->postmeta} pm
         INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
         WHERE pm.meta_key = '_staff_institutional_email'
           AND LOWER(pm.meta_value) = %s
           AND p.post_type = 'staff_profile'
           AND p.post_status IN ('publish', 'draft', 'pending', 'private')
           AND p.ID != %d
         LIMIT 1",
        $clean_email,
        (int) $exclude_post_id
    );
    return (bool) $wpdb->get_var( $sql );
}

function sp_staff_generate_slug_from_email( $data, $postarr ) {
    if ( ( $data['post_type'] ?? '' ) !== 'staff_profile' ) {
        return $data;
    }

    if ( in_array( $data['post_status'] ?? '', array( 'auto-draft', 'trash' ), true ) ) {
        return $data;
    }

    $post_id = intval( $postarr['ID'] ?? 0 );
    $email   = '';

    // Only Administrators / Profile Creators or initial Step 1 creation can set/change institutional email from POST
    $can_change_email = ( 0 === $post_id ) || ( function_exists( 'sp_can_edit_all_profiles' ) && sp_can_edit_all_profiles() );

    if ( $can_change_email && isset( $_POST['staff_institutional_email'] ) ) {
        $email = sanitize_email( wp_unslash( $_POST['staff_institutional_email'] ) );
    } elseif ( $can_change_email && isset( $_POST['staff_email'] ) ) {
        $email = sanitize_email( wp_unslash( $_POST['staff_email'] ) );
    }

    if ( empty( $email ) && $post_id > 0 ) {
        $email = get_post_meta( $post_id, '_staff_institutional_email', true );
    }

    if ( ! empty( $email ) && is_email( $email ) && ! sp_is_institutional_email_taken( $email, $post_id ) ) {
        $parts  = explode( '@', $email );
        $prefix = sanitize_title( $parts[0] );

        if ( ! empty( $prefix ) ) {
            $data['post_name'] = wp_unique_post_slug(
                $prefix,
                $post_id,
                $data['post_status'],
                $data['post_type'],
                $data['post_parent'] ?? 0
            );
        }
    }

    return $data;
}
add_filter( 'wp_insert_post_data', 'sp_staff_generate_slug_from_email', 10, 2 );

function sp_staff_custom_rewrite_rules() {
    add_rewrite_tag( '%staff_profile%', '([^&/]+)' );
    add_rewrite_rule(
        '^index\.php/([^/]+)/?$',
        'index.php?staff_profile=$matches[1]',
        'top'
    );
    add_rewrite_rule(
        '^profile/([^/]+)/?$',
        'index.php?staff_profile=$matches[1]',
        'top'
    );
    add_rewrite_rule(
        '^([^/]+)/?$',
        'index.php?staff_profile=$matches[1]',
        'bottom'
    );
}
add_action( 'init', 'sp_staff_custom_rewrite_rules' );

function sp_staff_register_query_vars( $vars ) {
    $vars[] = 'staff_profile';
    return $vars;
}
add_filter( 'query_vars', 'sp_staff_register_query_vars' );

function sp_staff_filter_post_type_link( $post_link, $post ) {
    if ( is_object( $post ) && 'staff_profile' === $post->post_type && ! empty( $post->post_name ) ) {
        $structure = get_option( 'permalink_structure' );
        if ( ! empty( $structure ) && false === strpos( $structure, 'index.php' ) ) {
            return home_url( '/' . $post->post_name . '/' );
        }
        return home_url( '/index.php/' . $post->post_name . '/' );
    }
    return $post_link;
}
add_filter( 'post_type_link', 'sp_staff_filter_post_type_link', 10, 2 );

/* ==========================================================================
   4. USER ROLES & CAPABILITIES (PROFILE EDITOR & CREATOR)
   ========================================================================== */

function sp_register_staff_role() {
    // Profile Creator Role (IT / Departmental Manager): Can register and edit all staff profiles
    $creator_caps = array(
        'read'                   => true,
        'upload_files'           => true,
        'edit_posts'             => true,
        'edit_published_posts'   => true,
        'publish_posts'          => true,
        'edit_others_posts'      => true,
        'delete_posts'           => false,
        'delete_published_posts' => false,
    );

    $creator_role = get_role( 'profile_creator' );
    if ( ! $creator_role ) {
        add_role( 'profile_creator', __( 'Profile Creator', 'staff-profiles' ), $creator_caps );
    } else {
        foreach ( $creator_caps as $cap => $grant ) {
            if ( $grant ) {
                $creator_role->add_cap( $cap );
            } else {
                $creator_role->remove_cap( $cap );
            }
        }
    }

    // Profile Editor Role (Staff Profile Owner): Can ONLY edit their own profile details
    $editor_caps = array(
        'read'                   => true,
        'upload_files'           => true,
        'edit_posts'             => true,
        'edit_published_posts'   => true,
        'publish_posts'          => false,
        'edit_others_posts'      => false,
        'delete_posts'           => false,
        'delete_published_posts' => false,
    );

    $editor_role = get_role( 'profile_editor' );
    if ( ! $editor_role ) {
        add_role( 'profile_editor', __( 'Profile Editor', 'staff-profiles' ), $editor_caps );
    } else {
        foreach ( $editor_caps as $cap => $grant ) {
            if ( $grant ) {
                $editor_role->add_cap( $cap );
            } else {
                $editor_role->remove_cap( $cap );
            }
        }
    }
}
add_action( 'init', 'sp_register_staff_role' );

if ( ! function_exists( 'sp_can_edit_all_profiles' ) ) {
    /**
     * Check if a user has rights to edit all staff profiles in the system.
     * Reserved for Administrators, Editors, and designated Profile Creators.
     */
    function sp_can_edit_all_profiles( $user_id = 0 ) {
        if ( ! $user_id ) {
            $user_id = get_current_user_id();
        }
        if ( ! $user_id ) {
            return false;
        }
        $user = get_userdata( $user_id );
        if ( ! $user ) {
            return false;
        }
        $allowed_roles = array( 'administrator', 'editor', 'profile_creator' );
        if ( (bool) array_intersect( $allowed_roles, (array) $user->roles ) || user_can( $user_id, 'manage_options' ) ) {
            return true;
        }
        if ( ! in_array( 'profile_editor', (array) $user->roles, true ) && user_can( $user_id, 'edit_others_posts' ) ) {
            return true;
        }
        return false;
    }
}

if ( ! function_exists( 'sp_can_edit_profile' ) ) {
    /**
     * Check if a user can edit a specific staff profile.
     * - Administrators and Profile Creators can ALWAYS edit all profiles.
     * - Profile owners can only edit their own profile if self-editing is NOT disabled
     *   globally or individually for that specific profile.
     */
    function sp_can_edit_profile( $post_id, $user_id = 0 ) {
        if ( ! $user_id ) {
            $user_id = get_current_user_id();
        }
        if ( ! $user_id ) {
            return false;
        }
        if ( sp_can_edit_all_profiles( $user_id ) ) {
            return true;
        }
        $post_obj = get_post( $post_id );
        if ( ! $post_obj || 'staff_profile' !== $post_obj->post_type ) {
            return false;
        }

        // Verify if user is the designated Profile Owner (by post_author or institutional email)
        $is_owner = ( (int) $post_obj->post_author === (int) $user_id );
        if ( ! $is_owner ) {
            $inst_email = get_post_meta( $post_id, '_staff_institutional_email', true );
            $user_obj   = get_userdata( $user_id );
            if ( $user_obj && ! empty( $inst_email ) && strtolower( $user_obj->user_email ) === strtolower( $inst_email ) ) {
                $is_owner = true;
            }
        }

        if ( ! $is_owner ) {
            return false;
        }

        // Check Global restriction: Is self-editing disabled across the institution?
        $global_disabled = (int) get_option( 'sp_disable_owner_self_editing_global', 0 );
        if ( 1 === $global_disabled ) {
            return false;
        }

        // Check Individual restriction: Is self-editing disabled for this specific profile?
        $profile_disabled = get_post_meta( $post_id, '_staff_self_editing_disabled', true );
        if ( 'yes' === $profile_disabled ) {
            return false;
        }

        return true;
    }
}

if ( ! function_exists( 'sp_can_register_profile' ) ) {
    /**
     * Determine if current user can register/create a staff profile.
     */
    function sp_can_register_profile( $user_id = 0 ) {
        if ( ! $user_id ) {
            $user_id = get_current_user_id();
        }
        if ( ! $user_id ) {
            return false;
        }
        $user = get_userdata( $user_id );
        if ( ! $user ) {
            return false;
        }
        $allowed = array( 'administrator', 'editor', 'profile_creator' );
        return (bool) array_intersect( $allowed, (array) $user->roles ) || user_can( $user_id, 'manage_options' ) || ( ! in_array( 'profile_editor', (array) $user->roles, true ) && user_can( $user_id, 'edit_others_posts' ) );
    }
}

/**
 * Enforce sp_can_edit_profile at the WordPress Core capability level (map_meta_cap)
 * so that REST API, XML-RPC, WP-Admin, and core functions strictly obey profile ownership & lock rules.
 */
function sp_staff_enforce_meta_caps( $caps, $cap, $user_id, $args ) {
    if ( in_array( $cap, array( 'edit_post', 'delete_post' ), true ) && ! empty( $args[0] ) ) {
        $post = get_post( $args[0] );
        if ( $post && 'staff_profile' === $post->post_type ) {
            if ( 'delete_post' === $cap ) {
                if ( ! user_can( $user_id, 'manage_options' ) ) {
                    return array( 'do_not_allow' );
                }
            } elseif ( 'edit_post' === $cap ) {
                if ( ! sp_can_edit_profile( $post->ID, $user_id ) ) {
                    return array( 'do_not_allow' );
                }
                return array( 'read' );
            }
        }
    }
    return $caps;
}
add_filter( 'map_meta_cap', 'sp_staff_enforce_meta_caps', 10, 4 );

/**
 * Lock down /wp-admin/ dashboard access and hide the WP Admin Bar for all non-administrators.
 */
function sp_staff_lockdown_admin_access() {
    if ( is_admin() && ! wp_doing_ajax() ) {
        if ( is_user_logged_in() && ! current_user_can( 'manage_options' ) ) {
            wp_safe_redirect( home_url( '/edit-profile/' ) );
            exit;
        }
    }
}
add_action( 'admin_init', 'sp_staff_lockdown_admin_access' );

add_filter( 'show_admin_bar', function( $show ) {
    if ( ! current_user_can( 'manage_options' ) ) {
        return false;
    }
    return $show;
} );

function sp_staff_login_redirect_handler( $redirect_to, $request, $user ) {
    if ( isset( $user->roles ) && is_array( $user->roles ) ) {
        if ( in_array( 'administrator', $user->roles, true ) ) {
            return admin_url();
        } else {
            return home_url( '/edit-profile/' );
        }
    }
    return $redirect_to;
}
add_filter( 'login_redirect', 'sp_staff_login_redirect_handler', 10, 3 );

/* ==========================================================================
   5. BIBTEX (.bib) PARSER & APA CITATION ENGINE
   ========================================================================== */

/**
 * Parse a BibTeX string into structured publications and format into APA 7th Edition style.
 *
 * @param string $bibtex_content Raw .bib string.
 * @return array Array of parsed publications.
 */
function sp_parse_bibtex( $bibtex_content ) {
    $publications = array();

    if ( ! preg_match_all( '/@(\w+)\s*[\{\(]\s*([^,\s]+)\s*,\s*([\s\S]*?)(?=\n@|\Z)/', $bibtex_content, $entries, PREG_SET_ORDER ) ) {
        return $publications;
    }

    foreach ( $entries as $entry ) {
        $entry_type = strtolower( trim( $entry[1] ) );
        $bib_key    = trim( $entry[2] );
        $body       = $entry[3];

        $fields = array();

        if ( preg_match_all( '/(\w+)\s*=\s*(?:\{([^{}]*(?:\{[^{}]*\}[^{}]*)*)\}|"([^"]*)"|(\d+))/s', $body, $matched_fields, PREG_SET_ORDER ) ) {
            foreach ( $matched_fields as $mf ) {
                $fname = strtolower( trim( $mf[1] ) );
                $fval  = '';
                if ( isset( $mf[2] ) && '' !== $mf[2] ) {
                    $fval = $mf[2];
                } elseif ( isset( $mf[3] ) && '' !== $mf[3] ) {
                    $fval = $mf[3];
                } elseif ( isset( $mf[4] ) && '' !== $mf[4] ) {
                    $fval = $mf[4];
                }
                $fields[ $fname ] = trim( preg_replace( '/\s+/', ' ', str_replace( array( '{', '}' ), '', $fval ) ) );
            }
        }

        $title     = sanitize_text_field( $fields['title'] ?? 'Untitled Publication' );
        $authors   = sanitize_text_field( $fields['author'] ?? ( $fields['editor'] ?? '' ) );
        $year      = sanitize_text_field( $fields['year'] ?? ( ! empty( $fields['date'] ) ? substr( $fields['date'], 0, 4 ) : 'n.d.' ) );
        $journal   = sanitize_text_field( $fields['journal'] ?? ( $fields['booktitle'] ?? ( $fields['publisher'] ?? '' ) ) );
        $volume    = sanitize_text_field( $fields['volume'] ?? '' );
        $issue     = sanitize_text_field( $fields['number'] ?? ( $fields['issue'] ?? '' ) );
        $pages     = sanitize_text_field( $fields['pages'] ?? '' );
        $publisher = sanitize_text_field( $fields['publisher'] ?? '' );
        $doi       = sanitize_text_field( $fields['doi'] ?? '' );
        $raw_url   = $fields['url'] ?? '';

        if ( ! empty( $doi ) && empty( $raw_url ) ) {
            $doi_clean = preg_replace( '/^https?:\/\/(dx\.)?doi\.org\//i', '', $doi );
            $raw_url   = 'https://doi.org/' . $doi_clean;
        }
        $url = esc_url_raw( $raw_url, array( 'http', 'https' ) );

        $formatted_authors = sp_format_apa_authors( $authors );

        $apa = '';
        if ( ! empty( $formatted_authors ) ) {
            $apa .= esc_html( $formatted_authors ) . ' ';
        }
        $apa .= '(' . esc_html( $year ) . '). ';
        $apa .= esc_html( rtrim( $title, '.' ) ) . '. ';

        if ( ! empty( $journal ) ) {
            $apa .= '<em>' . esc_html( $journal ) . '</em>';
            if ( ! empty( $volume ) ) {
                $apa .= ', <em>' . esc_html( $volume ) . '</em>';
                if ( ! empty( $issue ) ) {
                    $apa .= '(' . esc_html( $issue ) . ')';
                }
            }
            if ( ! empty( $pages ) ) {
                $pages_clean = str_replace( '--', '–', $pages );
                $apa        .= ', ' . esc_html( $pages_clean );
            }
            $apa .= '. ';
        } elseif ( ! empty( $publisher ) ) {
            $apa .= esc_html( $publisher ) . '. ';
        }

        if ( ! empty( $url ) ) {
            $apa .= '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $url ) . '</a>';
        }

        $publications[] = array(
            'bib_key'       => sanitize_text_field( $bib_key ),
            'entry_type'    => sanitize_text_field( $entry_type ),
            'title'         => $title,
            'authors'       => $authors,
            'pub_year'      => $year,
            'journal'       => $journal,
            'volume'        => $volume,
            'issue'         => $issue,
            'pages'         => $pages,
            'publisher'     => $publisher,
            'doi'           => $doi,
            'url'           => $url,
            'formatted_apa' => wp_kses_post( $apa ),
        );
    }

    usort( $publications, function( $a, $b ) {
        return strcmp( $b['pub_year'], $a['pub_year'] );
    } );

    return $publications;
}

/**
 * Format BibTeX authors string into APA 7th style.
 */
function sp_format_apa_authors( $authors_string ) {
    if ( empty( $authors_string ) ) {
        return '';
    }

    $raw_authors = explode( ' and ', $authors_string );
    $apa_authors = array();

    foreach ( $raw_authors as $a ) {
        $a = trim( $a );
        if ( empty( $a ) ) {
            continue;
        }

        if ( strpos( $a, ',' ) !== false ) {
            $parts    = explode( ',', $a, 2 );
            $last     = trim( $parts[0] );
            $first    = trim( $parts[1] ?? '' );
            $initials = '';
            if ( ! empty( $first ) ) {
                $fparts = preg_split( '/[\s\.\-]+/', $first, -1, PREG_SPLIT_NO_EMPTY );
                foreach ( $fparts as $fp ) {
                    $initials .= mb_substr( $fp, 0, 1 ) . '. ';
                }
            }
            $apa_authors[] = $last . ( ! empty( $initials ) ? ', ' . trim( $initials ) : '' );
        } else {
            $parts = explode( ' ', $a );
            if ( count( $parts ) > 1 ) {
                $last     = array_pop( $parts );
                $initials = '';
                foreach ( $parts as $p ) {
                    $initials .= mb_substr( $p, 0, 1 ) . '. ';
                }
                $apa_authors[] = $last . ', ' . trim( $initials );
            } else {
                $apa_authors[] = $a;
            }
        }
    }

    $total = count( $apa_authors );
    if ( 0 === $total ) {
        return '';
    }
    if ( 1 === $total ) {
        return $apa_authors[0];
    }
    if ( 2 === $total ) {
        return $apa_authors[0] . ', & ' . $apa_authors[1];
    }

    $last_author = array_pop( $apa_authors );
    return implode( ', ', $apa_authors ) . ', & ' . $last_author;
}

/**
 * Save publications to custom DB table and post meta.
 */
function sp_save_profile_publications( $post_id, $publications ) {
    global $wpdb;
    $table_name = $wpdb->prefix . 'staff_publications';

    $wpdb->delete( $table_name, array( 'post_id' => $post_id ), array( '%d' ) );

    foreach ( $publications as $pub ) {
        $wpdb->insert(
            $table_name,
            array(
                'post_id'       => $post_id,
                'bib_key'       => $pub['bib_key'] ?? '',
                'entry_type'    => $pub['entry_type'] ?? 'article',
                'title'         => $pub['title'] ?? '',
                'authors'       => $pub['authors'] ?? '',
                'pub_year'      => $pub['pub_year'] ?? '',
                'journal'       => $pub['journal'] ?? '',
                'volume'        => $pub['volume'] ?? '',
                'issue'         => $pub['issue'] ?? '',
                'pages'         => $pub['pages'] ?? '',
                'publisher'     => $pub['publisher'] ?? '',
                'doi'           => $pub['doi'] ?? '',
                'url'           => $pub['url'] ?? '',
                'formatted_apa' => $pub['formatted_apa'] ?? '',
            ),
            array( '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s' )
        );
    }

    update_post_meta( $post_id, '_staff_publications_list', $publications );
}

/**
 * Retrieve publications for a profile.
 */
function sp_get_profile_publications( $post_id ) {
    $meta_pubs = get_post_meta( $post_id, '_staff_publications_list', true );
    if ( ! empty( $meta_pubs ) && is_array( $meta_pubs ) ) {
        return $meta_pubs;
    }

    global $wpdb;
    $table_name = $wpdb->prefix . 'staff_publications';
    $results    = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $table_name WHERE post_id = %d ORDER BY pub_year DESC", $post_id ), ARRAY_A );
    if ( ! empty( $results ) ) {
        return $results;
    }

    return array();
}

/* ==========================================================================
   6. STEP 1: BASIC DETAILS & MANDATORY PHOTO CREATION HANDLER
   ========================================================================== */

function sp_handle_step1_profile_creation() {
    if ( ! isset( $_POST['sp_step1_create_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['sp_step1_create_nonce'] ), 'sp_step1_create_action' ) ) {
        return;
    }

    if ( ! is_user_logged_in() ) {
        wp_safe_redirect( home_url( '/login/' ) );
        exit;
    }

    $current_user = wp_get_current_user();
    if ( ! sp_can_register_profile( $current_user->ID ) ) {
        wp_die( esc_html__( 'Unauthorized. You do not have permission to register staff profiles.', 'staff-profiles' ) );
    }

    $is_admin        = current_user_can( 'manage_options' );
    $errors          = array();
    $default_address = sp_get_institution_setting( 'default_address', 'P.O. Box 1234, City, Country' );
    $inst_name       = sp_get_institution_setting( 'institution_name', 'Staff Profiles Website' );
    $support_office  = sp_get_institution_setting( 'support_office', 'IT Support Office' );

    $full_name = sanitize_text_field( wp_unslash( $_POST['staff_full_name'] ?? '' ) );
    $position  = sanitize_text_field( wp_unslash( $_POST['staff_position'] ?? '' ) );
    $email     = sanitize_email( strtolower( trim( wp_unslash( $_POST['staff_email'] ?? '' ) ) ) );
    $dept      = sanitize_text_field( wp_unslash( $_POST['staff_department'] ?? '' ) );
    $address   = sanitize_text_field( wp_unslash( $_POST['staff_address'] ?? $default_address ) );
    $phone     = sanitize_text_field( wp_unslash( $_POST['staff_phone'] ?? '' ) );

    // Validation
    if ( empty( $full_name ) ) {
        $errors[] = __( 'Full Name is required.', 'staff-profiles' );
    }
    if ( empty( $position ) ) {
        $errors[] = __( 'Position / Title is required (e.g. Assistant Lecturer, Professor).', 'staff-profiles' );
    }

    $email_check = sp_validate_institutional_email( $email );
    if ( is_wp_error( $email_check ) ) {
        $errors[] = $email_check->get_error_message();
    } elseif ( sp_is_institutional_email_taken( $email ) ) {
        $errors[] = __( 'A staff profile with this institutional email address already exists in the directory.', 'staff-profiles' );
    }

    // MANDATORY PROFILE PICTURE CHECK & SECURITY VALIDATION
    if ( empty( $_FILES['staff_picture']['name'] ) ) {
        $errors[] = __( 'Profile Picture is mandatory. Please choose and upload a headshot photo.', 'staff-profiles' );
    } else {
        $file = $_FILES['staff_picture'];
        if ( ! empty( $file['error'] ) && UPLOAD_ERR_OK !== $file['error'] ) {
            $errors[] = __( 'File upload error occurred. Please try again with a valid photo.', 'staff-profiles' );
        } elseif ( ! is_uploaded_file( $file['tmp_name'] ) ) {
            $errors[] = __( 'Invalid file upload attempt detected.', 'staff-profiles' );
        } elseif ( $file['size'] > 5 * 1024 * 1024 ) {
            $errors[] = __( 'Profile picture exceeds the maximum allowed size of 5MB.', 'staff-profiles' );
        } else {
            $check         = wp_check_filetype_and_ext( $file['tmp_name'], $file['name'] );
            $allowed_exts  = array( 'jpg', 'jpeg', 'png', 'webp' );
            $allowed_mimes = array( 'image/jpeg', 'image/png', 'image/webp' );

            if ( empty( $check['ext'] ) || ! in_array( strtolower( $check['ext'] ), $allowed_exts, true ) || empty( $check['type'] ) || ! in_array( strtolower( $check['type'] ), $allowed_mimes, true ) ) {
                $errors[] = __( 'Invalid file format. Only JPG, PNG, and WebP image files are permitted.', 'staff-profiles' );
            }
        }
    }

    if ( ! empty( $errors ) ) {
        set_transient( 'sp_step1_notice', array( 'type' => 'error', 'msg' => implode( '<br>', $errors ) ), 60 );
        return;
    }

    // Determine Author
    $author_id           = $current_user->ID;
    $created_credentials = false;

    if ( $is_admin && ! empty( $_POST['create_user_account'] ) ) {
        $parts    = explode( '@', $email );
        $username = sanitize_user( $parts[0] );
        if ( username_exists( $username ) ) {
            $username .= '_' . wp_rand( 10, 99 );
        }

        $existing_uid = email_exists( $email );
        if ( $existing_uid ) {
            $author_id         = $existing_uid;
            $existing_user_obj = new WP_User( $existing_uid );
            if ( ! in_array( 'administrator', (array) $existing_user_obj->roles, true ) && ! in_array( 'profile_creator', (array) $existing_user_obj->roles, true ) ) {
                $existing_user_obj->set_role( 'profile_editor' );
            }
        } else {
            $password = ! empty( $_POST['custom_password'] ) ? sanitize_text_field( wp_unslash( $_POST['custom_password'] ) ) : wp_generate_password( 14, true, false );
            $new_uid  = wp_create_user( $username, $password, $email );
            if ( ! is_wp_error( $new_uid ) ) {
                $author_id     = $new_uid;
                $user_obj      = new WP_User( $new_uid );
                $assigned_role = ( ! empty( $_POST['staff_user_role'] ) && in_array( $_POST['staff_user_role'], array( 'profile_editor', 'profile_creator' ), true ) ) ? sanitize_key( $_POST['staff_user_role'] ) : 'profile_editor';
                $user_obj->set_role( $assigned_role );
                wp_update_user( array(
                    'ID'           => $new_uid,
                    'display_name' => $full_name,
                ) );

                $login_url = home_url( '/login/' );
                $subject   = sprintf( __( 'Your %s Account', 'staff-profiles' ), $inst_name );
                $body      = sprintf(
                    __( "Dear %1\$s,\n\nA staff account has been created for you on %2\$s.\n\nPortal: %3\$s\nUsername: %4\$s\nPassword: %5\$s\n\nFor login or password assistance, please contact %6\$s.\n\nBest regards,\n%6\$s\n%2\$s", 'staff-profiles' ),
                    $full_name,
                    $inst_name,
                    $login_url,
                    $username,
                    $password,
                    $support_office
                );
                wp_mail( $email, $subject, $body );

                $created_credentials = array(
                    'name'       => $full_name,
                    'username'   => $username,
                    'email'      => $email,
                    'password'   => $password,
                    'login_url'  => $login_url,
                    'is_new'     => true,
                    'created_at' => current_time( 'mysql' ),
                );
            }
        }
    }

    // Create the CPT Post
    $post_id = wp_insert_post( array(
        'post_title'  => $full_name,
        'post_type'   => 'staff_profile',
        'post_status' => 'publish',
        'post_author' => $author_id,
    ) );

    if ( ! is_wp_error( $post_id ) ) {
        if ( ! empty( $created_credentials ) ) {
            set_transient( 'sp_admin_cred_flash_' . $post_id . '_' . $current_user->ID, $created_credentials, 300 );
        }

        update_post_meta( $post_id, '_staff_institutional_email', $email );
        update_post_meta( $post_id, '_staff_position', $position );
        update_post_meta( $post_id, '_staff_department', $dept );
        update_post_meta( $post_id, '_staff_address', $address );
        update_post_meta( $post_id, '_staff_phone', $phone );

        require_once ABSPATH . 'wp-admin/includes/image.php';
        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/media.php';

        $attach_id = media_handle_upload( 'staff_picture', $post_id );
        if ( ! is_wp_error( $attach_id ) ) {
            set_post_thumbnail( $post_id, $attach_id );
        }

        set_transient( 'sp_tab_notice_' . $post_id, array(
            'type' => 'success',
            'msg'  => __( 'Step 1 Complete! Basic details and profile picture saved. You can now configure your profile sections below (Bio, Qualifications, Publications, etc.).', 'staff-profiles' ),
        ), 60 );

        wp_safe_redirect( add_query_arg( array(
            'profile_id' => $post_id,
            'tab'        => 'bio',
            'step'       => '2',
        ), home_url( '/edit-profile/' ) ) );
        exit;
    }
}
add_action( 'init', 'sp_handle_step1_profile_creation' );

/* ==========================================================================
   7. STEP 2: TABBED EDITOR SAVE HANDLERS (BIO, QUALS, BIBTEX, LINKS, ETC.)
   ========================================================================== */

function sp_handle_profile_tab_save() {
    if ( ! isset( $_POST['sp_save_tab_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['sp_save_tab_nonce'] ), 'sp_save_tab_action' ) ) {
        return;
    }

    if ( ! is_user_logged_in() ) {
        return;
    }

    $post_id    = intval( $_POST['profile_post_id'] ?? 0 );
    $active_tab = sanitize_key( $_POST['active_tab'] ?? 'bio' );

    $post_obj = get_post( $post_id );
    if ( ! $post_obj ) {
        return;
    }

    if ( ! sp_can_edit_profile( $post_id ) ) {
        wp_die( esc_html__( 'Unauthorized access. You do not have permission to edit this profile.', 'staff-profiles' ) );
    }

    $tab_errors = array();

    switch ( $active_tab ) {
        case 'bio':
            if ( isset( $_POST['staff_bio'] ) ) {
                update_post_meta( $post_id, '_staff_bio', wp_kses_post( wp_unslash( $_POST['staff_bio'] ) ) );
            }
            break;

        case 'qualification':
            if ( isset( $_POST['staff_qualification'] ) ) {
                update_post_meta( $post_id, '_staff_qualifications', wp_kses_post( wp_unslash( $_POST['staff_qualification'] ) ) );
            }
            break;

        case 'research':
            if ( isset( $_POST['staff_research'] ) ) {
                update_post_meta( $post_id, '_staff_research_interests', wp_kses_post( wp_unslash( $_POST['staff_research'] ) ) );
            }
            break;

        case 'classes':
            if ( isset( $_POST['staff_classes'] ) ) {
                update_post_meta( $post_id, '_staff_classes', wp_kses_post( wp_unslash( $_POST['staff_classes'] ) ) );
            }
            break;

        case 'contacts':
            if ( isset( $_POST['staff_public_contacts'] ) ) {
                update_post_meta( $post_id, '_staff_public_contacts', wp_kses_post( wp_unslash( $_POST['staff_public_contacts'] ) ) );
            }
            break;

        case 'links':
            if ( isset( $_POST['staff_links'] ) && is_array( $_POST['staff_links'] ) ) {
                $clean_links = array();
                foreach ( $_POST['staff_links'] as $item ) {
                    $safe_url = esc_url_raw( wp_unslash( $item['url'] ?? '' ), array( 'http', 'https' ) );
                    if ( ! empty( $safe_url ) ) {
                        $clean_links[] = array(
                            'label' => sanitize_text_field( wp_unslash( $item['label'] ?? '' ) ),
                            'url'   => $safe_url,
                        );
                    }
                }
                update_post_meta( $post_id, '_staff_relevant_links', $clean_links );
            } else {
                delete_post_meta( $post_id, '_staff_relevant_links' );
            }
            break;

        case 'basic':
            if ( ! empty( $_POST['staff_name'] ) ) {
                wp_update_post( array(
                    'ID'         => $post_id,
                    'post_title' => sanitize_text_field( wp_unslash( $_POST['staff_name'] ) ),
                ) );
            }
            if ( isset( $_POST['staff_position'] ) ) {
                update_post_meta( $post_id, '_staff_position', sanitize_text_field( wp_unslash( $_POST['staff_position'] ) ) );
            }
            // Security: Only Administrators and Profile Creators can change the institutional email address
            if ( isset( $_POST['staff_email'] ) && sp_can_edit_all_profiles() ) {
                $up_email    = sanitize_email( strtolower( trim( wp_unslash( $_POST['staff_email'] ) ) ) );
                $email_check = sp_validate_institutional_email( $up_email );
                if ( is_wp_error( $email_check ) ) {
                    $tab_errors[] = $email_check->get_error_message();
                } elseif ( sp_is_institutional_email_taken( $up_email, $post_id ) ) {
                    $tab_errors[] = __( 'That institutional email address is already assigned to another profile.', 'staff-profiles' );
                } else {
                    update_post_meta( $post_id, '_staff_institutional_email', $up_email );
                }
            }
            if ( isset( $_POST['staff_department'] ) ) {
                update_post_meta( $post_id, '_staff_department', sanitize_text_field( wp_unslash( $_POST['staff_department'] ) ) );
            }
            if ( isset( $_POST['staff_address'] ) ) {
                update_post_meta( $post_id, '_staff_address', sanitize_text_field( wp_unslash( $_POST['staff_address'] ) ) );
            }
            if ( isset( $_POST['staff_phone'] ) ) {
                update_post_meta( $post_id, '_staff_phone', sanitize_text_field( wp_unslash( $_POST['staff_phone'] ) ) );
            }
            if ( ! empty( $_FILES['staff_picture']['name'] ) ) {
                $file      = $_FILES['staff_picture'];
                $upload_ok = true;
                if ( ! empty( $file['error'] ) && UPLOAD_ERR_OK !== $file['error'] ) {
                    $upload_ok = false;
                } elseif ( ! is_uploaded_file( $file['tmp_name'] ) || $file['size'] > 5 * 1024 * 1024 ) {
                    $upload_ok = false;
                } else {
                    $check         = wp_check_filetype_and_ext( $file['tmp_name'], $file['name'] );
                    $allowed_exts  = array( 'jpg', 'jpeg', 'png', 'webp' );
                    $allowed_mimes = array( 'image/jpeg', 'image/png', 'image/webp' );
                    if ( empty( $check['ext'] ) || ! in_array( strtolower( $check['ext'] ), $allowed_exts, true ) || empty( $check['type'] ) || ! in_array( strtolower( $check['type'] ), $allowed_mimes, true ) ) {
                        $upload_ok = false;
                    }
                }

                if ( $upload_ok ) {
                    require_once ABSPATH . 'wp-admin/includes/image.php';
                    require_once ABSPATH . 'wp-admin/includes/file.php';
                    require_once ABSPATH . 'wp-admin/includes/media.php';

                    $attach_id = media_handle_upload( 'staff_picture', $post_id );
                    if ( ! is_wp_error( $attach_id ) ) {
                        set_post_thumbnail( $post_id, $attach_id );
                    }
                } else {
                    $tab_errors[] = __( 'Could not update photo. File must be a valid JPG, PNG, or WebP image under 5MB.', 'staff-profiles' );
                }
            }
            break;
    }

    if ( ! empty( $tab_errors ) ) {
        set_transient( 'sp_tab_notice_' . $post_id, array(
            'type' => 'error',
            'msg'  => implode( '<br>', $tab_errors ),
        ), 45 );
    } else {
        set_transient( 'sp_tab_notice_' . $post_id, array(
            'type' => 'success',
            'msg'  => sprintf( __( 'Changes to %s saved successfully!', 'staff-profiles' ), strtoupper( $active_tab ) ),
        ), 45 );
    }

    $redirect_url = add_query_arg( array(
        'profile_id' => $post_id,
        'tab'        => $active_tab,
    ), home_url( '/edit-profile/' ) );

    wp_safe_redirect( $redirect_url );
    exit;
}
add_action( 'init', 'sp_handle_profile_tab_save' );

/**
 * Handle BibTeX (.bib) file upload and parsing.
 */
function sp_handle_bibtex_upload() {
    if ( ! isset( $_POST['sp_bibtex_upload_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['sp_bibtex_upload_nonce'] ), 'sp_bibtex_upload_action' ) ) {
        return;
    }

    if ( ! is_user_logged_in() ) {
        return;
    }

    $post_id  = intval( $_POST['profile_post_id'] ?? 0 );
    $post_obj = get_post( $post_id );
    if ( ! $post_obj ) {
        return;
    }

    if ( ! sp_can_edit_profile( $post_id ) ) {
        wp_die( esc_html__( 'Unauthorized access. You do not have permission to edit this profile.', 'staff-profiles' ) );
    }

    if ( empty( $_FILES['bibtex_file']['name'] ) ) {
        set_transient( 'sp_tab_notice_' . $post_id, array( 'type' => 'error', 'msg' => __( 'Please select a valid .bib BibTeX file to upload.', 'staff-profiles' ) ), 45 );
        wp_safe_redirect( add_query_arg( array( 'profile_id' => $post_id, 'tab' => 'publications' ), home_url( '/edit-profile/' ) ) );
        exit;
    }

    $file = $_FILES['bibtex_file'];
    if ( ! empty( $file['error'] ) && UPLOAD_ERR_OK !== $file['error'] ) {
        set_transient( 'sp_tab_notice_' . $post_id, array( 'type' => 'error', 'msg' => __( 'File upload failed. Please try again.', 'staff-profiles' ) ), 45 );
        wp_safe_redirect( add_query_arg( array( 'profile_id' => $post_id, 'tab' => 'publications' ), home_url( '/edit-profile/' ) ) );
        exit;
    }

    if ( ! is_uploaded_file( $file['tmp_name'] ) || $file['size'] > 2 * 1024 * 1024 ) {
        set_transient( 'sp_tab_notice_' . $post_id, array( 'type' => 'error', 'msg' => __( 'Invalid file or file exceeds maximum allowed size of 2MB.', 'staff-profiles' ) ), 45 );
        wp_safe_redirect( add_query_arg( array( 'profile_id' => $post_id, 'tab' => 'publications' ), home_url( '/edit-profile/' ) ) );
        exit;
    }

    $file_ext = strtolower( pathinfo( $file['name'], PATHINFO_EXTENSION ) );
    if ( 'bib' !== $file_ext && 'txt' !== $file_ext ) {
        set_transient( 'sp_tab_notice_' . $post_id, array( 'type' => 'error', 'msg' => __( 'Invalid file format. Please upload a .bib or .txt BibTeX file.', 'staff-profiles' ) ), 45 );
        wp_safe_redirect( add_query_arg( array( 'profile_id' => $post_id, 'tab' => 'publications' ), home_url( '/edit-profile/' ) ) );
        exit;
    }

    $file_content = file_get_contents( $_FILES['bibtex_file']['tmp_name'] );
    if ( empty( $file_content ) ) {
        set_transient( 'sp_tab_notice_' . $post_id, array( 'type' => 'error', 'msg' => __( 'The uploaded file was empty.', 'staff-profiles' ) ), 45 );
        wp_safe_redirect( add_query_arg( array( 'profile_id' => $post_id, 'tab' => 'publications' ), home_url( '/edit-profile/' ) ) );
        exit;
    }

    $parsed_pubs = sp_parse_bibtex( $file_content );
    if ( empty( $parsed_pubs ) ) {
        set_transient( 'sp_tab_notice_' . $post_id, array( 'type' => 'error', 'msg' => __( 'No valid BibTeX citations could be parsed from the file. Please verify its format.', 'staff-profiles' ) ), 45 );
        wp_safe_redirect( add_query_arg( array( 'profile_id' => $post_id, 'tab' => 'publications' ), home_url( '/edit-profile/' ) ) );
        exit;
    }

    sp_save_profile_publications( $post_id, $parsed_pubs );

    set_transient( 'sp_tab_notice_' . $post_id, array(
        'type' => 'success',
        'msg'  => sprintf( __( 'Success! %d publications parsed and formatted in APA style.', 'staff-profiles' ), count( $parsed_pubs ) ),
    ), 45 );

    wp_safe_redirect( add_query_arg( array( 'profile_id' => $post_id, 'tab' => 'publications' ), home_url( '/edit-profile/' ) ) );
    exit;
}
add_action( 'init', 'sp_handle_bibtex_upload' );

/**
 * Handle manual publication addition or deletion.
 */
function sp_handle_manual_publication() {
    if ( isset( $_POST['sp_add_manual_pub_nonce'] ) && wp_verify_nonce( sanitize_key( $_POST['sp_add_manual_pub_nonce'] ), 'sp_add_manual_pub_action' ) ) {
        if ( ! is_user_logged_in() ) {
            return;
        }

        $post_id  = intval( $_POST['profile_post_id'] ?? 0 );
        $post_obj = get_post( $post_id );
        if ( ! $post_obj ) {
            return;
        }

        if ( ! sp_can_edit_profile( $post_id ) ) {
            return;
        }

        $title   = sanitize_text_field( wp_unslash( $_POST['pub_title'] ?? '' ) );
        $authors = sanitize_text_field( wp_unslash( $_POST['pub_authors'] ?? '' ) );
        $year    = sanitize_text_field( wp_unslash( $_POST['pub_year'] ?? date( 'Y' ) ) );
        $journal = sanitize_text_field( wp_unslash( $_POST['pub_journal'] ?? '' ) );
        $url     = esc_url_raw( wp_unslash( $_POST['pub_url'] ?? '' ), array( 'http', 'https' ) );

        if ( ! empty( $title ) ) {
            $formatted_authors = sp_format_apa_authors( $authors );
            $apa               = ( ! empty( $formatted_authors ) ? esc_html( $formatted_authors ) . ' ' : '' ) . '(' . esc_html( $year ) . '). ' . esc_html( rtrim( $title, '.' ) ) . '. ';
            if ( ! empty( $journal ) ) {
                $apa .= '<em>' . esc_html( $journal ) . '</em>. ';
            }
            if ( ! empty( $url ) ) {
                $apa .= '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $url ) . '</a>';
            }

            $current_pubs = sp_get_profile_publications( $post_id );
            $new_item     = array(
                'bib_key'       => 'manual_' . time(),
                'entry_type'    => 'article',
                'title'         => $title,
                'authors'       => $authors,
                'pub_year'      => $year,
                'journal'       => $journal,
                'url'           => $url,
                'formatted_apa' => wp_kses_post( $apa ),
            );
            array_unshift( $current_pubs, $new_item );
            sp_save_profile_publications( $post_id, $current_pubs );

            set_transient( 'sp_tab_notice_' . $post_id, array( 'type' => 'success', 'msg' => __( 'Publication added successfully in APA style!', 'staff-profiles' ) ), 45 );
        }

        wp_safe_redirect( add_query_arg( array( 'profile_id' => $post_id, 'tab' => 'publications' ), home_url( '/edit-profile/' ) ) );
        exit;
    }

    // Delete publication
    if ( isset( $_GET['delete_pub'] ) && isset( $_GET['profile_id'] ) && check_admin_referer( 'sp_delete_pub_action' ) ) {
        if ( ! is_user_logged_in() ) {
            return;
        }
        $post_id = intval( $_GET['profile_id'] );
        $pub_idx = intval( $_GET['delete_pub'] );

        $post_obj = get_post( $post_id );
        if ( ! $post_obj ) {
            return;
        }

        if ( ! sp_can_edit_profile( $post_id ) ) {
            return;
        }

        $current_pubs = sp_get_profile_publications( $post_id );
        if ( isset( $current_pubs[ $pub_idx ] ) ) {
            unset( $current_pubs[ $pub_idx ] );
            $current_pubs = array_values( $current_pubs );
            sp_save_profile_publications( $post_id, $current_pubs );
            set_transient( 'sp_tab_notice_' . $post_id, array( 'type' => 'success', 'msg' => __( 'Publication removed.', 'staff-profiles' ) ), 45 );
        }

        wp_safe_redirect( add_query_arg( array( 'profile_id' => $post_id, 'tab' => 'publications' ), home_url( '/edit-profile/' ) ) );
        exit;
    }
}
add_action( 'init', 'sp_handle_manual_publication' );

/**
 * Handle Admin Reset of Step 2 Data.
 */
function sp_handle_admin_reset_step2() {
    if ( ! isset( $_POST['sp_admin_reset_step2_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['sp_admin_reset_step2_nonce'] ), 'sp_admin_reset_step2_action' ) ) {
        return;
    }

    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( esc_html__( 'Unauthorized. Only administrators can reset profile data.', 'staff-profiles' ) );
    }

    $post_id  = intval( $_POST['profile_post_id'] ?? 0 );
    $post_obj = get_post( $post_id );
    if ( ! $post_obj || 'staff_profile' !== $post_obj->post_type ) {
        return;
    }

    global $wpdb;

    delete_post_meta( $post_id, '_staff_bio' );
    delete_post_meta( $post_id, '_staff_qualifications' );
    delete_post_meta( $post_id, '_staff_research_interests' );
    delete_post_meta( $post_id, '_staff_classes' );
    delete_post_meta( $post_id, '_staff_relevant_links' );
    delete_post_meta( $post_id, '_staff_public_contacts' );
    delete_post_meta( $post_id, '_staff_publications_list' );

    $table_name = $wpdb->prefix . 'staff_publications';
    $wpdb->delete( $table_name, array( 'post_id' => $post_id ), array( '%d' ) );

    set_transient( 'sp_tab_notice_' . $post_id, array(
        'type' => 'success',
        'msg'  => __( 'Profile Step 2 data has been completely reset. All sections (Bio, Qualifications, Research, Publications, Classes, Links, Contacts) have been cleared.', 'staff-profiles' ),
    ), 60 );

    wp_safe_redirect( add_query_arg( array( 'profile_id' => $post_id, 'tab' => 'bio' ), home_url( '/edit-profile/' ) ) );
    exit;
}
add_action( 'init', 'sp_handle_admin_reset_step2' );

/**
 * Handle Admin Permanent Deletion of Staff Profile.
 */
function sp_handle_admin_delete_profile() {
    if ( ! isset( $_POST['sp_admin_delete_profile_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['sp_admin_delete_profile_nonce'] ), 'sp_admin_delete_profile_action' ) ) {
        return;
    }

    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( esc_html__( 'Unauthorized. Only administrators can delete staff profiles.', 'staff-profiles' ) );
    }

    $post_id  = intval( $_POST['profile_post_id'] ?? 0 );
    $post_obj = get_post( $post_id );
    if ( ! $post_obj || 'staff_profile' !== $post_obj->post_type ) {
        return;
    }

    $post_title = $post_obj->post_title;
    global $wpdb;

    $table_name = $wpdb->prefix . 'staff_publications';
    $wpdb->delete( $table_name, array( 'post_id' => $post_id ), array( '%d' ) );

    wp_delete_post( $post_id, true );

    set_transient( 'sp_step1_notice', array(
        'type' => 'success',
        'msg'  => sprintf( __( 'Staff profile "%s" was permanently deleted.', 'staff-profiles' ), esc_html( $post_title ) ),
    ), 60 );

    wp_safe_redirect( home_url( '/edit-profile/' ) );
    exit;
}
add_action( 'init', 'sp_handle_admin_delete_profile' );

/**
 * Handle Admin Provisioning / Regenerating Profile Owner Login Credentials.
 */
function sp_handle_admin_grant_owner_login() {
    if ( ! isset( $_POST['sp_grant_owner_login_nonce'] ) ) {
        return;
    }

    $post_id = absint( $_POST['profile_post_id'] ?? 0 );
    if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['sp_grant_owner_login_nonce'] ) ), 'sp_grant_owner_login_action' ) ) {
        wp_die( esc_html__( 'Security check failed. Please reload the profile page and try again.', 'staff-profiles' ) );
    }

    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( esc_html__( 'Unauthorized. Only administrators can provision profile owner accounts.', 'staff-profiles' ) );
    }

    $post_obj = get_post( $post_id );
    if ( ! $post_obj || 'staff_profile' !== $post_obj->post_type ) {
        wp_die( esc_html__( 'The selected staff profile could not be found. Please reload the profile page and try again.', 'staff-profiles' ) );
    }

    $inst_email = sanitize_email( get_post_meta( $post_id, '_staff_institutional_email', true ) );
    if ( empty( $inst_email ) || ! is_email( $inst_email ) ) {
        set_transient( 'sp_tab_notice_' . $post_id, array(
            'type' => 'error',
            'msg'  => __( 'Error: No valid institutional email address is configured for this profile. Please update the email in the "Basic Details & Photo" tab first.', 'staff-profiles' ),
        ), 45 );
        wp_safe_redirect( add_query_arg( array( 'profile_id' => $post_id, 'tab' => 'basic' ), home_url( '/edit-profile/' ) ) );
        exit;
    }

    $staff_title    = $post_obj->post_title;
    $password       = wp_generate_password( 14, true, false );
    $is_new         = false;
    $user_id        = email_exists( $inst_email );
    $login_username = '';

    if ( $user_id ) {
        $target_user     = get_userdata( $user_id );
        $is_admin_target = $target_user && ( in_array( 'administrator', (array) $target_user->roles, true ) || user_can( $target_user, 'manage_options' ) );
        $is_current_user = ( (int) $user_id === (int) get_current_user_id() );

        if ( $is_admin_target || $is_current_user ) {
            set_transient( 'sp_tab_notice_' . $post_id, array(
                'type' => 'error',
                'msg'  => sprintf( __( 'The institutional email "%1$s" belongs to a protected administrator account ("%2$s"). No credentials were changed and the profile was not linked to that account. Update the profile with the staff owner\'s unique institutional email before generating login credentials.', 'staff-profiles' ), esc_html( $inst_email ), esc_html( $target_user ? $target_user->user_login : $inst_email ) ),
            ), 60 );

            wp_safe_redirect( add_query_arg( array( 'profile_id' => $post_id, 'tab' => 'basic' ), home_url( '/edit-profile/' ) ) );
            exit;
        }

        wp_set_password( $password, $user_id );
        $user_data      = get_userdata( $user_id );
        $login_username = $user_data ? $user_data->user_login : $inst_email;

        $user_obj = new WP_User( $user_id );
        if ( ! in_array( 'administrator', (array) $user_obj->roles, true ) && ! in_array( 'profile_creator', (array) $user_obj->roles, true ) ) {
            $user_obj->set_role( 'profile_editor' );
        }
    } else {
        $username = sanitize_user( $inst_email );
        if ( username_exists( $username ) ) {
            $parts    = explode( '@', $inst_email );
            $username = sanitize_user( $parts[0] );
            if ( username_exists( $username ) ) {
                $username .= '_' . wp_rand( 10, 999 );
            }
        }

        $user_id = wp_create_user( $username, $password, $inst_email );
        if ( is_wp_error( $user_id ) ) {
            set_transient( 'sp_tab_notice_' . $post_id, array(
                'type' => 'error',
                'msg'  => sprintf( __( 'Could not provision user account: %s', 'staff-profiles' ), $user_id->get_error_message() ),
            ), 45 );
            wp_safe_redirect( add_query_arg( array( 'profile_id' => $post_id, 'tab' => 'bio' ), home_url( '/edit-profile/' ) ) );
            exit;
        }

        $is_new   = true;
        $user_obj = new WP_User( $user_id );
        $user_obj->set_role( 'profile_editor' );
        wp_update_user( array(
            'ID'           => $user_id,
            'display_name' => $staff_title,
        ) );
        $login_username = $username;
    }

    wp_update_post( array(
        'ID'          => $post_id,
        'post_author' => $user_id,
    ) );

    $login_url      = home_url( '/login/' );
    $inst_name      = sp_get_institution_setting( 'institution_name', 'Staff Profiles Website' );
    $support_office = sp_get_institution_setting( 'support_office', 'IT Support Office' );
    $motto          = sp_get_institution_setting( 'institution_motto', '' );

    $subject = sprintf( __( '%s - Login Credentials', 'staff-profiles' ), $inst_name );
    $headers = array( 'Content-Type: text/plain; charset=UTF-8' );
    $message = sprintf(
        "Dear %1\$s,\n\n" .
        "Your access credentials for %2\$s have been configured:\n\n" .
        "--------------------------------------------------\n" .
        "Portal Sign-In URL: %3\$s\n" .
        "Username / Login ID: %4\$s\n" .
        "Institutional Email: %5\$s\n" .
        "Password: %6\$s\n" .
        "--------------------------------------------------\n\n" .
        "You can now sign in at the portal to manage your biography, qualifications, research interests, publications, classes, and public contact information.\n\n" .
        "PASSWORD POLICY:\n" .
        "Please keep this password secure. If you ever require a password reset or login assistance, contact %7\$s.\n\n" .
        "Best regards,\n" .
        "%7\$s\n" .
        "%2\$s%8\$s",
        $staff_title,
        $inst_name,
        $login_url,
        $login_username,
        $inst_email,
        $password,
        $support_office,
        ! empty( $motto ) ? "\n" . $motto : ''
    );

    $mail_sent = wp_mail( $inst_email, $subject, $message, $headers );

    set_transient( 'sp_admin_cred_flash_' . $post_id . '_' . get_current_user_id(), array(
        'name'       => $staff_title,
        'username'   => $login_username,
        'email'      => $inst_email,
        'password'   => $password,
        'login_url'  => $login_url,
        'is_new'     => $is_new,
        'created_at' => current_time( 'mysql' ),
    ), 300 );

    if ( $mail_sent ) {
        $notice = array(
            'type' => 'success',
            'msg'  => sprintf( __( 'Login credentials for "%s" successfully %s and dispatched to %s. You can review and copy the credentials below.', 'staff-profiles' ), esc_html( $staff_title ), $is_new ? 'generated' : 'reset', esc_html( $inst_email ) ),
        );
    } else {
        $notice = array(
            'type' => 'error',
            'msg'  => sprintf( __( 'Login credentials for "%1$s" were %2$s, but the email could not be sent to %3$s. Copy the credentials from the card below and share them securely; check the site email configuration.', 'staff-profiles' ), esc_html( $staff_title ), $is_new ? 'generated' : 'reset', esc_html( $inst_email ) ),
        );
    }
    set_transient( 'sp_tab_notice_' . $post_id, $notice, 60 );

    wp_safe_redirect( add_query_arg( array( 'profile_id' => $post_id, 'tab' => 'bio' ), home_url( '/edit-profile/' ) ) );
    exit;
}
add_action( 'init', 'sp_handle_admin_grant_owner_login' );

/**
 * Handle Admin Toggle of Global Profile Owner Self-Editing.
 */
function sp_handle_admin_toggle_global_self_edit() {
    if ( ! isset( $_POST['sp_admin_toggle_global_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['sp_admin_toggle_global_nonce'] ), 'sp_admin_toggle_global_action' ) ) {
        return;
    }

    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( esc_html__( 'Unauthorized. Only administrators can change global editing policy.', 'staff-profiles' ) );
    }

    $post_id = intval( $_POST['profile_post_id'] ?? 0 );
    $current = (int) get_option( 'sp_disable_owner_self_editing_global', 0 );
    $new_val = ( 1 === $current ) ? 0 : 1;

    update_option( 'sp_disable_owner_self_editing_global', $new_val );

    $msg = ( 1 === $new_val )
        ? __( 'Global Profile Owner Self-Editing is now DISABLED across the institution. Profile owners can no longer edit their profiles directly.', 'staff-profiles' )
        : __( 'Global Profile Owner Self-Editing is now ENABLED across the institution.', 'staff-profiles' );

    set_transient( 'sp_tab_notice_' . $post_id, array( 'type' => 'success', 'msg' => $msg ), 45 );

    wp_safe_redirect( add_query_arg( array( 'profile_id' => $post_id, 'tab' => 'bio' ), home_url( '/edit-profile/' ) ) );
    exit;
}
add_action( 'init', 'sp_handle_admin_toggle_global_self_edit' );

/**
 * Handle Admin Toggle of Individual Profile Self-Editing.
 */
function sp_handle_admin_toggle_profile_self_edit() {
    if ( ! isset( $_POST['sp_admin_toggle_profile_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['sp_admin_toggle_profile_nonce'] ), 'sp_admin_toggle_profile_action' ) ) {
        return;
    }

    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( esc_html__( 'Unauthorized. Only administrators can change profile editing permissions.', 'staff-profiles' ) );
    }

    $post_id  = intval( $_POST['profile_post_id'] ?? 0 );
    $post_obj = get_post( $post_id );
    if ( ! $post_obj || 'staff_profile' !== $post_obj->post_type ) {
        return;
    }

    $current_status = get_post_meta( $post_id, '_staff_self_editing_disabled', true );
    $new_status     = ( 'yes' === $current_status ) ? 'no' : 'yes';

    update_post_meta( $post_id, '_staff_self_editing_disabled', $new_status );

    $msg = ( 'yes' === $new_status )
        ? sprintf( __( 'Self-editing for "%s" has been DISABLED. The profile owner cannot edit this profile.', 'staff-profiles' ), esc_html( $post_obj->post_title ) )
        : sprintf( __( 'Self-editing for "%s" has been ENABLED. The profile owner can edit this profile.', 'staff-profiles' ), esc_html( $post_obj->post_title ) );

    set_transient( 'sp_tab_notice_' . $post_id, array( 'type' => 'success', 'msg' => $msg ), 45 );

    wp_safe_redirect( add_query_arg( array( 'profile_id' => $post_id, 'tab' => 'bio' ), home_url( '/edit-profile/' ) ) );
    exit;
}
add_action( 'init', 'sp_handle_admin_toggle_profile_self_edit' );

/* ==========================================================================
   8. TEMPLATE ROUTING & VIRTUAL ENDPOINTS
   ========================================================================== */

function sp_staff_enqueue_frontend_assets() {
    wp_enqueue_style( 'dashicons' );

    // Only enqueue the fallback plugin stylesheet if another theme is active.
    if ( get_stylesheet() !== 'staff-profiles-theme' ) {
        wp_enqueue_style(
            'staff-profiles-css',
            SP_STAFF_URL . 'assets/css/staff-profiles.css',
            array( 'dashicons' ),
            SP_STAFF_VERSION
        );
    }
}
add_action( 'wp_enqueue_scripts', 'sp_staff_enqueue_frontend_assets' );

/**
 * Extract the requested slug from REQUEST_URI or PATH_INFO.
 * Correctly strips subdirectories (e.g. /staff-profiles/) and gateway scripts (e.g. /index.php/).
 */
function sp_staff_get_requested_slug() {
    $uri_path = parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH );
    $uri_path = trim( (string) $uri_path, '/' );

    if ( empty( $uri_path ) ) {
        return '';
    }

    $segments = array_values( array_filter( explode( '/', $uri_path ) ) );

    // Strip WordPress subdirectory if installed in a subdirectory
    $home_path = trim( (string) parse_url( home_url(), PHP_URL_PATH ), '/' );
    if ( ! empty( $home_path ) ) {
        $home_segments = array_values( array_filter( explode( '/', $home_path ) ) );
        $matches_home  = count( $segments ) >= count( $home_segments );
        if ( $matches_home ) {
            foreach ( $home_segments as $i => $seg ) {
                if ( $segments[ $i ] !== $seg ) {
                    $matches_home = false;
                    break;
                }
            }
            if ( $matches_home ) {
                $segments = array_slice( $segments, count( $home_segments ) );
            }
        }
    }

    if ( ! empty( $segments ) && 'index.php' === $segments[0] ) {
        array_shift( $segments );
    }

    if ( ! empty( $segments ) && 'profile' === $segments[0] ) {
        array_shift( $segments );
    }

    if ( ! empty( $segments ) ) {
        return sanitize_title( $segments[0] );
    }

    return '';
}

/**
 * Resolve a profile post ID from a requested slug.
 * Checks post_name, sanitized slug, and institutional email prefix.
 */
function sp_staff_resolve_profile_post_id( $slug ) {
    if ( empty( $slug ) ) {
        return 0;
    }

    $reserved = array( 'login', 'register-profile', 'edit-profile', 'profiles', 'wp-admin', 'wp-login.php', 'wp-json', 'feed', 'wp-content', 'wp-includes' );
    if ( in_array( $slug, $reserved, true ) ) {
        return 0;
    }

    global $wpdb;

    // 1. Direct post_name lookup
    $post_id = $wpdb->get_var( $wpdb->prepare(
        "SELECT ID FROM {$wpdb->posts} WHERE post_name = %s AND post_type = 'staff_profile' AND post_status = 'publish' LIMIT 1",
        $slug
    ) );

    if ( $post_id ) {
        return (int) $post_id;
    }

    // 2. Sanitized slug lookup
    $clean_slug = sanitize_title( $slug );
    if ( $clean_slug !== $slug ) {
        $post_id = $wpdb->get_var( $wpdb->prepare(
            "SELECT ID FROM {$wpdb->posts} WHERE post_name = %s AND post_type = 'staff_profile' AND post_status = 'publish' LIMIT 1",
            $clean_slug
        ) );
        if ( $post_id ) {
            return (int) $post_id;
        }
    }

    // 3. Institutional Email prefix lookup (e.g. john.doe@school.ac.ke)
    $email_like = $wpdb->esc_like( $slug ) . '@%';
    $post_id    = $wpdb->get_var( $wpdb->prepare(
        "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_staff_institutional_email' AND meta_value LIKE %s LIMIT 1",
        $email_like
    ) );

    if ( $post_id ) {
        $status = get_post_status( $post_id );
        if ( 'publish' === $status ) {
            return (int) $post_id;
        }
    }

    return 0;
}

/**
 * Intercept request parse and populate query vars for staff profiles.
 */
function sp_staff_request_filter( $query_vars ) {
    if ( is_admin() ) {
        return $query_vars;
    }

    $slug = sp_staff_get_requested_slug();
    if ( ! empty( $slug ) ) {
        $post_id = sp_staff_resolve_profile_post_id( $slug );
        if ( $post_id ) {
            $post = get_post( $post_id );
            if ( $post ) {
                $query_vars['p']             = $post_id;
                $query_vars['post_type']     = 'staff_profile';
                $query_vars['name']          = $post->post_name;
                $query_vars['staff_profile'] = $post->post_name;
            }
        }
    }

    return $query_vars;
}
add_filter( 'request', 'sp_staff_request_filter', 1 );

/**
 * Enforce query flags in pre_get_posts so WP_Query executes single profile query.
 */
function sp_staff_pre_get_posts_handler( $query ) {
    if ( ! is_admin() && $query->is_main_query() ) {
        $uri_path      = trim( (string) parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH ), '/' );
        $home_path     = trim( (string) parse_url( home_url(), PHP_URL_PATH ), '/' );
        $relative_path = $uri_path;

        if ( ! empty( $home_path ) && ( $relative_path === $home_path || strpos( $relative_path, $home_path . '/' ) === 0 ) ) {
            $relative_path = trim( substr( $relative_path, strlen( $home_path ) ), '/' );
        }
        if ( 'index.php' === $relative_path || strpos( $relative_path, 'index.php/' ) === 0 ) {
            $relative_path = trim( substr( $relative_path, strlen( 'index.php' ) ), '/' );
        }

        if ( empty( $relative_path ) ) {
            $query->is_home              = true;
            $query->is_front_page        = true;
            $query->is_single            = false;
            $query->is_singular          = false;
            $query->is_page              = false;
            $query->is_archive           = false;
            $query->is_post_type_archive = false;
            $query->is_404               = false;
            return;
        }

        $slug = sp_staff_get_requested_slug();
        if ( ! empty( $slug ) && ! in_array( $slug, array( 'login', 'register-profile', 'edit-profile', 'profiles' ), true ) ) {
            $post_id = sp_staff_resolve_profile_post_id( $slug );
            if ( $post_id ) {
                $post = get_post( $post_id );
                if ( $post ) {
                    $query->set( 'p', $post_id );
                    $query->set( 'post_type', 'staff_profile' );
                    $query->set( 'name', $post->post_name );
                    $query->is_single            = true;
                    $query->is_singular          = true;
                    $query->is_home              = false;
                    $query->is_front_page        = false;
                    $query->is_archive           = false;
                    $query->is_post_type_archive = false;
                    $query->is_page              = false;
                    $query->is_404               = false;
                    return;
                }
            }
        }

        $page_slug = basename( $relative_path );
        if ( in_array( $page_slug, array( 'login', 'register-profile', 'edit-profile', 'profiles' ), true ) ) {
            $query->is_404 = false;
            status_header( 200 );
        }
    }
}
add_action( 'pre_get_posts', 'sp_staff_pre_get_posts_handler', 1 );

/**
 * Template loader: Loads single-staff_profile.php and directory templates.
 */
function sp_staff_template_loader( $template ) {
    $uri_path      = trim( (string) parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH ), '/' );
    $home_path     = trim( (string) parse_url( home_url(), PHP_URL_PATH ), '/' );
    $relative_path = $uri_path;

    if ( ! empty( $home_path ) && ( $relative_path === $home_path || strpos( $relative_path, $home_path . '/' ) === 0 ) ) {
        $relative_path = trim( substr( $relative_path, strlen( $home_path ) ), '/' );
    }
    if ( 'index.php' === $relative_path || strpos( $relative_path, 'index.php/' ) === 0 ) {
        $relative_path = trim( substr( $relative_path, strlen( 'index.php' ) ), '/' );
    }

    // 1. Front Page
    if ( empty( $relative_path ) || is_front_page() || is_home() ) {
        $theme_front = locate_template( array( 'front-page.php' ) );
        if ( ! empty( $theme_front ) ) {
            return $theme_front;
        }
        $plugin_front = SP_STAFF_PATH . 'templates/front-page.php';
        if ( file_exists( $plugin_front ) ) {
            return $plugin_front;
        }
    }

    // 2. Direct Slug Resolution for Staff Profiles
    $slug = sp_staff_get_requested_slug();
    if ( ! empty( $slug ) && ! in_array( $slug, array( 'login', 'register-profile', 'edit-profile', 'profiles' ), true ) ) {
        $post_id = sp_staff_resolve_profile_post_id( $slug );
        if ( $post_id ) {
            global $wp_query, $post;
            $post                    = get_post( $post_id );
            $wp_query->posts         = array( $post );
            $wp_query->post          = $post;
            $wp_query->post_count    = 1;
            $wp_query->is_single     = true;
            $wp_query->is_singular   = true;
            $wp_query->is_home       = false;
            $wp_query->is_front_page = false;
            $wp_query->is_page       = false;
            $wp_query->is_archive    = false;
            $wp_query->is_404        = false;
            setup_postdata( $post );

            $theme_template = locate_template( array( 'single-staff_profile.php' ) );
            if ( ! empty( $theme_template ) ) {
                return $theme_template;
            }
            $plugin_template = SP_STAFF_PATH . 'templates/single-staff_profile.php';
            if ( file_exists( $plugin_template ) ) {
                return $plugin_template;
            }
        }
    }

    // 3. Query var or is_singular check
    if ( is_singular( 'staff_profile' ) || get_query_var( 'staff_profile' ) ) {
        $theme_template = locate_template( array( 'single-staff_profile.php' ) );
        if ( ! empty( $theme_template ) ) {
            return $theme_template;
        }
        $plugin_template = SP_STAFF_PATH . 'templates/single-staff_profile.php';
        if ( file_exists( $plugin_template ) ) {
            return $plugin_template;
        }
    }

    // 4. Standalone Pages
    $page_slug = basename( $relative_path );

    if ( 'login' === $page_slug || is_page( 'login' ) ) {
        $login_tpl = locate_template( array( 'page-login.php' ) );
        if ( $login_tpl ) {
            return $login_tpl;
        }
    }

    if ( 'register-profile' === $page_slug || is_page( 'register-profile' ) ) {
        $reg_tpl = locate_template( array( 'page-register-profile.php' ) );
        if ( $reg_tpl ) {
            return $reg_tpl;
        }
    }

    if ( 'edit-profile' === $page_slug || is_page( 'edit-profile' ) ) {
        $edit_tpl = locate_template( array( 'page-edit-profile.php' ) );
        if ( $edit_tpl ) {
            return $edit_tpl;
        }
    }

    if ( 'profiles' === $page_slug || is_page( 'profiles' ) ) {
        $profiles_tpl = locate_template( array( 'page-profiles.php' ) );
        if ( ! empty( $profiles_tpl ) ) {
            return $profiles_tpl;
        }
        $plugin_profiles_tpl = SP_STAFF_PATH . 'templates/page-profiles.php';
        if ( file_exists( $plugin_profiles_tpl ) ) {
            return $plugin_profiles_tpl;
        }
    }

    return $template;
}
add_filter( 'template_include', 'sp_staff_template_loader', 99 );

/* ==========================================================================
   9. SHORTCODES
   ========================================================================== */

function sp_profile_creation_form_shortcode() {
    return sp_render_step1_creation_form();
}
add_shortcode( 'staff_profile_creation_form', 'sp_profile_creation_form_shortcode' );

function sp_profile_edit_form_shortcode() {
    return sp_render_step2_tabbed_editor();
}
add_shortcode( 'staff_profile_edit_form', 'sp_profile_edit_form_shortcode' );
