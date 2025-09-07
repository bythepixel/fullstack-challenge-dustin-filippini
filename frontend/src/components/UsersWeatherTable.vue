<template>
  <div class="users-weather-table">
    <DataTable
      :value="users"
      :loading="loading"
      tableStyle="min-width: 50rem"
      stripedRows
      selectionMode="single"
      dataKey="id"
      :paginator="true"
      :rows="perPage || 5"
      :totalRecords="totalUsers || users.length"
      :lazy="true"
      @page="$emit('page-change', $event)"
      paginatorTemplate="FirstPageLink PrevPageLink PageLinks NextPageLink LastPageLink CurrentPageReport RowsPerPageDropdown"
      currentPageReportTemplate="Showing {first} to {last} of {totalRecords} users"
      :first="((currentPage || 1) - 1) * (perPage || 5)"
      class="p-datatable-sm clickable-rows"
      responsiveLayout="scroll"
      @row-click="(e) => $emit('show-details', e.data.id)"
    >
      <template #header>
        <div
          class="flex flex-wrap align-items-center justify-content-between gap-2"
        >
          <span class="text-xl text-900 font-bold">Users Weather Overview</span>
          <div class="flex align-items-center gap-2">
            <i class="pi pi-users text-primary"></i>
            <span class="text-sm text-500">{{ totalUsers || users.length }} users total</span>
          </div>
        </div>
      </template>

      <Column
        field="name"
        header="User"
        style="min-width: 12rem"
      >
        <template #body="{ data }">
          <div class="flex align-items-center gap-2">
            <div>
              <div class="font-semibold text-900">{{ data.name }}</div>
            </div>
          </div>
        </template>
      </Column>

      <Column header="Location" style="min-width: 14rem">
        <template #body="{ data }">
          <div class="flex align-items-start gap-2">
            <i class="pi pi-map-marker text-primary mt-1"></i>
            <div>
              <div v-if="data.weather?.location" class="font-medium text-900">
                {{ data.weather.location }}
              </div>
              <div v-if="data.weather?.country" class="text-sm text-600 mb-1">
                {{ getCountryName(data.weather.country) }}
              </div>
              <div class="text-xs text-500">
                {{ data.latitude.toFixed(3) }}°,
                {{ data.longitude.toFixed(3) }}°
              </div>
            </div>
          </div>
        </template>
      </Column>

      <Column header="Current Weather" style="min-width: 16rem">
        <template #body="{ data }">
          <div
            v-if="data.weather && !data.weather.error"
            class="weather-display p-3 border-round surface-100 border-1 border-200"
          >
            <div class="flex align-items-center gap-3">
              <div class="weather-icon-container">
                <img
                  :src="`https://openweathermap.org/img/wn/${data.weather.weather_icon}@2x.png`"
                  :alt="data.weather.weather_main + ' weather icon'"
                  class="weather-icon"
                />
              </div>
              <div class="flex-1">
                <div class="flex align-items-center gap-2 mb-1">
                  <span class="temperature text-2xl font-bold text-primary">
                    {{ Math.round(data.weather.temp) }}°
                  </span>
                  <Chip
                    :label="data.weather.weather_main"
                    class="weather-condition"
                    :class="getWeatherChipClass(data.weather.weather_main)"
                  />
                </div>
                <div class="text-sm text-600 mb-1">
                  {{ capitalizeFirst(data.weather.weather_description) }}
                </div>
                <div class="flex align-items-center gap-2 text-xs text-500">
                  <i class="pi pi-thermometer"></i>
                  <span
                    >Feels like {{ Math.round(data.weather.feels_like) }}°</span
                  >
                </div>
              </div>
            </div>
          </div>
          <div
            v-else
            class="text-center p-3 border-round surface-50 border-1 border-200"
          >
            <div class="flex flex-column align-items-center gap-2">
              <i class="pi pi-clock text-400 text-2xl"></i>
              <span class="text-sm text-600">
                {{ data.weather?.error || "Weather data unavailable" }}
              </span>
            </div>
          </div>
        </template>
      </Column>

      <Column header="Actions" style="min-width: 8rem">
        <template #body="{ data }">
          <div class="flex gap-2" @click.stop>
            <Button
              label="Details"
              icon="pi pi-eye"
              size="small"
              severity="info"
              outlined
              @click.stop="$emit('show-details', data.id)"
            />
          </div>
        </template>
      </Column>

      <template #empty>
        <div class="text-center p-4">
          <i class="pi pi-inbox text-400 text-4xl mb-3 block"></i>
          <span class="text-500">No users found.</span>
        </div>
      </template>

      <template #loading>
        <div class="text-center p-4">
          <ProgressSpinner style="width: 50px; height: 50px" strokeWidth="4" />
          <div class="mt-3 text-500">Loading weather data...</div>
        </div>
      </template>
    </DataTable>
  </div>
</template>

<script setup lang="ts">
import type { User, TableProps } from "@/types";
import { getCountryName } from "@/utils/countries";
import { getWeatherChipClass } from "@/utils/weather";
import { capitalizeFirst } from "@/utils/string";

interface Props extends TableProps {
  users: User[];
  totalUsers?: number;
  currentPage?: number;
  perPage?: number;
  hasNextPage?: boolean;
  hasPrevPage?: boolean;
}

defineProps<Props>();
defineEmits<{
  "user-selected": [userId: number];
  "show-details": [userId: number];
  "page-change": [event: any];
}>();
</script>

<style scoped>
.users-weather-table {
  width: 100%;
}

.weather-display {
  transition: all 0.2s ease;
}

.weather-display:hover {
  transform: translateY(-2px);
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
}

.weather-icon {
  width: 48px;
  height: 48px;
  object-fit: contain;
}

.weather-icon-container {
  display: flex;
  align-items: center;
  justify-content: center;
  background: rgba(59, 130, 246, 0.15);
  border-radius: 50%;
  width: 56px;
  height: 56px;
}

.temperature {
  font-family: "Inter", system-ui, sans-serif;
  letter-spacing: -0.02em;
}

/* Weather condition chip styles */
:deep(.weather-chip-sunny) {
  background: linear-gradient(135deg, #ffa726, #ffb74d);
  color: white;
}

:deep(.weather-chip-cloudy) {
  background: linear-gradient(135deg, #90a4ae, #b0bec5);
  color: white;
}

:deep(.weather-chip-rain) {
  background: linear-gradient(135deg, #42a5f5, #64b5f6);
  color: white;
}

:deep(.weather-chip-snow) {
  background: linear-gradient(135deg, #e1f5fe, #b3e5fc);
  color: #0277bd;
}

:deep(.weather-chip-storm) {
  background: linear-gradient(135deg, #5d4037, #6d4c41);
  color: white;
}

:deep(.weather-chip-default) {
  background: linear-gradient(135deg, #78909c, #90a4ae);
  color: white;
}

/* Clickable rows styling */
:deep(.clickable-rows .p-datatable-tbody > tr) {
  cursor: pointer;
  transition: all 0.2s ease;
}

:deep(.clickable-rows .p-datatable-tbody > tr:hover) {
  background: var(--primary-50) !important;
  transform: scale(1.005);
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
}

/* Visual indicator that row is clickable */
:deep(.clickable-rows .p-datatable-tbody > tr::after) {
  content: "";
  position: absolute;
  right: 0;
  top: 50%;
  transform: translateY(-50%);
  width: 4px;
  height: 20px;
  background: var(--primary-color);
  opacity: 0;
  transition: opacity 0.2s ease;
  border-radius: 2px 0 0 2px;
}

:deep(.clickable-rows .p-datatable-tbody > tr:hover::after) {
  opacity: 0.6;
}

/* Custom DataTable enhancements */
:deep(.p-datatable .p-datatable-thead > tr > th) {
  background: linear-gradient(135deg, var(--surface-50), var(--surface-100));
  border-bottom: 2px solid var(--primary-color);
  font-weight: 600;
  font-size: 0.9rem;
  text-transform: uppercase;
  letter-spacing: 0.05em;
}

:deep(.p-datatable .p-datatable-tbody > tr > td) {
  padding: 1rem;
  vertical-align: middle;
  position: relative;
}

/* Responsive adjustments */
@media (max-width: 768px) {
  .weather-display {
    padding: 0.75rem;
  }

  .weather-icon-container {
    width: 40px;
    height: 40px;
  }

  .weather-icon {
    width: 32px;
    height: 32px;
  }

  .temperature {
    font-size: 1.25rem;
  }
}
</style>
