<?php

namespace App\Models;

use App\Services\WeatherClient;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'latitude',
        'longitude',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'latitude' => 'float',
        'longitude' => 'float',
    ];

    /**
     * Return the weather for the user as an attribute.
     *
     * @return Attribute
     */
    protected function weather(): Attribute
    {
        return Attribute::make(
            get: function (mixed $value) {
                return $this->getWeather($this);
            },
        );
    }

    /**
     * Get weather for user
     *
     * @param User $user
     * @return \App\Data\CurrentWeatherData
     */
    private function getWeather(User $user): \App\Data\CurrentWeatherData
    {
        return app(WeatherClient::class)->getCurrentByLatLon($user->latitude, $user->longitude);
    }
}
