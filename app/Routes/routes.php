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

return static function (Slim\App $app): void {

    // Routes without authentication check: /login, /token

    //* ROUTE: GET /
    $app->get('/', [AboutController::class, 'handleAboutWebService']);

    //* NOTE: callback naming pattern: handle<ActionName>, e.g. handleGetPlayers
    //* ROUTE: GET /players
    //$app->get('/players', [PlayersController::class, 'handleGetPlayers']);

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

    //* Museum routes
    $app->get('/museums', [MuseumController::class, 'handleGetMuseums']);
    $app->get('/museums/{collection_id}', [MuseumController::class, 'handleGetMuseumById']);
    $app->get('/museums/{parent_collection_id}/scientists', [MuseumController::class, 'handleGetMuseumScientist']);
    $app->get('/museums/{parent_collection_id}/artifacts', [MuseumController::class, 'handleGetMuseumArtifact']);
    $app->post('/museums', [MuseumController::class, 'handleCreateMuseum']);
    $app->put('/museums', [MuseumController::class, 'handleUpdateMuseum']);
    $app->delete('/museums', [MuseumController::class, 'handleDeleteMuseum']);

    //*ROUTES FOR SITES COLLECTION
    //!GET ROUTES FOR SITES
    $app->get('/sites', [SitesController::class, 'handleGetSites']);
    $app->get('/sites/{collection_id}', [SitesController::class, 'handleGetSitesById']);
    $app->get('/sites/{parent_collection_id}/cultures', [SitesController::class, 'handleGetSiteCulture']);
    $app->get('/sites/{parent_collection_id}/periods', [SitesController::class, 'handleGetSitePeriod']);
    $app->get('/sites/', [SitesController::class, 'getListOfObjects']);
    //!POST ROUTES FOR SITES
    $app->post('/sites', [SitesController::class, 'handleCreateSites']);
    //!PUT ROUTES FOR SITES
    $app->put('/sites', [SitesController::class, 'handleUpdateSites']);
    //!DELETE ROUTES FOR SITES
    $app->delete('/sites', [SitesController::class, 'handleDeleteSites']);

    //* ROUTES FOR ARTIFACTS COLLECTION
    // GET ROUTES FOR ARTIFACTS
    $app->get('/artifacts', [ArtifactsController::class, 'index']);
    $app->get('/artifacts/{artifact_id}', [ArtifactsController::class, 'show']);

    // POST
    $app->post('/artifacts', [ArtifactsController::class, 'createArtifacts']);

    // PUT
    $app->put('/artifacts', [ArtifactsController::class, 'updateArtifacts']);
    $app->put('/artifacts/{artifact_id}', [ArtifactsController::class, 'updateArtifact']);

    // DELETE
    $app->delete('/artifacts', [ArtifactsController::class, 'deleteArtifacts']);
    $app->delete('/artifacts/{artifact_id}', [ArtifactsController::class, 'deleteArtifact']);


    //TODO: ADD YOUR ROUTES COMPUTATION SERVICES HERE!!!
    //!Acreage Calculator
    $app->post('/acreage-calc', [AcreageCalculatorController::class, 'handleAcreageConversion']);

    // Carbon Dating
    $app->post('/carbon', [CarbonDatingController::class, 'computeCarbonDatingAge']);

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
