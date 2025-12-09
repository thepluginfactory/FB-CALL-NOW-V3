<?php

namespace FBCallNow\Frontend;

use FBCallNow\Core\Defaults;

/**
 * Frontend button rendering for FREE version
 *
 * @package FBCallNow\Frontend
 * @since 1.0.0
 */
class ButtonRenderer {

    /**
     * Constructor
     */
    public function __construct() {
        add_action('wp_enqueue_scripts', array($this, 'enqueue_frontend_assets'));
        add_action('wp_footer', array($this, 'render_call_button'));
    }

    /**
     * Enqueue frontend assets
     */
    public function enqueue_frontend_assets() {
        // Only enqueue if button should be displayed
        if (!$this->should_display_button()) {
            return;
        }

        // Use consistent asset versioning
        $version = $this->get_asset_version();

        // Enqueue Font Awesome for icons
        wp_enqueue_style(
            'font-awesome',
            'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css',
            array(),
            '6.4.0'
        );

        wp_enqueue_style(
            'fbcn-frontend-style',
            FBCN_PLUGIN_URL . 'assets/css/frontend.css',
            array('font-awesome'),
            $version
        );

        wp_enqueue_script(
            'fbcn-frontend-script',
            FBCN_PLUGIN_URL . 'assets/js/frontend.js',
            array('jquery'),
            $version,
            true
        );

        // Pass settings to JavaScript for dynamic styling
        $basic_settings = get_option('fbcn_basic_settings', Defaults::get_basic_settings());

        wp_localize_script(
            'fbcn-frontend-script',
            'fbcnSettings',
            array(
                'buttonColor' => $basic_settings['button_color'] ?? '#007cba',
                'textColor' => $basic_settings['text_color'] ?? '#ffffff',
                'horizontalPosition' => $basic_settings['horizontal_position'] ?? 'right',
                'verticalPosition' => $basic_settings['vertical_position'] ?? 10,
                'ajax_url' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('fbcn_nonce')
            )
        );
    }

    /**
     * Get asset version for cache busting
     *
     * @return string Version string for asset cache busting
     */
    private function get_asset_version() {
        // Use plugin version as base for proper browser caching
        $version = FBCN_VERSION;

        // In development mode, add timestamp to force refresh
        if (defined('WP_DEBUG') && WP_DEBUG && defined('SCRIPT_DEBUG') && SCRIPT_DEBUG) {
            $version .= '.' . time();
        }

        return apply_filters('fbcn_asset_version', $version);
    }

    /**
     * Render the call button
     */
    public function render_call_button() {
        // Check if button should be displayed
        if (!$this->should_display_button()) {
            return;
        }

        $basic_settings = get_option('fbcn_basic_settings', Defaults::get_basic_settings());

        // Get button properties
        $button_text = esc_html($basic_settings['button_text'] ?? __('Call Now', 'fb-call-now'));
        $phone_number = esc_attr($basic_settings['phone_number'] ?? '');
        $button_color = esc_attr($basic_settings['button_color'] ?? '#007cba');
        $text_color = esc_attr($basic_settings['text_color'] ?? '#ffffff');
        $horizontal_position = esc_attr($basic_settings['horizontal_position'] ?? 'right');
        $vertical_position = absint($basic_settings['vertical_position'] ?? 10);

        // Calculate vertical position percentage
        // Position 1 = 5%, Position 10 = 90% (5% padding from top and bottom)
        $vertical_percentage = 5 + (($vertical_position - 1) / 9 * 85);

        // Free version: Always show on all devices
        $css_classes = array('fbcn-call-button', 'fbcn-show-desktop', 'fbcn-show-tablet', 'fbcn-show-mobile');
        
        // Allow filtering of CSS classes (for Pro version device visibility)
        $css_classes = apply_filters('fbcn_button_css_classes', $css_classes);

        // Inline styles for positioning and colors
        $inline_styles = array(
            'background-color: ' . $button_color,
            'color: ' . $text_color,
            $horizontal_position . ': 20px',
            'top: ' . $vertical_percentage . '%'
        );
        
        // Allow filtering of inline styles (for Pro version customization)
        $inline_styles = apply_filters('fbcn_button_inline_styles', $inline_styles);

        // Render the button with text and icon
        ?>
        <a href="tel:<?php echo $phone_number; ?>"
           role="button"
           aria-label="<?php echo $button_text; ?>"
           class="<?php echo esc_attr(implode(' ', $css_classes)); ?>"
           style="<?php echo esc_attr(implode('; ', $inline_styles)); ?>">
            <span class="fbcn-button-text"><?php echo $button_text; ?></span>
            <i class="fas fa-phone fbcn-button-icon" aria-hidden="true"></i>
        </a>
        <?php
    }

    /**
     * Check if button should be displayed
     * FREE VERSION: Only checks basic enable and phone validation
     */
    private function should_display_button() {
        $basic_settings = get_option('fbcn_basic_settings', Defaults::get_basic_settings());

        // Check if button is enabled
        if (empty($basic_settings['enable'])) {
            return false;
        }

        // Validate phone number exists and is properly formatted
        $phone_number = $basic_settings['phone_number'] ?? '';
        if (empty($phone_number) || !preg_match('/^\+1-\d{3}-\d{3}-\d{4}$/', $phone_number)) {
            return false;
        }

        // FREE VERSION: Button is always visible when enabled with valid phone
        // No day/time/device restrictions in free version
        // Allow filtering of display logic (for Pro version scheduling/rules)
        return apply_filters('fbcn_should_display_button', true);
    }
}