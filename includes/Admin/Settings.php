<?php

namespace FBCallNow\Admin;

use FBCallNow\Core\Defaults;
use FBCallNow\Core\Analytics;

/**
 * Admin settings management - FREE VERSION
 *
 * @package FBCallNow\Admin
 * @since 1.0.0
 */
class Settings {

    /**
     * Constructor
     */
    public function __construct() {
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_init', array($this, 'init_settings'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_assets'));
        add_action('wp_ajax_fbcn_save_user_details', array($this, 'save_user_details'));
    }

    /**
     * Add admin menu and submenus
     */
    public function add_admin_menu() {
        // Add top-level menu
        add_menu_page(
            __('FB Call Now', 'fb-call-now'),
            __('FB Call Now', 'fb-call-now'),
            'manage_options',
            'fb-call-now',
            '', // No callback - will redirect to first submenu
            'dashicons-phone',
            30
        );

        // Add Settings submenu
        add_submenu_page(
            'fb-call-now',
            __('Settings', 'fb-call-now'),
            __('Settings', 'fb-call-now'),
            'manage_options',
            'fbcn_settings',
            array($this, 'settings_page')
        );

        // Add Pro Coming Soon submenu
        add_submenu_page(
            'fb-call-now',
            __('Pro Version (Coming Soon)', 'fb-call-now'),
            __('Pro Version ⭐', 'fb-call-now'),
            'manage_options',
            'fbcn_pro_coming_soon',
            array($this, 'pro_coming_soon_page')
        );

        // Remove the duplicate top-level menu link
        remove_submenu_page('fb-call-now', 'fb-call-now');
    }

    /**
     * Initialize settings
     */
    public function init_settings() {
        // Register basic settings only for free version
        register_setting(
            'fbcn_settings_group',
            'fbcn_basic_settings',
            array(
                'sanitize_callback' => array($this, 'sanitize_settings'),
                'default' => Defaults::get_basic_settings()
            )
        );

        // Activation Redirect
        if (get_option('fbcn_do_activation_redirect', false)) {
            delete_option('fbcn_do_activation_redirect');
            if (!isset($_GET['activate-multi'])) {
                wp_redirect("admin.php?page=fbcn_settings");
                exit;
            }
        }
    }

    /**
     * Sanitize settings
     */
    public function sanitize_settings($input) {
        $sanitized = array();

        // Enable checkbox
        $sanitized['enable'] = isset($input['enable']) ? true : false;

        // Button text
        $sanitized['button_text'] = sanitize_text_field($input['button_text'] ?? Defaults::get_basic_settings()['button_text']);

        // Phone number validation
        $phone = sanitize_text_field($input['phone_number'] ?? '');
        $phone = preg_replace('/[^\d+\-]/', '', $phone); // Remove spaces and invalid chars
        if (preg_match('/^\+1-\d{3}-\d{3}-\d{4}$/', $phone)) {
            $sanitized['phone_number'] = $phone;
        } else {
            $sanitized['phone_number'] = '';
            add_settings_error('fbcn_basic_settings', 'invalid_phone', __('Invalid phone number format. Please use +1-XXX-XXX-XXXX format.', 'fb-call-now'));
        }

        // Colors
        $sanitized['button_color'] = sanitize_hex_color($input['button_color'] ?? Defaults::get_basic_settings()['button_color']);
        $sanitized['text_color'] = sanitize_hex_color($input['text_color'] ?? Defaults::get_basic_settings()['text_color']);

        // Horizontal position
        $horizontal = sanitize_text_field($input['horizontal_position'] ?? 'right');
        $sanitized['horizontal_position'] = in_array($horizontal, array('left', 'right')) ? $horizontal : 'right';

        // Vertical position (1-10)
        $vertical = absint($input['vertical_position'] ?? 10);
        $sanitized['vertical_position'] = ($vertical >= 1 && $vertical <= 10) ? $vertical : 10;

        // Delete data on uninstall
        $sanitized['delete_data_on_uninstall'] = isset($input['delete_data_on_uninstall']) ? true : false;

        return $sanitized;
    }

    /**
     * Save User Details AJAX
     */
    public function save_user_details() {
        check_ajax_referer('fbcn_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized');
        }

        $name = sanitize_text_field($_POST['name']);
        $email = sanitize_email($_POST['email']);

        if (is_email($email)) {
            update_option('fbcn_user_name', $name);
            update_option('fbcn_user_email', $email);
            wp_send_json_success();
        } else {
            wp_send_json_error('Invalid email');
        }
    }

    /**
     * Enqueue admin assets
     */
    public function enqueue_admin_assets($hook) {
        // Only load on our plugin pages
        if (strpos($hook, 'fbcn_') === false && $hook !== 'toplevel_page_fb-call-now') {
            return;
        }

        // Get version for cache busting
        $version = defined('FBCN_VERSION') ? FBCN_VERSION : '1.0.0';

        // Add color picker
        if ($hook === 'fb-call-now_page_fbcn_settings') {
            wp_enqueue_style('wp-color-picker');
            wp_enqueue_script('wp-color-picker');
        }
        
        // Font Awesome for Preview
        wp_enqueue_style(
            'font-awesome',
            'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css',
            array(),
            '6.4.0'
        );

        // Enqueue admin styles
        wp_enqueue_style(
            'fbcn-admin-style',
            FBCN_PLUGIN_URL . 'assets/css/admin.css',
            array('wp-color-picker'),
            $version
        );

        // Enqueue admin script
        wp_enqueue_script(
            'fbcn-admin-script',
            FBCN_PLUGIN_URL . 'assets/js/admin.js',
            array('jquery', 'wp-color-picker'),
            $version,
            true
        );

        wp_localize_script('fbcn-admin-script', 'fbcnAdmin', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('fbcn_nonce')
        ));
    }

    /**
     * Settings page
     */
    public function settings_page() {
        // Get current settings
        $settings = get_option('fbcn_basic_settings', Defaults::get_basic_settings());
        $stats = Analytics::get_stats();
        $user_email = get_option('fbcn_user_email');
        ?>
        <div class="wrap fbcn-dashboard">
            
            <!-- Welcome Modal -->
            <?php if (!$user_email): ?>
            <div id="fbcn-welcome-modal" class="fbcn-modal-overlay">
                <div class="fbcn-modal-content">
                    <div class="fbcn-modal-header">
                        <h2><?php _e('Welcome to FB Call Now!', 'fb-call-now'); ?></h2>
                        <p><?php _e('Thank you for installing. Let\'s get you started.', 'fb-call-now'); ?></p>
                    </div>
                    <div class="fbcn-modal-body">
                        <p><?php _e('Please provide your details to receive important updates and marketing offers.', 'fb-call-now'); ?></p>
                        <form id="fbcn-welcome-form">
                            <div class="fbcn-form-group">
                                <label for="user_name"><?php _e('Full Name', 'fb-call-now'); ?></label>
                                <input type="text" id="user_name" name="user_name" required placeholder="John Doe">
                            </div>
                            <div class="fbcn-form-group">
                                <label for="user_email"><?php _e('Email Address', 'fb-call-now'); ?></label>
                                <input type="email" id="user_email" name="user_email" required placeholder="john@example.com">
                            </div>
                            <button type="submit" class="button button-primary button-hero"><?php _e('Continue to Dashboard', 'fb-call-now'); ?></button>
                        </form>
                        <a href="#" id="fbcn-skip-welcome" class="fbcn-skip-link"><?php _e('Skip for now', 'fb-call-now'); ?></a>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Header Banner -->
            <div class="fbcn-banner">
                <div class="fbcn-banner-content">
                    <h1>FB Call Now <span class="version">v<?php echo FBCN_VERSION; ?></span></h1>
                    <p class="author"><?php _e('by PluginFactory', 'fb-call-now'); ?></p>
                </div>
            </div>

            <form action="options.php" method="post" class="fbcn-main-form">
                <?php settings_fields('fbcn_settings_group'); ?>
                
                <div class="fbcn-grid">
                    <!-- Left Column: Settings -->
                    <div class="fbcn-settings-panel">
                        
                        <!-- Analytics Card -->
                        <div class="fbcn-card fbcn-analytics-card">
                            <div class="fbcn-card-header">
                                <h2><span class="dashicons dashicons-chart-area"></span> <?php _e('Analytics', 'fb-call-now'); ?></h2>
                            </div>
                            <div class="fbcn-card-body fbcn-stats-grid">
                                <div class="fbcn-stat-box">
                                    <span class="fbcn-stat-label"><?php _e('Clicks Today', 'fb-call-now'); ?></span>
                                    <span class="fbcn-stat-value"><?php echo $stats['today']; ?></span>
                                </div>
                                <div class="fbcn-stat-box">
                                    <span class="fbcn-stat-label"><?php _e('Total Clicks', 'fb-call-now'); ?></span>
                                    <span class="fbcn-stat-value"><?php echo $stats['total']; ?></span>
                                </div>
                            </div>
                        </div>

                        <!-- Section: General -->
                        <div class="fbcn-card">
                            <div class="fbcn-card-header">
                                <h2><?php _e('General Settings', 'fb-call-now'); ?></h2>
                            </div>
                            <div class="fbcn-card-body">
                                <!-- Enable Button -->
                                <div class="fbcn-form-group fbcn-toggle-group">
                                    <label for="enable"><?php _e('Enable Button', 'fb-call-now'); ?></label>
                                    <label class="fbcn-switch">
                                        <input type="checkbox" id="enable" name="fbcn_basic_settings[enable]" value="1" <?php checked(isset($settings['enable']) && $settings['enable']); ?>>
                                        <span class="fbcn-slider round"></span>
                                    </label>
                                </div>

                                <!-- Button Text -->
                                <div class="fbcn-form-group">
                                    <label for="button_text"><?php _e('Button Text', 'fb-call-now'); ?></label>
                                    <input type="text" id="button_text" name="fbcn_basic_settings[button_text]" value="<?php echo esc_attr($settings['button_text']); ?>" class="regular-text">
                                    <p class="description"><?php _e('Text displayed on the button (e.g., "Call Now")', 'fb-call-now'); ?></p>
                                </div>

                                <!-- Phone Number -->
                                <div class="fbcn-form-group">
                                    <label for="phone_number"><?php _e('Telephone Number', 'fb-call-now'); ?></label>
                                    <input type="text" id="phone_number" name="fbcn_basic_settings[phone_number]" value="<?php echo esc_attr($settings['phone_number']); ?>" class="regular-text" placeholder="+1-234-567-8910">
                                    <p class="description"><?php _e('Format: +1-XXX-XXX-XXXX', 'fb-call-now'); ?></p>
                                </div>
                            </div>
                        </div>

                        <!-- Section: Appearance -->
                        <div class="fbcn-card">
                            <div class="fbcn-card-header">
                                <h2><?php _e('Appearance', 'fb-call-now'); ?></h2>
                            </div>
                            <div class="fbcn-card-body">
                                <!-- Colors -->
                                <div class="fbcn-form-row">
                                    <div class="fbcn-form-group half">
                                        <label for="button_color"><?php _e('Button Color', 'fb-call-now'); ?></label>
                                        <input type="text" id="button_color" name="fbcn_basic_settings[button_color]" value="<?php echo esc_attr($settings['button_color']); ?>" class="fbcn-color-picker">
                                    </div>
                                    <div class="fbcn-form-group half">
                                        <label for="text_color"><?php _e('Text Color', 'fb-call-now'); ?></label>
                                        <input type="text" id="text_color" name="fbcn_basic_settings[text_color]" value="<?php echo esc_attr($settings['text_color']); ?>" class="fbcn-color-picker">
                                    </div>
                                </div>

                                <!-- Horizontal Position -->
                                <div class="fbcn-form-group">
                                    <label><?php _e('Horizontal Position', 'fb-call-now'); ?></label>
                                    <div class="fbcn-position-selector">
                                        <label class="fbcn-radio-card <?php echo $settings['horizontal_position'] === 'left' ? 'selected' : ''; ?>">
                                            <input type="radio" name="fbcn_basic_settings[horizontal_position]" value="left" <?php checked($settings['horizontal_position'], 'left'); ?>>
                                            <span class="dashicons dashicons-align-left"></span>
                                            <span><?php _e('Left', 'fb-call-now'); ?></span>
                                        </label>
                                        <label class="fbcn-radio-card <?php echo $settings['horizontal_position'] === 'right' ? 'selected' : ''; ?>">
                                            <input type="radio" name="fbcn_basic_settings[horizontal_position]" value="right" <?php checked($settings['horizontal_position'], 'right'); ?>>
                                            <span class="dashicons dashicons-align-right"></span>
                                            <span><?php _e('Right', 'fb-call-now'); ?></span>
                                        </label>
                                    </div>
                                </div>

                                <!-- Vertical Position -->
                                <div class="fbcn-form-group">
                                    <label for="vertical_position">
                                        <?php _e('Vertical Position', 'fb-call-now'); ?>
                                        <span class="fbcn-value-display" id="vertical_position_display"><?php echo $settings['vertical_position']; ?></span>
                                    </label>
                                    <input type="range" id="vertical_position" name="fbcn_basic_settings[vertical_position]" min="1" max="10" value="<?php echo esc_attr($settings['vertical_position']); ?>" class="fbcn-range">
                                    <div class="fbcn-range-labels">
                                        <span><?php _e('Top', 'fb-call-now'); ?></span>
                                        <span><?php _e('Bottom', 'fb-call-now'); ?></span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Section: Data -->
                        <div class="fbcn-card">
                             <div class="fbcn-card-header">
                                <h2><?php _e('Data Management', 'fb-call-now'); ?></h2>
                            </div>
                            <div class="fbcn-card-body">
                                <div class="fbcn-form-group fbcn-checkbox-group">
                                    <input type="checkbox" id="delete_data_on_uninstall" name="fbcn_basic_settings[delete_data_on_uninstall]" value="1" <?php checked(isset($settings['delete_data_on_uninstall']) && $settings['delete_data_on_uninstall']); ?>>
                                    <label for="delete_data_on_uninstall"><?php _e('Delete all plugin data when uninstalling', 'fb-call-now'); ?></label>
                                </div>
                            </div>
                        </div>

                        <?php submit_button(__('Save Changes', 'fb-call-now'), 'primary large', 'submit', true, array('id' => 'fbcn-save-btn')); ?>
                    </div>

                    <!-- Right Column: Live Preview -->
                    <div class="fbcn-preview-panel">
                        <div class="fbcn-preview-card">
                            <div class="fbcn-card-header">
                                <h2><?php _e('Live Preview', 'fb-call-now'); ?></h2>
                            </div>
                            <div class="fbcn-preview-container">
                                <div class="fbcn-preview-device">
                                    <div class="fbcn-preview-screen">
                                        <!-- Mock Website Content -->
                                        <div class="fbcn-mock-header"></div>
                                        <div class="fbcn-mock-hero"></div>
                                        <div class="fbcn-mock-content">
                                            <div class="line"></div>
                                            <div class="line"></div>
                                            <div class="line short"></div>
                                        </div>
                                        
                                        <!-- The Button -->
                                        <div id="fbcn-preview-button" class="fbcn-call-button">
                                            <span class="fbcn-button-text">Call Now</span>
                                            <i class="fas fa-phone fbcn-button-icon"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>
        <?php
    }

    /**
     * Pro Coming Soon page
     */
    public function pro_coming_soon_page() {
        ?>
        <div class="wrap">
            <h1><?php _e('Pro Version Coming Soon!', 'fb-call-now'); ?></h1>

            <div class="fbcn-pro-coming-soon" style="max-width: 800px; margin: 20px 0;">
                <div class="card" style="padding: 20px;">
                    <h2 style="margin-top: 0;">⭐ <?php _e('Advanced Features in Development', 'fb-call-now'); ?></h2>

                    <p style="font-size: 16px;">
                        <?php _e('We\'re working hard on the Pro version of FB Call Now with powerful features to give you complete control over when and how your call button appears.', 'fb-call-now'); ?>
                    </p>

                    <h3><?php _e('Planned Pro Features:', 'fb-call-now'); ?></h3>
                    <ul style="list-style: disc; margin-left: 20px; line-height: 1.8;">
                        <li><strong><?php _e('Business Hours Scheduling', 'fb-call-now'); ?></strong> - <?php _e('Show the button only during your business hours', 'fb-call-now'); ?></li>
                        <li><strong><?php _e('Day-of-Week Controls', 'fb-call-now'); ?></strong> - <?php _e('Choose which days the button appears', 'fb-call-now'); ?></li>
                        <li><strong><?php _e('Device-Specific Display', 'fb-call-now'); ?></strong> - <?php _e('Control visibility on desktop, tablet, and mobile separately', 'fb-call-now'); ?></li>
                        <li><strong><?php _e('Time Zone Support', 'fb-call-now'); ?></strong> - <?php _e('Configure schedules based on your local time zone', 'fb-call-now'); ?></li>
                        <li><strong><?php _e('Page/Post Exclusions', 'fb-call-now'); ?></strong> - <?php _e('Hide the button on specific pages or posts', 'fb-call-now'); ?></li>
                        <li><strong><?php _e('Multiple Phone Numbers', 'fb-call-now'); ?></strong> - <?php _e('Different numbers for different pages or times', 'fb-call-now'); ?></li>
                        <li><strong><?php _e('Analytics Integration', 'fb-call-now'); ?></strong> - <?php _e('Track button clicks and conversions', 'fb-call-now'); ?></li>
                        <li><strong><?php _e('Priority Support', 'fb-call-now'); ?></strong> - <?php _e('Get help when you need it', 'fb-call-now'); ?></li>
                    </ul>

                    <div style="background: #f0f8ff; border-left: 4px solid #007cba; padding: 15px; margin: 20px 0;">
                        <h3 style="margin-top: 0;"><?php _e('Get Notified', 'fb-call-now'); ?></h3>
                        <p><?php _e('Want to be the first to know when the Pro version launches?', 'fb-call-now'); ?></p>
                        <p>
                            <a href="https://thepluginfactory.com/fb-call-now-pro" target="_blank" class="button button-primary">
                                <?php _e('Join the Waiting List', 'fb-call-now'); ?>
                            </a>
                        </p>
                    </div>

                    <div style="margin-top: 30px; padding-top: 20px; border-top: 1px solid #ddd;">
                        <h3><?php _e('Need Help?', 'fb-call-now'); ?></h3>
                        <p><?php _e('If you have questions or feature requests for the Pro version, we\'d love to hear from you!', 'fb-call-now'); ?></p>
                        <p>📧 <?php _e('Email:', 'fb-call-now'); ?> <a href="mailto:support@thepluginfactory.com">support@thepluginfactory.com</a></p>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }
}