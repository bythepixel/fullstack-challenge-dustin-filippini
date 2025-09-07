<script lang="ts">
import { getUsersWeather } from "@/api/weather";
import UsersWeatherTable from "@/components/UsersWeatherTable.vue";
import WeatherDetailDialog from "@/components/WeatherDetailDialog.vue";
import type { User } from "@/types";

export default {
  components: {
    UsersWeatherTable,
    WeatherDetailDialog,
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
      pollingInterval: null,
      pollingIntervalMs: 600000, // 10 minutes in milliseconds
    };
  },
  async mounted() {
    await this.fetchUsers();
    this.startPolling();
  },
  beforeUnmount() {
    this.stopPolling();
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
        this.updatePaginationState(data);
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
        this.updatePaginationState(data);

        // Update current page number
        if (direction === "next" && this.hasNextPage) {
          this.currentPage++;
        } else if (direction === "prev" && this.hasPrevPage) {
          this.currentPage--;
        }

        console.log("Users array:", this.users);
      } catch (error) {
        this.error = "Failed to fetch users weather data";
        console.error(error);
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
      const newPage = event.page + 1; // PrimeVue uses 0-based indexing

      if (newPage > this.currentPage) {
        // Going forward
        if (this.hasNextPage) {
          await this.fetchPage(this.nextCursor, "next");
        }
      } else if (newPage < this.currentPage) {
        // Going backward
        if (this.hasPrevPage) {
          await this.fetchPage(this.prevCursor, "prev");
        }
      }
    },
    startPolling(): void {
      if (this.pollingInterval) return;
      
      this.pollingInterval = window.setInterval(() => {
        // Only poll if not currently loading to avoid concurrent requests
        if (!this.loading) {
          console.log('Polling for weather updates...');
          this.fetchUsersQuietly();
        }
      }, this.pollingIntervalMs);
      
      console.log(`Weather polling started - interval: ${this.pollingIntervalMs / 1000}s`);
    },
    stopPolling(): void {
      if (this.pollingInterval) {
        clearInterval(this.pollingInterval);
        this.pollingInterval = null;
        console.log('Weather polling stopped');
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
          console.log('Weather data updated via polling');
        }
      } catch (error) {
        console.warn('Polling update failed:', error);
        // Don't set error state for polling failures to avoid disrupting UX
      }
    },
  },
};
</script>

<template>
  <main>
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
      </template>
    </Card>

    <WeatherDetailDialog v-model:visible="dialogVisible" :user="selectedUser" />
  </main>
</template>
