# Meowdy Place

A location-based ephemeral civic grid chat PWA. Users post short-lived messages (15-minute expiration) scoped to 300m × 300m geographic grid cells and local channels, with a live Google Maps view, nearby Points of Interest (POIs), Plus Code tagging, and on-demand refresh controls.

## Setup

1. **Install frontend Maps loader dependency:**
   ```bash
   npm install
   ```

2. **Database (PostgreSQL):**
   ```bash
   psql -U postgres -f api/setup.sql
   ```

3. **Environment configuration:**
   Copy `.env.example` to `.env` and fill in your PostgreSQL and Google Maps Platform credentials (`GOOGLE_MAPS_CLIENT_KEY` for browser rendering and `GOOGLE_MAPS_API_KEY` for the server-side Places API proxy):
   ```bash
   cp .env.example .env
   ```

4. **Run locally (PHP built-in server or Apache/Nginx):**
   ```bash
   php -S localhost:8080
   ```
   *(Note: Browser geolocation and PWA Service Workers require `localhost` or HTTPS.)*

5. **Automatic message expiration:**
   Expired messages (`expires_at <= NOW()`) are automatically pruned on message read/write requests via `api/prune.php` (no cron job required). `cleanup_expired.php` remains available for manual CLI cleanup if needed.

## PWA Support

Meowdy Place includes a Web App Manifest (`manifest.webmanifest`), app icons (`icons/`), offline fallback (`offline.html`), and a Service Worker (`sw.js`) for app-shell caching and home-screen installation over HTTPS (or `localhost`).
