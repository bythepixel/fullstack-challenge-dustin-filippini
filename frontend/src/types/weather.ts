/**
 * Weather-related type definitions
 */

export interface WeatherData {
  lat?: number;
  lon?: number;
  location?: string;
  country?: string;
  temp?: number;
  feels_like?: number;
  weather_id?: number;
  weather_main?: string;
  weather_description?: string;
  weather_icon?: string;
  pressure?: number;
  humidity?: number;
  visibility?: number;
  wind_speed?: number;
  wind_deg?: number;
  wind_gust?: number;
  cloudiness?: number;
  sunrise?: number;
  sunset?: number;
  time?: number;
  timezone?: number;
  error?: string;
}

export interface User {
  id: number;
  name: string;
  latitude: number;
  longitude: number;
  weather?: WeatherData;
}

export interface WeatherApiResponse {
  data: User[];
  path: string;
  per_page: number;
  next_cursor: string | null;
  next_page_url: string | null;
  prev_cursor: string | null;
  prev_page_url: string | null;
  total: number;
}

export interface WeatherApiParams {
  per_page?: number;
  cursor?: string;
  include?: string;
}

export interface UserWeatherApiParams {
  include?: string;
}