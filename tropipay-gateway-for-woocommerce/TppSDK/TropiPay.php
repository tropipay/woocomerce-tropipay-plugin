<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly
}

require_once __DIR__ . "/HttpClient.php";

class TropiPay 
{
    public $srv;
    public $opt;
    public $token;
    public $clientId;
    public $clientSecret;
    public $enviroment;
    /** @var string|null Permissions of the credential, space separated, as the token endpoint returns them */
    public $scope = null;
    /** @var array|null Response of the last login request, kept to explain why it failed */
    public $lastLoginResponse = null;
    /** @var string|null Language of the API error messages (es, en, pt); null sends no Accept-Language */
    public $lang = null;

    public function __construct($clientId, $clientSecret, $enviroment = 'production'){
        $this->srv = new Tropipay_Http_Client(); 
        $this->opt = include __DIR__ . "/configure.php";
        $this->token = null;

        $this->clientId = $clientId;
        $this->clientSecret = $clientSecret;
        $this->enviroment = $enviroment;
    }

    public function get($key) {
        if(isset($this->opt[$key][$this->enviroment])) {
            return $this->opt[$key][$this->enviroment];
        }else if (isset($this->opt[$key]['default'])){
            return $this->opt[$key]['default'];
        }
        return null;
    }

    public function log($data, $type='error'){
        // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
        error_log("TropiPay SDK [$type] => " . json_encode($data));
    }

    public function login($clientId, $clientSecret) {
        $url = $this->get('url') . $this->get('login');
        $res = $this->srv->tpost($url, array(
            "grant_type"=>"client_credentials",
            "client_id"=> $clientId,
            "client_secret"=> $clientSecret,
            "scope"=>"ALLOW_GET_PROFILE_DATA ALLOW_PAYMENT_IN ALLOW_EXTERNAL_CHARGE ALLOW_GET_BALANCE"
        ), $this->lang ? $this->withLanguage(array("content-type: application/json")) : null);
        if(!$res) return null;
        $this->lastLoginResponse = $res;
        if(!$res['error'] && isset($res['data']['access_token'])){
            $this->token = $res['data']['access_token'];
            $this->scope = (isset($res['data']['scope']) && is_string($res['data']['scope'])) ? $res['data']['scope'] : null;
        }
        if($res['error']) {
            $this->log($res['error']);
        }
        if(isset($res['data']['error'])) {
            $this->log($res['data']['error']);
        }
        return $this->token;
    }

    /**
     * @description Add Accept-Language when a language is set, so the API translates its errors
     * @param       array $headers
     * @return      array
     */
    private function withLanguage(array $headers) {
        if ($this->lang) {
            $headers[] = "accept-language: " . $this->lang;
        }
        return $headers;
    }

    /**
     * @description The failed login, returned by the method that needed it, with 'stage' => 'login'
     * @return      array containing 'error', 'data' (API error body), 'status', 'retry_after' and 'stage'
     */
    private function loginFailure() {
        $res = is_array($this->lastLoginResponse) ? $this->lastLoginResponse : array();
        return array(
            'error'       => !empty($res['error']) ? $res['error'] : 'Login failed',
            'data'        => isset($res['data']) ? $res['data'] : null,
            'status'      => isset($res['status']) ? $res['status'] : null,
            'retry_after' => isset($res['retry_after']) ? $res['retry_after'] : null,
            'stage'       => 'login'
        );
    }

    public function getAccounts($type = 1) {
        if(!$this->token) {
            $this->login($this->clientId, $this->clientSecret);
        }
        if(!$this->token) {
            return $this->loginFailure();
        }
        $url = $this->get('url') . $this->get('accounts');
        $res = $this->srv->get($url, array("type" => $type), $this->withLanguage(array(
            "content-type: application/json",
            "authorization: Bearer " . $this->token
        )));
        if($res && $res['error']){
            $this->log($res['error']);
        }
        return $res;
    }

    public function getProfile() {
        if(!$this->token) {
            $this->login($this->clientId, $this->clientSecret);
        }
        if(!$this->token) {
            return $this->loginFailure();
        }
        $url = $this->get('url') . $this->get('profile');
        $res = $this->srv->get($url, array(), $this->withLanguage(array(
            "content-type: application/json",
            "authorization: Bearer " . $this->token
        )));
        if($res && $res['error']){
            $this->log($res['error']);
        }
        return $res;
    }

    public function createPaylink($data){
        if(!$this->token) {
            $this->login($this->clientId, $this->clientSecret);
        }
        $url = $this->get('url') . $this->get('paylink');
        $res = $this->srv->tpost($url, $data, array(
            "content-type: application/json",
            "authorization: Bearer " . $this->token
        ));
        if($res && $res['error']){
            $this->log($res['error']);
        }
        return $res;
    }

    public function loadPayments($data) {
        $url = $this->get('url') . $this->get('loadpayments');
        $res = $this->srv->get($url . '/' . $data,array());
        if($res && $res['error']){
            $this->log($res['error']);
        }
        return $res;
    }
    
}