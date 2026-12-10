<?php

declare(strict_types=1);

use App\Middleware\HelloMiddleware;
use App\Middleware\ContentNegotiationMiddleware;
use App\Middleware\LoggingMiddleware;
use App\Helpers\CustomErrorHandler;
use Slim\App;

return function (App $app) {
    //TODO: Add your middleware here.

    $app->addBodyParsingMiddleware();
    $app->addRoutingMiddleware();
    $app->add(ContentNegotiationMiddleware::class);
    $app->add(LoggingMiddleware::class);


    //!NOTE: the error handling middleware MUST be added last.
    $errorMiddleware = $app->addErrorMiddleware(true, true, true);

    $callableResolver = $app->getCallableResolver();
    $responseFactory = $app->getResponseFactory();
    $customErrorHandler = new CustomErrorHandler($callableResolver, $responseFactory);
    $errorMiddleware->setDefaultErrorHandler($customErrorHandler);
};
