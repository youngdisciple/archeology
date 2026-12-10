<?php

namespace App\Controllers;

use App\Domain\Services\VisitService;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Exception\HttpBadRequestException;


/**
 * VisitController
 *
 * Handles requests related to visit cost calculations. Processes visit details and delegates the calculation to the VisitService.
 */
class VisitController extends BaseController
{
    /**
     * Initializes the VisitController with its required dependency.
     *
     * @param VisitService $visitService The service responsible for
     * calculating visit costs.
     */
    public function __construct(private VisitService $visitService) {}

    /**
     * Handles the calculation of the total cost of a visit.
     *
     * Retrieves visit details from the request body, including the number of visitors, ticket price, discount, donation and currency.
     * Delegates the calculation to the VisitService and returns the calculated total or an error response if the calculation fails.
     *
     * @param Request $request The HTTP request containing the visit details.
     * @param Response $response The HTTP response object.
     * @throws HttpBadRequestException If the request body is empty.
     */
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
            $code = 400;
            $responseData = [
                "code" => 400,
                "status" => 'Bad Request',
                "message" => 'Calculation failed.',
                "description" => $result->getErrors()
            ];
        }

        return $this->renderJson($response, $responseData, $code);
    }
}
