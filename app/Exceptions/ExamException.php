<?php

namespace App\Exceptions;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * Pelanggaran aturan ujian (belum dibuka, waktu habis, sudah dikumpulkan, dan sebagainya).
 * Dirender sebagai JSON { message, code }.
 */
class ExamException extends RuntimeException
{
    public function __construct(
        public readonly string $errorCode,
        string $message,
        public readonly int $status = 409,
    ) {
        parent::__construct($message);
    }

    public function render(Request $request): JsonResponse
    {
        return response()->json(['message' => $this->getMessage(), 'code' => $this->errorCode], $this->status);
    }

    /** Pelanggaran aturan bukan galat sistem: tidak perlu dicatat di log. */
    public function report(): void
    {
    }
}
