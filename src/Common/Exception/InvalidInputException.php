<?php

declare(strict_types=1);

namespace App\Common\Exception;

use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

final class InvalidInputException extends UnprocessableEntityHttpException
{
    public static function invalidInput(string $field, string $message): self
    {
        return new self(sprintf('Invalid input for field %s: %s', $field, $message));
    }
}
