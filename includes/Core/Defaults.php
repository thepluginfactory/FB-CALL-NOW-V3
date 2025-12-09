<?php

namespace FBCallNow\Core;

/**
 * Default plugin settings
 * 
 * @package FBCallNow\Core
 * @since 3.0.0
 */
class Defaults {
    
    /**
     * Get basic settings defaults
     * 
     * @return array Basic settings default values
     */
    public static function get_basic_settings() {
        return array(
            'enable' => true,
            'button_text' => __('Call Now', 'fb-call-now'),
            'phone_number' => '',
            'button_color' => '#007cba',
            'text_color' => '#ffffff',
            'horizontal_position' => 'right',
            'vertical_position' => 10,
            'delete_data_on_uninstall' => false
        );
    }
    
    /**
     * Get all settings (free version only has basic settings)
     *
     * @return array All default settings
     */
    public static function get_all_settings() {
        return array(
            'basic' => self::get_basic_settings()
        );
    }
}