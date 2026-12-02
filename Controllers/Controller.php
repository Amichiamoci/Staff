<?php
namespace Amichiamoci\Controllers;

use Richie314\SimpleMvc\Controllers\Controller as BaseController;
use Richie314\SimpleMvc\Http\{Method, StatusCode};
use Richie314\SimpleVirtualFS\VirtualFilesystem;

use Amichiamoci\Utils\ErrorLog;
use Amichiamoci\Models\{
    Message,
    MessageType,
};

class Controller
extends BaseController
{
    protected function Files(): VirtualFilesystem
    {
        return $this->ViewBag['files'];
    }

    protected function &Alerts(): array
    {
        if (!array_key_exists(key: 'alerts', array: $this->ViewBag))
            $this->ViewBag['alerts'] = [];

        return $this->ViewBag['alerts'];
    }

    /**
     * Adds a message to display in the current flow.
     * Does not work with redirects.
     * @param Message|string|null $message
     * @return void
     */
    protected function Message(Message|string|null $message): void
    {
        if ($message === null)
            return;
        
        if (is_string(value: $message))
            $message = new Message(type: MessageType::Info, content: $message);
        
        $this->Alerts()[] = $message;
    }

    protected function InternalError(?\Throwable $ex = null, bool $render_error = true): StatusCode
    {
        ErrorLog::Report($ex);
        return parent::InternalError(render_error: $render_error);
    }

    protected function PostRequired(): never
    {
        header('Allow: POST');
        http_response_code(405);
        exit('Metodo non consentito.');
    }

    protected function AccountToken(): string
    {
        return $_SESSION['account_csrf_token'] ??= bin2hex(random_bytes(32));
    }

    protected function ValidAccountToken(?string $token): bool
    {
        return $token !== null && hash_equals($this->AccountToken(), $token);
    }

    protected function IsPost(): bool
    {
        return $this->RequestMethod === Method::Post;
    }
}
