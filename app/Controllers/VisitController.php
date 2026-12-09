<?php

namespace App\Controllers;

use App\Domain\Services\VisitService;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Exception\HttpBadRequestException;

class VisitController extends BaseController
{
    public function __construct(private VisitService $visitService) {}

    public function handleVisitCalc(Request $request, Response $response) : Response
    {
        $payload = $request->getParsedBody();

        if (empty($payload)) {
            throw new HttpBadRequestException($request, "Please enter your visit details.");
        }

        $result = $this->visitService->calculateVisit($payload);

        $responseData = [];
        $code = 200;

        if ($result->isSuccess()){
            $responseData = [
                "code" => 200,
                "status" => 'OK',
                "result" => $result->getMessage() . $result->getData()
            ];
        } else if ($result->isFailure()){
            $responseData = [
                "code" => 400,
                "status" => 'Bad Request',
                "message" => 'Login successful.',
                "description" => $result->getErrors()
            ];
        }

        return $this->renderJson($response, $responseData, $code);
    }
}
