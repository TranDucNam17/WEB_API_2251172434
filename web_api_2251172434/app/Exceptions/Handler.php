<?php

namespace App\Exceptions;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Tymon\JWTAuth\Exceptions\TokenExpiredException;
use Tymon\JWTAuth\Exceptions\TokenInvalidException;
use Throwable;

class Handler extends ExceptionHandler
{
    // ...

    public function render($request, Throwable $e)
    {
        if ($request->is('api/*') || $request->expectsJson()) {

            // 422 - validation
            if ($e instanceof ValidationException) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Validation failed',
                    'errors' => $e->errors(),
                ], 422);
            }

            // 401 - auth
            if ($e instanceof AuthenticationException) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Unauthenticated',
                ], 401);
            }

            // JWT specific
            if ($e instanceof TokenExpiredException) {
                return response()->json(['ok' => false, 'message' => 'Token expired'], 401);
            }
            if ($e instanceof TokenInvalidException) {
                return response()->json(['ok' => false, 'message' => 'Token invalid'], 401);
            }

            // 403
            if ($e instanceof AccessDeniedHttpException) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Forbidden',
                ], 403);
            }

            // Nếu là HttpException (404, 405, 419, ...)
            if ($e instanceof HttpExceptionInterface) {
                $status = $e->getStatusCode();
                return response()->json([
                    'ok' => false,
                    'message' => $e->getMessage() ?: 'Http error',
                ], $status);
            }

            // 500
            return response()->json([
                'ok' => false,
                'message' => 'Server error',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }

        return parent::render($request, $e);
    }
}
