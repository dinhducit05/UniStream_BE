<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\ResponseAPI;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;

class AuthController extends Controller
{
    const GOOGLE_API_AUTH = 'https://www.googleapis.com/oauth2/v3/userinfo';

    private ResponseAPI $responseAPI;

    public function __construct()
    {
        $this->responseAPI = new ResponseAPI();
    }

    public function login(Request $request)
    {
        $accessToken = $request->input('access_token');

        // Call Google API get info of use using google token.
        $response = Http::withHeaders([
            'Authorization' => "Bearer $accessToken",
        ])->get(self::GOOGLE_API_AUTH);

        if ($response->failed()) {
            return $this->responseAPI->UnAuthorization();
        }
        $googleUser = $response->json();
        // Check user in database.
        $user = User::where('email', $googleUser['email'])
            ->first();

        //Insert new user.
        if (empty($user)) {
            $newUser = new User();
            $newUser->name = $googleUser['name'];
            $newUser->email = $googleUser['email'];
            $newUser->avatar = $googleUser['picture'];
            $newUser->save();
            $user = $newUser;
        }

        // Create new session and UniStream access token.
        Auth::login($user);
        $success = $user->createToken($user->id);
        $success->user_info = $user;

        return $this->responseAPI->success($success);
    }

    /**
     * Controller logout method.
     */
    public function logout(Request $request)
    {
        Auth::logout();
        return $this->responseAPI->success();
    }
}
