<?php

namespace App\Http\Controllers\API;

use Illuminate\Http\Request;
use App\Http\Controllers\API\BaseController as BaseController;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Validator;
use Illuminate\Support\Facades\DB;

class LoginController extends BaseController
{
    /**
     * Login api
     *
     * @return \Illuminate\Http\Response
     */
    public function login(Request $request)
    {
        // an empty password must never be tried (accounts saved with a blank password would match it)
        $validator = Validator::make($request->all(), [
            'email' => 'required|string|email',
            'password' => 'required|string',
        ]);
        if ($validator->fails()) {
            return $this->sendError('Validation error.', ['error' => 'A valid email and a password are required.'], 422);
        }
        $credentials = $validator->validated();

        if (Auth::attempt(['email' => $credentials['email'], 'password' => $credentials['password']])) {
            $user = Auth::user();
            if (!$user->isActive()) {
                Auth::logout();
                return $this->sendError('Unauthorised.', ['error' => 'Your account is disabled.'], 403);
            }
            // Results
            $success['user_id']  =  $user->id;
            $success['name']     =  $user->name;
            $success['email']    =  $user->email;
            $success['profile_pic']  =  $user->profile_pic;
            $success['role_id']  =  $user->role_id;
            $success['office_id'] =  $user->office_id;
            $success['token']    =  $user->createToken('Login')->accessToken;
            return $this->sendResponse($success, 'User login successfully.');
        } else {
            return $this->sendError('Unauthorised.', ['error' => 'User login failed.'], 401);
        }
    }
}
