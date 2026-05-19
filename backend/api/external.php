<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, OPTIONS");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

$action = isset($_GET['action']) ? $_GET['action'] : '';

if ($action === 'currency_rates') {
    // Integração com Free Currency Exchange API
    $apiUrl = "https://open.er-api.com/v6/latest/USD";
    $ch = curl_init($apiUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode === 200 && $response !== false) {
        echo $response;
    } else {
        // Fallback de taxas padrão
        echo json_encode([
            "result" => "success",
            "base_code" => "USD",
            "rates" => [
                "USD" => 1.00,
                "BRL" => 5.25,
                "EUR" => 0.92,
                "GBP" => 0.79
            ]
        ]);
    }
    exit();
} elseif ($action === 'cep_lookup') {
    $cep = isset($_GET['cep']) ? preg_replace('/[^0-9]/', '', $_GET['cep']) : '';
    if (strlen($cep) === 8) {
        $apiUrl = "https://viacep.com.br/ws/{$cep}/json/";
        $ch = curl_init($apiUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        $response = curl_exec($ch);
        curl_close($ch);
        echo $response;
        exit();
    }
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "CEP inválido."]);
    exit();
}

http_response_code(400);
echo json_encode(["status" => "error", "message" => "Serviço externo não especificado."]);
