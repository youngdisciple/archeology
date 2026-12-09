<?php

namespace App\Controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use App\Domain\Models\UserModel;
use App\Helpers\Core\AppSettings;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use DateTime;
use Exception;

class UserController extends BaseController
{
    public function __construct(private UserModel $userModel, private AppSettings $appSettings) {}

    // handle register
    public function handleRegister(Request $request, Response $response) : Response
    {
        $payload = $request->getParsedBody();

        $username = trim($payload['username']);
        $first_name = trim($payload['first_name']);
        $last_name = trim($payload['last_name']);
        $email = trim($payload['email']);
        $password = trim($payload['password']);
        $role = 'general';

        //check if username/email already exists
        $errors = [];
        if (!empty($this->userModel->usernameExists($username)) ){
            $errors[] = "Username already exists";
        }

        if ($this->userModel->findByEmail($email) ){
            $errors[] = "Email already in use";
        }

        $responseData =[];
        $code = 201;

        //prep account_info array for model
        if (empty($errors)){
            $account_info = [
                'username' => $username,
                'first_name' => $first_name,
                'last_name' => $last_name,
                'email' => $email,
                'password' => $password,
                'role' => $role
            ];

            //insert through model
            $this->userModel->insertNewAccount($account_info);

            $responseData = [
                "code" => 201,
                "status" => 'Created',
                "message" => 'Account created successfully!'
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
