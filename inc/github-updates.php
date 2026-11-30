<?php
/** GitHub release asset updater, shared by the theme and companion plugin. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

if ( ! class_exists( 'Nexora_GitHub_Updates' ) ) {
    class Nexora_GitHub_Updates {
        private $type;
        private $slug;
        private $asset_prefix;

        public function __construct( $type, $slug, $asset_prefix ) {
            $this->type = $type;
            $this->slug = $slug;
            $this->asset_prefix = $asset_prefix;
            add_filter( 'pre_set_site_transient_update_' . $type . 's', array( $this, 'check' ) );
            add_filter( 'upgrader_source_selection', array( $this, 'source' ), 10, 4 );
        }

        public function check( $transient ) {
            if ( ! is_object( $transient ) || empty( $transient->checked[ $this->slug ] ) ) { return $transient; }
            $release = get_site_transient( 'nexora_github_latest_release' );
            if ( false === $release ) {
                $response = wp_remote_get( 'https://api.github.com/repos/sigooding/wp/releases/latest', array(
                    'timeout' => 10,
                    'headers' => array( 'Accept' => 'application/vnd.github+json' ),
                ) );
                if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ) { return $transient; }
                $release = json_decode( wp_remote_retrieve_body( $response ), true );
                if ( ! is_array( $release ) || empty( $release['assets'] ) || ! is_array( $release['assets'] ) ) { return $transient; }
                set_site_transient( 'nexora_github_latest_release', $release, HOUR_IN_SECONDS );
            }
            foreach ( $release['assets'] as $asset ) {
                $pattern = '/^' . preg_quote( $this->asset_prefix, '/' ) . '-(\d+\.\d+\.\d+(?:[.-][a-zA-Z0-9.-]+)?)\.zip$/';
                if ( empty( $asset['name'] ) || empty( $asset['browser_download_url'] ) || ! preg_match( $pattern, $asset['name'], $matches ) ) { continue; }
                $url = $asset['browser_download_url'];
                if ( 0 !== strpos( $url, 'https://github.com/sigooding/wp/releases/download/' ) ) { continue; }
                if ( version_compare( $matches[1], $transient->checked[ $this->slug ], '<=' ) ) { return $transient; }
                if ( $this->type === 'plugin' ) {
                    $transient->response[ $this->slug ] = (object) array(
                        'slug' => dirname( $this->slug ), 'plugin' => $this->slug,
                        'new_version' => $matches[1], 'url' => 'https://github.com/sigooding/wp', 'package' => $url,
                    );
                } else {
                    $transient->response[ $this->slug ] = array(
                        'theme' => $this->slug, 'new_version' => $matches[1],
                        'url' => 'https://github.com/sigooding/wp', 'package' => $url,
                    );
                }
                unset( $transient->no_update[ $this->slug ] );
                break;
            }
            return $transient;
        }

        /** Keep the existing installation directory even if it was originally renamed. */
        public function source( $source, $remote_source, $upgrader, $hook_extra ) {
            $key = $this->type === 'plugin' ? 'plugin' : 'theme';
            if ( empty( $hook_extra[$key] ) || $hook_extra[$key] !== $this->slug ) { return $source; }
            $directory = $this->type === 'plugin' ? dirname( $this->slug ) : $this->slug;
            if ( '.' === $directory || basename( untrailingslashit( $source ) ) === $directory ) { return $source; }
            global $wp_filesystem;
            $destination = trailingslashit( $remote_source ) . $directory;
            if ( $wp_filesystem->exists( $destination ) || ! $wp_filesystem->move( $source, $destination ) ) {
                return new WP_Error( 'nexora_update_directory', __( 'Could not prepare the update directory.', 'nexora-trade' ) );
            }
            return trailingslashit( $destination );
        }
    }
}
