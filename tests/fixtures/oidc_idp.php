<?php
// Mock OIDC identity provider for tests/test_ext_oidc.py (php -S ... oidc_idp.php, env IDP_DIR).
$DIR = getenv('IDP_DIR') ?: sys_get_temp_dir();
function b64u(string $d): string { return rtrim(strtr(base64_encode($d), '+/', '-_'), '='); }
function b64ud(string $d): string { return (string)base64_decode(strtr($d, '-_', '+/')); }
function load_key(string $file) {
    if (!file_exists($file)) {
        $k = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_RSA, 'private_key_bits' => 2048]);
        openssl_pkey_export($k, $pem);
        file_put_contents($file, $pem);
    }
    return openssl_pkey_get_private(file_get_contents($file));
}
$key = load_key($DIR . '/key.pem');
$mode = file_exists($DIR . '/mode.txt') ? trim((string)file_get_contents($DIR . '/mode.txt')) : 'valid';
$issuer = 'http://127.0.0.1:' . $_SERVER['SERVER_PORT'];
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
header('Content-Type: application/json');

if ($path === '/.well-known/openid-configuration') {
    echo json_encode(['issuer' => $issuer, 'authorization_endpoint' => "$issuer/authorize", 'token_endpoint' => "$issuer/token",
        'jwks_uri' => "$issuer/jwks", 'id_token_signing_alg_values_supported' => ['RS256']]);
    exit;
}
if ($path === '/jwks') {
    $d = openssl_pkey_get_details($key)['rsa'];
    echo json_encode(['keys' => [['kty' => 'RSA', 'use' => 'sig', 'alg' => 'RS256', 'kid' => 'k1', 'n' => b64u($d['n']), 'e' => b64u($d['e'])]]]);
    exit;
}
if ($path === '/authorize') {
    $code = bin2hex(random_bytes(16));
    file_put_contents("$DIR/code-$code.json", json_encode($_GET));
    header_remove('Content-Type');
    header('Location: ' . ($_GET['redirect_uri'] ?? '/') . (str_contains($_GET['redirect_uri'] ?? '', '?') ? '&' : '?')
        . http_build_query(['code' => $code, 'state' => $_GET['state'] ?? '']));
    http_response_code(302);
    exit;
}
if ($path === '/token' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = preg_replace('/[^a-f0-9]/', '', (string)($_POST['code'] ?? ''));
    $file = "$DIR/code-$code.json";
    if ($code === '' || !file_exists($file)) { http_response_code(400); echo json_encode(['error' => 'invalid_grant']); exit; }
    $req = json_decode(file_get_contents($file), true);
    unlink($file); // codes are single use
    if (b64u(hash('sha256', (string)($_POST['code_verifier'] ?? ''), true)) !== ($req['code_challenge'] ?? '')) {
        http_response_code(400); echo json_encode(['error' => 'invalid_grant']); exit;
    }
    $now = time();
    $claims = ['iss' => $issuer, 'aud' => $req['client_id'], 'sub' => 'user-123', 'email' => 'oidcuser@example.org',
        'preferred_username' => 'oidcuser', 'name' => 'OIDC User', 'nonce' => $req['nonce'] ?? '', 'iat' => $now, 'exp' => $now + 300];
    if ($mode === 'badnonce') $claims['nonce'] = 'wrong';
    if ($mode === 'expired') $claims['exp'] = $now - 600;
    if ($mode === 'badaud') $claims['aud'] = 'someone-else';
    $signKey = $key;
    if ($mode === 'badsig') { $signKey = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_RSA, 'private_key_bits' => 2048]); }
    $signing = b64u(json_encode(['typ' => 'JWT', 'alg' => 'RS256', 'kid' => 'k1'])) . '.' . b64u(json_encode($claims));
    openssl_sign($signing, $sig, $signKey, OPENSSL_ALGO_SHA256);
    echo json_encode(['access_token' => 'x', 'token_type' => 'Bearer', 'id_token' => $signing . '.' . b64u($sig)]);
    exit;
}
http_response_code(404);
echo json_encode(['error' => 'not_found']);
