<script lang="ts">
import { getUsersWeather } from "@/api/weather";
import UsersWeatherTable from "@/components/UsersWeatherTable.vue";
import WeatherDetailDialog from "@/components/WeatherDetailDialog.vue";
import { useSmartWeatherPolling } from "@/composables/useSmartWeatherPolling";
import type { User } from "@/types";

export default {
  components: {
    UsersWeatherTable,
    WeatherDetailDialog,
  },
  setup() {
    const { isPolling, isRefreshing, startSmartPolling, stopPolling } =
      useSmartWeatherPolling();

    return {
      isPolling,
      isRefreshing,
      startSmartPolling,
      stopPolling,
    };
  },
  data(): {
    users: User[];
    loading: boolean;
    error: string | null;
    dialogVisible: boolean;
    selectedUser: User | null;
    totalUsers: number;
    currentPage: number;
    perPage: number;
    nextCursor: string | null;
    prevCursor: string | null;
    hasNextPage: boolean;
    hasPrevPage: boolean;
    lastFetchedAt: string | null;
    pollingInterval: number | null;
    pollingIntervalMs: number;
  } {
    return {
      users: [],
      loading: false,
      error: null,
      dialogVisible: false,
      selectedUser: null,
      totalUsers: 0,
      currentPage: 1,
      perPage: 5,
      nextCursor: null,
      prevCursor: null,
      hasNextPage: false,
      hasPrevPage: false,
      lastFetchedAt: null,
      pollingInterval: null,
      pollingIntervalMs: 600000, // 10 minutes in milliseconds
    };
  },
  async mounted() {
    await this.fetchUsers();
    this.startOldPolling();
  },
  beforeUnmount() {
    this.stopOldPolling();
  },
  methods: {
    async fetchUsers() {
      this.loading = true;
      this.error = null;
      try {
        const data = await getUsersWeather({
          per_page: this.perPage,
          include: "weather",
        });
        console.log("API Response:", data);
        this.users = data.data || data;
        this.lastFetchedAt = data.fetched_at;
        this.updatePaginationState(data);

        // Check if we might have stale data and start smart polling
        this.checkForStaleDataAndPoll();

        console.log("Users array:", this.users);
      } catch (error) {
        this.error = "Failed to fetch users weather data";
        console.error(error);
      } finally {
        this.loading = false;
      }
    },
    handleShowDetails(userId: number): void {
      // Find the user in the already fetched users array
      this.selectedUser =
        this.users.find((user: User) => user.id === userId) || null;
      this.dialogVisible = true;
    },
    handleUserSelected(userId: number): void {
      // Handle row click if needed
      console.log("User selected:", userId);
    },
    async fetchPage(
      cursor: string | null,
      direction: "next" | "prev" = "next"
    ): Promise<void> {
      this.loading = true;
      this.error = null;
      try {
        const params: any = {
          per_page: this.perPage,
          include: "weather",
        };

        if (cursor) {
          params.cursor = cursor;
        }

        const data = await getUsersWeather(params);
        console.log("API Response:", data);
        this.users = data.data || data;
        this.lastFetchedAt = data.fetched_at;
        this.updatePaginationState(data);

        // Update current page number
        if (direction === "next") {
          this.currentPage++;
        } else if (direction === "prev") {
          this.currentPage--;
        }

        console.log(`Page updated to: ${this.currentPage}`);

        console.log("Users array:", this.users);
      } catch (error) {
        this.error = "Failed to fetch users weather data";
        console.error(error);
      } finally {
        this.loading = false;
      }
    },
    async fetchPageWithoutPageUpdate(
      cursor: string | null,
      direction: "next" | "prev" = "next"
    ): Promise<void> {
      this.loading = true;
      this.error = null;
      try {
        const params: any = {
          per_page: this.perPage,
          include: "weather",
        };

        if (cursor) {
          params.cursor = cursor;
        }

        const data = await getUsersWeather(params);
        console.log("API Response (without page update):", data);
        this.users = data.data || data;
        this.lastFetchedAt = data.fetched_at;
        this.updatePaginationState(data);

        // Don't update currentPage here - it's already updated in handlePageChange
        console.log(`Data fetched for page: ${this.currentPage}`);

        console.log("Users array:", this.users);
      } catch (error) {
        this.error = "Failed to fetch users weather data";
        console.error(error);
        throw error; // Re-throw to allow handlePageChange to revert page
      } finally {
        this.loading = false;
      }
    },
    updatePaginationState(data: any): void {
      // Use the total count from the API response
      this.totalUsers = data.total || 0;

      this.nextCursor = data.next_cursor;
      this.prevCursor = data.prev_cursor;
      this.hasNextPage = !!data.next_cursor;
      this.hasPrevPage = !!data.prev_cursor;
    },
    async handlePageChange(event: any): Promise<void> {
      console.log('Page change event:', event);
      const newPage = event.page + 1; // PrimeVue uses 0-based indexing
      
      console.log(`Changing from page ${this.currentPage} to page ${newPage}`);
      console.log('hasNextPage:', this.hasNextPage, 'hasPrevPage:', this.hasPrevPage);
      console.log('nextCursor:', this.nextCursor, 'prevCursor:', this.prevCursor);

      // Update current page immediately for UI responsiveness
      const oldPage = this.currentPage;
      this.currentPage = newPage;

      try {
        if (newPage > oldPage) {
          // Going forward
          if (this.hasNextPage && this.nextCursor) {
            await this.fetchPageWithoutPageUpdate(this.nextCursor, "next");
          }
        } else if (newPage < oldPage) {
          // Going backward
          if (this.hasPrevPage && this.prevCursor) {
            await this.fetchPageWithoutPageUpdate(this.prevCursor, "prev");
          }
        }
      } catch (error) {
        // Revert page on error
        this.currentPage = oldPage;
        throw error;
      }
    },
    checkForStaleDataAndPoll(): void {
      // Check if any weather data might be stale (older than 10 minutes)
      const hasStaleData = this.users.some((user) => {
        if (!user.weather?.time) return false;
        const weatherAge = Date.now() - user.weather.time * 1000;
        return weatherAge > 10 * 60 * 1000; // 10 minutes in milliseconds
      });

      if (hasStaleData && this.lastFetchedAt) {
        console.log(
          "🔍 Detected potentially stale weather data, starting smart polling..."
        );
        this.startSmartPolling("api/users/weather", this.lastFetchedAt, {
          pollInterval: 30, // 30 seconds
          maxPollDuration: 300, // 5 minutes
          onUpdate: (newData) => {
            console.log("Received fresh data from smart polling");
            this.users = newData.data || newData;
            this.lastFetchedAt = newData.fetched_at;
            this.updatePaginationState(newData);
          },
        });
      }
    },
    startOldPolling(): void {
      if (this.pollingInterval) return;

      this.pollingInterval = window.setInterval(() => {
        // Only poll if not currently loading to avoid concurrent requests
        if (!this.loading) {
          console.log("Polling for weather updates...");
          this.fetchUsersQuietly();
        }
      }, this.pollingIntervalMs);

      console.log(
        `Weather polling started - interval: ${this.pollingIntervalMs / 1000}s`
      );
    },
    stopOldPolling(): void {
      if (this.pollingInterval) {
        clearInterval(this.pollingInterval);
        this.pollingInterval = null;
        console.log("Weather polling stopped");
      }
    },
    async fetchUsersQuietly(): Promise<void> {
      // Fetch without showing loading spinner (for polling)
      const originalLoadingState = this.loading;
      this.error = null;

      try {
        const data = await getUsersWeather({
          per_page: this.perPage,
          include: "weather",
        });

        // Check if we're still on the first page - only update if so
        if (this.currentPage === 1) {
          this.users = data.data || data;
          this.updatePaginationState(data);
          console.log("Weather data updated via polling");
        }
      } catch (error) {
        console.warn("Polling update failed:", error);
        // Don't set error state for polling failures to avoid disrupting UX
      }
    },
  },
};
</script>

<template>
  <main>
    <!-- Refresh Status Banner -->
    <div
      v-if="isRefreshing"
      class="bg-blue-50 border-l-4 border-blue-400 p-4 m-8 mb-4"
    >
      <div class="flex items-center">
        <div class="flex">
          <div class="flex-shrink-0">
            <i class="pi pi-refresh pi-spin text-blue-400"></i>
          </div>
          <div class="ml-3">
            <p class="text-sm text-blue-700">
              Weather data is being refreshed in the background. You'll see
              updated information automatically.
            </p>
          </div>
        </div>
      </div>
    </div>

    <Card class="p-4 m-8">
      <template #content>
        <UsersWeatherTable
          :users="users"
          :loading="loading"
          :total-users="totalUsers"
          :current-page="currentPage"
          :per-page="perPage"
          :has-next-page="hasNextPage"
          :has-prev-page="hasPrevPage"
          @user-selected="handleUserSelected"
          @show-details="handleShowDetails"
          @page-change="handlePageChange"
        />
      </template>
      <template #footer>
        <div v-if="error" class="text-red-500">{{ error }}</div>

        <!-- Smart Polling Status -->
        <div
          v-if="isPolling"
          class="text-xs text-gray-500 mt-2 flex items-center"
        >
          <i class="pi pi-clock mr-1"></i>
          Checking for weather updates...
        </div>
      </template>
    </Card>

    <WeatherDetailDialog v-model:visible="dialogVisible" :user="selectedUser" />
  </main>
</template>
