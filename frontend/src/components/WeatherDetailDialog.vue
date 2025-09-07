<template>
  <Dialog
    :visible="visible"
    modal
    :header="user ? `Weather Details - ${user.name}` : 'Weather Details'"
    :style="{ width: '40rem' }"
    @update:visible="$emit('update:visible', $event)"
  >
    <div v-if="user" class="weather-detail-content">
      <!-- User Info Section -->
      <div class="mb-4 p-4 border-round surface-border border-1">
        <h4 class="mt-0 mb-2 text-primary">{{ user.name }}</h4>
        <div class="flex align-items-center gap-2 mb-2">
          <i class="pi pi-map-marker text-500"></i>
          <span v-if="user.weather?.location">
            {{ user.weather.location }},
            {{ getCountryName(user.weather.country) }}
          </span>
          <small> ({{ user.latitude }}°, {{ user.longitude }}°) </small>
        </div>
      </div>

      <!-- Weather Info Section -->
      <div v-if="user.weather && !user.weather.error" class="mb-4">
        <!-- Current Weather Display -->
        <div
          class="flex align-items-center gap-3 mb-4 p-4 border-round surface-border border-1"
        >
          <div class="weather-icon-container">
            <img
              :src="`https://openweathermap.org/img/wn/${user.weather.weather_icon}@2x.png`"
              :alt="user.weather.weather_description"
              class="weather-icon"
            />
          </div>
          <div>
            <div class="text-3xl font-bold text-primary">
              {{ Math.round(user.weather.temp) }}°
            </div>
            <div class="text-lg">{{ user.weather.weather_main }}</div>
            <div class="text-500">
              {{ capitalizeFirst(user.weather.weather_description) }}
            </div>
            <div class="text-500">
              Feels like {{ Math.round(user.weather.feels_like) }}°
            </div>
          </div>
        </div>

        <!-- Detailed Weather Grid -->
        <div class="grid">
          <div class="col-6">
            <div class="p-3 border-round surface-border border-1 text-center">
              <i class="pi pi-eye text-primary text-2xl block mb-2"></i>
              <div class="text-500 text-sm">Visibility</div>
              <div class="font-semibold">
                {{ (user.weather.visibility / 1000).toFixed(1) }} km
              </div>
            </div>
          </div>
          <div class="col-6">
            <div class="p-3 border-round surface-border border-1 text-center">
              <i class="pi pi-gauge text-primary text-2xl block mb-2"></i>
              <div class="text-500 text-sm">Pressure</div>
              <div class="font-semibold">{{ user.weather.pressure }} hPa</div>
            </div>
          </div>
          <div class="col-6">
            <div class="p-3 border-round surface-border border-1 text-center">
              <i class="pi pi-percentage text-primary text-2xl block mb-2"></i>
              <div class="text-500 text-sm">Humidity</div>
              <div class="font-semibold">{{ user.weather.humidity }}%</div>
            </div>
          </div>
          <div class="col-6">
            <div class="p-3 border-round surface-border border-1 text-center">
              <i class="pi pi-cloud text-primary text-2xl block mb-2"></i>
              <div class="text-500 text-sm">Cloudiness</div>
              <div class="font-semibold">{{ user.weather.cloudiness }}%</div>
            </div>
          </div>
          <div class="col-6">
            <div class="p-3 border-round surface-border border-1 text-center">
              <i class="pi pi-send text-primary text-2xl block mb-2"></i>
              <div class="text-500 text-sm">Wind Speed</div>
              <div class="font-semibold">{{ user.weather.wind_speed }} m/s</div>
              <div class="text-xs text-500" v-if="user.weather.wind_gust">
                Gusts: {{ user.weather.wind_gust }} m/s
              </div>
            </div>
          </div>
          <div class="col-6">
            <div class="p-3 border-round surface-border border-1 text-center">
              <i class="pi pi-compass text-primary text-2xl block mb-2"></i>
              <div class="text-500 text-sm">Wind Direction</div>
              <div class="font-semibold">
                {{ getWindDirection(user.weather.wind_deg) }}
              </div>
              <div class="text-xs text-500">{{ user.weather.wind_deg }}°</div>
            </div>
          </div>
        </div>

        <!-- Sun Times -->
        <div class="grid mt-3">
          <div class="col-6">
            <div class="p-3 border-round surface-border border-1 text-center">
              <i class="pi pi-sun text-yellow-500 text-2xl block mb-2"></i>
              <div class="text-500 text-sm">Sunrise</div>
              <div class="font-semibold">
                {{ formatTime(user.weather.sunrise, user.weather.timezone) }}
              </div>
            </div>
          </div>
          <div class="col-6">
            <div class="p-3 border-round surface-border border-1 text-center">
              <i class="pi pi-moon text-orange-500 text-2xl block mb-2"></i>
              <div class="text-500 text-sm">Sunset</div>
              <div class="font-semibold">
                {{ formatTime(user.weather.sunset, user.weather.timezone) }}
              </div>
            </div>
          </div>
        </div>

        <!-- Fetch Time Info -->
        <div class="mt-4 p-3 border-round surface-100 border-1">
          <h5 class="mt-0 mb-2">Data Fetched</h5>
          <div class="text-sm">
            <div class="mb-1">
              <strong
                >Local Time ({{
                  user.weather.location || "User Location"
                }}):</strong
              >
              {{ formatDateTime(user.weather.time, user.weather.timezone) }}
            </div>
            <div>
              <strong>Your Local Time:</strong>
              {{ formatDateTime(user.weather.time) }}
            </div>
          </div>
        </div>
      </div>

      <!-- Error State -->
      <div v-else-if="user.weather?.error" class="text-center p-4">
        <i
          class="pi pi-exclamation-triangle text-orange-500 text-4xl block mb-3"
        ></i>
        <h5>Weather Data Unavailable</h5>
        <p class="text-500">{{ user.weather.error }}</p>
      </div>

      <!-- No Weather Data -->
      <div v-else class="text-center p-4">
        <i class="pi pi-clock text-500 text-4xl block mb-3"></i>
        <h5>No Weather Data</h5>
        <p class="text-500">
          Weather information is not available for this user.
        </p>
      </div>
    </div>

    <template #footer>
      <Button
        label="Close"
        severity="secondary"
        @click="$emit('update:visible', false)"
        autofocus
      />
    </template>
  </Dialog>
</template>

<script setup lang="ts">
import { formatTime, formatDateTime } from "@/utils/dateTime";
import { getWindDirection } from "@/utils/weather";
import { getCountryName } from "@/utils/countries";
import { capitalizeFirst } from "@/utils/string";
import type { User, DialogProps } from "@/types";

interface Props extends DialogProps {
  user?: User | null;
}

defineProps<Props>();
defineEmits<{
  "update:visible": [value: boolean];
}>();
</script>

<style scoped>
.weather-icon-container {
  display: flex;
  align-items: center;
  justify-content: center;
  background: rgba(59, 130, 246, 0.15);
  border-radius: 50%;
  width: 96px;
  height: 96px;
}

.weather-icon {
  width: 64px;
  height: 64px;
  object-fit: contain;
}
</style>
