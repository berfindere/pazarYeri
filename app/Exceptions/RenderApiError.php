<?php

namespace App\Exceptions;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * API hatalarının ortak biçimi: { message, code, errors? }
 */
class RenderApiError
{
    private const ERRORS = [
        401 => ['unauthenticated', 'Bu işlem için giriş yapmalısınız.'],
        403 => ['forbidden', 'Bu işlem için yetkiniz yok.'],
        404 => ['not_found', 'Kayıt bulunamadı.'],
        405 => ['method_not_allowed', 'Bu adres bu istek türünü desteklemiyor.'],
        422 => ['validation_failed', 'Gönderilen bilgiler geçersiz.'],
        429 => ['too_many_requests', 'Çok fazla istek gönderildi. Lütfen biraz bekleyin.'],
    ];

    public function __invoke(Throwable $exception, Request $request): ?JsonResponse
    {
        if (! $request->is('api/*')) {
            return null;
        }

        $status = match (true) {
            $exception instanceof ValidationException => 422,
            $exception instanceof AuthenticationException => 401,
            $exception instanceof HttpExceptionInterface => $exception->getStatusCode(),
            default => 500,
        };

        // Beklenmeyen hatalar geliştirirken ayrıntısıyla görünür, canlıda gizlenir.
        if ($status === 500 && config('app.debug')) {
            return null;
        }

        [$code, $message] = self::ERRORS[$status] ?? ['server_error', 'Beklenmeyen bir hata oluştu.'];

        if ($exception->getMessage() === 'Your email address is not verified.') {
            [$code, $message] = ['email_not_verified', __($exception->getMessage())];
        }

        return response()->json(
            array_filter(['message' => $message, 'code' => $code, 'errors' => $exception instanceof ValidationException ? $exception->errors() : null]),
            $status,
            $exception instanceof HttpExceptionInterface ? $exception->getHeaders() : [],
        );
    }
}
