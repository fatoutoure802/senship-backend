<?php

namespace App\Auth\Controllers;

use App\Auth\Requests\CreatePinRequest;
use App\Auth\Requests\CreateProfileRequest;
use App\Auth\Requests\LoginPinRequest;
use App\Auth\Requests\StartAuthRequest;
use App\Auth\Requests\VerifyOtpRequest;
use App\Auth\Services\AuthService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class AuthController extends Controller
{
    private $authService;

    public function __construct(AuthService $authService)
    {
        $this->authService = $authService;
    }

    public function start(StartAuthRequest $request): JsonResponse
    {
        $result = $this->authService->startAuth($request->phone);

        return response()->json($result, $result['success'] ? 200 : 400);
    }

    public function verifyOtp(VerifyOtpRequest $request): JsonResponse
    {
        $result = $this->authService->verifyOtp(
            $request->phone,
            $request->otp
        );

        return response()->json($result, $result['success'] ? 200 : 400);
    }

    public function createProfile(CreateProfileRequest $request): JsonResponse
    {
        $result = $this->authService->createProfile(
            $request->phone,
            $request->first_name,
            $request->last_name
        );

        return response()->json($result, $result['success'] ? 200 : 400);
    }

    public function createPin(CreatePinRequest $request): JsonResponse
    {
        $result = $this->authService->createPin(
            $request->phone,
            $request->pin
        );

        return response()->json($result, $result['success'] ? 200 : 400);
    }

    public function loginPin(LoginPinRequest $request): JsonResponse
    {
        $result = $this->authService->loginPin(
            $request->phone,
            $request->pin
        );

        return response()->json($result, $result['success'] ? 200 : 400);
    }
}