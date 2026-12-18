<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateUserRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    public function addFavouriteMovie(Request $request)
    {
        $user = auth()->user();

        if(!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated',
            ]);
        }

        $params = $request->validate([
            'movie_id' => 'required|integer',
        ]);
        
        DB::beginTransaction();
        try {
            $favourites  = $user->favourite_movie_ids ?? [];

            // if movie_id already exists in $favourites, means remove it from favourite
            // else add movie_id to favourite
            if(in_array($params['movie_id'], $favourites)) {
                $isFavourite = false;
                $favourites  = array_diff($favourites, [$params['movie_id']]);
            }
            else {
                $isFavourite  = true;
                $favourites[] = $params['movie_id'];
            }

            $user->favourite_movie_ids = $favourites;
            $user->save();
            
            DB::commit();
            return response()->json([
                'success' => true,
                'message' => 'Favourite movie added success',
                'data'    => [
                    'is_favourite' => $isFavourite,
                ],
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to add favourite movie',
                'error_details' => $e->getMessage(),
            ]);
        }
    }

    public function update(UpdateUserRequest $request)
    {
        $user = auth()->user();

        if(!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated',
            ]);
        }

        $params = $request->validated();
        
        DB::beginTransaction();
        try {
            if($request->filled('password')) {
                if(Hash::check($params['password'], $user->password)) {
                    throw ValidationException::withMessages([
                        'password' => ['New password must differ from the current one.'],
                    ]);
                } else {
                    $user->password = bcrypt($params['password']);
                }
            }
            $user->name  = $params['name'] ?? $user->name;
            $user->email = $params['email'] ?? $user->email;
            $user->save();
            
            DB::commit();
            return response()->json([
                'success' => true,
                'message' => 'User updated success',
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            if ($e instanceof ValidationException) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to update user',
                    'errors' => $e->errors(),
                ], 422);
            }

            return response()->json([
                'success' => false,
                'message' => 'Failed to update user',
                'error_details' => $e->getMessage(),
            ]);
        }
    }

    public function destroy()
    {
        $user = auth()->user();

        if(!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated',
            ]);
        }

        $user->tokens()->delete();
        $user->delete();

        return response()->json([
            'success' => true,
            'message' => 'user deleted',
        ]);
    }
}
