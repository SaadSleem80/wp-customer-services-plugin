<?php 

class Customer_Services_Sync {
    public static function sync_to_laravel($customer_data = [], $method = 'POST', $parameter = '') {
        $response = self::send_to_laravel($customer_data, $method, $parameter);

        $code = wp_remote_retrieve_response_code($response);
        if (is_wp_error($response) || $code < 200 || $code >= 300) {
            global $wpdb;
            $table = $wpdb->prefix . 'customer_services_sync_failures';
            $wpdb->insert($table, [
                'customer_services_id' => $customer_data['id'],
                'payload' => wp_json_encode($customer_data),
                'method' => $method,
                'attempts' => 0,
                'last_attempt' => null,
            ]);
            return false;
        }

        return true;
    }

    public static function send_to_laravel($customer_data = [], $method = 'POST', $parameter = '') {
        $customer_data['wp_id'] = $customer_data['id'];

        $url = get_option('laravel_sync_url') . '/api/v1/customer-services/sync/' . $parameter;
        $token = get_option('laravel_sync_token');

        $response = wp_remote_post($url, array(
            'method' => $method,
            'headers' => array(
                'Authorization' => 'Bearer ' . $token,
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ),
            'body' => json_encode($customer_data),
        ));

        return $response;
    }

    public static function retry_failed() {
        global $wpdb;
        $table = $wpdb->prefix . 'customer_services_sync_failures';
        $failures = $wpdb->get_results("SELECT * FROM $table WHERE attempts < 5");
    
        foreach ($failures as $failure) {
            $payload = json_decode($failure->payload, true);

            $id = '';
            if($failure->method == 'PUT' || $failure->method == 'DELETE'){
                $id = $payload->payload['id'];
            }

            $response = self::send_to_laravel($payload, $failure->method, $id);

            $code = wp_remote_retrieve_response_code($response);
            if (is_wp_error($response) || $code < 200 || $code >= 300) {
                $wpdb->update(
                    $table,
                    [
                        'attempts' => $failure->attempts + 1,
                        'last_attempt' => current_time('mysql')
                    ],
                    ['id' => $failure->id]
                );
            }else{ 
                $wpdb->delete($table, ['id' => $failure->id]);
            }
        }
    }
    
}