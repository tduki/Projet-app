<?php
declare(strict_types=1);

namespace App\Presentation\Http;

use App\Domain\Shared\DomainError;

final class ErrorHandler
{
    public function handle(\Throwable $e): void
    {
        if ($e instanceof DomainError) {
            $status = match ($e->code) {
                'USER_NOT_FOUND', 'RESOURCE_NOT_FOUND', 'RESERVATION_NOT_FOUND' => 404,
                'RESOURCE_UNAVAILABLE', 'CREDITS_INSUFFICIENT' => 409,
                default => 400
            };
            Response::json($status, ['error' => ['code' => $e->code, 'message' => $e->getMessage()]]);
            return;
        }

        Response::json(500, ['error' => ['code' => 'INTERNAL', 'message' => 'Internal server error']]);
    }
}

