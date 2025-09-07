<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\WeatherClient;

class WeatherUserController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $data = request()->validate([
            'per_page' => 'sometimes|integer|min:1|max:50',
        ]);

        $query = User::query()
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->select(['id','name','latitude','longitude'])
            ->orderBy('name')
            ->orderBy('id');

        // Get total count for pagination info
        $total = $query->count();

        $paginated = $query->cursorPaginate($data['per_page'] ?? 20)
            ->through(fn (User $user) => $user->append('weather'));

        // Convert paginated result to array and add total
        $response = $paginated->toArray();
        $response['total'] = $total;
        $response['fetched_at'] = now()->toISOString();

        return response()->json($response);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $user = User::find($id, ['id','name','latitude','longitude']);
        
        if (!$user) {
            return response()->json([
                'error' => 'User not found'
            ], 404);
        }
        
        // Only append weather if user has valid coordinates (not null)
        if (!is_null($user->latitude) && !is_null($user->longitude)) {
            $user->append('weather');
        }
        
        return response()->json([
            'user' => $user,
            'fetched_at' => now()->toISOString()
        ]);
    }
}
