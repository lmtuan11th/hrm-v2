<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Exception\ApiProblemException;
use Authentication\Authenticator\UnauthenticatedException;
use Authorization\Exception\ForbiddenException;
use Authorization\Exception\MissingIdentityException;
use Cake\Core\Configure;
use Cake\Http\Exception\HttpException;
use Cake\Http\Response;
use Cake\Log\Log;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Throwable;

/** Opt-in cho các action JSON đã xác nhận; không thay đổi HTML/login. */
class ApiErrorMiddleware implements MiddlewareInterface
{
    public static function isApiRequest(ServerRequestInterface $request): bool
    {
        $params = $request->getAttribute('params', []);

        if (!empty($params['plugin']) || !in_array($params['prefix'] ?? '', ['', 'Portal'], true)) {
            return false;
        }

        $controller = ($params['controller'] ?? '');
        if (!empty($params['prefix'])) {
            $controller = $params['prefix'] . '/' . $controller;
        }
        $actions = Configure::read('Api.errorActions', []);

        return in_array($params['action'] ?? '', $actions[$controller] ?? [], true);
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if (!self::isApiRequest($request)) {
            return $handler->handle($request);
        }

        try {
            $response = $handler->handle($request);
        } catch (Throwable $exception) {
            return $this->renderException($exception);
        }

        // Một số middleware trả response lỗi thay vì throw exception.
        $status = $response->getStatusCode();
        $contentType = strtolower($response->getHeaderLine('Content-Type'));

        if ($status >= 500 || ($status >= 400 && !str_contains($contentType, 'json'))) {
            [$code, $message] = $this->describeStatus($status);
            $body = $this->jsonResponse($status, $code, $message);

            return $response
                ->withoutHeader('Content-Length')
                ->withoutHeader('Content-Encoding')
                ->withoutHeader('ETag')
                ->withoutHeader('Content-MD5')
                ->withHeader('Content-Type', 'application/json; charset=UTF-8')
                ->withHeader('Cache-Control', 'no-store')
                ->withBody($body->getBody());
        }

        return $response->withHeader('Cache-Control', 'no-store');
    }

    private function renderException(Throwable $exception): ResponseInterface
    {
        $status = match (true) {
            $exception instanceof UnauthenticatedException,
            $exception instanceof MissingIdentityException => 401,
            $exception instanceof ForbiddenException => 403,
            $exception instanceof HttpException => (int)$exception->getCode(),
            default => 500,
        };

        if ($status < 400 || $status > 599) {
            $status = 500;
        }

        [$code, $message] = $this->describeStatus($status);

        if ($status < 500 && $exception instanceof ApiProblemException) {
            $message = $exception->getMessage();
        }

        if ($status >= 500) {
            // Không ghi request body, SQL, password hoặc message nhạy cảm.
            Log::error(sprintf('API exception: %s at %s:%d', $exception::class, $exception->getFile(), $exception->getLine()));
        }

        $response = $this->jsonResponse($status, $code, $message);

        // Giữ các header HTTP quan trọng (405, Basic Auth, retry).
        if (method_exists($exception, 'getHeaders')) {
            foreach ($exception->getHeaders() as $name => $value) {
                if (in_array(strtolower($name), ['allow', 'www-authenticate', 'retry-after'], true)) {
                    $response = $response->withHeader($name, $value);
                }
            }
        }

        return $response;
    }

    private function describeStatus(int $status): array
    {
        return match ($status) {
            400 => ['BAD_REQUEST', 'Dữ liệu yêu cầu không hợp lệ.'],
            401 => ['UNAUTHENTICATED', 'Phiên đăng nhập không hợp lệ hoặc đã hết hạn.'],
            403 => ['FORBIDDEN', 'Bạn không có quyền thực hiện hoặc yêu cầu không hợp lệ.'],
            404 => ['NOT_FOUND', 'Không tìm thấy dữ liệu.'],
            405 => ['METHOD_NOT_ALLOWED', 'Phương thức HTTP không được hỗ trợ.'],
            409 => ['CONFLICT', 'Dữ liệu bị trùng hoặc đã thay đổi.'],
            422 => ['VALIDATION_FAILED', 'Dữ liệu không hợp lệ.'],
            429 => ['TOO_MANY_REQUESTS', 'Có quá nhiều yêu cầu. Vui lòng thử lại sau.'],
            default => $status >= 500
                ? ['INTERNAL_ERROR', 'Có lỗi hệ thống. Vui lòng thử lại.']
                : ['REQUEST_FAILED', 'Không thể thực hiện yêu cầu.'],
        };
    }

    private function jsonResponse(int $status, string $code, string $message): ResponseInterface
    {
        return (new Response())
            ->withStatus($status)
            ->withHeader('Content-Type', 'application/json; charset=UTF-8')
            ->withHeader('Cache-Control', 'no-store')
            ->withStringBody(json_encode([
                'success' => false,
                'message' => $message,
                'error_code' => $code,
            ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR));
    }
}
