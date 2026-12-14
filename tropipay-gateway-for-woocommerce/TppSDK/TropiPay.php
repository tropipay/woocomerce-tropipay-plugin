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
    /** @var int|null HTTP status of the last login request (0 when the request did not reach TropiPay) */
    public $loginStatus = null;
    /** @var string|null Reason the last login failed, as the API or the transport reported it */
    public $loginError = null;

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
        ));
        if(!$res) return null;
        $this->loginStatus = isset($res['status']) ? (int) $res['status'] : null;
        if(!$res['error'] && isset($res['data']['access_token'])){
            $this->token = $res['data']['access_token'];
            $this->scope = (isset($res['data']['scope']) && is_string($res['data']['scope'])) ? $res['data']['scope'] : null;
        }
        if($res['error']) {
            $this->log($res['error']);
            $this->loginError = (string) $res['error'];
        }
        if(isset($res['data']['error'])) {
            $this->log($res['data']['error']);
            $apiError = $res['data']['error'];
            if (is_array($apiError) && isset($apiError['message']) && is_string($apiError['message'])) {
                $this->loginError = $apiError['message'];
            } elseif (is_string($apiError)) {
                $this->loginError = $apiError;
            }
        }
        return $this->token;
    }

    /**
     * @description Explain why the login failed: no connection, a TropiPay error or invalid credentials
     * @return      string
     */
    public function getLoginFailureMessage() {
        if ($this->loginStatus === 0) {
            return 'No se pudo conectar con TropiPay' . ($this->loginError ? ': ' . $this->loginError : '.');
        }
        if ($this->loginStatus !== null && $this->loginStatus >= 500) {
            return 'TropiPay no respondió correctamente (HTTP ' . $this->loginStatus . '). Inténtalo de nuevo en unos minutos.';
        }
        $msg = 'No se pudo iniciar sesión en TropiPay. Las credenciales de API (Client ID / Client Secret) introducidas son inválidas.';
        if ($this->loginError) {
            $msg .= ' (' . $this->loginError . ')';
        }
        return $msg;
    }

    public function getAccounts($type = 1) {
        if(!$this->token) {
            $this->login($this->clientId, $this->clientSecret);
        }
        if(!$this->token) {
            return array(
                'error'  => $this->getLoginFailureMessage(),
                'data'   => null,
                'status' => $this->loginStatus
            );
        }
        $url = $this->get('url') . $this->get('accounts');
        $res = $this->srv->get($url, array("type" => $type), array(
            "content-type: application/json",
            "authorization: Bearer " . $this->token
        ));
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
            return array(
                'error'  => $this->getLoginFailureMessage(),
                'data'   => null,
                'status' => $this->loginStatus
            );
        }
        $url = $this->get('url') . $this->get('profile');
        $res = $this->srv->get($url, array(), array(
            "content-type: application/json",
            "authorization: Bearer " . $this->token
        ));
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