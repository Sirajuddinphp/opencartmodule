<?php
class Controllerextensionmodulesendingshipping extends Controller {
	private $error = array();
	private $route_extension     = 'extension/module/sending_shipping';
	private $module_name     = 'module_sending_shipping';

	public function index() {

		$this->load->language($this->route_extension);

		$this->document->setTitle($this->language->get('heading_title'));

		$this->load->model('setting/setting');
		
		if (($this->request->server['REQUEST_METHOD'] == 'POST') && $this->validate()) {
			//print_r($this->request->post);die();
			$this->model_setting_setting->editSetting($this->module_name, $this->request->post);
			$this->session->data['success'] = $this->language->get('text_success');
			$this->response->redirect($this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=module', true));
		}

		if (isset($this->error['warning'])) {
			$data['error_warning'] = $this->error['warning'];
		} else {
			$data['error_warning'] = '';
		}

		$data['breadcrumbs'] = array();

		$data['breadcrumbs'][] = array(
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'], true)
		);

		$data['breadcrumbs'][] = array(
			'text' => $this->language->get('text_extension'),
			'href' => $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=module', true)
		);

		$data['breadcrumbs'][] = array(
			'text' => $this->language->get('heading_title'),
			'href' => $this->url->link($this->route_extension, 'user_token=' . $this->session->data['user_token'], true)
		);
		$this->load->model('localisation/language');

		$data['languages'] = $this->model_localisation_language->getLanguages();

		$data['action'] = $this->url->link($this->route_extension, 'user_token=' . $this->session->data['user_token'], true);

		$data['cancel'] = $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=module', true);
		
		$module_setting = $this->model_setting_setting->getSetting($this->module_name);
		if($module_setting){
			foreach($module_setting as $key=>$pddata){
				$data[$key] = $pddata;
			}
		}
        if($this->request->post){
			foreach($this->request->post as $key=>$pddata){
				$data[$key] = $pddata;
			}
		}	
		
		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view($this->route_extension, $data));
	}


    public function install() {
		$this->db->query("CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "order_sending_label` (
			`label_id` INT AUTO_INCREMENT,
			`order_id` INT NOT NULL,
			`send_id` VARCHAR(255) NULL,
			`trackingNumber` VARCHAR(255) NULL,
			`label_data` TEXT NOT NULL,
			`label_path` TEXT NOT NULL,
			`date_generated` DATETIME NOT NULL,
			PRIMARY KEY (`label_id`)
		) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci");
    }
 	public function uninstall() {
		
    }
	protected function validate() {
		if (!$this->user->hasPermission('modify', $this->route_extension)) {
			$this->error['warning'] = $this->language->get('error_permission');
		}

		return !$this->error;
	}
	
	public function create(){
		if (isset($this->request->post['selected'])) {
			$orders = $this->request->post['selected'];
		} elseif (isset($this->request->get['order_id'])) {
			$orders[] = $this->request->get['order_id'];
		}
		$this->load->model('sale/order');
		$this->load->model('catalog/product');
		$this->load->library('sendingshipping');
		if(!empty($orders)){
			foreach ($orders as $order_id) {
				$query = $this->db->query("SELECT COUNT(*) AS total FROM `" . DB_PREFIX . "order_sending_label` WHERE `order_id` = '" . (int)$order_id . "' AND (`type` = 'shipment' OR `type` IS NULL)");
				if ($query->row['total'] > 0) {
					$this->response->redirect($this->url->link('extension/module/sending_shipping/seezpl', 'user_token=' . $this->session->data['user_token'] . '&type=shipment&order_id='.$order_id, true));
				}else{
					$order_info = $this->model_sale_order->getOrder($order_id); 
					$order_products = $this->getOrderProducts($order_id);
					// Map order data
					$order_id = $order_info['order_id']; // Assume this is the order ID
					$random_part = rand(0, 9999); // Generate a random number (up to 4 digits)
					$result = str_pad($random_part . '-' . $order_id, 12, '0', STR_PAD_LEFT);
					$numeric_result = str_pad($random_part, 6, '0', STR_PAD_LEFT) . str_pad($order_id, 6, '0', STR_PAD_LEFT);


					$shipping_firstname = $order_info['shipping_firstname'] !=''? $order_info['shipping_firstname']:$order_info['payment_firstname'];
					$shipping_lastname = $order_info['shipping_lastname'] !=''? $order_info['shipping_lastname']:$order_info['payment_lastname'];
					$shipping_name = $shipping_firstname.' '.$shipping_lastname;

					$country = $order_info['shipping_country']  !=''? $order_info['shipping_country']:$order_info['payment_country'];
					$ccountry = $this->config->get('module_sending_shipping_country') ?? 'ES';
					$order_data = [ 
						//'trackingNumber' => $numeric_result ?? 'stringstring',
						'date' => date('Y-m-d') ?? '2024-05-09',
						'sender' => [
							'client' => '39000213',//$order_info['customer_id'] ?? '',
							'center' => '01',
							//'paymentClient' => $order_info['payment_firstname'] ?? 'string',
							//'paymentCenter' => 'stri',
							'name' => $order_info['store_name'] ?? '',
							//'identityNumber' => $order_info['customer_id'] ?? 'string',
							'address' => [
								//'streetType' => 'string',
								'street' => $this->config->get('module_sending_shipping_street') ?? 'string',
								'country' => ($ccountry != '' && ($ccountry == 'España' || $ccountry == 'Spain'))?'ES':$ccountry,
								'zipCode' => $this->config->get('module_sending_shipping_zipcode') ?? 'string',
								'city' => $this->config->get('module_sending_shipping_city') ?? 'string',
								//'province' => $this->config->get('module_sending_shipping_province') ?? 'string',
							],
							/*'contact' => [
								'name' => ($order_info['shipping_firstname'] ?? '') . ' ' . ($order_info['shipping_lastname'] ?? 'string'),
								'phone' => $order_info['telephone'] ?? 'string',
								'email' => $order_info['email'] ?? 'string',
							]*/
						],
						'consignee' => [
							//'client' => $this->config->get('module_sending_shipping_client_id') ?? 'string',
							//'center' => $this->config->get('module_sending_shipping_client_center')??'',
							//'paymentClient' => $order_info['payment_firstname'] ?? 'string',
							//'paymentCenter' => 'stri',
							'name' => $shipping_name??"",
							//'identityNumber' => $order_info['customer_id'] ?? 'string',
							'address' => [
								//'streetType' => 'string',
								'street' => $order_info['shipping_address_1'] !=''?$order_info['shipping_address_1']:$order_info['payment_address_1'],
								'country' => ($country != '' && ($country == 'España' || $country == 'Spain'))?'ES':$country,
								'zipCode' => $order_info['shipping_postcode']  !=''? $order_info['shipping_postcode']:$order_info['payment_postcode'],
								'city' => $order_info['shipping_city']  !=''? $order_info['shipping_city']:$order_info['payment_city'],
								//'province' => $order_info['shipping_zone']  !=''?$order_info['shipping_zone']:$order_info['payment_zone'],
							],
							'contact' => [
								'name' => ($order_info['firstname'] ?? '') . ' ' . ($order_info['lastname'] ?? 'string'),
								'phone' => $order_info['telephone'] ?? 'string',
								'email' => $order_info['email'] ?? 'string',
							]
						],
						'productCode' => '08',
						'packageCount' => count($order_products),
						'weight' => array_sum(array_column($order_products, 'weight')) ?: 2,
						//'weightGrams' => array_sum(array_column($order_products, 'weight')) * 1000 ?: 999999999,
						//'volume' => 0, // Adjust based on available volume data
						//'merchandiseType' => 'default_type',
						'clientReference' => $order_info['order_id'] ?? 'string',
						'refundAmount' => $order_info['refund_amount'] ?? 0,
						//'valueAmount' => number_format($order_info['total'], 2, '.', '') ?? 0,
						'typePostage' => 'P',
						//'typeRefundPostage' => 's',
						//'requestDeliveryDate' => date('Y-m-d',strtotime($order_info['date_added'])) ?? '2024-05-09T10:39:19.500Z',
						//'directDelivery' => $this->config->get('module_sending_shipping_directDelivery') ? true : false,
						//'agreedPrice' => $this->config->get('module_sending_shipping_agreedPrice') ? true : false,
						//'departmentStore' => $this->config->get('module_sending_shipping_departmentStore') ? true : false,
						'returnShipment' => $this->config->get('module_sending_shipping_returnShipment') ? true : false,
						'agreeReturn' => $this->config->get('module_sending_shipping_agreeReturn') ? true : false,
						//'specialCargo' => $this->config->get('module_sending_shipping_specialCargo') ? true : false,
						//'postponedDelivery' => $this->config->get('module_sending_shipping_postponedDelivery') ? true : false,
						'saturdayDelivery' => $this->config->get('module_sending_shipping_saturdayDelivery') ? true : false,
						'sendMail' => $this->config->get('module_sending_shipping_sendMail') ? true : false,
						'sendSms' => $this->config->get('module_sending_shipping_sendSms') ? true : false,
						'observations' => $order_info['comment'] ?? '',
						//'observations2' => 'string',
						//'appraisalValue' => 0,
						//'pickupCode' => 'string',
						//'docNumber' => 'string',
						/*'references' => array_map(function ($product) {
							return [
								'type' => 'product_reference',
								'value' => $product['model'] ?? 'string'
							];
						}, $order_products),*/
						/*'packages' => array_map(function ($product) {
							return [
								'packageNumber' => $product['product_id'] ?? 0,
								'clientReference' => $product['name'] ?? 'string',
								'type' => 'string',
								'typeName' => $product['model'] ?? 'string',
								'units' => [
									'weight' => $product['weight'] ?? 0,
									'width' => $product['width'] ?? 0,
									'height' => $product['height'] ?? 0,
									'large' => $product['length'] ?? 0,
									'volume' => 0, // Compute volume if dimensions are available
								],
								'observations' => $product['name'] ?? 'string',
								'clientBarcode' => $product['sku'] ?? 'string',
								'references' => [
									[
										'type' => 'product_barcode',
										'value' => $product['sku'] ?? 'string'
									]
								]
							];
						}, $order_products),*/
						//'locator' => 'string',
						//'groupField' => 'string',
						//'department' => 'string',
						//'returnShipmentCode' => 'string',
					];
					//echo "<pre>";print_r($order_data);die();				
					//$sending = new SendingShipping($this->registry);
					$response = $this->sendingshipping->createShipment($order_data);
					if(isset($response['id'])){
						$send_id = $response['id'];
						$trackingNumber = $response['trackingNumber'];
						$this->db->query("INSERT INTO `" . DB_PREFIX . "order_sending_label` 
						(`order_id`,`send_id`, `trackingNumber`, `label_data`, `date_generated`,`type`) 
						VALUES (
							'" . (int)$order_id . "',
							'" . $this->db->escape($send_id) . "',
							'" . $this->db->escape($trackingNumber) . "',
							'" . $this->db->escape(json_encode($response)) . "',
							NOW(),'shipment'
						)");
						$this->response->redirect($this->url->link('extension/module/sending_shipping/seezpl', 'user_token=' . $this->session->data['user_token'] . '&order_id='.$order_id, true));
					}else{
						echo "<h2>Validation Errors:</h2>";
						echo "<ul>";
						foreach ($response['errors'] as $error) {
							echo "<li>";
							echo "<strong>Field:</strong> " . htmlspecialchars($error['field']) . "<br>";
							echo "<strong>Code:</strong> " . htmlspecialchars($error['code']) . "<br>";
							echo "<strong>Message:</strong> " . htmlspecialchars($error['message']) . "<br>";
							if (!empty($error['values'])) {
								echo "<strong>Values:</strong> " . htmlspecialchars(json_encode($error['values'])) . "<br>";
							}
							echo "</li>";
						}
						echo "</ul>";
					}
				}
			}
		}
	}
	public function createpickup(){
		if (isset($this->request->post['selected'])) {
			$orders = $this->request->post['selected'];
		} elseif (isset($this->request->get['order_id'])) {
			$orders[] = $this->request->get['order_id'];
		}
		$this->load->model('sale/order');
		$this->load->model('catalog/product');
		$this->load->library('sendingshipping');
		if(!empty($orders)){
			foreach ($orders as $order_id) {
				$query = $this->db->query("SELECT COUNT(*) AS total FROM `" . DB_PREFIX . "order_sending_label` WHERE `order_id` = '" . (int)$order_id . "' AND (`type` = 'pickup')");
				if ($query->row['total'] > 0) {
					$this->response->redirect($this->url->link('extension/module/sending_shipping/seezpl', 'user_token=' . $this->session->data['user_token'] . '&type=pickup&order_id='.$order_id, true));
				}else{
					$order_info = $this->model_sale_order->getOrder($order_id); 
					$order_products = $this->getOrderProducts($order_id);
					// Map order data
					$order_id = $order_info['order_id']; // Assume this is the order ID
					$random_part = rand(0, 9999); // Generate a random number (up to 4 digits)
					$result = str_pad($random_part . '-' . $order_id, 12, '0', STR_PAD_LEFT);
					$numeric_result = str_pad($random_part, 6, '0', STR_PAD_LEFT) . str_pad($order_id, 6, '0', STR_PAD_LEFT);


					$shipping_firstname = $order_info['shipping_firstname'] !=''? $order_info['shipping_firstname']:$order_info['payment_firstname'];
					$shipping_lastname = $order_info['shipping_lastname'] !=''? $order_info['shipping_lastname']:$order_info['payment_lastname'];
					$shipping_name = $shipping_firstname.' '.$shipping_lastname;

					$country = $order_info['shipping_country']  !=''? $order_info['shipping_country']:$order_info['payment_country'];
					$ccountry = $this->config->get('module_sending_shipping_country') ?? 'ES';
					$now = new DateTime();
					$cutoff = new DateTime('13:00'); // 1:00 PM

					$pickupDate = $now > $cutoff?$now->format('Y-m-d'):$now->modify('+1 day')->format('Y-m-d'); // tomorrow
					$order_data = [
						"clientReference" => (string)$order_id,
						"sender" => [
							'client' => '39000213',//$order_info['customer_id'] ?? '',
							'center' => '01',
							//"paymentClient" => "YourClientCode",
							//"paymentCenter" => "Center001",
							'name' => $order_info['store_name'] ?? '',
							//"identityNumber" => "12345678X",
							'address' => [
								//'streetType' => 'string',
								'street' => $this->config->get('module_sending_shipping_street') ?? 'string',
								'country' => ($ccountry != '' && ($ccountry == 'España' || $ccountry == 'Spain'))?'ES':$ccountry,
								'zipCode' => $this->config->get('module_sending_shipping_zipcode') ?? 'string',
								'city' => $this->config->get('module_sending_shipping_city') ?? 'string',
								//'province' => $this->config->get('module_sending_shipping_province') ?? 'string',
							],
							/*"contact" => [
								"name" => "Support",
								"phone" => "123456789",
								"email" => "support@example.com"
							]*/
						],
						"typePostage" => "P",
						'packageCount' => count($order_products),
						'weight' => array_sum(array_column($order_products, 'weight')) ?: 2,
						"pickupDate" => $pickupDate,
						"hourFrom" => "10:00:00",
						"hourTo" => "13:30:00",
						"hourFrom1" => "16:30:00",
						"hourTo1" => "20:00:00",
						'returnShipment' => $this->config->get('module_sending_shipping_returnShipment') ? true : false,
						'sendMail' => $this->config->get('module_sending_shipping_sendMail') ? true : false,
						'sendSms' => $this->config->get('module_sending_shipping_sendSms') ? true : false,
						'observations' => $order_info['comment'] ?? '',
						"references" => [],
						"details" => [[
							"clientReference" => (string)$order_id,
							"consignee" => [
								"client"=> "08000376",
							    "center"=> "02",
								//"paymentClient" => "",
								//"paymentCenter" => "",
								"name" => $order_info['firstname'] . ' ' . $order_info['lastname'],
								"identityNumber" => "",
								"address" => [
									//'streetType' => 'string',
									'street' => $order_info['shipping_address_1'] !=''?$order_info['shipping_address_1']:$order_info['payment_address_1'],
									'country' => ($country != '' && ($country == 'España' || $country == 'Spain'))?'ES':$country,
									'zipCode' => $order_info['shipping_postcode']  !=''? $order_info['shipping_postcode']:$order_info['payment_postcode'],
									'city' => $order_info['shipping_city']  !=''? $order_info['shipping_city']:$order_info['payment_city'],
									//'province' => $order_info['shipping_zone']  !=''?$order_info['shipping_zone']:$order_info['payment_zone'],
								],
								"contact" => [
									'name' => ($order_info['firstname'] ?? '') . ' ' . ($order_info['lastname'] ?? 'string'),
									'phone' => $order_info['telephone'] ?? 'string',
									'email' => $order_info['email'] ?? 'string',
								]
							],
							"productCode" => "08",
							'packageCount' => count($order_products),
							'weight' => array_sum(array_column($order_products, 'weight')) ?: 2,
							//"volume" => 0,
							'refundAmount' => $order_info['refund_amount'] ?? 0,
							//"valueAmount" => $order_info['total'],
							'typePostage' => 'P',
							//"typeRefundPostage" => "S",
							'observations' => $order_info['comment'] ?? '',
							//"merchandiseType" => "Parcel",
							'saturdayDelivery' => $this->config->get('module_sending_shipping_saturdayDelivery') ? true : false,
							'agreeReturn' => $this->config->get('module_sending_shipping_agreeReturn') ? true : false,
							//"department" => "",
							"references" => []
						]]
					];
					//$sending = new SendingShipping($this->registry);
					$response = $this->sendingshipping->createPickup($order_data);
					
					if(isset($response['id'])){
						$send_id = $response['id'];
						$trackingNumber = $response['pickupNumber'];
						$this->db->query("INSERT INTO `" . DB_PREFIX . "order_sending_label` 
						(`order_id`, `send_id`, `trackingNumber`, `label_data`, `date_generated`, `type`) 
						VALUES (
							" . (int)$order_id . ",
							'" . $this->db->escape($send_id) . "',
							'" . $this->db->escape($trackingNumber) . "',
							'" . $this->db->escape(json_encode($response)) . "',
							NOW(),
							'pickup'
						)");
						$this->response->redirect($this->url->link('extension/module/sending_shipping/seezpl', 'user_token=' . $this->session->data['user_token'] . '&type=pickup&order_id='.$order_id, true));
					}else{
						echo "<h2>Validation Errors:</h2>";
						echo "<ul>";
						foreach ($response['errors'] as $error) {
							echo "<li>";
							echo "<strong>Field:</strong> " . htmlspecialchars($error['field']) . "<br>";
							echo "<strong>Code:</strong> " . htmlspecialchars($error['code']) . "<br>";
							echo "<strong>Message:</strong> " . htmlspecialchars($error['message']) . "<br>";
							if (!empty($error['values'])) {
								echo "<strong>Values:</strong> " . htmlspecialchars(json_encode($error['values'])) . "<br>";
							}
							echo "</li>";
						}
						echo "</ul>";
					}
				}
			}
		}
	}
	public function seezpl(){
		if (isset($this->request->post['selected'])) {
			$orders = $this->request->post['selected'];
		} elseif (isset($this->request->get['order_id'])) {
			$orders[] = $this->request->get['order_id'];
		}
		$type =  $this->request->get['type'];
		$this->load->model('sale/order');
		$this->load->model('catalog/product');
		$this->load->library('sendingshipping');
		if(!empty($orders)){
			foreach ($orders as $order_id) {
				$path = '';
				$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "order_sending_label` WHERE `order_id` = '" . (int)$order_id . "' and `type` = '".$type."'");
				if (!empty($query->row)) {
					if($query->row['label_path'] != ''){
						$path = $query->row['label_path'];
					}else{
						if($type == 'shipment'){
							$response = $this->sendingshipping->getShipmentLabel($query->row['send_id']);
							if(isset($response['label'])){
								$path = $this->zplToImage($response['label'],$order_id);
								$this->db->query("UPDATE `" . DB_PREFIX . "order_sending_label` SET `label_path` = '" . $this->db->escape($path) . "' WHERE `label_id` = '" . (int)$query->row['label_id'] . "'");
							}
						}elseif($type == 'pickup'){
							$response = $this->sendingshipping->getpickupsLabel($query->row['send_id']);
							if(isset($response['label'])){
								$binaryPdf = base64_decode($response['label']);
								$path =  'pdfs/'.'pickup_label_' . (int)$order_id . '.pdf';								
								$filePath = DIR_STORAGE.$path;
								file_put_contents($filePath, $binaryPdf);
								
								$this->db->query("UPDATE `" . DB_PREFIX . "order_sending_label` SET `label_path` = '" . $this->db->escape($path) . "' WHERE `label_id` = '" . (int)$query->row['label_id'] . "'");
							}
						}
						
					}
					if($path != ''){
						$this->download($path);
					}					
				}
			}
		}
	}
	protected function zplToImage($zpl,$order_id) {
		// Initialize cURL
		$curl = curl_init();
		
		// Labelary API endpoint for converting ZPL to PDF
		curl_setopt($curl, CURLOPT_URL, "http://api.labelary.com/v1/printers/8dpmm/labels/4x6/0/");
		curl_setopt($curl, CURLOPT_POST, TRUE);
		curl_setopt($curl, CURLOPT_POSTFIELDS, $zpl);
		curl_setopt($curl, CURLOPT_RETURNTRANSFER, TRUE);
		curl_setopt($curl, CURLOPT_HTTPHEADER, array("Accept: application/pdf")); // Request PDF format
		
		// Execute cURL request
		$result = curl_exec($curl);
	
		// Check if the request was successful (HTTP 200 OK)
		if (curl_getinfo($curl, CURLINFO_HTTP_CODE) == 200) {
			// Define the path to store the generated PDF in OpenCart's storage folder
			$storage_dir = DIR_STORAGE . 'pdfs/'; // Ensure that 'pdfs' directory exists
			if (!is_dir($storage_dir)) {
				mkdir($storage_dir, 0777, true); // Create the directory if it doesn't exist
			}
	
			// Define the file name for the PDF
			$file_name = 'label_' . $order_id . '.pdf';
			$file_path = $storage_dir . $file_name;
			
			// Save the PDF to the file path
			$file = fopen($file_path, 'w');
			fwrite($file, $result);
			fclose($file);
	
			// Return the path of the saved PDF
			return 'pdfs/'.$file_name;
		} else {
			// In case of an error, print the result (error message)
			print_r("Error: $result");
			return false;
		}
	
		// Close cURL session
		curl_close($curl);
	}	
	public function download($file) {
		error_reporting(E_ALL);
		if (isset($file)) {
		$file = $file;
		} else {
		$file = 0;
		}
		$file = DIR_STORAGE.$file;
		$mask = '';

		if (!headers_sent()) {
		if (file_exists($file)) { 
		  //$finfo = new finfo(FILEINFO_MIME);

		  //$mime_type = $finfo->file($file);

		header('Content-Description: File Transfer');
		header('Content-Type: application/octet-stream'); //.$mime_type
		header('Content-Disposition: inline; filename="' . ($mask ? $mask : basename($file)) . '"');   //attachment
		header('Content-Transfer-Encoding: binary');
		header('Expires: 0');
		header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
		header('Pragma: public');
		header('Content-Length: ' . filesize($file));

		readfile($file, 'rb');
		exit;
		} else {
		exit('Error: Could not find file ' . $file . '!');
		}
		} else {
		exit('Error: Headers already sent out!');
		}
	}
	public function unsetpdf(){
		$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "order_sending_label` WHERE date_generated < DATE_SUB(NOW(), INTERVAL 15 DAY)");

		if ($query->rows) {
			foreach ($query->rows as $row) {
				$currentDate = new DateTime();
				$dateGenerated = new DateTime($row['date_generated']);
				$interval = $currentDate->diff($dateGenerated);
	
				// Compare the number of days
				if ($interval->days > 15) {
					$path = $row['label_path'];
					
					// Ensure the file exists before attempting to delete it
					if (file_exists(DIR_STORAGE . $path)) {
						unlink(DIR_STORAGE . $path);
					}
				}
			}
		}
	}	
	public function delete() {
		// Ensure the 'order_id' is set and valid
		if (isset($this->request->get['order_id']) && is_numeric($this->request->get['order_id'])) {
			$order_id = (int)$this->request->get['order_id']; // Sanitize the input to prevent SQL injection
			
			// Query to fetch the order (if needed for additional validation/logging)
			$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "order_sending_label` WHERE order_id = " . $order_id);
	
			// Check if the record exists
			if ($query->num_rows > 0) {
				// Delete the record
				$this->db->query("DELETE FROM `" . DB_PREFIX . "order_sending_label` WHERE order_id = " . $order_id);
	
				// Optionally, return success response or log the action
				$this->response->setOutput(json_encode(['success' => 'Record deleted successfully']));
			} else {
				// If no record exists, return an error
				$this->response->setOutput(json_encode(['error' => 'Record not found']));
			}
		} else {
			// Invalid or missing order_id
			$this->response->setOutput(json_encode(['error' => 'Invalid or missing order_id']));
		}
	}	
	protected function getOrderProducts($order_id) {
		$query = $this->db->query("
			SELECT op.*, p.weight 
			FROM " . DB_PREFIX . "order_product op
			LEFT JOIN " . DB_PREFIX . "product p ON op.product_id = p.product_id
			WHERE op.order_id = '" . (int)$order_id . "'
		");

		return $query->rows;
	}
	
	
	
}