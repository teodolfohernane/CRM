<?php
// pages/dispatch/api/motive.php
session_start();
header("Content-Type: application/json");

require_once __DIR__ . '/../config/db.php'; // provides $pdo (PDO instance)

// --- Motive app credentials ---
$client_id = "u_fghSsBAE_1S14JJuwrIz5uZJgUzhuwfbOIZJ6RBG8";
$client_secret = "Vbw8_jP3PvAkdKQR9FRqFuDhBdNn9TxD69iuOgFQdGQ";
$redirect_uri = "https://yourdomain.com/pages/dispatch/api/motive.php"; // must match your app

// --- Helper functions ---
function getTokenFromDB($pdo) {
    $stmt = $pdo->query("SELECT * FROM motive_tokens ORDER BY id DESC LIMIT 1");
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function saveTokenToDB($pdo, $access, $refresh, $expires) {
    $stmt = $pdo->prepare("INSERT INTO motive_tokens (access_token, refresh_token, expires_at) VALUES (:access, :refresh, :expires)");
    $stmt->execute([
        ':access' => $access,
        ':refresh' => $refresh,
        ':expires' => $expires
    ]);
}

function refreshToken($refresh_token, $client_id, $client_secret, $redirect_uri) {
    $token_url = "https://api.gomotive.com/oauth/token";
    $data = http_build_query([
        "grant_type" => "refresh_token",
        "client_id" => $client_id,
        "client_secret" => $client_secret,
        "redirect_uri" => $redirect_uri,
        "refresh_token" => $refresh_token
    ]);

    $ch = curl_init($token_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ["Content-Type: application/x-www-form-urlencoded"]);
    $response = curl_exec($ch);
    curl_close($ch);

    return json_decode($response, true);
}

// --- Step 1: Handle redirect with "code" ---
if (isset($_GET['code'])) {
    $code = $_GET['code'];

    $token_url = "https://api.gomotive.com/oauth/token";
    $data = http_build_query([
        "grant_type" => "authorization_code",
        "client_id" => $client_id,
        "client_secret" => $client_secret,
        "redirect_uri" => $redirect_uri,
        "code" => $code
    ]);

    $ch = curl_init($token_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ["Content-Type: application/x-www-form-urlencoded"]);
    $response = curl_exec($ch);
    curl_close($ch);

    $token_data = json_decode($response, true);

    if (isset($token_data['access_token'])) {
        saveTokenToDB($pdo, $token_data['access_token'], $token_data['refresh_token'], time() + $token_data['expires_in']);
        echo json_encode(["success" => true, "message" => "Access token saved. Reload fleet-view."]);
    } else {
        echo json_encode(["error" => "Failed to get access token", "details" => $token_data]);
    }
    exit;
}

// --- Step 2: Get token from DB ---
$tokenRow = getTokenFromDB($pdo);

if (!$tokenRow) {
    $auth_url = "https://api.gomotive.com/oauth/authorize?response_type=code&client_id=$client_id&redirect_uri=$redirect_uri&scope=vehicles:read drivers:read";
    echo json_encode(["error" => "auth_required", "auth_url" => $auth_url]);
    exit;
}

$access_token = $tokenRow['access_token'];
$refresh_token = $tokenRow['refresh_token'];
$expires_at = (int)$tokenRow['expires_at'];

// --- Step 3: Refresh if expired ---
if (time() >= $expires_at) {
    $newToken = refreshToken($refresh_token, $client_id, $client_secret, $redirect_uri);
    if (isset($newToken['access_token'])) {
        $access_token = $newToken['access_token'];
        $refresh_token = $newToken['refresh_token'];
        $expires_at = time() + $newToken['expires_in'];
        saveTokenToDB($pdo, $access_token, $refresh_token, $expires_at);
    } else {
        echo json_encode(["error" => "Token refresh failed", "details" => $newToken]);
        exit;
    }
}

// --- Step 4: Fetch vehicles ---
$ch = curl_init("https://api.gomotive.com/v1/vehicles");
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "Authorization: Bearer $access_token",
    "Accept: application/json"
]);
$response = curl_exec($ch);
$http_status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($http_status !== 200) {
    echo json_encode([
        "error" => "Request failed",
        "status" => $http_status,
        "response" => json_decode($response, true)
    ]);
    exit;
}

// ✅ Return fleet JSON
echo $response;
