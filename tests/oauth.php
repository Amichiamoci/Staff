<?php

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;

use Amichiamoci\Utils\LoginProvider;

require __DIR__ . '/fixture.php';

function jsonResponse(array $data): Response
{
    return new Response(200, [
        'Content-Type' => 'application/json',
    ], json_encode($data, JSON_THROW_ON_ERROR));
}

$email = 'staff@example.invalid';
foreach (LoginProvider::cases() as $provider) {
    $prefix = 'OIDC_' . strtoupper($provider->value) . '_CLIENT_';
    $_ENV[$prefix . 'ID'] = 'fixture-id';
    check(!isset(LoginProvider::enabled()[$provider->name]), 'Partial provider configuration was enabled.');
    $_ENV[$prefix . 'SECRET'] = bin2hex(random_bytes(16));
    check(LoginProvider::enabled()[$provider->name] === 'fixture-id', 'Provider configuration missing.');
    parse_str(parse_url($provider->authorize(), PHP_URL_QUERY), $params);
    check($params['redirect_uri'] === 'https://example.invalid/login/callback/' . $provider->value, 'Unexpected callback URL.');
    if ($provider !== LoginProvider::Facebook) {
        check(($params['code_challenge_method'] ?? null) === 'S256', 'Missing S256 PKCE challenge.');
    }
    $_ENV['OIDC_USE_HTTP'] = 'true';
    parse_str(parse_url($provider->authorize(), PHP_URL_QUERY), $params);
    check($params['redirect_uri'] === 'http://example.invalid/login/callback/' . $provider->value, 'HTTP callback override was ignored.');
    $token = [
        'access_token' => bin2hex(random_bytes(16)),
    ];
    $profile = match ($provider) {
        LoginProvider::Google => [
            'sub' => 'fixture',
            'email_verified' => true,
            'hd' => 'example.invalid',
            'email' => $email,
        ],
        LoginProvider::Facebook => [
            'id' => 'fixture',
            'email' => $email,
        ],
        LoginProvider::GitHub => [[
            'primary' => true,
            'verified' => true,
            'email' => $email,
        ]],
    };
    $mock = new MockHandler([jsonResponse($token), jsonResponse($profile)]);
    $client = new Client([
        'handler' => HandlerStack::create($mock),
    ]);
    check($provider->email('code', 'wrong-state', $client) === null && count($mock) === 2, 'Callback accepted wrong state.');
    check($provider->email('code', $params['state'], $client) === $email, 'Provider failed to resolve email.');
    if ($provider === LoginProvider::GitHub) {
        check($mock->getLastRequest()->getUri()->getPath() === '/user/emails', 'GitHub must check the verified emails endpoint.');
    }
    check($provider->email('code', $params['state'], $client) === null, 'Callback could be replayed.');

    parse_str(parse_url($provider->authorize(), PHP_URL_QUERY), $params);
    switch ($provider) {
        case LoginProvider::Google:
            $profile['email_verified'] = false;
            break;
        case LoginProvider::Facebook:
            unset($profile['email']);
            break;
        case LoginProvider::GitHub:
            $profile[0]['verified'] = false;
            break;
    }
    $mock->append(jsonResponse($token), jsonResponse($profile));
    check($provider->email('code', $params['state'], $client) === null, 'Provider accepted insufficient email evidence.');
    unset($_ENV['OIDC_USE_HTTP']);
}

echo "OAuth checks passed.\n";
