<?php

namespace App\Controllers;

use App\Domain\Services\AcreageCalculatorService;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Exception\HttpBadRequestException;

class AcreageCalculatorController extends BaseController
{
    public function __construct(private AcreageCalculatorService $acreage_calc_service) {}

    public function handleAcreageConversion(Request $request, Response $response): Response
    {
        $payload = $request->getParsedBody();
        if (empty($payload)) {
            throw new HttpBadRequestException($request, "Body was found with no data inside it.");
        }
        $result = $this->acreage_calc_service->doPostAcreCalc($payload);
        if ($result->isFailure()) {
            return $this->renderJson($response, [
                'code' => 400,
                'status' => 'error',
                'message' => $result->getMessage(),
                'description' => $result->getErrors()
            ], 400);
        }
        return $this->renderJson($response, [
            'code' => 200,
            'status' => 'OK',
            'message' => $result->getMessage(),
            'result' => $result->getData()
        ], 200);
    }
}
