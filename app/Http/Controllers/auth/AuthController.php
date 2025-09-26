<?php

namespace App\Http\Controllers\auth;

use App\Models\users\UserAndromeda;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Models\users\User;
//use App\Models\User;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\Fluent\Concerns\Has;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Support\Facades\Validator;

use Symfony\Contracts\Service\Attribute\Required;

class AuthController extends Controller
{
    // use HasApiTokens;

    public function login(Request $request)
    {
        $rules = [
            'user' => 'required|string',
            'password' => 'required|string',
        ];

        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'errors' => $validator->errors()->all(),
            ], 400);
        }

        try {
            $userModel = new User();
            $userLogged = $userModel->findUserforLogin($request->user, $request->password);

            // Generar token con la conexión correcta
            $user = User::find($userLogged['userId']);
            $token = $user->createTokenWithDefaultConnection('auth_token')->plainTextToken;

            // Generar token CSRF
            $csrfToken = csrf_token();

            // Renovar sesión
            session()->regenerate();

            // Devolver respuesta con el token y otros datos
            return response()->json([
                'message' => 'Sesión iniciada',
                'token' => $token,
                'csrfToken' => $csrfToken,
                'user' => $userLogged,
            ])->cookie('XSRF-TOKEN', $csrfToken, 60 * 8);
        } catch (Exception $e) {
            return response()->json([
                'status' => false,
                'errors' => [$e->getMessage()],
            ], $e->getCode() ?: 500);
        }
    }

    public function logout(Request $request)
    {
        // Revoca todos los tokens asociados al usuario, si es necesario
        if ($request->user() && $request->user()->currentAccessToken()) {
            $request->user()->currentAccessToken()->delete();
        }
        // Invalida la sesión actual 
        session()->invalidate();

        // Regenera el token CSRF de la sesión
        session()->regenerateToken();

        // Retorna una respuesta
        return response()->json([
            'message' => 'Logout successful'
        ], 200);
    }
}
