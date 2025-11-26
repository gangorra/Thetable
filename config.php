<?php
/**
 * API Configuration & Response Handler
 * Endpoint base para todas as requisições
 */

// Headers CORS
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-API-Key');

// Handle preflight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../core.php';

/**
 * Classe para respostas padronizadas
 */
class ApiResponse {
    
    public static function success($data = null, $message = "Sucesso", $code = 200) {
        http_response_code($code);
        echo json_encode([
            'success' => true,
            'message' => $message,
            'data' => $data,
            'timestamp' => date('Y-m-d H:i:s')
        ]);
        exit;
    }
    
    public static function error($message = "Erro", $code = 400, $data = null) {
        http_response_code($code);
        echo json_encode([
            'success' => false,
            'message' => $message,
            'code' => $code,
            'data' => $data,
            'timestamp' => date('Y-m-d H:i:s')
        ]);
        exit;
    }
    
    public static function unauthorized($message = "Não autorizado") {
        self::error($message, 401);
    }
    
    public static function forbidden($message = "Acesso negado") {
        self::error($message, 403);
    }
    
    public static function notFound($message = "Recurso não encontrado") {
        self::error($message, 404);
    }
    
    public static function validation($errors = []) {
        self::error("Erro de validação", 422, $errors);
    }
}

/**
 * Classe para geração e validação de tokens JWT
 */
class JwtToken {
    private static $secret = 'TheTable_Secret_Key_2024_!@#$%';
    private static $algorithm = 'HS256';
    
    public static function generate($data = [], $expiresIn = 86400) {
        $now = time();
        $payload = array_merge($data, [
            'iat' => $now,
            'exp' => $now + $expiresIn,
            'iss' => 'TheTable_API'
        ]);
        
        $header = self::base64UrlEncode(json_encode(['alg' => self::$algorithm, 'typ' => 'JWT']));
        $payload = self::base64UrlEncode(json_encode($payload));
        $signature = self::base64UrlEncode(hash_hmac('sha256', "$header.$payload", self::$secret, true));
        
        return "$header.$payload.$signature";
    }
    
    public static function verify($token) {
        $parts = explode('.', $token);
        if (count($parts) !== 3) return false;
        
        list($header, $payload, $signature) = $parts;
        $verify = self::base64UrlEncode(hash_hmac('sha256', "$header.$payload", self::$secret, true));
        
        if (!hash_equals($signature, $verify)) return false;
        
        $decoded = json_decode(self::base64UrlDecode($payload), true);
        
        if (isset($decoded['exp']) && $decoded['exp'] < time()) return false;
        
        return $decoded;
    }
    
    private static function base64UrlEncode($data) {
        return str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($data));
    }
    
    private static function base64UrlDecode($data) {
        return base64_decode(str_replace(['-', '_'], ['+', '/'], $data));
    }
}

/**
 * Obter token do header Authorization
 */
function getAuthToken() {
    $headers = getallheaders();
    $token = null;
    
    if (isset($headers['Authorization'])) {
        $matches = [];
        if (preg_match('/Bearer\s+(.+)/', $headers['Authorization'], $matches)) {
            $token = $matches[1];
        }
    }
    
    return $token;
}

/**
 * Validar requisição autenticada
 */
function requireAuth() {
    $token = getAuthToken();
    
    if (!$token) {
        ApiResponse::unauthorized("Token não fornecido");
    }
    
    $decoded = JwtToken::verify($token);
    if (!$decoded) {
        ApiResponse::unauthorized("Token inválido ou expirado");
    }
    
    return $decoded;
}

/**
 * Obter JSON do corpo da requisição
 */
function getJsonInput() {
    return json_decode(file_get_contents('php://input'), true);
}

/**
 * Validar campos obrigatórios
 */
function validateRequired($data, $fields) {
    $errors = [];
    
    foreach ($fields as $field) {
        if (!isset($data[$field]) || empty($data[$field])) {
            $errors[$field] = "Campo obrigatório";
        }
    }
    
    return $errors;
}
