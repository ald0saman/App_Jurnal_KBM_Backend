<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Validator;

class UserController extends Controller
{
    public function __construct() 
    {
        $this->middleware("auth:sanctum", ["except" => ["login", "register"]]);
    }

    public function register(Request $request, User $user) 
    {
        $validator = Validator::make($request->all(), [
            "nip" => "required|numeric|min:18|unique:users",
            "password" => "required|string|min:8",
        ]);

        if ($validator->fails()) return response()->json([
            "message" => "Invalid field",
            "errors" => $validator->errors(),
        ], 422);

        $user = User::create([
            "nip" => $request->nip,
            "password" => bcrypt($request->password),
        ]);
        $accessToken = $user->createToken("accessToken")->plainTextToken;

        return response()->json([
            "message" => "User sign up successfully.",
            "data" => $user,
            "accessToken" => $accessToken,
        ]);
    }

    public function login(Request $request, User $user) 
    {
        $validator = Validator::make($request->all(), [
            "nip" => "required|numeric|min:18",
            "password" => "required|string|min:5",
        ]);

        if ($validator->fails()) return response()->json([
            "message" => "Invalid field",
            "errors" => $validator->errors(),
        ], 422);

        if (!Auth::attempt($request->only("nip", "password"))) return response()->json(["message" => "Incorrect nip or password"], 401);

        $user = User::where("nip", $request->nip)->first();
        $accessToken = $user->createToken("accessToken")->plainTextToken;

        return response()->json([
            "message" => "User sign in successfully.",
            "data" => $user,
            "accessToken" => $accessToken,
        ]);
    }

    public function logout(Request $request, User $user) 
    {
        $request->user()->currentAccessToken("accessToken")->delete();
        return response()->json(["message" => "User sign out successfully."]);
    }

    public function update(Request $request, User $user, Int $nip) 
    {
        $validator = Validator::make($request->all(), [
            "foto_profil" => "nullable|image|mimes:jpeg,jpg,png|max:2048",
            "nama" => "nullable|string|min:3|max:50|regex:/^[A-Za-z\s.,'-]+$/",
            "mata_pelajaran" => "nullable|string|min:3|max:50|regex:/^[A-Za-z\s.,'-]+$/",
            "sekolah" => "nullable|string|min:3|max:50|regex:/^[A-Za-z0-9\s.,'-]+$/",
        ]);

        if ($validator->fails()) return response()->json([
            "message" => "Invalid field",
            "errors" => $validator->errors(),
        ], 422);

        $user = User::where("nip", $nip)->first();
        if (!$user) return response()->json(["message" => "User (NIP: $nip) not found!"], 404);

        $userUpdate = [];

        if ($request->hasFile('foto_profil')) 
        {
            $file = $request->file('foto_profil');
            $extension = $file->getClientOriginalExtension();
            $fileName = date('Ymd') . '_' . uniqid() . '.' . $extension;
            $file->storeAs('profile-picture', $fileName);

            $userUpdate["foto_profil"] = $fileName;
        }
        if ($request->filled("nama")) $userUpdate["nama"] = $request->nama;
        if ($request->filled("mata_pelajaran")) $userUpdate["mata_pelajaran"] = $request->mata_pelajaran;
        if ($request->filled("sekolah")) $userUpdate["sekolah"] = $request->sekolah;

        $user->update($userUpdate);

        return response()->json([
            "message" => "User successfully updated.",
            "data" => $user,
        ]);
    }
}
