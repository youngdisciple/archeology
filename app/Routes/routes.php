<?php

declare(strict_types=1);

use App\Controllers\AboutController;
use App\Controllers\AcreageCalculatorController;
use App\Controllers\MuseumController;
use App\Controllers\SitesController;
use App\Controllers\ArtifactsController;
use App\Controllers\CarbonDatingController;
use App\Helpers\DateTimeHelper;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use App\Controllers\ScientistsController;
use Slim\Routing\RouteCollectorProxy;
use App\Middleware\AuthMiddleware;
use App\Middleware\LoggingMiddleware;

return static function (Slim\App $app): void {

    // Routes without authentication check: /login, /token
    $app->group('Non-Protected Routes', function (RouteCollectorProxy $group) {
        $group->get('/', [AboutController::class, 'handleAboutWebService']);
        $group->get('/register', [::class, '']);
        $group->get('/login', [::class, '']);
        $group->get('/token', [::class, '']);
    })->add(LoggingMiddleware::class);

    // Routes with authentication check
    $app->group('Protected Routes', function (RouteCollectorProxy $group) {
        //* About
        $group->get('/', [AboutController::class, 'handleAboutWebService']);

    //* Scientist Routes:
    //* ROUTE: GET /scientists
    $app->get('/scientists', [ScientistsController::class, 'handleGetScientists']);
    //* ROUTE: GET /scientists/{id}
    $app->get('/scientists/{collection_id}', [ScientistsController::class, 'handleGetScientistById']);
    //* ROUTE: GET /scientists/{id}/excavations
    $app->get('/scientists/{parent_collection_id}/excavations', [ScientistsController::class, 'handleGetScientistExcavation']);
    //* ROUTE: POST /scientists
    $app->post('/scientists', [ScientistsController::class, 'handleCreateScientists']);
    //* ROUTE: PUT /scientists
    $app->put('/scientists', [ScientistsController::class, 'handleUpdateScientists']);
    //* ROUTE: DELETE /scientists
    $app->delete('/scientists', [ScientistsController::class, 'handleDeleteScientists']);

        //* Artifact Routes
        // GET
        $group->get('/artifacts', [ArtifactsController::class, 'index']);
        $group->get('/artifacts/{artifact_id}', [ArtifactsController::class, 'show']);

        // POST
        $group->post('/artifacts', [ArtifactsController::class, 'createArtifacts']);

        // PUT
        $group->put('/artifacts', [ArtifactsController::class, 'updateArtifacts']);
        $group->put('/artifacts/{artifact_id}', [ArtifactsController::class, 'updateArtifact']);

        // DELETE
        $group->delete('/artifacts', [ArtifactsController::class, 'deleteArtifacts']);
        $group->delete('/artifacts/{artifact_id}', [ArtifactsController::class, 'deleteArtifact']);

    // CARBON DATING
    $app->post('/carbon', [CarbonDatingController::class, 'computeCarbonDatingAge']);

    //TODO: ADD YOUR ROUTES COMPUTATION SERVICES HERE!!!
    //!Acreage Calculator
    $app->post('/acreage-calc', [AcreageCalculatorController::class, 'handleAcreageConversion']);


    //*ROUTES FOR AUTHENTICATION (POST)


    //* ROUTE: GET /ping
    $app->get('/ping', function (Request $request, Response $response, $args) {

        $payload = [
            "greetings" => "Reporting! Hello there!",
            "now" => DateTimeHelper::now(DateTimeHelper::Y_M_D_H_M),
        ];
        $response->getBody()->write(json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR));
        return $response;
    });

    // Example route to test error handling.
    $app->get('/error', function (Request $request, Response $response, $args) {
        throw new \Slim\Exception\HttpNotFoundException($request, "Something went wrong");
    });

    //* ROUTE: GET /phpinfo -> Display PHP configuration (useful for Docker)
    //* Docker URL: http://localhost:8080/phpinfo
    $app->get('/phpinfo', function (Request $request, Response $response, $args) {
        ob_start();
        phpinfo();
        $info = ob_get_clean();
        $response->getBody()->write($info);
        return $response->withHeader('Content-Type', 'text/html');
    });
};
