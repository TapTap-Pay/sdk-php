<?php

declare(strict_types=1);

namespace TapTap\Pay;

use Taptap\Common\V1\ErrorInfo;
use TapTap\Pay\Connect\Code;
use TapTap\Pay\Connect\Error;

/**
 * Typed predicates over {@see Error} for the codes integrators are
 * most likely to branch on. Mirrors the helpers in the Go and TS
 * SDKs so error handling reads the same across languages.
 */
final class Errors
{
    private function __construct()
    {
    }

    public static function isNotFound(\Throwable $err): bool
    {
        return self::codeOf($err) === Code::NOT_FOUND;
    }

    /**
     * AlreadyExists — typically returned when an idempotency_key
     * collides with a prior request whose payload differed.
     */
    public static function isAlreadyExists(\Throwable $err): bool
    {
        return self::codeOf($err) === Code::ALREADY_EXISTS;
    }

    /** InvalidArgument — usually a protovalidate failure. */
    public static function isInvalidArgument(\Throwable $err): bool
    {
        return self::codeOf($err) === Code::INVALID_ARGUMENT;
    }

    /** PermissionDenied — the API key lacks scope for this resource. */
    public static function isPermissionDenied(\Throwable $err): bool
    {
        return self::codeOf($err) === Code::PERMISSION_DENIED;
    }

    /** Unauthenticated — missing or invalid API key. */
    public static function isUnauthenticated(\Throwable $err): bool
    {
        return self::codeOf($err) === Code::UNAUTHENTICATED;
    }

    /**
     * ResourceExhausted — the SDK's retry budget held even after
     * backoff. Surface a "try again later" path to the user.
     */
    public static function isRateLimited(\Throwable $err): bool
    {
        return self::codeOf($err) === Code::RESOURCE_EXHAUSTED;
    }

    /**
     * FailedPrecondition — request was well-formed but the resource
     * is in the wrong state (e.g. refunding an already-refunded payment).
     */
    public static function isFailedPrecondition(\Throwable $err): bool
    {
        return self::codeOf($err) === Code::FAILED_PRECONDITION;
    }

    /**
     * Unpacks the structured {@see ErrorInfo} detail attached to a
     * Connect {@see Error}, or null if none is present.
     */
    public static function errorInfo(\Throwable $err): ?ErrorInfo
    {
        if (!$err instanceof Error) {
            return null;
        }
        foreach ($err->details as $detail) {
            if (!is_array($detail) || ($detail['type'] ?? null) !== 'taptap.common.v1.ErrorInfo') {
                continue;
            }
            $value = $detail['value'] ?? null;
            if (!is_string($value)) {
                continue;
            }
            $b64 = strtr($value, '-_', '+/');
            $rem = strlen($b64) % 4;
            if ($rem !== 0) {
                $b64 .= str_repeat('=', 4 - $rem);
            }
            $bytes = base64_decode($b64, true);
            if ($bytes === false) {
                continue;
            }
            $info = new ErrorInfo();
            try {
                $info->mergeFromString($bytes);
                return $info;
            } catch (\Throwable) {
                return null;
            }
        }
        return null;
    }

    private static function codeOf(\Throwable $err): ?string
    {
        return $err instanceof Error ? $err->connectCode : null;
    }
}
