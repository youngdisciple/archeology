<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Domain\Models\RateLimitModel;
use App\Exceptions\RateLimitExceededException;
use App\Helpers\Core\AppSettings;
use App\Helpers\LogHelper;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface as RequestHandler;

class RateLimitMiddleware implements MiddlewareInterface
{
    private array $limits;
    private RateLimitModel $rateLimitModel;

    public function __construct(AppSettings $appSettings, RateLimitModel $rateLimitModel)
    {
        $this->limits = $appSettings->get('rate_limit');
        $this->rateLimitModel = $rateLimitModel;
    }

    public function process(Request $request, RequestHandler $handler): ResponseInterface
    {
        // Identify the client: read the token_user_id and token_role request attributes.
        $userId = $request->getAttribute('token_user_id');
        $role = $request->getAttribute('token_role');

        // If token_user_id is set, build a key such as user:42.
        // Otherwise, read REMOTE_ADDR from $request->getServerParams() and
        // build a key such as ip:203.0.113.5:login. basename($request->getUri()->getPath())
        // returns the last segment of the URI, so /register and /login are counted separately.
        // Do not include the API version in the key. Requests to all versions must
        // count toward the same limit.

        // Find the limit: look up the client’s role in $this->limits, or use the
        // public value if the request has no token.
        if ($userId !== null) {
            $limitKey = 'user:' . $userId;
            $limit = $this->limits[$role] ?? $this->limits['public'];
        } else {
            $ip = $request->getServerParams()['REMOTE_ADDR'] ?? 'unknown';
            $endpoint = basename($request->getUri()->getPath());
            $limitKey = 'ip:' . $ip . ':' . $endpoint;
            $limit = $this->limits['public'];
        }

        // Calculate the current window: use integer arithmetic:
        // window_start = floor(time() / window_seconds) * window_seconds.
        // The window ends at window_start + window_seconds.
        $windowSeconds = $this->limits['window_seconds'];
        $windowStart = intdiv(time(), $windowSeconds) * $windowSeconds;
        $windowEnd = $windowStart + $windowSeconds;

        // Update the counter: call deleteExpired(),
        // then increment(), then getCount() on the model.
        $this->rateLimitModel->deleteExpired($windowStart);
        $this->rateLimitModel->increment($limitKey, $windowStart);
        $count = $this->rateLimitModel->getCount($limitKey, $windowStart);

        // Build the headers: create an array that contains the three X-RateLimit-*
        // headers described in the table below. If the count is greater than
        // the limit, also add Retry-After, which is the number of seconds
        // until the window ends.
        $headers = [
            'X-RateLimit-Limit' => $limit,
            'X-RateLimit-Remaining' => max(0, $limit - $count),
            'X-RateLimit-Reset' => $windowEnd,
        ];
        $limitExceeded = $count > $limit;
        if ($limitExceeded) {
            $headers['Retry-After'] = max(0, $windowEnd - time());
        }

        // Attach the headers to the request: call withAttribute() and store the
        // result in $request:
        $request = $request->withAttribute('rate_limit_headers', $headers);

        // Reject the request if the count is greater than the limit: log the
        // rejection with a WARNING level using LogHelper, then throw new
        // RateLimitExceededException($request).
        if ($limitExceeded) {
            LogHelper::logWarning('Rate limit exceeded.', [
                'limit_key' => $limitKey,
                'limit' => $limit,
                'count' => $count,
            ]);
            throw new RateLimitExceededException($request);
        }

        // Otherwise, call the route handler: call $handler->handle($request),
        // add the headers to the response, and return it.
        $response = $handler->handle($request);
        foreach ($headers as $name => $value) {
            $response = $response->withHeader($name, (string) $value);
        }

        return $response;
    }
}
