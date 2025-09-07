# Fullstack Challenge

Completed fullstack challenge. Provides a Vue frontend and Laravel API backend to fetch weather data for a set of users. 

## 🚀 Setup Instructions

### Prerequisites
- **Docker & Docker Compose** - For backend services
- **Node.js 18+** - For frontend development
- **Git** - For version control

### 1. Clone and Initial Setup
```bash
git clone git@github.com:dustyf/fullstack-challenge-dustin-filippini.git
cd fullstack-challenge-dustin-filippini
```

### 2. Backend Setup (Laravel API)
```bash
cd api
cp .env.example .env
```

**Configure your `.env` file:**
```bash
# OpenWeatherMap API (required)
OPENWEATHER_API_KEY=your_api_key_here

# Weather API for authentication
WEATHER_API_KEY=your_custom_api_key_here

# Cache settings (optional - defaults provided)
CACHE_DRIVER=redis
QUEUE_CONNECTION=redis
```

**Start services and install dependencies:**
```bash
docker compose up -d
docker exec -it fullstack-challenge-app-1 bash

# Inside the container:
composer install
php artisan key:generate
php artisan migrate
php artisan db:seed
```

### 3. Frontend Setup (Vue.js)
```bash
cd ../frontend
npm install
cp .env.example .env
```

**Configure frontend `.env`:**
```env
VITE_API_BASE_URL=http://localhost/api
VITE_WEATHER_API_KEY=your_custom_api_key_here
```

**Start development server:**
```bash
npm run dev
```

### 4. Access the Application
- **Frontend**: http://localhost:5173
- **Backend API**: http://localhost/api

### 🔧 Configuration Notes

**OpenWeatherMap API Key:**
1. Sign up at https://openweathermap.org/api
2. Get your free API key
3. Add to both backend `.env` and frontend `.env`

**Custom Weather API Key:**
- This is for API authentication between frontend and backend
- Can be any secure string (e.g., `weather-api-key-12345`)
- Must match in both backend and frontend `.env` files

---

## API Endpoints

All API endpoints require authentication via API key provided in either:
- Header: `X-API-Key: your_api_key_here`
- Query parameter: `?api_key=your_api_key_here`

### GET /api/users

Returns a paginated list of users with their current weather data.

**Parameters:**
- `per_page` (optional) - Number of results per page (1-50, default: 20)

**Response:**
```json
{
  "data": [
    {
      "id": 1,
      "name": "John Doe",
      "latitude": 40.7128,
      "longitude": -74.0060,
      "weather": {
        "lat": 40.7128,
        "lon": -74.0060,
        "location": "New York",
        "country": "US",
        "temp": 22.5,
        "weather_id": 800,
        "weather_main": "Clear",
        "weather_description": "clear sky",
        "weather_icon": "01d",
        "feels_like": 24.2,
        "pressure": 1013,
        "humidity": 60,
        "visibility": 10000,
        "wind_speed": 5.1,
        "wind_deg": 230,
        "wind_gust": 7.2,
        "cloudiness": 0,
        "sunrise": 1640959680,
        "sunset": 1640993280,
        "time": 1640995200,
        "timezone": -18000,
        "error": null
      }
    }
  ],
  "links": {
    "first": "http://localhost/api/users?cursor=...",
    "last": null,
    "prev": null,
    "next": "http://localhost/api/users?cursor=..."
  },
  "meta": {
    "path": "http://localhost/api/users",
    "per_page": 20,
    "next_cursor": "...",
    "prev_cursor": null
  },
  "total": 20,
  "fetched_at": "2024-01-01T12:00:00.000000Z"
}
```

### GET /api/users/{id}

Returns detailed weather information for a specific user.

**Parameters:**
- `id` (required) - User ID

**Response:**
```json
{
  "user": {
    "id": 1,
    "name": "John Doe",
    "latitude": 40.7128,
    "longitude": -74.0060,
    "weather": {
      "lat": 40.7128,
      "lon": -74.0060,
      "location": "New York",
      "country": "US",
      "temp": 22.5,
      "weather_id": 800,
      "weather_main": "Clear",
      "weather_description": "clear sky",
      "weather_icon": "01d",
      "feels_like": 24.2,
      "pressure": 1013,
      "humidity": 60,
      "visibility": 10000,
      "wind_speed": 5.1,
      "wind_deg": 230,
      "wind_gust": 7.2,
      "cloudiness": 0,
      "sunrise": 1640959680,
      "sunset": 1640993280,
      "time": 1640995200,
      "timezone": -18000,
      "error": null
    }
  },
  "fetched_at": "2024-01-01T12:00:00.000000Z"
}
```

### Error Responses

**401 Unauthorized - Missing API Key:**
```json
{
  "error": "API key required",
  "message": "Please provide an API key via X-API-Key header or api_key query parameter"
}
```

**401 Unauthorized - Invalid API Key:**
```json
{
  "error": "Invalid API key",
  "message": "The provided API key is not valid"
}
```

**404 Not Found - User Not Found:**
```json
{
  "error": "User not found"
}
```

**422 Validation Error:**
```json
{
  "message": "The per page field must be between 1 and 50.",
  "errors": {
    "per_page": ["The per page field must be between 1 and 50."]
  }
}
```

### Usage Examples

**cURL:**
```bash
# Get all users with weather data
curl -H "X-API-Key: your_api_key_here" http://localhost/api/users

# Get specific user
curl -H "X-API-Key: your_api_key_here" http://localhost/api/users/1

# Using query parameter authentication
curl "http://localhost/api/users?api_key=your_api_key_here"

# Pagination
curl -H "X-API-Key: your_api_key_here" "http://localhost/api/users?per_page=10"
```

**JavaScript (Axios):**
```javascript
const apiClient = axios.create({
  baseURL: 'http://localhost/api',
  headers: {
    'X-API-Key': 'your_api_key_here'
  }
});

// Get all users
const users = await apiClient.get('/users');

// Get specific user
const user = await apiClient.get('/users/1');
```


---

# Challenge Instructions

## Goal
Using Laravel and Vue.js, create an application which shows the weather for a set of users to demonstrate your coding chops.

## Acceptance Criteria
Instructions are purposely left somewhat open-ended to allow the developer to make some of their own decisions on implementation and design. We have provided some initial scaffolding structure/examples, however feel free to make it your own and remove anything unnecessary.

1. Fork this repo and work off of your forked version.
2. Chose your own weather API, such as:
   - https://openweathermap.org/api
   - https://www.weather.gov/documentation/services-web-api
3. Show a list of users and their current weather.
   - Use the twenty randomized users generated from the seeder process, each having their own unique location (longitude and latitude).
   - The current weather conditions shown here should be no older than 1 hour.
4. Clicking a user should open a modal or screen, which shows that user's detailed weather report.
   - The current weather conditions shown here should be no older than 1 hour.
5. Internal API request(s) to retrieve weather data should take no longer than 500ms.
   - Consider that external APIs could and will take longer than this from time to time and should be accounted for.
6. The availability of external APIs is not guaranteed and should not cause the page to crash.

As you complete this challenge, please add comments or TODOs in your code to highlight any improvements or additional functionality you would have implemented if you had more time. This could include things like performance optimizations, additional test coverage, refactoring opportunities, or feature enhancements.

This helps us understand your thought process, prioritization, and awareness of best practices.

Once completed:
1. Open a PR to merge the branch you did your work on into the `main` branch so our team can provide code review comments.
2. Send a link of your repository to the interviewer and let them know how long the exercise took.

## Things to consider
- Redis is available (Docker service) if you wish to use it.
- Queues, workers, websockets could be useful.
- Feel free to use a frontend UI library such as PrimeVue, Vuetify, Bootstrap, Tailwind, etc. 
- Include anything else you desire to show off your coding chops!

## What we are looking for
- Attention to detail
- Testability
- Best practices
- Design patterns
- This is not a designer test so the frontend does not have to look "good," but of course bonus points if you can make it look appealing.

## To run the local dev environment

### API
- Navigate to `/api` folder
- Ensure version docker installed is active on host
- Copy .env.example: `cp .env.example .env`
- Start docker containers `docker compose up` (add `-d` to run detached)
- Connect to container to run commands: `docker exec -it fullstack-challenge-app-1 bash`
  - Make sure you are in the `/var/www/html` path
  - Install php dependencies: `composer install`
  - Setup app key: `php artisan key:generate`
  - Migrate database: `php artisan migrate` 
  - Seed database: `php artisan db:seed`
  - Run tests: `php artisan test`
- Visit api: `http://localhost`

### Frontend
- Navigate to `/frontend` folder
- Ensure nodejs v18 is active on host
- Install javascript dependencies: `npm install`
- Run frontend: `npm run dev`
- Visit frontend: `http://localhost:5173`
