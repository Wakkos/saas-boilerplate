<?php
trait ResponseTrait
{
	public static function fncResponse($response, $endpoint, $status = 200, $error = null)
	{
		// Limpia cualquier salida buffered
		if (ob_get_length()) ob_clean();

		$json = [
			'status' => $status,
			'endpoint' => $endpoint
		];

		if (!empty($response)) {
			if (is_string($response)) {
				$json['message'] = $response;
			} else {
				// Solo convertimos si es un objeto
				$responseArray = is_object($response) ? (array)$response : $response;

				// Verificación de seguridad para asegurarnos que es array
				if (!is_array($responseArray)) {
					error_log("Warning: Unexpected response type in fncResponse");
					$responseArray = [$responseArray];
				}

				if (isset($responseArray["lastId"])) {
					$json['results'] = $responseArray;
				} else {
					if (is_countable($responseArray)) {
						$json['total'] = count($responseArray);
					}
					$json['results'] = $responseArray;
				}
			}
		} else {
			$json['status'] = $status ?? 404;
			$json['message'] = $error ?? "Not Found";
		}

		// Establecer headers
		if (!headers_sent()) {
			header("Content-Type: application/json; charset=utf-8");
			header("Access-Control-Allow-Origin: *");
			header("Access-Control-Allow-Headers: Origin, X-Requested-With, Content-Type, Accept, Auth, Token");
			header("Access-Control-Allow-Methods: PUT, POST, GET, DELETE, HEAD");
			http_response_code($json["status"]);
		}

		// Enviar la respuesta JSON
		echo json_encode($json, JSON_UNESCAPED_UNICODE);
		exit;
	}
}