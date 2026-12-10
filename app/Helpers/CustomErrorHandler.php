<?php

namespace App\Helpers;

use Psr\Http\Message\ResponseInterface;
use Slim\Exception\HttpException;
use Slim\Handlers\ErrorHandler;

class CustomErrorHandler extends ErrorHandler
{
    protected function writeToErrorLog(): void
    {
        // respond() logs the exception with its HTTP status and request context.
    }

    /**
     * Writes the details of the current error to the log.
     */
    protected function logErrorDetails(int $statusCode): void
    {
        $detailsArr = [
            'method' => $this->request->getMethod(),
            'uri' => (string) $this->request->getUri(),
            'trace' => $this->exception->getTraceAsString(),
        ];

        $message = $this->exception->getMessage();
        if ($statusCode >= 500) {
            LogHelper::logError($message, $detailsArr);
        } else {
            LogHelper::logWarning($message, $detailsArr);
        }
    }

    /**
     * Builds the JSON error response sent back to the client.
     *
     * @return ResponseInterface
     */
    protected function respond(): ResponseInterface
    {
        $exception = $this->exception;
        $isHttpException = $exception instanceof HttpException;
        $statusCode = $isHttpException ? $exception->getCode() : 500;

        $this->logErrorDetails($statusCode);

        $message = $isHttpException ? $exception->getMessage() : '';
        $data = [
            'status' => 'error',
            'code' => $statusCode,
            'type' => $this->getClassName($exception),
            'message' => $message,
        ];

        $response = $this->getErrorResponse($data, $statusCode);

        foreach ($this->request->getAttribute('rate_limit_headers', []) as $name => $value) {
            $response = $response->withHeader($name, (string) $value);
        }

        return $response;
    }

    private function getClassName(object $object): string
    {
        $path = explode('\\', get_class($object));
        return array_pop($path);
    }

    private function getErrorResponse(array $data, int $statusCode): ResponseInterface
    {
        $response = $this->responseFactory->createResponse($statusCode)
            ->withHeader('Content-Type', 'application/json');

        $payload = json_encode($data, JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR);
        $response->getBody()->write($payload);

        return $response;
    }
}
