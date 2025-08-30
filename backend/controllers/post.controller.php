<?php

require_once "models/post.model.php";
require_once "traits/response.controller.trait.php";

class postController
{
    use ResponseTrait;

    //-----> Post request to add data
    static public function postData($table, $data)
    {
        $response = PostModel::postData($table, $data);
        self::fncResponse($response, "postData");
    }

    //-----> Post request to create a user
    public function registerNewUser($table, $data)
    {
        $result = PostModel::registerNewUser($table, $data);
        $result_code = $result['code'] ?? 200;
        unset($result['code']);

        if (isset($result['error'])) {
            return self::fncResponse(null, "registerNewUser", $result_code, $result['message']);
        }

        // Extract the data from the nested structure
        $responseData = $result['data'] ?? $result;

        // Remove any unnecessary nested levels
        if (isset($responseData['success'])) {
            unset($responseData['success']);
        }
        if (isset($responseData['message'])) {
            unset($responseData['message']);
        }

        // Return the response in the desired format
        return self::fncResponse($responseData, "registerNewUser", $result_code, $result['message'] ?? null);
    }

    //-----> Post request to log a user in
    static public function loginUser($table, $data)
    {
        $response = PostModel::loginUser($table, $data);
        if ($response['success'] !== true) {
            self::fncResponse($response['message'], "loginUser", 401);
        } elseif ($response['success'] === true) {
            $userData = (array) $response['data'][0];
            unset($userData['password_user']);
            unset($userData['datecreated_user']);
            unset($userData['dateupdated_user']);
            self::fncResponse($userData, "loginUser", 200);
        }
    }

    //-----> Update user profile (authenticated)
    public function updateUserProfile($table, $data)
    {
        $response = PostModel::updateUserProfile($table, $data);
        if (isset($response['error'])) {
            return self::fncResponse($response['message'], "updateUserProfile", $response['code'] ?? 400);
        }
        return self::fncResponse($response, "updateUserProfile", 200);
    }

    //-----> Change user password (authenticated)
    public function changeUserPassword($table, $data)
    {
        $response = PostModel::changeUserPassword($table, $data);
        if (isset($response['error'])) {
            return self::fncResponse($response['message'], "changeUserPassword", $response['code'] ?? 400);
        }
        return self::fncResponse($response, "changeUserPassword", 200);
    }

    //-----> Email verification
    public function verifyEmail($data)
    {
        $response = PostModel::verifyEmail($data);
        if (isset($response['error'])) {
            return self::fncResponse($response['message'], "verifyEmail", $response['code'] ?? 400);
        }
        return self::fncResponse($response, "verifyEmail", 200);
    }
}