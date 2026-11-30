<?php
/** GitHub release asset updater, shared by the theme and companion plugin. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

if ( ! class_exists( 'Nexora_GitHub_Updater' ) ) {
    class Nexora_GitHub_Updater {
        private $type;
        private $slug;
        private $asset_prefix;
        private $fallback_version;
        private $resolved_version = null;
        private static $memory_release = null;
        private static $admin_hooks_registered = false;

        public function __construct( $type, $slug, $asset_prefix, $version = '' ) {
            $this->type             = $type;
            $this->slug             = $slug;
            $this->asset_prefix     = $asset_prefix;
            $this->fallback_version = (string) $version;

            add_filter( 'pre_set_site_transient_update_' . $type . 's', array( $this, 'check' ), 20 );
            add_filter( 'site_transient_update_' . $type . 's', array( $this, 'check' ), 20 );
            add_filter( 'upgrader_source_selection', array( $this, 'source' ), 10, 4 );
            add_action( 'upgrader_process_complete', array( $this, 'on_upgrade_complete' ), 10, 0 );

            if ( 'plugin' === $type ) {
                add_filter( 'plugins_api', array( $this, 'plugin_info' ), 20, 3 );
                add_filter( 'plugin_row_meta', array( $this, 'plugin_row_meta' ), 10, 2 );
            } else {
                add_filter( 'wp_prepare_themes_for_js', array( $this, 'prepare_themes_js' ) );
            }

            if ( ! self::$admin_hooks_registered ) {
                self::$admin_hooks_registered = true;
                add_action( 'load-update-core.php', array( __CLASS__, 'maybe_force_refresh' ) );
                add_action( 'admin_post_nexora_check_github_updates', array( __CLASS__, 'handle_manual_check' ) );
                add_action( 'admin_notices', array( __CLASS__, 'manual_check_notice' ) );
            }
        }

        public static function clear_release_cache() {
            self::$memory_release = null;
            delete_site_transient( 'nexora_github_latest_release' );
            delete_site_transient( 'nexora_github_release_backoff' );
        }

        public static function maybe_force_refresh() {
            if ( ! empty( $_GET['force-check'] ) ) {
                self::clear_release_cache();
            }
        }

        public function on_upgrade_complete() {
            $this->resolved_version = null;
            self::clear_release_cache();
        }

        public static function manual_check_url( $return_screen ) {
            return wp_nonce_url(
                add_query_arg(
                    array(
                        'action' => 'nexora_check_github_updates',
                        'return' => $return_screen,
                    ),
                    admin_url( 'admin-post.php' )
                ),
                'nexora_check_github_updates'
            );
        }

        public static function handle_manual_check() {
            if ( ! current_user_can( 'update_plugins' ) && ! current_user_can( 'update_themes' ) ) {
                wp_die( esc_html__( 'You do not have permission to check for updates.', 'nexora-trade' ) );
            }
            check_admin_referer( 'nexora_check_github_updates' );

            self::clear_release_cache();
            delete_site_transient( 'update_plugins' );
            delete_site_transient( 'update_themes' );
            if ( function_exists( 'wp_update_plugins' ) ) { wp_update_plugins(); }
            if ( function_exists( 'wp_update_themes' ) ) { wp_update_themes(); }

            $return = isset( $_GET['return'] ) ? sanitize_key( wp_unslash( $_GET['return'] ) ) : 'updates';
            $targets = array(
                'plugins' => admin_url( 'plugins.php' ),
                'themes'  => admin_url( 'themes.php' ),
                'updates' => admin_url( 'update-core.php' ),
            );
            $dest = isset( $targets[ $return ] ) ? $targets[ $return ] : $targets['updates'];
            wp_safe_redirect( add_query_arg( 'nexora_update_checked', '1', $dest ) );
            exit;
        }

        public static function manual_check_notice() {
            if ( empty( $_GET['nexora_update_checked'] ) ) { return; }
            if ( ! current_user_can( 'update_plugins' ) && ! current_user_can( 'update_themes' ) ) { return; }
            $plugin_updates = get_site_transient( 'update_plugins' );
            $theme_updates  = get_site_transient( 'update_themes' );
            $count = 0;
            if ( is_object( $plugin_updates ) && ! empty( $plugin_updates->response ) && is_array( $plugin_updates->response ) ) {
                foreach ( array_keys( $plugin_updates->response ) as $file ) {
                    if ( false !== strpos( $file, 'aqara-partner-resources' ) ) { $count++; }
                }
            }
            if ( is_object( $theme_updates ) && ! empty( $theme_updates->response ) && is_array( $theme_updates->response ) ) {
                $template = function_exists( 'get_template' ) ? get_template() : '';
                if ( $template && isset( $theme_updates->response[ $template ] ) ) { $count++; }
            }
            $msg = $count > 0
                ? __( 'Checked GitHub releases: a newer update is ready to install below.', 'nexora-trade' )
                : __( 'Checked GitHub releases: your theme and companion plugin are up to date.', 'nexora-trade' );
            echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( $msg ) . '</p></div>';
        }

        private function installed_version( $transient = null ) {
            if ( null === $this->resolved_version ) {
                $version = '';
                if ( function_exists( 'get_file_data' ) ) {
                    $file = 'plugin' === $this->type
                        ? ( defined( 'WP_PLUGIN_DIR' ) ? trailingslashit( WP_PLUGIN_DIR ) . $this->slug : '' )
                        : ( function_exists( 'get_theme_root' ) ? trailingslashit( get_theme_root() ) . $this->slug . '/style.css' : '' );
                    if ( $file && is_readable( $file ) ) {
                        $headers = get_file_data( $file, array( 'Version' => 'Version' ) );
                        if ( ! empty( $headers['Version'] ) ) {
                            $version = trim( (string) $headers['Version'] );
                        }
                    }
                }
                if ( '' === $version && 'theme' === $this->type && function_exists( 'wp_get_theme' ) ) {
                    $theme = wp_get_theme( $this->slug );
                    if ( $theme && $theme->exists() ) {
                        $version = trim( (string) $theme->get( 'Version' ) );
                    }
                }
                $this->resolved_version = $version;
            }
            if ( '' !== $this->resolved_version ) {
                return $this->resolved_version;
            }
            if ( is_object( $transient ) && ! empty( $transient->checked[ $this->slug ] ) ) {
                return trim( (string) $transient->checked[ $this->slug ] );
            }
            return $this->fallback_version;
        }

        private function latest_release() {
            if ( null !== self::$memory_release ) {
                return self::$memory_release;
            }
            $release = get_site_transient( 'nexora_github_latest_release' );
            if ( is_array( $release ) && ! empty( $release['assets'] ) && is_array( $release['assets'] ) ) {
                self::$memory_release = $release;
                return $release;
            }
            if ( get_site_transient( 'nexora_github_release_backoff' ) ) {
                self::$memory_release = false;
                return false;
            }
            $response = wp_remote_get( 'https://api.github.com/repos/sigooding/wp/releases/latest', array(
                'timeout' => 10,
                'headers' => array(
                    'Accept'               => 'application/vnd.github+json',
                    'X-GitHub-Api-Version' => '2022-11-28',
                    'User-Agent'           => 'WordPress-Nexora-GitHub-Updater',
                ),
            ) );
            if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
                set_site_transient( 'nexora_github_release_backoff', 1, 5 * MINUTE_IN_SECONDS );
                self::$memory_release = false;
                return false;
            }
            $decoded = json_decode( wp_remote_retrieve_body( $response ), true );
            if ( ! is_array( $decoded ) || empty( $decoded['assets'] ) || ! is_array( $decoded['assets'] ) ) {
                set_site_transient( 'nexora_github_release_backoff', 1, 5 * MINUTE_IN_SECONDS );
                self::$memory_release = false;
                return false;
            }
            set_site_transient( 'nexora_github_latest_release', $decoded, HOUR_IN_SECONDS );
            delete_site_transient( 'nexora_github_release_backoff' );
            self::$memory_release = $decoded;
            return $decoded;
        }

        private function find_asset( $release ) {
            if ( ! is_array( $release ) || empty( $release['assets'] ) || ! is_array( $release['assets'] ) ) {
                return null;
            }
            $pattern = '/^' . preg_quote( $this->asset_prefix, '/' ) . '-(\d+\.\d+\.\d+(?:[.-][a-zA-Z0-9.-]+)?)\.zip$/';
            foreach ( $release['assets'] as $asset ) {
                if ( empty( $asset['name'] ) || empty( $asset['browser_download_url'] ) ) { continue; }
                if ( ! preg_match( $pattern, $asset['name'], $matches ) ) { continue; }
                $url = (string) $asset['browser_download_url'];
                if ( 0 !== strpos( $url, 'https://github.com/sigooding/wp/releases/download/' ) ) { continue; }
                return array(
                    'version' => $matches[1],
                    'package' => $url,
                );
            }
            return null;
        }

        private function build_entry( $version, $package_url ) {
            if ( 'plugin' === $this->type ) {
                $dir  = dirname( $this->slug );
                $slug = '.' === $dir ? $this->asset_prefix : $dir;
                return (object) array(
                    'id'            => 'github.com/sigooding/wp/' . $slug,
                    'slug'          => $slug,
                    'plugin'        => $this->slug,
                    'new_version'   => $version,
                    'url'           => 'https://github.com/sigooding/wp',
                    'package'       => $package_url,
                    'icons'         => array(),
                    'banners'       => array(),
                    'banners_rtl'   => array(),
                    'tested'        => '',
                    'requires'      => '6.0',
                    'requires_php'  => '7.4',
                    'compatibility' => new stdClass(),
                );
            }
            return array(
                'theme'        => $this->slug,
                'new_version'  => $version,
                'url'          => 'https://github.com/sigooding/wp/releases',
                'package'      => $package_url,
                'requires'     => '6.0',
                'requires_php' => '7.4',
            );
        }

        public function check( $transient ) {
            if ( ! is_object( $transient ) ) {
                if ( 'site_transient_update_' . $this->type . 's' !== current_filter() ) {
                    return $transient;
                }
                $transient = new stdClass();
            }
            if ( ! isset( $transient->response ) || ! is_array( $transient->response ) ) {
                $transient->response = array();
            }
            if ( ! isset( $transient->no_update ) || ! is_array( $transient->no_update ) ) {
                $transient->no_update = array();
            }

            $installed = $this->installed_version( $transient );
            if ( '' === $installed ) {
                return $transient;
            }

            $asset = $this->find_asset( $this->latest_release() );
            if ( $asset && version_compare( $asset['version'], $installed, '>' ) ) {
                $transient->response[ $this->slug ] = $this->build_entry( $asset['version'], $asset['package'] );
                unset( $transient->no_update[ $this->slug ] );
            } else {
                // Always populate no_update so WordPress displays "Enable auto-updates" on Plugins and Themes screens.
                $transient->no_update[ $this->slug ] = $this->build_entry( $installed, $asset ? $asset['package'] : '' );
                unset( $transient->response[ $this->slug ] );
            }

            return $transient;
        }

        public function plugin_row_meta( $links, $file ) {
            if ( $file === $this->slug && ! is_multisite() && current_user_can( 'update_plugins' ) ) {
                $links[] = '<a href="' . esc_url( self::manual_check_url( 'plugins' ) ) . '">' . esc_html__( 'Check for updates', 'nexora-trade' ) . '</a>';
            }
            return $links;
        }

        public function prepare_themes_js( $prepared_themes ) {
            if ( ! is_array( $prepared_themes ) || ! isset( $prepared_themes[ $this->slug ] ) ) {
                return $prepared_themes;
            }
            if ( ! is_multisite() && current_user_can( 'update_themes' ) ) {
                if ( isset( $prepared_themes[ $this->slug ]['autoupdate'] ) && is_array( $prepared_themes[ $this->slug ]['autoupdate'] ) ) {
                    $prepared_themes[ $this->slug ]['autoupdate']['supported'] = true;
                }
                $check_link = ' <a href="' . esc_url( self::manual_check_url( 'themes' ) ) . '">' . esc_html__( 'Check for GitHub updates', 'nexora-trade' ) . '</a>';
                if ( isset( $prepared_themes[ $this->slug ]['description'] ) && false === strpos( $prepared_themes[ $this->slug ]['description'], 'nexora_check_github_updates' ) ) {
                    $prepared_themes[ $this->slug ]['description'] .= '<p>' . $check_link . '</p>';
                }
            }
            return $prepared_themes;
        }

        public function plugin_info( $result, $action, $args ) {
            if ( 'plugin_information' !== $action || ! is_object( $args ) || empty( $args->slug ) ) {
                return $result;
            }
            $dir           = dirname( $this->slug );
            $expected_slug = '.' === $dir ? $this->asset_prefix : $dir;
            if ( $args->slug !== $expected_slug && $args->slug !== $this->asset_prefix ) {
                return $result;
            }
            $release   = $this->latest_release();
            $asset     = $this->find_asset( $release );
            $installed = $this->installed_version();
            $notes     = is_array( $release ) && ! empty( $release['body'] ) ? nl2br( esc_html( (string) $release['body'] ) ) : esc_html__( 'Automated GitHub release package.', 'nexora-trade' );

            return (object) array(
                'name'          => 'Aqara Partner Resources',
                'slug'          => $expected_slug,
                'version'       => $asset ? $asset['version'] : $installed,
                'author'        => '<a href="https://github.com/sigooding/wp">Trade Portal</a>',
                'homepage'      => 'https://github.com/sigooding/wp',
                'requires'      => '6.0',
                'requires_php'  => '7.4',
                'last_updated'  => is_array( $release ) && ! empty( $release['published_at'] ) ? (string) $release['published_at'] : '',
                'download_link' => $asset ? $asset['package'] : '',
                'sections'      => array(
                    'description' => '<p>' . esc_html__( 'Companion resource library, partner-only downloads, firmware release notes, product specifications and comparison tools for the Aqara Trade Partner Portal.', 'nexora-trade' ) . '</p>',
                    'changelog'   => '<p>' . $notes . '</p>',
                ),
            );
        }

        private function read_header_fields( $file, $fields ) {
            if ( is_readable( $file ) && function_exists( 'get_file_data' ) ) {
                return get_file_data( $file, $fields );
            }
            global $wp_filesystem;
            $out = array_fill_keys( array_keys( $fields ), '' );
            if ( ! $wp_filesystem || ! $wp_filesystem->exists( $file ) ) {
                return $out;
            }
            $content = (string) $wp_filesystem->get_contents( $file );
            foreach ( $fields as $key => $header ) {
                if ( preg_match( '/^[ \t\/*#@]*' . preg_quote( $header, '/' ) . ':(.*)$/mi', $content, $m ) ) {
                    $out[ $key ] = trim( preg_replace( '/\s*(?:\*\/|\?>).*/', '', $m[1] ) );
                }
            }
            return $out;
        }

        private function matches_package( $source, $upgrader, $hook_extra ) {
            $key = 'plugin' === $this->type ? 'plugin' : 'theme';
            if ( ! empty( $hook_extra[ $key ] ) ) {
                return $hook_extra[ $key ] === $this->slug;
            }
            if ( ! empty( $hook_extra['plugin'] ) || ! empty( $hook_extra['theme'] ) ) {
                return false;
            }
            // Manual ZIP uploads (Add New -> Upload Theme / Upload Plugin) have no item slug in $hook_extra.
            $action_type = isset( $hook_extra['type'] ) ? (string) $hook_extra['type'] : '';
            if ( 'theme' === $this->type ) {
                $is_theme_upgrader = 'theme' === $action_type || ( '' === $action_type && class_exists( 'Theme_Upgrader' ) && $upgrader instanceof Theme_Upgrader );
                if ( ! $is_theme_upgrader ) { return false; }
                $headers = $this->read_header_fields(
                    trailingslashit( $source ) . 'style.css',
                    array( 'ThemeName' => 'Theme Name', 'TextDomain' => 'Text Domain', 'Template' => 'Template' )
                );
                if ( '' !== $headers['Template'] ) {
                    return false; // Never map a child theme upload onto the parent theme directory.
                }
                return 'nexora-trade' === $headers['TextDomain'] || 'Aqara Trade Partner Portal' === $headers['ThemeName'];
            }

            $is_plugin_upgrader = 'plugin' === $action_type || ( '' === $action_type && class_exists( 'Plugin_Upgrader' ) && $upgrader instanceof Plugin_Upgrader );
            if ( ! $is_plugin_upgrader ) { return false; }
            foreach ( array( 'aqara-partner-resources.php', 'aqara-partner-resources/aqara-partner-resources.php' ) as $rel ) {
                $headers = $this->read_header_fields(
                    trailingslashit( $source ) . $rel,
                    array( 'PluginName' => 'Plugin Name', 'TextDomain' => 'Text Domain' )
                );
                if ( 'aqara-partner-resources' === $headers['TextDomain'] || 'Aqara Partner Resources' === $headers['PluginName'] ) {
                    return true;
                }
            }
            return false;
        }

        private function preserve_static_assets( $source, $directory ) {
            $installed_base = 'plugin' === $this->type
                ? ( defined( 'WP_PLUGIN_DIR' ) ? trailingslashit( WP_PLUGIN_DIR ) . $directory : '' )
                : ( function_exists( 'get_theme_root' ) ? trailingslashit( get_theme_root() ) . $directory : '' );
            if ( '' === $installed_base ) { return; }
            $old_assets = trailingslashit( $installed_base ) . 'assets';
            $new_assets = trailingslashit( $source ) . 'assets';
            if ( ! is_dir( $old_assets ) || ! is_dir( $new_assets ) || ! is_writable( $new_assets ) ) { return; }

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

        /** Keep the existing installation directory across updates and manual ZIP uploads so WordPress settings stay attached. */
        public function source( $source, $remote_source, $upgrader, $hook_extra ) {
            if ( is_wp_error( $source ) || ! is_string( $source ) || '' === $source ) {
                return $source;
            }
            $hook_extra = is_array( $hook_extra ) ? $hook_extra : array();
            if ( ! $this->matches_package( $source, $upgrader, $hook_extra ) ) {
                return $source;
            }
            if ( 'plugin' === $this->type && ! is_readable( trailingslashit( $source ) . 'aqara-partner-resources.php' ) && is_readable( trailingslashit( $source ) . 'aqara-partner-resources/aqara-partner-resources.php' ) ) {
                $source = trailingslashit( $source ) . 'aqara-partner-resources/';
            }

            $directory = 'plugin' === $this->type ? dirname( $this->slug ) : $this->slug;
            if ( '.' === $directory || '' === $directory ) {
                return $source;
            }

            $this->preserve_static_assets( $source, $directory );

            if ( basename( untrailingslashit( $source ) ) === $directory ) {
                return $source;
            }

            global $wp_filesystem;
            if ( ! $wp_filesystem ) {
                return $source;
            }
            $destination = trailingslashit( $remote_source ) . $directory;
            if ( $wp_filesystem->exists( $destination ) ) {
                $wp_filesystem->delete( $destination, true );
            }
            if ( ! $wp_filesystem->move( untrailingslashit( $source ), $destination, true ) ) {
                return new WP_Error( 'nexora_update_directory', __( 'Could not prepare the update directory.', 'nexora-trade' ) );
            }
            return trailingslashit( $destination );
        }
    }
}

if ( ! class_exists( 'Nexora_GitHub_Updates' ) ) {
    class Nexora_GitHub_Updates extends Nexora_GitHub_Updater {}
}
