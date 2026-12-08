<?php

namespace Amichiamoci\Controllers;

use Richie314\SimpleMvc\Http\{Method, StatusCode};
use Richie314\SimpleMvc\Utils\Cookie;

use Amichiamoci\Models\User;
use Amichiamoci\Utils\{LoginProvider, Security, Pwa};

class LoginController extends Controller
{
    private function afterLogin(): StatusCode
    {
        $redirect_url = $this->PathPrefix . '/';
        if (Cookie::Exists(name: 'Redirect'))
        {
            $redirect_url = Cookie::Get(name: 'Redirect');
            Cookie::Delete(name: 'Redirect');
            if (!is_string($redirect_url) || !preg_match('~^/(?![/\\\\])[^\x00-\x20\x7f\\\\]*$~D', $redirect_url)) {
                $redirect_url = $this->PathPrefix . '/';
            }
        }
        
        Pwa::newInstallOffer();

        return $this->RedirectWithStatus($redirect_url, StatusCode::SeeOther);
    }

    private function providerLoginFailed(): StatusCode
    {
        $_SESSION['provider_login_failed'] = true;
        return $this->RedirectWithStatus($this->PathPrefix . '/login', StatusCode::SeeOther);
    }

    public function oauth(?string $provider = null): StatusCode
    {
        if ($this->User !== null) {
            return $this->RedirectWithStatus($this->PathPrefix . '/', StatusCode::SeeOther);
        }
        $provider = LoginProvider::tryFrom($provider ?? '');
        if ($this->RequestMethod !== Method::Get || $provider === null || !isset(LoginProvider::enabled()[$provider->name])) {
            return $this->providerLoginFailed();
        }
        return $this->RedirectWithStatus($provider->authorize(), StatusCode::SeeOther);
    }

    public function _oauthCallback(
        ?string $code = null,
        ?string $state = null,
        ?string $error = null,
        ?string ...$metadata,
    ): StatusCode {
        if ($this->User !== null) {
            return $this->RedirectWithStatus($this->PathPrefix . '/', StatusCode::SeeOther);
        }
        $provider = LoginProvider::tryFrom(basename(parse_url($this->RequestPath, PHP_URL_PATH)));
        if ($this->RequestMethod !== Method::Get || $provider === null) {
            return $this->providerLoginFailed();
        }
        try {
            $email = $provider->email($error === null ? $code : null, $state);
        } catch (\Exception | \TypeError) {
            // Provider failures share a generic response and may contain credentials in exception details.
            return $this->providerLoginFailed();
        }
        if ($email === null || !User::LoginWithProviderEmail($this->DB, $email, $_SERVER['HTTP_USER_AGENT'] ?? '', Security::GetIpAddress())) {
            return $this->providerLoginFailed();
        }
        return $this->afterLogin();
    }

    public function index(
        ?string $email = null,
        #[\SensitiveParameter] ?string $password = null,
        ?string $g_recaptcha_response = null,
    ): StatusCode
    {
        if ($this->User !== null)
            return $this->Redirect(url: $this->PathPrefix . '/');

        $message = empty($_SESSION['provider_login_failed']) ? '' : 'Utente non trovato o credenziali non valide';
        unset($_SESSION['provider_login_failed']);

        if (
            $this->RequestMethod == Method::Post &&
            !empty($email) &&
            !empty($password)
        ) {
            // Check captcha first (if enabled)
            if (!empty(RECAPTCHA_PUBLIC_KEY))
            {
                $message = Security::Recaptcha3Validation(
                    g_recaptcha_response: $g_recaptcha_response,
                    action: 'login',
                );
            }

            if (empty($message))
            {
                if (User::Login(
                    connection: $this->DB,
                    email: $email,
                    password: $password,
                    user_agent: $_SERVER['HTTP_USER_AGENT'] ?? '',
                    user_ip: Security::GetIpAddress()
                )) {
                    return $this->afterLogin();
                }

                // return $this->NotAuthorized();
                $message = 'Utente non trovato o credenziali non valide';
            }
        }

        return $this->Render(
            view: 'Login/index',
            title: 'Accedi',
            data: [
                'message' => $message,
                'login_providers' => array_keys(LoginProvider::enabled()),
                'email' => $email,
            ]
        );
    }
}
