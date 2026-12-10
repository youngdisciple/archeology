<?php

namespace App\Controllers;

use Frostybee\Valicomb\Validator;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use App\Domain\Models\UserModel;
use App\Helpers\Core\AppSettings;
use Firebase\JWT\JWT;

/**
 * UserController
 *
 * Handles user registration and authentication. Validates account information, creates new user accounts,
 * authenticates existing users and generates JWT tokens.
 */
class UserController extends BaseController
{
    /**
     * Initializes the UserController with its required dependencies.
     *
     * @param UserModel $userModel The model used to manage user accounts.
     * @param AppSettings $appSettings The application configuration settings.
     */
    public function __construct(private UserModel $userModel, private AppSettings $appSettings) {}


    // handle register
    /**
     * Handles the registration of a new user account.
     *
     * Retrieves and validates the account information provided in the
     * request body. Checks whether the username or email already exists
     * and assigns the default general role to the new account.
     *
     * @param Request $request The HTTP request containing the registration data.
     * @param Response $response The HTTP response object.
     */
    public function handleRegister(Request $request, Response $response): Response
    {
        $payload = (array) $request->getParsedBody();

        $username = trim($payload['username']);
        $first_name = trim($payload['first_name']);
        $last_name = trim($payload['last_name']);
        $email = trim($payload['email']);
        $password = trim($payload['password']);
        $role = 'general';

        $errors = [];
        $code = 201;
        $responseData = [];

        // prepare  for model
        $account_info = [
            'username' => $username,
            'first_name' => $first_name,
            'last_name' => $last_name,
            'email' => $email,
            'password' => $password,
            'role' => $role
        ];

        // Validation rules
        $registerRules = [
            'username' => ['required', ['regex', '/^[a-zA-Z0-9_]{3,15}$/']],
            'first_name' => ['required', ['regex', '/^[a-zA-Z]+$/ix'] ],
            'last_name' => ['required', ['regex', '/^[a-zA-Z]+$/ix']  ],
            'email' => ['required', 'email', ['lengthMax', 254]],
            'password' => ['required', ['regex', '/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[!@#$%^&*]).{8,}$/']],
            'role' => ['optional']
        ];

        $registerValidator = new Validator($account_info);
        $registerValidator->forFields($registerRules);

        if (!$registerValidator->validate()) {
            $errors = $registerValidator->getErrors();
        }

        // Check if username/email already exists
        if (empty($errors)) {

            if (!empty($this->userModel->usernameExists($username))) {
                $errors[] = "Username already exists.";
            }

            if ($this->userModel->findByEmail($email)) {
                $errors[] = "Email already in use.";
            }
        }

        // handle all errors
        if (!empty($errors)) {
            $code = 400;

            $responseData = [
                "code" => 400,
                "status" => "Bad Request",
                "message" => "Something went wrong.",
                "description" => $errors
            ];

        } else {

            // insert through model
            $this->userModel->insertNewAccount($account_info);

            $code = 201;

            $responseData = [
                "code" => 201,
                "status" => "Created",
                "message" => "Account created successfully!"
            ];
        }

        return $this->renderJson($response, $responseData, $code);
    }

    /**
     * Handles user authentication and JWT generation.
     *
     * Retrieves the username and password from the request body
     * and authenticates the user through the UserModel.
     *
     * @param Request $request The HTTP request containing the login credentials.
     * @param Response $response The HTTP response object.
     */
    public function handleLogin(Request $request, Response $response) : Response
    {
        $payload = $request->getParsedBody();
        $loginInfo =[
            'username' => $payload['username'],
            'password' => $payload['password']
        ];

        $errors = [];

        $account = $this->userModel->login($loginInfo);
        if(empty($account)){
            $errors[] = ' Wrong username or password. Try again.';
        }
        // var_dump($account);
        // exit;

        $responseData = [];
        $code = 200;

        if (empty($errors)){
            // generate token
            $jwt_settings = $this->appSettings->get('jwt');
            $key = $jwt_settings['secret'];
            $algo  = $jwt_settings['algorithm'];
            $expiry = $jwt_settings['expiry'];

            // claims
            $payload = [
                'iss' => 'Archeology-API',
                'aud' => 'Users',
                'iat' => time(),
                'exp' => time() + $expiry,

                'sub' => $account['user_id'],
                'username' => $account['username'],
                'email' => $account['email'],
                'role' => $account['role']
            ];
        // var_dump($payload);
        // exit;
            // encode
            $jwt = JWT::encode($payload, $key, $algo);

            $responseData = [
                "code" => 200,
                "status" => 'OK',
                "message" => 'Login successful.',
                'jwt' => $jwt
            ];
        } else {
            $code = 400;
            $responseData = [
                "code" => 400,
                "status" => 'Bad Request',
                "message" => 'Something went wrong.',
                "description" => $errors
            ];
        }

        return $this->renderJson($response, $responseData, $code);
    }

}
