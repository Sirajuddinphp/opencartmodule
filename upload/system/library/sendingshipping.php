<?php

class SendingShipping {
    private $client_id;
    private $client_secret;
    private $access_token;
    private $api_base;
    private $log;
    private $config;

    /**
     * Constructor to initialize the library.
     *
     * @param object $registry - OpenCart registry object.
     */
    public function __construct($registry) {
        $this->config = $registry->get('config');
        $this->log = $registry->get('log');

        $this->client_id = $this->config->get('module_sending_shipping_client_id');
        $this->client_secret = $this->config->get('module_sending_shipping_client_secret');
        $this->api_base = ($this->config->get('module_sending_shipping_environment') === 'live')
            ? 'https://sending.alerce.cloud'
            : 'https://sending-qa.alerce.cloud';

        $this->authenticate();
    }

    /**
     * Authenticate with the Sending Spain API.
     */
    private function authenticate() {
        $url = $this->api_base . '/user-access/api/manager/oauth/token';
        $data = [
            'grant_type' => 'client_credentials',
            'client_id' => $this->client_id,
            'client_secret' => $this->client_secret,
        ];

        $response = $this->sendRequest('POST', $url, $data);

        if (isset($response['access_token'])) {
            $this->access_token = $response['access_token'];
        } else {
            $this->log->write('SendingSpain API authentication failed: ' . json_encode($response));
        }
    }

    /**
     * Send an HTTP request.
     *
     * @param string $method - HTTP method (GET, POST, etc.).
     * @param string $url - Endpoint URL.
     * @param array $data - Payload for POST/PUT requests.
     * @param array $headers - Additional headers.
     * @return array - Decoded JSON response.
     */
    private function sendRequest($method, $url, $data = [], $headers = []) {
        $ch = curl_init();
        $this->log->write("Req data: " . json_encode($data));
        if ($method === 'GET' && !empty($data)) {
            $url .= '?' . http_build_query($data);
        }

        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);

        if (in_array($method, ['POST', 'PUT'], true)) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
            $headers[] = 'Content-Type: application/json';
        }

        if ($this->access_token) {
            $headers[] = 'Authorization: Bearer ' . $this->access_token;
        }

        if (!empty($headers)) {
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        }

        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        if (curl_errno($ch)) {
            $this->log->write('SendingSpain API request error: ' . curl_error($ch));
        }

        curl_close($ch);

        $decoded_response = json_decode($response, true);

        if ($http_code >= 400) {
            $this->log->write("SendingSpain API request failed [HTTP $http_code]: " . json_encode($decoded_response));
        }

        return $decoded_response;
    }

    /**
     * Create a shipment.
     *
     * @param array $shipment_data - Shipment details.
     * @return array - API response.
     */
    public function createShipment(array $shipment_data) {
        $url = $this->api_base . '/interfaces-sending/api/manager/shipments';
        return $this->sendRequest('POST', $url, $shipment_data);
    }

    public function createPickup(array $shipment_data) {
        $url = $this->api_base . '/interfaces-sending/api/manager/pickups';
        return $this->sendRequest('POST', $url, $shipment_data);
    }

    /**
     * Get a shipment label.
     *
     * @param string $shipment_id - Shipment ID.
     * @return array - API response.
     */
    public function getShipmentLabel(string $shipment_id) {
        $url = $this->api_base . '/interfaces-sending/api/manager/shipments/' . $shipment_id . '/label?format=ZPL&encodeBase64=false';
        return $this->sendRequest('GET', $url);
    }
    public function getpickupsLabel(string $shipment_id) {
        $url = $this->api_base . '/interfaces-sending/api/manager/pickups/' . $shipment_id . '/label?format=PDF&encodeBase64=true';
        return $this->sendRequest('GET', $url);
    }

    /**
     * Create a Pudo return.
     *
     * @param array $return_data - Return details.
     * @return array - API response.
     */
    public function createPudoReturn(array $return_data) {
        $url = $this->api_base . '/pudo-returns';
        return $this->sendRequest('POST', $url, $return_data);
    }

    /**
     * Get a Pudo return label.
     *
     * @param string $barcode - Pudo return barcode.
     * @return array - API response.
     */
    public function getPudoReturnLabel(string $barcode) {
        $url = $this->api_base . '/pudo-returns/' . $barcode . '/label';
        return $this->sendRequest('GET', $url);
    }
}
