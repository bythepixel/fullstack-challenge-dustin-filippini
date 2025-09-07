import { api } from "@/api/client";
import type { WeatherApiParams, UserWeatherApiParams, WeatherApiResponse, User } from '@/types';

export const getUsersWeather = async (params?: WeatherApiParams): Promise<WeatherApiResponse> => {
  const response = await api.get("/api/users/weather", { params });
  return response.data;
};

export const getUserWeather = async (id: number, params?: UserWeatherApiParams): Promise<User> => {
  const response = await api.get(`/api/users/${id}/weather`, { params });
  return response.data;
};
