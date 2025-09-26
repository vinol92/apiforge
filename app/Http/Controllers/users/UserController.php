<?php

namespace App\Http\Controllers\users;

use App\Models\users\User;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class UserController extends Controller
{
    //---------------------------------- STOPSALES 2.0 ----------------------------------

    public function getAllUsersFromAndromeda()
    {

        $users = new User();
        $response = $users->fetchAllUsersFromAndromeda();
        if (!empty($response)) {
            return response()->json($response);
        }
        return response()->json(['message' => 'No se encontraron usuarios.'], 404);
    }

    //-----------------------------------------------------------------------------------

    // public function authenticateUserOFAndromeda($nameUser, $passwordUser)
    // {
    //     $users = new User();
    //     $response = $users->fetchAndromedaUserAuthentication($nameUser, $passwordUser);

    //     return response()->json($response);
    // }

    public function authenticateUser($user, $hashedPassword)
    {
        $userAuthenticated = new User();
        $response = $userAuthenticated->fetchAndromedaUserAuthentication($user, $hashedPassword);

        return response()->json($response);
    }

    public function verifyUserApp(int $user, int $app)
    {
        //  $response = $this->generateResponse(true, $this->validateUserApp($user, $app));
        //return response()->json($response);
    }
}
