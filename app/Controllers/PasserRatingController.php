<?php

namespace App\Controllers;

use App\Domain\Services\PasserRatingCalculatorService;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Exception\HttpBadRequestException;

class PasserRatingController extends BaseController
{
    public function __construct(private PasserRatingCalculatorService $passerRatingCalc) {}

    /**
     * Function that handles the passer rating calculation
     * @param Request $request
     * @param Response $response
     * @throws HttpBadRequestException
     * @return Response
     */
    public function handlePasserRatingCalc(Request $request, Response $response): Response
    {
        $payload = $request->getParsedBody();
        if (empty($payload)) {
            throw new HttpBadRequestException(
                $request,
                "The request body can't be empty! Expected fields: attempts, completions, yards, touchdowns, interceptions"
            );
        }
        $result = $this->passerRatingCalc->doPasserRatingCalc($payload);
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
