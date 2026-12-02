<?php
/**
 * Distributor features: installer FAQ and firmware release notes.
 * Add [aqara_faq] or [aqara_firmware product="hub-m3"] to any page (Elementor Shortcode widget,
 * Beaver Builder text module, or the Classic/Block editor). All content here is SAMPLE data:
 * replace it with official Aqara material before publishing.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Built-in sample FAQs. Used only when no editable FAQs exist. */
function aqara_b2b_sample_faqs() {
    return array(
        array( 'Setup', 'Do Zigbee sensors need a hub?', 'Yes. Zigbee devices connect through a compatible hub such as the Hub M3. Check each product’s compatibility list before planning an installation.' ),
        array( 'Setup', 'Which ecosystems are supported?', 'This varies by product. Matter and Thread products can work with Apple Home, Google Home and Amazon Alexa through a compatible hub. Confirm the exact combination on the product page.' ),
        array( 'Installation', 'Can the H2 switch be fitted without a neutral wire?', 'Some H2 variants are designed for no-neutral installations. Confirm the model and regional variant before installing.' ),
        array( 'Installation', 'Where should motion sensors be mounted?', 'Keep them away from direct heat sources and moving objects such as fans or curtains, at the height in the quick start guide.' ),
        array( 'Firmware', 'How do I update device firmware?', 'Updates are delivered through the Aqara app when a device is online. Check Firmware & updates for release notes, or request a firmware file from support.' ),
        array( 'Warranty & returns', 'How do warranty claims work?', 'Contact partner support with the SKU, serial number and a short description of the fault. We’ll confirm the next steps.' ),
    );
}

/**
 * Parse the Customizer fallback format: one "Category | Question | Answer" per line.
 * Blank lines and lines starting with # are ignored.
 */
function aqara_parse_faq_lines( $text ) {
    $items = array();
    foreach ( preg_split( '/\r\n|\r|\n/', (string) $text ) as $line ) {
        $line = trim( $line );
        if ( '' === $line || '#' === $line[0] ) { continue; }
        $parts = array_map( 'trim', explode( '|', $line, 3 ) );
        if ( 3 !== count( $parts ) || '' === $parts[1] || '' === $parts[2] ) { continue; }
        $items[] = array( '' !== $parts[0] ? $parts[0] : 'General', $parts[1], $parts[2] );
    }
    return $items;
}

/** True when the FAQ list being shown is still the built-in sample. */
function aqara_b2b_faq_is_sample( $items = null ) {
    if ( null === $items ) { $items = aqara_b2b_faqs(); }
    return array_values( (array) $items ) === aqara_b2b_sample_faqs();
}

/**
 * FAQ source for the theme shortcode.
 *
 * Editable FAQs live in the Aqara Partner Resources plugin (FAQs menu) so they survive
 * a theme change. Without the plugin, use the Customizer fallback, then the samples.
 */
function aqara_b2b_faqs() {
    $custom = get_theme_mod( 'nexora_faq_items', '' );
    $parsed = is_string( $custom ) ? aqara_parse_faq_lines( $custom ) : array();
    $faqs   = $parsed ? $parsed : aqara_b2b_sample_faqs();
    return apply_filters( 'aqara_b2b_faqs', $faqs );
}

function aqara_b2b_firmware() {
    return array(
        array( 'hub-m3', 'Hub M3', '2.1.0', '2026-02-10', 'Feature', 'Matter and Thread border router improvements', array( 'More stable Thread mesh on busy networks', 'Faster Matter commissioning from the Aqara app' ) ),
        array( 'hub-m3', 'Hub M3', '2.0.4', '2026-01-14', 'Fix', 'Automation timing fix', array( 'Sensor-triggered scenes no longer lag after a reboot' ) ),
        array( 'motion-sensor-p1', 'Motion Sensor P1', '1.0.9', '2026-01-22', 'Fix', 'Detection sensitivity calibration', array( 'More consistent detection at the edge of the range' ) ),
        array( 'smart-wall-switch-h2', 'Smart Wall Switch H2', '1.4.2', '2025-12-03', 'Security', 'Pairing security hardening', array( 'Updated pairing security', 'Recommended for all installed units' ) ),
        array( 'temperature-humidity-sensor-w100', 'Temperature & Humidity Sensor W100', '1.2.0', '2025-11-18', 'Feature', 'E-ink refresh schedule', array( 'Configurable display refresh interval' ) ),
    );
}

/**
 * [aqara_faq] : grouped, keyboard-accessible accordion built on <details>.
 *
 * Uses editable FAQs from the companion plugin when published. Otherwise renders
 * the Customizer fallback / sample list. Attributes:
 *   category="setup,installation"  limit="6"  group="no"  accordion="yes"
 *   open_first="yes"  title="Installer FAQ"  description="Quick answers…"
 */
function aqara_faq_shortcode( $atts ) {
    static $instance = 0;
    $instance++;

    $atts = shortcode_atts( array(
        'category'    => '',
        'limit'       => 0,
        'group'       => get_theme_mod( 'nexora_faq_group', true ) ? 'yes' : 'no',
        'accordion'   => get_theme_mod( 'nexora_faq_accordion', false ) ? 'yes' : 'no',
        'open_first'  => get_theme_mod( 'nexora_faq_open_first', false ) ? 'yes' : 'no',
        'title'       => '',
        'description' => '',
    ), (array) $atts, 'aqara_faq' );

    // Prefer the plugin's editable FAQs whenever at least one is published.
    if ( function_exists( 'apr_faq_shortcode' ) && post_type_exists( 'apr_faq' ) ) {
        $counts = wp_count_posts( 'apr_faq' );
        if ( $counts && ! empty( $counts->publish ) ) {
            return apr_faq_shortcode( $atts );
        }
    }

    $items      = aqara_b2b_faqs();
    $is_sample  = aqara_b2b_faq_is_sample( $items );

    $wanted = array_filter( array_map( 'sanitize_title', array_map( 'trim', explode( ',', (string) $atts['category'] ) ) ) );
    if ( $wanted ) {
        $items = array_values( array_filter( $items, static function ( $item ) use ( $wanted ) {
            return in_array( sanitize_title( $item[0] ), $wanted, true );
        } ) );
    }
    $limit = absint( $atts['limit'] );
    if ( $limit ) { $items = array_slice( $items, 0, $limit ); }
    if ( ! $items ) { return ''; }

    $group_on = 'yes' === strtolower( (string) $atts['group'] );
    $groups   = array();
    foreach ( $items as $item ) {
        $category = $group_on ? $item[0] : '';
        $groups[ $category ][] = $item;
    }

    $html = '<div class="aqara-faq">';
    if ( $atts['title'] ) { $html .= '<h2 class="aqara-faq-title">' . esc_html( $atts['title'] ) . '</h2>'; }
    if ( $atts['description'] ) { $html .= '<p class="aqara-faq-description">' . esc_html( $atts['description'] ) . '</p>'; }

    $first = true;
    foreach ( $groups as $category => $group_items ) {
        $html .= '<div class="aqara-faq-group">';
        if ( '' !== $category ) { $html .= '<h3>' . esc_html( $category ) . '</h3>'; }
        $group_key = $group_on ? ( sanitize_title( $category ) ?: 'general' ) : 'all';
        foreach ( $group_items as $item ) {
            $attrs = '';
            if ( 'yes' === strtolower( (string) $atts['accordion'] ) ) {
                $attrs .= ' name="aqara-faq-' . (int) $instance . '-' . esc_attr( $group_key ) . '"';
            }
            if ( $first && 'yes' === strtolower( (string) $atts['open_first'] ) ) { $attrs .= ' open'; }
            $html .= '<details class="aqara-faq-item"' . $attrs . '><summary>' . esc_html( $item[1] ) . '</summary><p>' . esc_html( $item[2] ) . '</p></details>';
            $first = false;
        }
        $html .= '</div>';
    }

    if ( $is_sample && get_theme_mod( 'nexora_faq_sample_note', true ) ) {
        $html .= '<p class="aqara-demo-note">' . esc_html__( 'Sample answers. Replace with official Aqara guidance.', 'nexora-trade' ) . '</p>';
    }

    $html .= '</div>';
    return apply_filters( 'aqara_faq_output', $html, $items, $atts );
}
add_shortcode( 'aqara_faq', 'aqara_faq_shortcode' );

/** [aqara_firmware] or [aqara_firmware product="hub-m3"] : uses companion plugin releases when present, otherwise sample list. */
function aqara_firmware_shortcode( $atts ) {
    if ( function_exists( 'apr_firmware_shortcode' ) && post_type_exists( 'apr_firmware' ) ) {
        $counts = wp_count_posts( 'apr_firmware' );
        if ( $counts && ! empty( $counts->publish ) ) { return apr_firmware_shortcode( $atts ); }
    }
    $atts  = shortcode_atts( array( 'product' => '' ), $atts, 'aqara_firmware' );
    $only  = sanitize_title( $atts['product'] );
    $rows  = array_filter( aqara_b2b_firmware(), function ( $r ) use ( $only ) { return '' === $only || $r[0] === $only; } );
    usort( $rows, function ( $a, $b ) { return strcmp( $b[3], $a[3] ); } );
    if ( ! $rows ) { return '<p class="aqara-demo-note">No firmware notes for this product yet. Request a file from partner support.</p>'; }
    $support_url = function_exists( 'nexora_trade_url' ) ? nexora_trade_url( 'support' ) : home_url( '/support/' );
    $html = '<ol class="aqara-firmware">';
    foreach ( $rows as $r ) {
        $label = $r[1] . ' v' . $r[2];
        $request = add_query_arg( array( 'apr_topic' => rawurlencode( 'Firmware & software' ), 'apr_product' => rawurlencode( $label ) ), $support_url );
        $html .= '<li class="aqara-release"><div class="aqara-release-head"><span class="aqara-kind aqara-kind-' . esc_attr( strtolower( $r[4] ) ) . '">' . esc_html( $r[4] ) . '</span><time datetime="' . esc_attr( $r[3] ) . '">' . esc_html( date_i18n( get_option( 'date_format' ), strtotime( $r[3] ) ) ) . '</time></div>';
        $html .= '<h3>' . esc_html( $r[5] ) . '</h3><p class="aqara-release-product">' . esc_html( $label ) . '</p><ul>';
        foreach ( $r[6] as $note ) { $html .= '<li>' . esc_html( $note ) . '</li>'; }
        $html .= '</ul><a href="' . esc_url( $request ) . '">Request firmware file →</a></li>';
    }
    return $html . '</ol>';
}
add_shortcode( 'aqara_firmware', 'aqara_firmware_shortcode' );
