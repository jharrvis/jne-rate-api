<?php

namespace Jne;

use Exception;

/**
 * Custom exception untuk JNE SDK errors
 */
class JneException extends Exception
{
    public const ERROR_NETWORK = 'NETWORK_ERROR';
    public const ERROR_PARSE = 'PARSE_ERROR';
    public const ERROR_NOT_FOUND = 'NOT_FOUND';
    public const ERROR_INVALID_INPUT = 'INVALID_INPUT';

    protected string $errorCode;

    public function __construct(string $message, string $errorCode = '', int $code = 0, ?Exception $previous = null)
    {
        $this->errorCode = $errorCode;
        parent::__construct($message, $code, $previous);
    }

    public function getErrorCode(): string
    {
        return $this->errorCode;
    }

    public static function networkError(string $message, ?Exception $previous = null): self
    {
        return new self($message, self::ERROR_NETWORK, 0, $previous);
    }

    public static function parseError(string $message, ?Exception $previous = null): self
    {
        return new self($message, self::ERROR_PARSE, 0, $previous);
    }

    public static function notFound(string $message): self
    {
        return new self($message, self::ERROR_NOT_FOUND);
    }

    public static function invalidInput(string $message): self
    {
        return new self($message, self::ERROR_INVALID_INPUT);
    }
}
