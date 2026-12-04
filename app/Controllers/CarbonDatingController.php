<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Domain\Services\CarbonDatingService;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Exception\HttpBadRequestException;

class CarbonDatingController extends BaseController
{
    public function __construct(
        private CarbonDatingService $carbonDatingService
    ) {}

    public function computeCarbonDatingAge(Request $request, Response $response): Response
    {
        // following structure:
        // {percentage_remaining: 45}
        $percentage = $request->getParsedBody();

        if (empty($percentage)) {
            throw new HttpBadRequestException(
                $request,
                'The payload must contain the percentage of carbon 14'
            );
        }

        $res = $this->carbonDatingService->doComputeCarbonDating($percentage);

        if($res->isFailure()) {
            return $this->renderJson($response, [
                'code' => 400,
                'status' => 'Error',
                'message' => $res->getMessage(),
                'description' => $res->getErrors(),
            ], 400);
        }

        $responseData = [
            "code" => 200,
            "status" => 'OK',
            "message" => 'The Carbon Dating was processed succesfully!',
            'years_elapsed' => $res->getData()
        ];

        return $this->renderJson($response, $responseData, $responseData['code']);
    }
}
