<?php 

class Customer_Services_DB {
    public static function init() { 
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'customer_services';
        $charset_collate = $wpdb->get_charset_collate();

        $sql = "Create Table $table_name(
            id int(11) NOT NULL AUTO_INCREMENT,
            name varchar(255) NOT NULL,
            title varchar(255) NOT NULL,
            email varchar(255) NOT NULL,
            phone varchar(255) NOT NULL,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id)
        ) $charset_collate;";

        // Sync Failures Table
        $table_failures = $wpdb->prefix . 'customer_services_sync_failures';
        $sql_failures = "CREATE TABLE $table_failures (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            customer_services_id BIGINT(20) UNSIGNED NOT NULL,
            payload LONGTEXT NOT NULL,
            method VARCHAR(10) NOT NULL,
            attempts INT NOT NULL DEFAULT 0,
            last_attempt DATETIME NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id)
        ) $charset_collate;";

        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
        dbDelta($sql_failures);
    }

    public static function insert( $data ) {
        global $wpdb;
        $table = $wpdb->prefix . 'customer_services';
        $wpdb->insert( $table, $data );
        $id = $wpdb->insert_id;
        $data['id'] = $id;
        Customer_Services_Sync::sync_to_laravel($data);
        return $id;
    }

    public static function get_all() {
        global $wpdb;
        $table = $wpdb->prefix . 'customer_services';
        return $wpdb->get_results( "SELECT * FROM $table ORDER BY id DESC" );
    }

    // Fetch records with pagination & sorting
    public static function get_paginated( $per_page, $page, $orderby = 'id', $order = 'ASC' ) {
        global $wpdb;
        $table = $wpdb->prefix . 'customer_services';
        $offset = ( $page - 1 ) * $per_page;
        $orderby = esc_sql( $orderby );
        $order   = ( strtoupper( $order ) === 'DESC' ) ? 'DESC' : 'ASC';

        $sql = $wpdb->prepare(
            "SELECT * FROM " . $table . " ORDER BY $orderby $order LIMIT %d OFFSET %d",
            $per_page,
            $offset
        );

        return $wpdb->get_results( $sql );
    }

    // Count all records for pagination
    public static function count_all() {
        global $wpdb;
        $table = $wpdb->prefix . 'customer_services';
        return (int) $wpdb->get_var( "SELECT COUNT(*) FROM " . $table );
    }
    

    public static function delete( $id ) {
        global $wpdb;
        $table = $wpdb->prefix . 'customer_services';
        $wpdb->delete( $table, array( 'id' => intval( $id ) ) );
        Customer_Services_Sync::sync_to_laravel([], 'DELETE', $id);
    }

    public static function get( $id ) {
        global $wpdb;
        $table = $wpdb->prefix . 'customer_services';
        return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table WHERE id = %d", $id ) );
    }

    public static function update( $id, $data ) {
        global $wpdb;
        $table = $wpdb->prefix . 'customer_services';
        $wpdb->update( $table, $data, array( 'id' => intval( $id ) ) );
        $data['id'] = $id;
        Customer_Services_Sync::sync_to_laravel($data, 'PUT', $id);
    }
}