<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Helpers\Core\AppSettings;
use DomainException;
use Firebase\JWT\BeforeValidException;
use Firebase\JWT\ExpiredException;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Firebase\JWT\SignatureInvalidException;
use InvalidArgumentException;
use LogicException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface as RequestHandler;
use Slim\Exception\HttpUnauthorizedException;
use UnexpectedValueException;


class AuthMiddleware implements MiddlewareInterface
{

    public function __construct(private AppSettings $app_settings) {}

    public function process(Request $request, RequestHandler $handler): ResponseInterface
    {
        // TODO 1: Get the JWT secret and algorithm from $this->appSettings->get('jwt').
        $jwt_secret = $this->app_settings->get('jwt');
        // TODO 2: Get the Authorization header from the request.
        //If the header is missing or empty, throw an HttpUnauthorizedException
        // with the message "Token required".
        $auth_header = $request->getHeaderLine('Authorization');
        if (empty($auth_header)) {
            throw new HttpUnauthorizedException($request, "Token required.");
        }
        // TODO 3: Extract the token from the header.
        //         The expected format is "Bearer <token>".
        //         The scheme name is case-insensitive: accept "bearer" too.
        //         If the format is invalid, throw an HttpUnauthorizedException
        //         with the message "Invalid token format".
        if (!preg_match('/^Bearer\s+(\S+)$/i', $auth_header, $matches)) {
            throw new HttpUnauthorizedException($request, "Invalid token format.");
        }
        $token = $matches[1];
        // TODO 4: Decode and validate the token using JWT::decode().
        //         Pass the token along with a new Key object: new Key($secret, $algorithm).
        //         Wrap this in a try/catch block. Find the exceptions JWT::decode()
        //         can throw in the "Exception Handling" section of the library's
        //         README, and import the ones you catch.
        //         For each invalid-token case (e.g., expired token, invalid signature),
        //         throw an HttpUnauthorizedException with a clear message.
        try {
            $decoded_token = JWT::decode($token, new Key($jwt_secret["secret"], $jwt_secret["algorithm"]));
        } catch (LogicException $e) {
            // errors having to do with environmental setup or malformed JWT Keys
            throw new HttpUnauthorizedException($request, $e->getMessage());
        } catch (UnexpectedValueException $e) {
            // errors having to do with JWT signature and claims
            throw new HttpUnauthorizedException($request, $e->getMessage());
        }
        // var_dump($decoded_token);
        // exit;
        // TODO 5: If decoding succeeds, attach the decoded claims to the request
        //         using withAttribute(). Add at minimum:
        //         - 'token_user_id': the user ID from your token's claims
        //         - 'token_email': the email from your token's claims
        //         IMPORTANT: These calls must come BEFORE calling $handler->handle().
        $user_id = $decoded_token->sub ?? null;
        $email = $decoded_token->email ?? null;
        if ($user_id === null || $email === null) {
            throw new HttpUnauthorizedException($request, 'Invalid token claim.');
        }
        $request = $request->withAttribute('token_user_id', $user_id)->withAttribute('token_email', $email);

        // token_role for rate limiting
        $request = $request->withAttribute('token_role', $decoded_token->role);

        // TODO 6: Pass the modified request to the next handler and return the response.
        return $handler->handle($request);
    }
}
