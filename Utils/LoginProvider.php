<?php

namespace Amichiamoci\Utils;

use GuzzleHttp\Client;
use League\OAuth2\Client\Provider\{AbstractProvider, Facebook, Github, Google};

enum LoginProvider: string
{
    case Google = 'google';
    case Facebook = 'facebook';
    case GitHub = 'github';

    private function setting(string $suffix): string
    {
        return trim(Security::LoadEnvironmentOrFromFile('OIDC_' . strtoupper($this->value) . '_CLIENT_' . $suffix) ?? '');
    }

    /** Returns display names and public client IDs for fully configured providers. */
    public static function enabled(): array
    {
        $providers = [];
        foreach (self::cases() as $provider) {
            $id = $provider->setting('ID');
            if ($id !== '' && $provider->setting('SECRET') !== '') {
                $providers[$provider->name] = $id;
            }
        }
        return $providers;
    }

    private function client(?Client $http = null): AbstractProvider
    {
        $scheme = filter_var(Security::LoadEnvironmentOrFromFile('OIDC_USE_HTTP'), FILTER_VALIDATE_BOOL) ? 'http' : 'https';
        $options = [
            'clientId' => $this->setting('ID'),
            'clientSecret' => $this->setting('SECRET'),
            'redirectUri' => $scheme . '://' . DOMAIN . Link::InstallationPath() . '/login/callback/' . $this->value,
        ];
        $collaborators = [
            'httpClient' => $http ?? new Client([
                'timeout' => 10,
                'allow_redirects' => false,
                'headers' => [
                    'Accept' => 'application/json',
                    'User-Agent' => 'Amichiamoci-Staff',
                ],
            ]),
        ];
        return match ($this) {
            self::Google => new class($options, $collaborators) extends Google {
                protected function getPkceMethod(): string
                {
                    return self::PKCE_METHOD_S256;
                }

                protected function getDefaultScopes(): array
                {
                    return ['openid', 'email'];
                }
            },
            self::GitHub => new class($options, $collaborators) extends Github {
                protected function getPkceMethod(): string
                {
                    return self::PKCE_METHOD_S256;
                }
            },
            self::Facebook => new Facebook($options + [
                'graphApiVersion' => 'v24.0',
                'fields' => ['id', 'email'],
            ], $collaborators),
        };
    }

    public function authorize(): string
    {
        $client = $this->client();
        $url = $client->getAuthorizationUrl();
        $_SESSION['oauth_login'] = [
            'provider' => $this->value,
            'state' => $client->getState(),
            'verifier' => $client->getPkceCode(),
            'expires' => time() + 600,
        ];
        return $url;
    }

    /** Consumes the matching login attempt before exchanging its code with the provider. */
    public function email(?string $code, ?string $state, ?Client $http = null): ?string
    {
        $attempt = $_SESSION['oauth_login'] ?? null;
        if ($attempt === null || $attempt['provider'] !== $this->value || !hash_equals($attempt['state'], $state ?? '')) {
            return null;
        }
        unset($_SESSION['oauth_login']);
        if ($attempt['expires'] < time() || empty($code) || !isset(self::enabled()[$this->name])) {
            return null;
        }

        $client = $this->client($http);
        $client->setPkceCode($attempt['verifier']);
        $token = $client->getAccessToken('authorization_code', [
            'code' => $code,
        ]);
        if ($this === self::GitHub) {
            // GitHub exposes the primary and verified flags only on the emails endpoint.
            $request = $client->getAuthenticatedRequest('GET', $client->getResourceOwnerDetailsUrl($token) . '/emails', $token);
            foreach ($client->getParsedResponse($request) as $address) {
                if (($address['primary'] ?? false) === true && ($address['verified'] ?? false) === true) {
                    return $address['email'] ?? null;
                }
            }
            return null;
        }
        $profile = $client->getResourceOwner($token)->toArray();
        // Google is authoritative for Gmail and verified Workspace mailboxes.
        if ($this === self::Google && (($profile['email_verified'] ?? false) !== true ||
            (empty($profile['hd']) && !str_ends_with(strtolower($profile['email'] ?? ''), '@gmail.com')))) {
            return null;
        }
        return !empty($profile[$this === self::Google ? 'sub' : 'id']) ? ($profile['email'] ?? null) : null;
    }
}
