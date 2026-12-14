<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly
}

class Tropipay_Http_Client 
{
    /**
     * @description Convert ["Key: Value"] headers to ["Key" => "Value"] associative array
     * @param       array $headers_raw
     * @return      array
     */
    private function parse_headers_array(array $headers_raw) {
        $parsed = array();
        foreach ($headers_raw as $header) {
            $parts = explode(':', $header, 2);
            if (count($parts) === 2) {
                $parsed[trim($parts[0])] = trim($parts[1]);
            } else {
                $parsed[$header] = '';
            }
        }
        return $parsed;
    }

    /**
     * @description Get User-Agent string with runtime environment details for API calls
     * @return      string
     */
    private function get_user_agent() {
        $wp_version = function_exists('get_bloginfo') ? get_bloginfo('version') : 'unknown';
        $wc_version = defined('WC_VERSION') ? WC_VERSION : 'unknown';
        $plugin_version = defined('TROPIPAY_VERSION') ? TROPIPAY_VERSION : '5.0.2';
        return 'TropiPay-WooCommerce/' . $plugin_version . ' (PHP ' . PHP_VERSION . '; WordPress ' . $wp_version . '; WooCommerce ' . $wc_version . ')';
    }

    /**
     * @description Make HTTP-GET call using WordPress HTTP API
     * @param       $url
     * @param       array $params
     * @param       array|null $headers
     * @return      array containing 'error' (string/false), 'data' (array/null), 'status' (HTTP code, 0 on transport error) and 'retry_after' (seconds or null)
     */
    public function get($url, array $params, ?array $headers = null) {
        if (!empty($params)) {
            $url = add_query_arg($params, $url);
        }

        $headers_parsed = !empty($headers) ? $this->parse_headers_array($headers) : array();
        $headers_parsed['X-Tropipay-Client'] = 'WooCommerce-Plugin';
        $headers_parsed['X-Tropipay-Client-Version'] = defined('TROPIPAY_VERSION') ? TROPIPAY_VERSION : '5.0.2';
        $headers_parsed['X-Tropipay-PHP-Version'] = PHP_VERSION;

        $args = array(
            'timeout'     => 30,
            'redirection' => 10,
            'httpversion' => '1.0',
            'user-agent'  => $this->get_user_agent(),
            'headers'     => $headers_parsed
        );

        $response = wp_remote_get($url, $args);

        if (is_wp_error($response)) {
            return array(
                'error'  => $response->get_error_message(),
                'data'   => null,
                'status' => 0
            );
        }

        $body = wp_remote_retrieve_body($response);
        $decoded = json_decode($body, true);

        return array(
            'error'       => false,
            'data'        => $decoded,
            'status'      => (int) wp_remote_retrieve_response_code($response),
            'retry_after' => $this->get_retry_after($response)
        );
    }

    /**
     * @description Seconds to wait before retrying, from the Retry-After header of a 429
     * @param       array $response WordPress HTTP API response
     * @return      int|null
     */
    private function get_retry_after($response) {
        $value = wp_remote_retrieve_header($response, 'retry-after');
        return (is_string($value) && ctype_digit($value)) ? (int) $value : null;
    }

    /**
     * @description Make HTTP-POST call using WordPress HTTP API
     * @param       $url
     * @param       array $params
     * @param       array|null $headers
     * @return      array containing 'error' (string/false), 'data' (array/null), 'status' (HTTP code, 0 on transport error) and 'retry_after' (seconds or null)
     */
    public function tpost($url, array $params, ?array $headers = null) {
        if (empty($headers)) {
            $headers_parsed = array("Content-Type" => "application/json");
        } else {
            $headers_parsed = $this->parse_headers_array($headers);
        }

        $headers_parsed['X-Tropipay-Client'] = 'WooCommerce-Plugin';
        $headers_parsed['X-Tropipay-Client-Version'] = defined('TROPIPAY_VERSION') ? TROPIPAY_VERSION : '5.0.2';
        $headers_parsed['X-Tropipay-PHP-Version'] = PHP_VERSION;

        // If content-type is json, encode the body
        $has_json_content = false;
        foreach ($headers_parsed as $key => $val) {
            if (strtolower($key) === 'content-type' && strpos(strtolower($val), 'json') !== false) {
                $has_json_content = true;
                break;
            }
        }

        $body = $has_json_content ? json_encode($params) : $params;

        $args = array(
            'method'      => 'POST',
            'timeout'     => 30,
            'redirection' => 10,
            'httpversion' => '1.0',
            'user-agent'  => $this->get_user_agent(),
            'headers'     => $headers_parsed,
            'body'        => $body
        );

        $response = wp_remote_post($url, $args);

        if (is_wp_error($response)) {
            return array(
                'error'  => $response->get_error_message(),
                'data'   => null,
                'status' => 0
            );
        }

        $body_response = wp_remote_retrieve_body($response);
        $decoded = json_decode($body_response, true);

        return array(
            'error'       => false,
            'data'        => $decoded,
            'status'      => (int) wp_remote_retrieve_response_code($response),
            'retry_after' => $this->get_retry_after($response)
        );
    }

    /**
     * @description Make HTTP-PUT call using WordPress HTTP API
     * @param       $url
     * @param       array $params
     * @return      string|false Response body or false on error
     */
    public function tHTTPPut($url, array $params) {
        $args = array(
            'method'  => 'PUT',
            'timeout' => 30,
            'body'    => $params
        );

        $response = wp_remote_request($url, $args);

        if (is_wp_error($response)) {
            return false;
        }

        return wp_remote_retrieve_body($response);
    }

    /**
     * @description Make HTTP-DELETE call using WordPress HTTP API
     * @param       $url
     * @param       array $params
     * @return      string|false Response body or false on error
     */
    public function tHTTPDelete($url, array $params) {
        $args = array(
            'method'  => 'DELETE',
            'timeout' => 30,
            'body'    => $params
        );

        $response = wp_remote_request($url, $args);

        if (is_wp_error($response)) {
            return false;
        }

        return wp_remote_retrieve_body($response);
    }
}
