import { ref, onUnmounted, readonly } from "vue";
import { api } from "@/api/client";

export interface SmartPollingOptions {
  pollInterval?: number; // seconds between polls (default: 30)
  maxPollDuration?: number; // max time to poll in seconds (default: 300 = 5 minutes)
  onUpdate?: (newData: any) => void;
  onComplete?: () => void;
}

export function useSmartWeatherPolling() {
  const isPolling = ref(false);
  const isRefreshing = ref(false);

  let pollTimer: NodeJS.Timeout | null = null;
  let maxTimer: NodeJS.Timeout | null = null;

  const clearTimers = () => {
    if (pollTimer) {
      clearInterval(pollTimer);
      pollTimer = null;
    }
    if (maxTimer) {
      clearTimeout(maxTimer);
      maxTimer = null;
    }
  };

  const startSmartPolling = async (
    url: string,
    currentFetchedAt: string,
    options: SmartPollingOptions = {}
  ) => {
    const {
      pollInterval = 30,
      maxPollDuration = 300,
      onUpdate,
      onComplete,
    } = options;

    // Don't start if already polling
    if (isPolling.value) return;

    console.log("Starting smart polling for fresh weather data...");
    isPolling.value = true;
    isRefreshing.value = true;

    let pollCount = 0;
    const maxPolls = Math.ceil(maxPollDuration / pollInterval);

    const checkForUpdates = async () => {
      try {
        pollCount++;
        console.log(`Polling attempt ${pollCount}/${maxPolls}`);

        const response = await api.get(url);
        const newFetchedAt = response.data.fetched_at;

        // Check if we have newer data
        if (
          newFetchedAt &&
          new Date(newFetchedAt) > new Date(currentFetchedAt)
        ) {
          console.log("Fresh weather data received!");

          // Stop polling - we got fresh data
          stopPolling();

          // Notify parent component
          if (onUpdate) {
            onUpdate(response.data);
          }

          return;
        }

        // Stop if we've reached max polls
        if (pollCount >= maxPolls) {
          console.log("Max polling duration reached, stopping...");
          stopPolling();
        }
      } catch (error) {
        console.warn("Error during smart polling:", error);
        // Continue polling on error - network might recover
      }
    };

    // Start polling
    pollTimer = setInterval(checkForUpdates, pollInterval * 1000);

    // Set maximum polling duration
    maxTimer = setTimeout(() => {
      console.log("Smart polling timeout reached");
      stopPolling();
    }, maxPollDuration * 1000);

    // Trigger first check immediately (after a short delay)
    setTimeout(checkForUpdates, 2000);
  };

  const stopPolling = () => {
    if (!isPolling.value) return;

    console.log("Stopping smart polling");
    clearTimers();
    isPolling.value = false;
    isRefreshing.value = false;
  };

  // Cleanup on component unmount
  onUnmounted(() => {
    stopPolling();
  });

  return {
    isPolling: readonly(isPolling),
    isRefreshing: readonly(isRefreshing),
    startSmartPolling,
    stopPolling,
  };
}
