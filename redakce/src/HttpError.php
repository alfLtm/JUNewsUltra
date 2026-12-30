<?php
declare(strict_types=1);

namespace Redakce;

final class HttpError extends \RuntimeException
{
    public function __construct(int $status, string $message = '')
    {
        parent::__construct($message, $status);
    }
}
