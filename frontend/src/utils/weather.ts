/**
 * Weather utility functions
 */

/**
 * Convert wind direction degrees to compass direction
 * @param degrees - Wind direction in degrees (0-360)
 * @returns Compass direction string (e.g., "N", "NE", "SW", etc.)
 */
export function getWindDirection(degrees: number): string {
  const directions = [
    "N", "NNE", "NE", "ENE",
    "E", "ESE", "SE", "SSE",
    "S", "SSW", "SW", "WSW",
    "W", "WNW", "NW", "NNW",
  ];
  
  const index = Math.round(degrees / 22.5) % 16;
  return directions[index];
}

/**
 * Convert temperature from one unit to another
 * @param temp - Temperature value
 * @param from - Source unit ("C", "F", "K")
 * @param to - Target unit ("C", "F", "K")
 * @returns Converted temperature
 */
export function convertTemperature(temp: number, from: string, to: string): number {
  // Convert to Celsius first
  let celsius: number;
  switch (from.toLowerCase()) {
    case "f":
      celsius = (temp - 32) * 5/9;
      break;
    case "k":
      celsius = temp - 273.15;
      break;
    case "c":
    default:
      celsius = temp;
      break;
  }
  
  // Convert from Celsius to target unit
  switch (to.toLowerCase()) {
    case "f":
      return (celsius * 9/5) + 32;
    case "k":
      return celsius + 273.15;
    case "c":
    default:
      return celsius;
  }
}

/**
 * Convert wind speed from one unit to another
 * @param speed - Wind speed value
 * @param from - Source unit ("ms", "kmh", "mph", "knots")
 * @param to - Target unit ("ms", "kmh", "mph", "knots")
 * @returns Converted wind speed
 */
export function convertWindSpeed(speed: number, from: string, to: string): number {
  // Convert to m/s first
  let ms: number;
  switch (from.toLowerCase()) {
    case "kmh":
    case "km/h":
      ms = speed / 3.6;
      break;
    case "mph":
      ms = speed * 0.44704;
      break;
    case "knots":
      ms = speed * 0.514444;
      break;
    case "ms":
    case "m/s":
    default:
      ms = speed;
      break;
  }
  
  // Convert from m/s to target unit
  switch (to.toLowerCase()) {
    case "kmh":
    case "km/h":
      return ms * 3.6;
    case "mph":
      return ms / 0.44704;
    case "knots":
      return ms / 0.514444;
    case "ms":
    case "m/s":
    default:
      return ms;
  }
}

/**
 * Get CSS class name for weather condition chips based on weather condition
 * @param condition - Weather condition string (e.g., "Rain", "Clear", "Clouds")
 * @returns CSS class name for styling the weather chip
 */
export function getWeatherChipClass(condition: string): string {
  const lowerCondition = condition?.toLowerCase() || "";

  if (lowerCondition.includes("rain") || lowerCondition.includes("drizzle")) {
    return "weather-chip-rain";
  }
  if (lowerCondition.includes("cloud")) {
    return "weather-chip-cloudy";
  }
  if (lowerCondition.includes("clear") || lowerCondition.includes("sun")) {
    return "weather-chip-sunny";
  }
  if (lowerCondition.includes("snow")) {
    return "weather-chip-snow";
  }
  if (lowerCondition.includes("thunder") || lowerCondition.includes("storm")) {
    return "weather-chip-storm";
  }
  return "weather-chip-default";
}