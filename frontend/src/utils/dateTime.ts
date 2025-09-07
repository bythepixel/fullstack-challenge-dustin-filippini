/**
 * Date and time utility functions
 */

/**
 * Format timestamp to time string with timezone offset
 * @param timestamp - Unix timestamp in seconds
 * @param timezoneOffset - Timezone offset in seconds (optional, if not provided uses viewer's local timezone)
 * @returns Formatted time string (e.g., "2:30 PM")
 */
export function formatTime(timestamp: number, timezoneOffset?: number): string {
  const date = new Date(timestamp * 1000);
  
  // If no timezone offset is provided, use the viewer's local timezone
  if (timezoneOffset === undefined) {
    return date.toLocaleTimeString([], {
      hour: "2-digit",
      minute: "2-digit",
      hour12: true,
    });
  }
  
  // If timezone offset is provided, convert to that specific timezone
  const utc = date.getTime() + date.getTimezoneOffset() * 60000;
  const localTime = new Date(utc + timezoneOffset * 1000);
  
  return localTime.toLocaleTimeString([], {
    hour: "2-digit",
    minute: "2-digit",
    hour12: true,
  });
}

/**
 * Format timestamp to full date and time string with timezone offset
 * @param timestamp - Unix timestamp in seconds
 * @param timezoneOffset - Timezone offset in seconds (optional, if not provided uses viewer's local timezone)
 * @returns Formatted date and time string (e.g., "Jan 15, 2024, 2:30 PM")
 */
export function formatDateTime(timestamp: number, timezoneOffset?: number): string {
  const date = new Date(timestamp * 1000);
  
  // If no timezone offset is provided, use the viewer's local timezone
  if (timezoneOffset === undefined) {
    return date.toLocaleString([], {
      year: "numeric",
      month: "short",
      day: "numeric",
      hour: "2-digit",
      minute: "2-digit",
      hour12: true,
    });
  }
  
  // If timezone offset is provided, convert to that specific timezone
  const utc = date.getTime() + date.getTimezoneOffset() * 60000;
  const localTime = new Date(utc + timezoneOffset * 1000);
  
  return localTime.toLocaleString([], {
    year: "numeric",
    month: "short",
    day: "numeric",
    hour: "2-digit",
    minute: "2-digit",
    hour12: true,
  });
}