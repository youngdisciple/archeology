<?php

namespace App\Domain\Models;

use App\Domain\Models\BaseModel;
use App\Helpers\Core\AppSettings;
use App\Helpers\Core\PasswordTrait;
use App\Helpers\Core\PDOService;

class UserModel extends BaseModel
{
    use PasswordTrait;

    public function __construct(PDOService $pdo, private AppSettings $app_settings)
    {
        parent::__construct($pdo);
    }

    /**
     * Create a new user of any type
     * @param array $account_info
     * @return int
     */
    //!NEEDS TO BE TESTED WITH CONTROLLER
    public function insertNewAccount(array $account_info): int
    {
        $txt_password = $account_info["password"];
        $hash = $this->cryptPassword($txt_password);
        $account_info["password"] = $hash;
        return $this->insert('ws_users', $account_info);
    }

    /**
     * Lookup a user by email
     * @param string $email
     */
    public function findByEmail(string $email): ?array
    {
        $sql = "SELECT * FROM ws_users WHERE email = :email";
        return $this->fetchSingle($sql, ["email" => $email]);
    }

    /**
     * Lookup a user by username
     * @param string $username
     */
    public function findByUsername(string $username): ?array
    {
        $sql = "SELECT * FROM ws_users WHERE username = :username";
        return $this->fetchSingle($sql, ["username" => $username]);
    }

    /**
     * Check if a user exists by their email
     * @param string $email
     * @return bool
     */
    public function emailExists(string $email): bool
    {
        return !empty($this->findByEmail($email));
    }

    /**
     * Check if a user exists by their email
     * @param string $username
     * @return bool
     */
    public function usernameExists(string $username): bool
    {
        return !empty($this->findByUsername($username));
    }



    /**
     * Login the user by checking credentials from database
     *
     * @param array $args
     * @return array|array{code: int, jwt: string, status: string}
     */
    public function login(array $args): ?array
    {
        $username = $args["username"];
        $account = $this->findByUsername($username);
        if (!$this->isPasswordValid($args["password"], $account["password"]) || empty($account)) {
            return null;
        }
        unset($account["password"]); //to avoid exposing the hashed password in the controller
        return $account;
    }
    //!Exceptions need to be handled in the controller
    //! Use UnauthorizedException
    /*
        //* Generate token
        //* Might be job for controller generate token
        $jwt_settings = $this->app_settings->get("jwt");
        $secret = $jwt_settings["secret"];
        $algo = $jwt_settings["algorithm"];
        $expiry = $jwt_settings["expiry"];
        $payload = [
            'iss' => 'User',
            'aud' => 'users and customers',
            'iat' => time(),
            'exp' => time() + $expiry,
            'sub' => $account["user_id"],
            'email' => $account["email"],
            'user' => $username,
            'role' => $account["role"]
        ];
        $jwt = JWT::encode($payload, $secret, $algo);
        $response_data = [
            "status" => "success",
            "code" => 201,
            "jwt" => $jwt
        ];
        return $response_data;
    }
    */
}
