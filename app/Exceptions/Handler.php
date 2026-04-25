<?php

namespace App\Exceptions;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class Handler extends ExceptionHandler
{
    public function register(): void
    {
        $this->renderable(function (AuthenticationException $exception, $request) {
            if ($request->expectsJson()) {
                return $this->errorResponse('Authentication is required to access this resource.', Response::HTTP_UNAUTHORIZED);
            }
        });

        $this->renderable(function (AuthorizationException $exception, $request) {
            if ($request->expectsJson()) {
                return $this->errorResponse($exception->getMessage() ?: 'You are not authorized to perform this action.', Response::HTTP_FORBIDDEN);
            }
        });

        $this->renderable(function (ModelNotFoundException $exception, $request) {
            if ($request->expectsJson()) {
                return $this->errorResponse('The requested resource could not be found.', Response::HTTP_NOT_FOUND);
            }
        });

        $this->renderable(function (ThrottleRequestsException $exception, $request) {
            if ($request->expectsJson()) {
                return $this->errorResponse(
                    'Too many requests were submitted. Please slow down and retry shortly.',
                    Response::HTTP_TOO_MANY_REQUESTS
                );
            }
        });

        $this->reportable(function (Throwable $exception) {
            logger()->error($exception->getMessage(), ['exception' => $exception]);
        });
    }

    public function render($request, Throwable $exception): Response
    {
        if ($request->expectsJson() && ! config('app.debug')) {
            $response = parent::render($request, $exception);

            if ($response->getStatusCode() >= Response::HTTP_INTERNAL_SERVER_ERROR) {
                return $this->errorResponse(
                    'An unexpected server error occurred. Please contact support if the problem persists.',
                    Response::HTTP_INTERNAL_SERVER_ERROR
                );
            }
        }

        return parent::render($request, $exception);
    }

    private function errorResponse(string $message, int $status, array $errors = []): JsonResponse
    {
        return response()->json([
            'success' => false,
            'data' => null,
            'message' => $message,
            'errors' => $errors,
        ], $status);
    }
}

