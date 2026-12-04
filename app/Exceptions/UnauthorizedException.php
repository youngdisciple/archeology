<?php

namespace App\Exceptions;

use Slim\Exception\HttpSpecializedException;

class UnauthorizedException extends HttpSpecializedException
{
    protected $code = 401;
    protected $message = "Unauthorized";
    protected string $title = "Authentication failed";
    protected string $description = "Request failed because it lacks valid authentication credentials for the target resource";
}
