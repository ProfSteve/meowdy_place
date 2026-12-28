# Meowdy Place

A location-based ephemeral civic grid chat application. Users post short-lived messages (15-minute expiration) scoped to 300m × 300m geographic grid cells and local channels, with Plus Code tagging and OpenStreetMap Nominatim reverse geocoding.

## Setup

1. **Database (PostgreSQL):**
   ```bash
   psql -U postgres -f api/setup.sql
   ```

2. **Environment configuration:**
   Copy `.env.example` to `.env` and fill in your PostgreSQL credentials:
   ```bash
   cp .env.example .env
   ```

3. **Run locally (PHP built-in server or Apache/Nginx):**
   ```bash
   php -S localhost:8080
   ```
   *(Note: Browser geolocation requires `localhost` or HTTPS.)*

4. **Optional cron job for expired message cleanup:**
   ```cron
   */5 * * * * /usr/bin/php /path/to/meowdy_place/cleanup_expired.php
   ```

## PWA Support

Meowdy Place includes a Web App Manifest (`manifest.webmanifest`), app icons (`icons/`), offline fallback (`offline.html`), and a Service Worker (`sw.js`) for app-shell caching and home-screen installation over HTTPS (or `localhost`).
