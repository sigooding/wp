<?php
/**
 * Preserve and restore theme customisations (Customizer options, logos, menu
 * locations and Additional CSS) across theme folder renames and ZIP uploads.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

const NEXORA_SAVED_MODS_OPTION = 'nexora_trade_saved_theme_mods';
const NEXORA_MIGRATION_OPTION  = 'nexora_trade_mods_migration';

/** True when another stylesheet slug belongs to an Aqara Trade Partner Portal install. */
function nexora_is_portal_mods_candidate( $slug, $mods ) {
    $slug = (string) $slug;
    if ( '' === $slug || ! is_array( $mods ) ) { return false; }

    foreach ( array_keys( $mods ) as $key ) {
        if ( is_string( $key ) && 0 === strpos( $key, 'nexora_' ) ) {
            return true;
        }
    }
    if ( ! empty( $mods['nav_menu_locations'] ) && is_array( $mods['nav_menu_locations'] ) ) {
        if ( isset( $mods['nav_menu_locations']['footer_explore'] ) || isset( $mods['nav_menu_locations']['footer_resources'] ) ) {
            return true;
        }
    }
    if ( function_exists( 'wp_get_theme' ) ) {
        $theme = wp_get_theme( $slug );
        if ( $theme && $theme->exists() ) {
            $domain   = (string) $theme->get( 'TextDomain' );
            $name     = (string) $theme->get( 'Name' );
            $template = (string) $theme->get_template();
            if ( 'nexora-trade' === $domain || 'Aqara Trade Partner Portal' === $name || ( function_exists( 'get_template' ) && $template === get_template() ) ) {
                return true;
            }
        }
    }
    return in_array( $slug, array( 'wp-main', 'wp', 'nexora-trade', 'aqara-trade-theme', 'aqara-trade-partner-portal' ), true );
}

/** Read Additional CSS stored for a given stylesheet slug, if any. */
function nexora_read_stylesheet_custom_css( $slug, $mods = array() ) {
    if ( '' !== $slug && function_exists( 'wp_get_custom_css' ) ) {
        $css = trim( (string) wp_get_custom_css( $slug ) );
        if ( '' !== $css ) { return $css; }
    }
    if ( is_array( $mods ) && ! empty( $mods['custom_css_post_id'] ) && (int) $mods['custom_css_post_id'] > 0 && function_exists( 'get_post' ) ) {
        $post = get_post( (int) $mods['custom_css_post_id'] );
        if ( $post && 'custom_css' === $post->post_type && '' !== trim( (string) $post->post_content ) ) {
            return (string) $post->post_content;
        }
    }
    return '';
}

/** Score how many meaningful user customisations a theme_mods array holds. */
function nexora_meaningful_mods_score( $mods, $slug = '', $extra_css = '' ) {
    if ( ! is_array( $mods ) ) { return 0; }
    $score = 0;
    foreach ( $mods as $key => $value ) {
        if ( is_string( $key ) && 0 === strpos( $key, 'nexora_' ) && null !== $value && '' !== $value ) {
            $score += 2;
        }
    }
    if ( ! empty( $mods['custom_logo'] ) && (int) $mods['custom_logo'] > 0 ) {
        $score += 3;
    }
    if ( ! empty( $mods['nav_menu_locations'] ) && is_array( $mods['nav_menu_locations'] ) ) {
        foreach ( $mods['nav_menu_locations'] as $menu_id ) {
            if ( (int) $menu_id > 0 ) { $score += 3; }
        }
    }
    $css = '' !== trim( (string) $extra_css ) ? (string) $extra_css : nexora_read_stylesheet_custom_css( $slug, $mods );
    if ( '' !== trim( $css ) ) {
        $score += 2;
    }
    return $score;
}

/** Copy static asset files (images/PDFs) from an older theme folder when missing in the active folder. */
function nexora_copy_missing_theme_assets( $source_slug ) {
    if ( '' === $source_slug || ! function_exists( 'get_theme_root' ) || ! function_exists( 'get_template_directory' ) ) {
        return;
    }
    $old_assets = trailingslashit( get_theme_root() ) . $source_slug . '/assets';
    $new_assets = trailingslashit( get_template_directory() ) . 'assets';
    if ( $old_assets === $new_assets || ! is_dir( $old_assets ) || ! is_dir( $new_assets ) || ! is_writable( $new_assets ) ) {
        return;
    }
    $allowed = array( 'jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'pdf', 'ico', 'woff', 'woff2', 'ttf', 'txt', 'css' );
    $entries = @scandir( $old_assets );
    if ( ! is_array( $entries ) ) { return; }
    foreach ( $entries as $entry ) {
        if ( '.' === $entry || '..' === $entry ) { continue; }
        $from = $old_assets . '/' . $entry;
        $to   = $new_assets . '/' . $entry;
        if ( ! is_file( $from ) || file_exists( $to ) ) { continue; }
        $ext = strtolower( (string) pathinfo( $entry, PATHINFO_EXTENSION ) );
        if ( in_array( $ext, $allowed, true ) ) {
            @copy( $from, $to );
        }
    }
}

/** Extract portable keys from a theme_mods array. */
function nexora_extract_portable_mods( $mods ) {
    if ( ! is_array( $mods ) ) { return array(); }
    $portable = array();
    foreach ( $mods as $key => $value ) {
        if ( ! is_string( $key ) ) { continue; }
        if ( 'custom_logo' === $key || 0 === strpos( $key, 'nexora_' ) ) {
            $portable[ $key ] = $value;
        }
    }
    if ( ! empty( $mods['nav_menu_locations'] ) && is_array( $mods['nav_menu_locations'] ) ) {
        $locations = array();
        foreach ( $mods['nav_menu_locations'] as $loc => $menu_id ) {
            $menu_id = (int) $menu_id;
            if ( $menu_id <= 0 ) { continue; }
            if ( function_exists( 'wp_get_nav_menu_object' ) && ! wp_get_nav_menu_object( $menu_id ) ) { continue; }
            $locations[ $loc ] = $menu_id;
        }
        if ( ! empty( $locations ) ) {
            $portable['nav_menu_locations'] = $locations;
        }
    }
    return $portable;
}

/** Save a folder-independent backup of the active theme's customisations. */
function nexora_backup_current_theme_mods() {
    static $running = false;
    if ( $running ) { return; }
    $running = true;

    $slug = get_stylesheet();
    $mods = get_option( 'theme_mods_' . $slug, array() );
    $css  = nexora_read_stylesheet_custom_css( $slug, $mods );
    if ( nexora_meaningful_mods_score( $mods, $slug, $css ) > 0 ) {
        update_option(
            NEXORA_SAVED_MODS_OPTION,
            array(
                'source_slug' => $slug,
                'updated_at'  => time(),
                'mods'        => nexora_extract_portable_mods( $mods ),
                'css'         => $css,
            ),
            false
        );
    }
    $running = false;
}

add_action( 'customize_save_after', 'nexora_backup_current_theme_mods' );
add_action( 'updated_option', function ( $option ) {
    if ( 'theme_mods_' . get_stylesheet() === $option ) {
        nexora_backup_current_theme_mods();
    }
}, 10, 1 );
add_action( 'added_option', function ( $option ) {
    if ( 'theme_mods_' . get_stylesheet() === $option ) {
        nexora_backup_current_theme_mods();
    }
}, 10, 1 );

/** Apply customisations from a previous install or backup into the active stylesheet. */
function nexora_apply_mods_from_source( $source_mods, $source_slug = '', $overwrite = false, $fallback_css = '' ) {
    if ( ! is_array( $source_mods ) ) { return false; }
    $target_slug = get_stylesheet();
    $current     = get_option( 'theme_mods_' . $target_slug, array() );
    if ( ! is_array( $current ) ) { $current = array(); }
    unset( $current[0] );

    $portable = nexora_extract_portable_mods( $source_mods );
    $changed  = false;

    foreach ( $portable as $key => $value ) {
        if ( 'nav_menu_locations' === $key ) {
            $cur_locs = isset( $current['nav_menu_locations'] ) && is_array( $current['nav_menu_locations'] ) ? $current['nav_menu_locations'] : array();
            foreach ( $value as $loc => $menu_id ) {
                if ( $overwrite || empty( $cur_locs[ $loc ] ) ) {
                    if ( ! isset( $cur_locs[ $loc ] ) || (int) $cur_locs[ $loc ] !== (int) $menu_id ) {
                        $cur_locs[ $loc ] = (int) $menu_id;
                        $changed          = true;
                    }
                }
            }
            $current['nav_menu_locations'] = $cur_locs;
            continue;
        }
        $missing = ! array_key_exists( $key, $current ) || ( 'custom_logo' === $key && empty( $current['custom_logo'] ) );
        if ( $overwrite || $missing ) {
            if ( ! array_key_exists( $key, $current ) || $current[ $key ] !== $value ) {
                $current[ $key ] = $value;
                $changed         = true;
            }
        }
    }

    $source_css  = '' !== trim( (string) $fallback_css ) ? (string) $fallback_css : nexora_read_stylesheet_custom_css( $source_slug, $source_mods );
    $current_css = nexora_read_stylesheet_custom_css( $target_slug, $current );
    if ( '' !== trim( $source_css ) && ( $overwrite || '' === trim( $current_css ) ) && function_exists( 'wp_update_custom_css_post' ) ) {
        $css_post = wp_update_custom_css_post( $source_css, array( 'stylesheet' => $target_slug ) );
        if ( $css_post && ! is_wp_error( $css_post ) && ! empty( $css_post->ID ) ) {
            $current['custom_css_post_id'] = (int) $css_post->ID;
            $changed                       = true;
        }
    }

    if ( $changed ) {
        update_option( 'theme_mods_' . $target_slug, $current );
    }
    if ( '' !== $source_slug ) {
        nexora_copy_missing_theme_assets( $source_slug );
    }
    nexora_backup_current_theme_mods();
    return $changed;
}

/** Locate all other theme_mods_* entries in WordPress belonging to Aqara Trade Partner Portal. */
function nexora_find_other_portal_sources() {
    global $wpdb;
    $current_slug = get_stylesheet();
    $candidates   = array();

    if ( isset( $wpdb ) && is_object( $wpdb ) && ! empty( $wpdb->options ) && method_exists( $wpdb, 'get_col' ) ) {
        $option_names = $wpdb->get_col( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE 'theme\_mods\_%'" );
        if ( is_array( $option_names ) ) {
            foreach ( $option_names as $opt_name ) {
                $slug = substr( (string) $opt_name, strlen( 'theme_mods_' ) );
                if ( '' === $slug || $slug === $current_slug ) { continue; }
                $mods = get_option( $opt_name, array() );
                if ( ! nexora_is_portal_mods_candidate( $slug, $mods ) ) { continue; }
                $css   = nexora_read_stylesheet_custom_css( $slug, $mods );
                $score = nexora_meaningful_mods_score( $mods, $slug, $css );
                if ( $score > 0 ) {
                    $candidates[ $slug ] = array(
                        'slug'  => $slug,
                        'mods'  => $mods,
                        'css'   => $css,
                        'score' => $score,
                    );
                }
            }
        }
    }

    if ( function_exists( 'wp_get_themes' ) ) {
        foreach ( wp_get_themes() as $slug => $theme ) {
            if ( $slug === $current_slug || isset( $candidates[ $slug ] ) ) { continue; }
            $mods = get_option( 'theme_mods_' . $slug, array() );
            if ( ! nexora_is_portal_mods_candidate( $slug, $mods ) ) { continue; }
            $css   = nexora_read_stylesheet_custom_css( $slug, $mods );
            $score = nexora_meaningful_mods_score( $mods, $slug, $css );
            if ( $score > 0 ) {
                $candidates[ $slug ] = array(
                    'slug'  => $slug,
                    'mods'  => $mods,
                    'css'   => $css,
                    'score' => $score,
                );
            }
        }
    }

    uasort( $candidates, function ( $a, $b ) {
        return $b['score'] <=> $a['score'];
    } );

    return $candidates;
}

/** Carry customisations over automatically when activating another folder of this theme or a child theme. */
function nexora_migrate_on_theme_switch( $old_name, $old_theme = null ) {
    if ( ! ( $old_theme instanceof WP_Theme ) ) { return; }
    $old_slug = $old_theme->get_stylesheet();
    $cur_slug = get_stylesheet();
    if ( '' === $old_slug || $old_slug === $cur_slug ) { return; }

    $old_mods = get_option( 'theme_mods_' . $old_slug, array() );
    if ( ! nexora_is_portal_mods_candidate( $old_slug, $old_mods ) ) { return; }
    $old_score = nexora_meaningful_mods_score( $old_mods, $old_slug );
    if ( $old_score <= 0 ) { return; }

    $cur_mods  = get_option( 'theme_mods_' . $cur_slug, array() );
    $cur_score = nexora_meaningful_mods_score( $cur_mods, $cur_slug );
    $restored  = nexora_apply_mods_from_source( $old_mods, $old_slug, $old_score >= $cur_score );

    $state              = get_option( NEXORA_MIGRATION_OPTION, array() );
    $state              = is_array( $state ) ? $state : array();
    $state[ $cur_slug ] = array(
        'restored_from' => $restored ? $old_slug : '',
        'checked_at'    => time(),
    );
    update_option( NEXORA_MIGRATION_OPTION, $state, false );
}
add_action( 'after_switch_theme', 'nexora_migrate_on_theme_switch', 10, 2 );

/** One-time automatic recovery if the site already switched to a renamed theme directory before this update. */
function nexora_maybe_recover_theme_mods() {
    $cur_slug = get_stylesheet();
    if ( '' === $cur_slug ) { return; }

    $state = get_option( NEXORA_MIGRATION_OPTION, array() );
    $state = is_array( $state ) ? $state : array();
    if ( ! empty( $state[ $cur_slug ] ) ) {
        return;
    }

    $cur_mods   = get_option( 'theme_mods_' . $cur_slug, array() );
    $cur_score  = nexora_meaningful_mods_score( $cur_mods, $cur_slug );
    $candidates = nexora_find_other_portal_sources();
    $restored_from = '';

    if ( ! empty( $candidates ) ) {
        $best = reset( $candidates );
        if ( nexora_apply_mods_from_source( $best['mods'], $best['slug'], 0 === $cur_score, $best['css'] ) ) {
            $restored_from = $best['slug'];
        }
    } else {
        $saved = get_option( NEXORA_SAVED_MODS_OPTION, array() );
        if ( is_array( $saved ) && ! empty( $saved['mods'] ) && is_array( $saved['mods'] ) ) {
            $saved_slug  = isset( $saved['source_slug'] ) ? (string) $saved['source_slug'] : '';
            $saved_css   = isset( $saved['css'] ) ? (string) $saved['css'] : '';
            $saved_score = nexora_meaningful_mods_score( $saved['mods'], '', $saved_css );
            if ( $saved_score > 0 && $saved_slug !== $cur_slug ) {
                if ( nexora_apply_mods_from_source( $saved['mods'], $saved_slug, 0 === $cur_score, $saved_css ) ) {
                    $restored_from = $saved_slug ? $saved_slug : 'backup';
                }
            }
        }
    }

    if ( '' === $restored_from && $cur_score > 0 ) {
        nexora_backup_current_theme_mods();
    }

    $state[ $cur_slug ] = array(
        'restored_from' => $restored_from,
        'checked_at'    => time(),
    );
    update_option( NEXORA_MIGRATION_OPTION, $state, false );
}
add_action( 'init', 'nexora_maybe_recover_theme_mods', 5 );

/** Manual one-click restore handler on Appearance -> Themes. */
function nexora_handle_restore_theme_mods() {
    if ( ! current_user_can( 'edit_theme_options' ) ) {
        wp_die( esc_html__( 'You do not have permission to restore theme settings.', 'nexora-trade' ) );
    }
    check_admin_referer( 'nexora_restore_theme_mods' );

    $source_slug = isset( $_POST['source_slug'] ) ? sanitize_text_field( wp_unslash( $_POST['source_slug'] ) ) : '';
    $restored    = false;

    if ( '__saved_backup__' === $source_slug ) {
        $saved = get_option( NEXORA_SAVED_MODS_OPTION, array() );
        if ( is_array( $saved ) && ! empty( $saved['mods'] ) ) {
            $restored = nexora_apply_mods_from_source(
                $saved['mods'],
                isset( $saved['source_slug'] ) ? (string) $saved['source_slug'] : '',
                true,
                isset( $saved['css'] ) ? (string) $saved['css'] : ''
            );
            $restored = true;
        }
    } elseif ( '' !== $source_slug && $source_slug !== get_stylesheet() ) {
        $mods = get_option( 'theme_mods_' . $source_slug, array() );
        if ( nexora_is_portal_mods_candidate( $source_slug, $mods ) ) {
            nexora_apply_mods_from_source( $mods, $source_slug, true );
            $restored = true;
        }
    }

    $target = add_query_arg( 'nexora_mods_restored', $restored ? '1' : '0', admin_url( 'themes.php' ) );
    wp_safe_redirect( $target );
    exit;
}
add_action( 'admin_post_nexora_restore_theme_mods', 'nexora_handle_restore_theme_mods' );

/** Show a clear notice on Appearance -> Themes if a previous theme folder or duplicate copy exists. */
function nexora_duplicate_theme_admin_notice() {
    if ( ! current_user_can( 'edit_theme_options' ) ) { return; }
    $screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
    if ( ! $screen || ! in_array( $screen->id, array( 'themes', 'appearance_page_nexora-demo' ), true ) ) {
        return;
    }

    if ( isset( $_GET['nexora_mods_restored'] ) ) {
        if ( '1' === $_GET['nexora_mods_restored'] ) {
            echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Aqara Trade Partner Portal settings, logos, menu assignments and Additional CSS have been restored to the active theme.', 'nexora-trade' ) . '</p></div>';
        } else {
            echo '<div class="notice notice-warning is-dismissible"><p>' . esc_html__( 'No saved settings were found for that theme source.', 'nexora-trade' ) . '</p></div>';
        }
    }

    $cur_slug   = get_stylesheet();
    $duplicates = array();
    if ( function_exists( 'wp_get_themes' ) ) {
        foreach ( wp_get_themes() as $slug => $theme ) {
            if ( $slug === $cur_slug || '' !== (string) $theme->get( 'Template' ) ) { continue; }
            if ( 'nexora-trade' === (string) $theme->get( 'TextDomain' ) || 'Aqara Trade Partner Portal' === (string) $theme->get( 'Name' ) ) {
                $duplicates[] = $slug;
            }
        }
    }
    $candidates = nexora_find_other_portal_sources();
    if ( empty( $duplicates ) && empty( $candidates ) ) {
        return;
    }

    $state         = get_option( NEXORA_MIGRATION_OPTION, array() );
    $restored_from = isset( $state[ $cur_slug ]['restored_from'] ) ? (string) $state[ $cur_slug ]['restored_from'] : '';
    $best_source   = ! empty( $candidates ) ? reset( $candidates ) : null;

    echo '<div class="notice notice-info is-dismissible"><p><strong>' . esc_html__( 'Aqara Trade Partner Portal:', 'nexora-trade' ) . '</strong> ';
    if ( '' !== $restored_from ) {
        printf(
            /* translators: 1: previous theme directory, 2: active theme directory */
            esc_html__( 'Your Customizer options, logos and menu locations from "%1$s" have been carried over to the active "%2$s" directory.', 'nexora-trade' ),
            esc_html( $restored_from ),
            esc_html( $cur_slug )
        );
        echo ' ';
    }
    if ( ! empty( $duplicates ) ) {
        printf(
            /* translators: 1: active theme directory, 2: inactive duplicate directory list */
            esc_html__( 'Active directory: "%1$s". Older inactive copy found in "%2$s" — once you verify your site, you can delete the inactive copy in Appearance → Themes. Future updates replace "%1$s" in place and keep your settings.', 'nexora-trade' ),
            esc_html( $cur_slug ),
            esc_html( implode( '", "', $duplicates ) )
        );
    }
    echo '</p>';
    if ( $best_source ) {
        echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="margin:6px 0 10px">';
        wp_nonce_field( 'nexora_restore_theme_mods' );
        echo '<input type="hidden" name="action" value="nexora_restore_theme_mods">';
        echo '<input type="hidden" name="source_slug" value="' . esc_attr( $best_source['slug'] ) . '">';
        echo '<button type="submit" class="button button-secondary">' . sprintf(
            /* translators: %s: source theme directory */
            esc_html__( 'Re-copy all settings, logos & menus from "%s"', 'nexora-trade' ),
            esc_html( $best_source['slug'] )
        ) . '</button>';
        echo '</form>';
    }
    echo '</div>';
}
add_action( 'admin_notices', 'nexora_duplicate_theme_admin_notice' );
