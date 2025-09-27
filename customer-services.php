<?php 
/**
* @package Customer_Services
* @version 1.0.0
*/

/*
Plugin Name: Customer Services
Plugin URI: http://wordpress.org/plugins/customer-services/
Description: Handle Customer Services Data
Author: Saad Sleem
Version: 1.0.0
Author URI: https://portfolio-33sopip8k-saadsleem80s-projects.vercel.app/
*/

require_once plugin_dir_path( __FILE__ ) . 'includes/db.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/admin.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/rest-api.php';
require_once plugin_dir_path(__FILE__) . 'includes/sync.php';
// Do not load directly.
if ( ! defined( 'ABSPATH' ) ) {
	die();
}

// Register Activation
register_activation_hook( __FILE__, array( 'Customer_Services_DB', 'init' ) );
add_action( 'admin_menu', array( 'Customer_Services_Admin', 'register_menu' ) );


// Hook The Rest Apis
new Customer_Service_REST_API();

// Register Cron Job
register_activation_hook(__FILE__, function() {
    if (!wp_next_scheduled('wp_retry_failed_sync')) {
        wp_schedule_event(time(), 'every_24_hours', 'wp_retry_failed_sync');
    }
});

// Clear cron on deactivation
register_deactivation_hook(__FILE__, function() {
    wp_clear_scheduled_hook('wp_retry_failed_sync');
});

add_filter('cron_schedules', function($schedules) {
    $schedules['every_24_hours'] = [
        'interval' => 24 * 60 * 60, // 24 hours in seconds
        'display'  => 'Every 24 Hours'
    ];
    return $schedules;
});

add_action('wp_retry_failed_sync', ['Customer_Services_Sync', 'retry_failed']);
