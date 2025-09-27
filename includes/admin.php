<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Customer_Services_Admin {

    public static function register_menu() {
        add_menu_page(
            'Customer Service Directory',
            'Customer Service',
            'manage_options',
            'customer-service-directory',
            array( __CLASS__, 'render_list_page' ),
            'dashicons-phone',
            26
        );

        add_submenu_page(
            'customer-service-directory',
            'Add New Entry',
            'Add New',
            'manage_options',
            'customer-service-directory-add',
            array( __CLASS__, 'render_form_page' )
        );

        add_options_page(
            'Customer Services Sync Settings', // Page title
            'Customer Services Sync',          // Menu title
            'manage_options',                  // Capability
            'cs-sync-settings',                // Menu slug
            [__CLASS__, 'render_sync_settings_page'] // Callback function
        );

        add_action('admin_init', function() {
            register_setting('cs_sync_options_group', 'laravel_sync_url');
            register_setting('cs_sync_options_group', 'laravel_sync_token');
        });
    }

    // Sync Settings Page
    public static function render_sync_settings_page() {
        ?>
        <div class="wrap">
            <h1>Customer Services Sync Settings</h1>
            <form method="post" action="options.php">
                <?php
                // Must match the group name used in register_setting()
                settings_fields('cs_sync_options_group'); 
                do_settings_sections('cs_sync_options_group'); 
                ?>
                <table class="form-table">
                    <tr valign="top">
                        <th scope="row">Laravel API URL</th>
                        <td><input type="text" name="laravel_sync_url" value="<?php echo esc_attr(get_option('laravel_sync_url')); ?>" size="50"/></td>
                    </tr>
                    <tr valign="top">
                        <th scope="row">Bearer Token</th>
                        <td><input type="text" name="laravel_sync_token" value="<?php echo esc_attr(get_option('laravel_sync_token')); ?>" size="50"/></td>
                    </tr>
                </table>
                <?php submit_button(); ?>
            </form>
        </div>
        <?php
    }
    
    

    /**
     * List all entries with actions
     */
    public static function render_list_page() {
        // Handle delete
        if ( isset( $_GET['delete'] ) && check_admin_referer( 'delete_customer_service_' . intval( $_GET['delete'] ) ) ) {
            Customer_Services_DB::delete( intval( $_GET['delete'] ) );
            echo '<div class="updated"><p>Entry deleted!</p></div>';
        }

        $rows = Customer_Services_DB::get_all();
        ?>
        <div class="wrap">
            <h1>Customer Service Directory 
                <a href="<?php echo admin_url( 'admin.php?page=customer-service-directory-add' ); ?>" class="page-title-action">Add New</a>
            </h1>

            <table class="widefat fixed striped">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Title</th>
                        <th>Phone</th>
                        <th>Email</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ( $rows ) : ?>
                    <?php foreach ( $rows as $row ) : ?>
                        <tr>
                            <td><?php echo $row->id; ?></td>
                            <td><?php echo esc_html( $row->name ); ?></td>
                            <td><?php echo esc_html( $row->title ); ?></td>
                            <td><?php echo esc_html( $row->phone ); ?></td>
                            <td><?php echo esc_html( $row->email ); ?></td>
                            <td>
                                <a href="<?php echo admin_url( 'admin.php?page=customer-service-directory-add&edit=' . $row->id ); ?>">Edit</a> | 
                                <a href="<?php echo wp_nonce_url( admin_url( 'admin.php?page=customer-service-directory&delete=' . $row->id ), 'delete_customer_service_' . $row->id ); ?>" onclick="return confirm('Delete this entry?');">Delete</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else : ?>
                    <tr><td colspan="6">No entries found.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php
    }

    /**
     * Add/Edit form page
     */
    public static function render_form_page() {
        $editing = false;
        $entry   = null;

        if ( isset( $_GET['edit'] ) ) {
            $editing = true;
            $entry   = Customer_Services_DB::get( intval( $_GET['edit'] ) );
        }

        // Handle save
        if ( isset( $_POST['save_customer_service_entry'] ) && check_admin_referer( 'save_customer_service_entry' ) ) {
            $data = array(
                'name'  => sanitize_text_field( $_POST['name'] ),
                'title' => sanitize_text_field( $_POST['title'] ),
                'phone' => sanitize_text_field( $_POST['phone'] ),
                'email' => sanitize_email( $_POST['email'] ),
            );

            if ( $editing ) {
                Customer_Services_DB::update( $entry->id, $data );
            } else {
                Customer_Services_DB::insert( $data );
            }

            // Use JavaScript redirect instead of wp_redirect to avoid header issues
            echo '<script type="text/javascript">window.location.href = "' . 
            esc_url( admin_url('admin.php?page=customer-service-directory&status=success') ) . 
            '";</script>';
            exit;
        }

        ?>
        <div class="wrap">
            <h1><?php echo $editing ? 'Edit Entry' : 'Add New Entry'; ?></h1>
            <form method="post">
                <?php wp_nonce_field( 'save_customer_service_entry' ); ?>
                <table class="form-table">
                    <tr><th>Name</th><td><input type="text" name="name" value="<?php echo esc_attr( $entry->name ?? '' ); ?>" required></td></tr>
                    <tr><th>Title</th><td><input type="text" name="title" value="<?php echo esc_attr( $entry->title ?? '' ); ?>" required></td></tr>
                    <tr><th>Phone</th><td><input type="text" name="phone" value="<?php echo esc_attr( $entry->phone ?? '' ); ?>" required></td></tr>
                    <tr><th>Email</th><td><input type="email" name="email" value="<?php echo esc_attr( $entry->email ?? '' ); ?>" required></td></tr>
                </table>
                <p><input type="submit" name="save_customer_service_entry" class="button button-primary" value="<?php echo $editing ? 'Update Entry' : 'Add Entry'; ?>"></p>
            </form>
        </div>
        <?php
    }
}
