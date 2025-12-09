<?php

namespace FBCallNow\Core;

/**
 * Analytics Handler
 *
 * @package FBCallNow\Core
 * @since 3.0.0
 */
class Analytics {

    /**
     * Constructor
     */
    public function __construct() {
        add_action('wp_ajax_fbcn_track_click', array($this, 'track_click'));
        add_action('wp_ajax_nopriv_fbcn_track_click', array($this, 'track_click'));
    }

    /**
     * Track button click via AJAX
     */
    public function track_click() {
        check_ajax_referer('fbcn_nonce', 'nonce');

        $today = date('Y-m-d');
        $stats = get_option('fbcn_analytics', array());

        // Initialize today if not exists
        if (!isset($stats[$today])) {
            $stats[$today] = 0;
        }

        // Increment
        $stats[$today]++;
        
        // Update Total
        if (!isset($stats['total'])) {
            $stats['total'] = 0;
        }
        $stats['total']++;

        update_option('fbcn_analytics', $stats);

        wp_send_json_success();
    }

    /**
     * Get statistics
     *
     * @return array Stats (today, total)
     */
    public static function get_stats() {
        $stats = get_option('fbcn_analytics', array());
        $today = date('Y-m-d');

        return array(
            'today' => isset($stats[$today]) ? $stats[$today] : 0,
            'total' => isset($stats['total']) ? $stats['total'] : 0
        );
    }
}
