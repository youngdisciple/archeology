<?php

namespace App\Controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class AcreageCalculatorController extends BaseController
{
    private function __construct() {}

    public function handleAcreageConversion(Request $request, Response $response): Response
    {
        $payload = $request->getParsedBody();
        return $response;
    }
}
