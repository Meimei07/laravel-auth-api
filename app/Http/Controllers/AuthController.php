<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Mail\ForgotPasswordEmail;
use App\Mail\SendOtpMail;
use App\Models\Otp;
use App\Models\User;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class AuthController extends Controller
{
    public function register(RegisterRequest $request)
    {
        DB::beginTransaction();
        try {
            $params = $request->validated();

            $user = User::create([
                'name'      => $params['name'],
                'email'     => $params['email'],
                'password'  => bcrypt($params['password']),
            ]);

            $token = $user->createToken($user->email)->plainTextToken;

            DB::commit();

            return response()->json([
                'success' => true,
                'status'  => 200,
                'message' => 'User registered',
                'data'    => [
                    'access_token'  => $token,
                    'token_type'    => 'Bearer',
                ],
            ], 200);

        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Register failed', [
                'message' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'An unexpected error occurred. Please try again.',
            ], 500);
        }
    }

    public function login(LoginRequest $request)
    {
        try {
            $params = $request->validated();
            $user   = User::where('email', $params['email'])->first();

            if(empty($user)) {
                return response()->json([
                    'success' => false,
                    'status'  => 404,
                    'message' => 'User not found.'
                ], 404);
            }

            if(!Hash::check($params['password'], $user->password)) {
                return response()->json([
                    'success' => false,
                    'status'  => 401,
                    'message' => 'Invalid credentials'
                ], 401);
            }

            $token = $user->createToken($user->email)->plainTextToken;

            return response()->json([
                'success' => true,
                'status'  => 200,
                'message' => 'Login successful',
                'data'    => [
                    'access_token'  => $token,
                    'token_type'    => 'Bearer',
                ],
            ]);
        } catch (Exception $e) {
            Log::error('Login failed', [
                'message' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'An unexpected error occurred. Please try again.',
            ], 500);
        }
    }

    public function logout(Request $request)
    {
        $user = $request->user();

        if (!$user)
            return response()->json([
                'success' => false, 
                'status' => 401, 
                'message' => 'Unauthenticated.'
            ], 401);

        DB::beginTransaction();
        try {
            $user->currentAccessToken()->delete();

            DB::commit();

            return response()->json([
                'success' => true, 
                'status' => 200, 
                'message' => 'Logout successful.'
            ]);
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Logout failed', [
                'message' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'An unexpected error occurred. Please try again.',
            ], 500);
        }
    }

    public function me(Request $request)
    {
        $user = $request->user();

        return response()->json([
            'success'   => true,
            'data'      => new UserResource($user),
        ]);
    }

    public function forgetPassword(Request $request)
    {
        $params = $request->validate([
            'email' => 'required|email|exists:users,email',
        ]);

        $user = User::where('email', $params['email'])->first();

        if($user) {
            $otp = random_int(100000, 999999);
            
            Otp::where('email', $user->email)->delete();
            Otp::create([
                'email'      => $user->email,
                'otp_hash'   => Hash::make((string) $otp),
                'expires_at' => now()->addMinutes(10),
            ]);

            Mail::to($user->email)->send(new SendOtpMail($otp));

            return response()->json([
                'success' => true,
                'message' => 'OTP has been sent',
            ]);
        }
    }

    public function verifyOtp(Request $request)
    {
        $params = $request->validate([
            'email' => 'required|email|exists:users,email',
            'otp'   => 'required|digits:6',
        ]);

        $otpRecord = Otp::where('email', $params['email'])
                        ->whereNull('verified_at')
                        ->where('expires_at', '>', now())
                        ->latest('created_at')
                        ->first();

        if (!$otpRecord || !Hash::check($params['otp'], $otpRecord->otp_hash)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid or expired code.',
            ]);
        }

        $otpRecord->update(['verified_at' => now()]);

        return response()->json([
            'success' => true,
            'message' => 'otp verified',
        ]);
    }

    public function resetPassword(Request $request)
    {
        $params = $request->validate([
            'email'     => 'required|email|exists:users,email',
            'otp'       => 'required|digits:6',
            'password'  => 'required|string|min:6|confirmed',
        ]);

        $otpRecord = Otp::where('email', $params['email'])
                        ->whereNotNull('verified_at')
                        ->where('expires_at', '>', now())
                        ->latest('created_at')
                        ->first();

        if(!$otpRecord || !Hash::check($params['otp'], $otpRecord->otp_hash)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid or expired code.',
            ]);
        }

        $user = User::where('email', $params['email'])->first();

        if(Hash::check($params['password'], $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'New password must differ from the current one.',
            ]);
        }

        $user->update(['password' => bcrypt($params['password'])]);
        Otp::where('email', $params['email'])->delete();

        return response()->json([
            'success' => true,
            'message' => 'password reset successfully',
        ]);
    }
}
