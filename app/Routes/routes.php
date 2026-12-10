<?php

declare(strict_types=1);

use App\Controllers\AboutController;
use App\Controllers\AcreageCalculatorController;
use App\Controllers\MuseumController;
use App\Controllers\UserController;
use App\Controllers\SitesController;
use App\Controllers\ArtifactsController;
use App\Controllers\CarbonDatingController;
use App\Controllers\PasserRatingController;
use App\Helpers\DateTimeHelper;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use App\Controllers\ScientistsController;
use App\Controllers\VisitController;
use Slim\Routing\RouteCollectorProxy;
use App\Middleware\AuthMiddleware;
use App\Middleware\LoggingMiddleware;
use App\Middleware\RateLimitMiddleware;

return static function (Slim\App $app): void {

    // Routes without authentication check: /register, /login
    $app->group('', function (RouteCollectorProxy $group) {
        $group->get('/', [AboutController::class, 'handleAboutWebService']);
        $group->post('/register', [UserController::class, 'handleRegister']);
        $group->post('/login', [UserController::class, 'handleLogin']);
    })->add(LoggingMiddleware::class)->add(RateLimitMiddleware::class);

    // Routes with authentication check
    $app->group('', function (RouteCollectorProxy $group) {

        //* Scientist Routes
        // GET
        $group->get('/scientists', [ScientistsController::class, 'handleGetScientists']);
        $group->get('/scientists/{collection_id}', [ScientistsController::class, 'handleGetScientistById']);
        $group->get('/scientists/{parent_collection_id}/excavations', [ScientistsController::class, 'handleGetScientistExcavation']);
        // POST
        $group->post('/scientists', [ScientistsController::class, 'handleCreateScientists']);
        // PUT
        $group->put('/scientists', [ScientistsController::class, 'handleUpdateScientists']);
        // DELETE
        $group->delete('/scientists', [ScientistsController::class, 'handleDeleteScientists']);

        //* Museum Routes
        // GET
        $group->get('/museums', [MuseumController::class, 'handleGetMuseums']);
        $group->get('/museums/{collection_id}', [MuseumController::class, 'handleGetMuseumById']);
        $group->get('/museums/{parent_collection_id}/scientists', [MuseumController::class, 'handleGetMuseumScientist']);
        $group->get('/museums/{parent_collection_id}/artifacts', [MuseumController::class, 'handleGetMuseumArtifact']);
        // POST
        $group->post('/museums', [MuseumController::class, 'handleCreateMuseum']);
        // PUT
        $group->put('/museums', [MuseumController::class, 'handleUpdateMuseum']);
        // DELETE
        $group->delete('/museums', [MuseumController::class, 'handleDeleteMuseum']);

        //* Site Routes
        // GET
        $group->get('/sites', [SitesController::class, 'handleGetSites']);
        $group->get('/sites/{collection_id}', [SitesController::class, 'handleGetSitesById']);
        $group->get('/sites/{parent_collection_id}/cultures', [SitesController::class, 'handleGetSiteCulture']);
        $group->get('/sites/{parent_collection_id}/periods', [SitesController::class, 'handleGetSitePeriod']);
        // POST
        $group->post('/sites', [SitesController::class, 'handleCreateSites']);
        // PUT
        $group->put('/sites', [SitesController::class, 'handleUpdateSites']);
        // DELETE
        $group->delete('/sites', [SitesController::class, 'handleDeleteSites']);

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
    })->add(RateLimitMiddleware::class)->add(LoggingMiddleware::class)->add(AuthMiddleware::class);

    //TODO: ADD YOUR ROUTES COMPUTATION SERVICES HERE!!!
    //!Acreage Calculator
    $app->post('/acreage-calc', [AcreageCalculatorController::class, 'handleAcreageConversion'])
        ->add(RateLimitMiddleware::class);

    // CARBON DATING
    $app->post('/carbon', [CarbonDatingController::class, 'computeCarbonDatingAge'])
        ->add(RateLimitMiddleware::class);

    // Museum Visit
    $app->post('/visit', [VisitController::class, 'handleVisitCalc'])
        ->add(RateLimitMiddleware::class);
    // Passer Rating
    $app->post('/passer-rating', [PasserRatingController::class, 'handlePasserRatingCalc']);

    //*ROUTES FOR AUTHENTICATION (POST)

    //* ROUTE: GET /ping
    $app->get('/ping', function (Request $request, Response $response, $args) {

        $payload = [
            "greetings" => "Reporting! Hello there!",
            "now" => DateTimeHelper::now(DateTimeHelper::Y_M_D_H_M),
        ];
        $response->getBody()->write(json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR));
        return $response;
    })->add(RateLimitMiddleware::class);

    //* ROUTE: GET /phpinfo -> Display PHP configuration (useful for Docker)
    //* Docker URL: http://localhost:8080/phpinfo
    $app->get('/phpinfo', function (Request $request, Response $response, $args) {
        ob_start();
        phpinfo();
        $info = ob_get_clean();
        $response->getBody()->write($info);
        return $response->withHeader('Content-Type', 'text/html');
    })->add(RateLimitMiddleware::class);
};
