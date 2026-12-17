<?php

function googleSignInConfig(): ?array
{
    $clientId = envValue('GOOGLE_CLIENT_ID');
    $secret = envValue('GOOGLE_CLIENT_SECRET');
    $redirect = envValue('GOOGLE_REDIRECT_URI');
    if (!$clientId || !$secret || !$redirect || !extension_loaded('curl')) {
        return null;
    }
    $host = parse_url($redirect, PHP_URL_HOST);
    $scheme = parse_url($redirect, PHP_URL_SCHEME);
    $allowed = $scheme === 'https' ||
        ($scheme === 'http' && in_array($host, ['localhost', '127.0.0.1', '[::1]'], true));
    if (!$host || !$allowed || str_contains($redirect, '#')) {
        return null;
    }
    return compact('clientId', 'secret', 'redirect');
}

function beginGoogleSignIn(array $config, string $returnTo): never
{
    $state = bin2hex(random_bytes(32));
    $nonce = bin2hex(random_bytes(32));
    $verifier = bin2hex(random_bytes(32));
    $_SESSION['google_signin'] = [
        'state' => $state,
        'nonce' => $nonce,
        'verifier' => $verifier,
        'return_to' => $returnTo,
        'expires_at' => time() + 600,
    ];
    $challenge = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');
    $query = http_build_query([
        'client_id' => $config['clientId'],
        'redirect_uri' => $config['redirect'],
        'response_type' => 'code',
        'scope' => 'openid email profile',
        'state' => $state,
        'nonce' => $nonce,
        'code_challenge' => $challenge,
        'code_challenge_method' => 'S256',
        'prompt' => 'select_account',
    ], '', '&', PHP_QUERY_RFC3986);
    header('Location: https://accounts.google.com/o/oauth2/v2/auth?' . $query, true, 303);
    exit();
}

function googleIdentity(array $config, array $flow, string $code): array
{
    // Only accept ID tokens from this direct, TLS-verified exchange using our client secret.
    $request = curl_init('https://oauth2.googleapis.com/token');
    curl_setopt_array($request, [
        CURLOPT_POSTFIELDS => http_build_query([
            'client_id' => $config['clientId'],
            'client_secret' => $config['secret'],
            'redirect_uri' => $config['redirect'],
            'grant_type' => 'authorization_code',
            'code' => $code,
            'code_verifier' => $flow['verifier'],
        ]),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 12,
    ]);
    $body = curl_exec($request);
    ensure(is_string($body) && curl_getinfo($request, CURLINFO_RESPONSE_CODE) === 200,
        'Google sign-in could not be completed. Please try again.');
    $response = json_decode($body, true);
    $token = $response['id_token'] ?? null;
    $parts = is_string($token) ? explode('.', $token) : [];
    $payload = count($parts) === 3 ? base64_decode(strtr($parts[1], '-_', '+/'), true) : false;
    $claims = $payload !== false ? json_decode($payload, true) : null;
    ensure(
        is_array($claims) &&
            in_array($claims['iss'] ?? null, ['https://accounts.google.com', 'accounts.google.com'], true) &&
            ($claims['aud'] ?? null) === $config['clientId'] &&
            ($claims['azp'] ?? $config['clientId']) === $config['clientId'] &&
            ($claims['nonce'] ?? null) === $flow['nonce'] &&
            is_int($claims['exp'] ?? null) && $claims['exp'] > time() &&
            ($claims['email_verified'] ?? false) === true,
        'Google could not verify this identity. Use the email option to continue.',
    );
    $email = emailInput($claims['email'] ?? '');
    $subject = field($claims['sub'] ?? '', 255);
    ensure(str_ends_with($email, '@gmail.com') || !empty($claims['hd']),
        'Use the email option to verify this address.');
    $name = is_string($claims['name'] ?? null) ? mb_substr(trim($claims['name']), 0, 100) : '';
    return ['email' => $email, 'name' => $name, 'google_subject' => $subject];
}
