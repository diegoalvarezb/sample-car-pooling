<?php

namespace App\Core\Exceptions;

use Illuminate\Http\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;

class GroupNotFoundException extends HttpException
{
    /**
     * Error message.
     */
    public const MESSAGE = 'Group not found';

    /**
     * Error status code.
     */
    public const STATUS_CODE = Response::HTTP_NOT_FOUND;

    /**
     * Exception constructor.
     *
     * @param string $message
     * @param int    $statusCode
     */
    public function __construct(string $message = self::MESSAGE, int $statusCode = self::STATUS_CODE)
    {
        parent::__construct($statusCode, $message);
    }
}

