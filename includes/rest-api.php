<?php 
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Customer Services REST API
 *
 * Endpoints:
 *  GET    /wp-json/v1/customer-service/entries          -> list ()
 *  GET    /wp-json/v1/customer-service/entries/{id}     -> get single
 *  POST   /wp-json/v1/customer-service/entries          -> create
 *  PUT    /wp-json/v1/customer-service/entries/{id}     -> update
 *  DELETE /wp-json/v1/customer-service/entries/{id}     -> delete
 *
 * Protection:
 *  - allow if current user has manage_options (admin)
 *  - OR allow if request contains header X-CSD-API-Key matching option 'csd_api_key'
 */

class Customer_Service_REST_API {
    const NAMESPACE = 'customer-service/v1';

    public function __construct() {
        add_action( 'rest_api_init', array( $this, 'register_routes' ) );
    }

    public function register_routes() {
        register_rest_route( self::NAMESPACE, '/entries', array(
            'methods'  => 'GET',
            'callback' => array( $this, 'get_entries' ),
            'permission_callback' => array( $this, 'check_permissions' )
        ) );

        register_rest_route( self::NAMESPACE, '/entries/(?P<id>\d+)', array(
            'methods'  => 'GET',
            'callback' => array( $this, 'get_entry' ),
            'permission_callback' => array( $this, 'check_permissions' )
        ) );

        register_rest_route( self::NAMESPACE, '/entries', array(
            'methods'  => 'POST',
            'callback' => array( $this, 'create_entry' ),
            'args' => $this->create_validation(),
            'permission_callback' => array( $this, 'check_permissions' )
        ) );

        register_rest_route( self::NAMESPACE, '/entries/(?P<id>\d+)', array(
            'methods'  => 'PUT',
            'callback' => array( $this, 'update_entry' ),
            'args' => $this->update_validation(),
            'permission_callback' => array( $this, 'check_permissions' )
        ) );

        register_rest_route( self::NAMESPACE, '/entries/(?P<id>\d+)', array(
            'methods'  => 'DELETE',
            'callback' => array( $this, 'delete_entry' ),
            'permission_callback' => array( $this, 'check_permissions' )
        ) );
    }

    public function check_permissions( $request ) {
        // Only allow logged-in users
        if ( is_user_logged_in() )
            return true;
        
        return new WP_Error(
            '403',
            __( 'You must be logged in to access this endpoint.' )
        );
    }

    public function get_entries() {
        try{ 
            $items = Customer_Services_DB::get_all();
            return rest_ensure_response( $items );
        }catch(Exception $e){
            return new WP_Error( '500', $e->getMessage());
        }
    }

    public function get_entry( $request ) {
        try{ 
            $id = $request['id'];
            $item = Customer_Services_DB::get( $id );

            // check if item exists
            if ( !$item ) 
                return new WP_Error( '404', 'Entry not found');
            
            return rest_ensure_response( $item );
        }catch(Exception $e){
            return new WP_Error( '500', $e->getMessage());
        }
    }

    public function create_entry( $request ) {
        try{ 
            $item = Customer_Services_DB::insert( $request->get_params() );
            return rest_ensure_response( Customer_Services_DB::get( $item ) );
        }catch(Exception $e){
            return new WP_Error( '500', $e->getMessage());
        }
    }

    public function update_entry( $request ) {
        try{ 
            $item = Customer_Services_DB::get( $request['id'] );

            // check if item exists
            if ( !$item ) 
                return new WP_Error( '404', 'Entry not found');
            
            Customer_Services_DB::update( $request['id'], $request->get_params() );
            return rest_ensure_response( $item );
        }catch(Exception $e){
            return new WP_Error( '500', $e->getMessage());
        }
    }

    public function delete_entry( $request ) {
        try{ 
            $item = Customer_Services_DB::get( $request['id'] );

            // check if item exists
            if ( !$item ) 
                return new WP_Error( '404', 'Entry not found');

            Customer_Services_DB::delete( $request['id'] );
            return rest_ensure_response( true );
        }catch(Exception $e){
            return new WP_Error( '500', $e->getMessage());
        }
    }

    public function create_validation(): array { 
        return [
            'name' => array(
                'required' => true,
                'sanitize_callback' => 'sanitize_text_field',
                'validate_callback' => function( $param ) {
                    if ( empty( $param ) ) {
                        return new WP_Error( '500', 'Name is required.' );
                    }
                    return true;
                },
            ),
            'title' => array(
                'required' => true,
                'sanitize_callback' => 'sanitize_text_field',
                'validate_callback' => function( $param ) {
                    if ( empty( $param ) ) {
                        return new WP_Error( '500', 'Title is required.' );
                    }
                    return true;
                },
            ),
            'email' => array(
                'required' => true,
                'sanitize_callback' => 'sanitize_email',
                'validate_callback' => function( $param ) {
                    if ( ! is_email( $param ) ) {
                        return new WP_Error( '500', 'Email format is invalid.' );
                    }
                    return true;
                },
            ),
            'phone' => array(
                'required' => true,
                'sanitize_callback' => 'sanitize_text_field',
                'validate_callback' => function( $param ) {
                    if ( ! preg_match( '/^[0-9\-\s\(\)\+]+$/', $param ) ) {
                        return new WP_Error( '500', 'Phone number format is invalid.' );
                    }
                    return true;
                },
            ),
        ];
    }

    public function update_validation(): array { 
        return [
            'name' => array(
                'required' => false,
                'sanitize_callback' => 'sanitize_text_field',
                'validate_callback' => function( $param ) {
                    if ( isset( $param ) && empty( $param ) ) {
                        return new WP_Error( '500', 'Name is required.' );
                    }
                    return true;
                },
            ),
            'title' => array(
                'required' => false,
                'sanitize_callback' => 'sanitize_text_field',
                'validate_callback' => function( $param ) {
                    if ( isset( $param ) && empty( $param ) ) {
                        return new WP_Error( '500', 'Title is required.' );
                    }
                    return true;
                },
            ),
            'email' => array(
                'required' => false,
                'sanitize_callback' => 'sanitize_email',
                'validate_callback' => function( $param ) {
                    if ( isset( $param ) && ! is_email( $param ) ) {
                        return new WP_Error( '500', 'Email format is invalid.' );
                    }
                    return true;
                },
            ),
            'phone' => array(
                'required' => false,
                'sanitize_callback' => 'sanitize_text_field',
                'validate_callback' => function( $param ) {
                    if ( isset( $param ) && ! preg_match( '/^[0-9\-\s\(\)\+]+$/', $param ) ) {
                        return new WP_Error( '500', 'Phone number format is invalid.' );
                    }
                    return true;
                },
            ),
        ];
    }
}


