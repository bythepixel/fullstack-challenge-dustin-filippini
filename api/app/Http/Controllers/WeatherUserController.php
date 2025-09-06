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
        // TODO: Probably put this into a Form Request later
        $data = request()->validate([
            'per_page' => 'sometimes|integer|min:1|max:50',
        ]);

        return User::query()
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->select(['id','name','latitude','longitude'])
            ->orderBy('name')
            ->orderBy('id')
            ->cursorPaginate($data['perPage'] ?? 20)
            ->through(fn (User $user) => $user->append('weather'));
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        return User::find($id, ['id','name','latitude','longitude'])->append('weather');
    }
}
