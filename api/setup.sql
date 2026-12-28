-- Create schema (lowercase to match PHP queries)
CREATE SCHEMA IF NOT EXISTS geonotes;

-- Use the schema
SET search_path TO geonotes, public;

-- Users table
CREATE TABLE IF NOT EXISTS users (
  id SERIAL PRIMARY KEY,
  username TEXT UNIQUE NOT NULL,
  password_hash TEXT NOT NULL,
  display_name_public TEXT,
  display_name_private TEXT,
  email TEXT,
  created_at TIMESTAMP DEFAULT NOW()
);

-- Channels table
CREATE TABLE IF NOT EXISTS channels (
  id SERIAL PRIMARY KEY,
  name TEXT UNIQUE NOT NULL,
  is_public BOOLEAN DEFAULT TRUE,
  requires_auth BOOLEAN DEFAULT FALSE,
  created_by INTEGER REFERENCES users(id) ON DELETE SET NULL,
  created_at TIMESTAMP DEFAULT NOW()
);

-- Channel membership (for logged-in users)
CREATE TABLE IF NOT EXISTS channel_members (
  user_id INTEGER REFERENCES users(id) ON DELETE CASCADE,
  channel_id INTEGER REFERENCES channels(id) ON DELETE CASCADE,
  PRIMARY KEY (user_id, channel_id)
);

-- Messages table
CREATE TABLE IF NOT EXISTS messages (
  id SERIAL PRIMARY KEY,
  user_id INTEGER REFERENCES users(id) ON DELETE SET NULL,
  content TEXT NOT NULL,
  latitude DOUBLE PRECISION,
  longitude DOUBLE PRECISION,
  grid_x INTEGER,
  grid_y INTEGER,
  channel_id INTEGER REFERENCES channels(id) ON DELETE CASCADE,
  expires_at TIMESTAMP,
  created_at TIMESTAMP DEFAULT NOW()
);

-- Plus Code location cache
CREATE TABLE IF NOT EXISTS location_cache (
  id SERIAL PRIMARY KEY,
  lat DOUBLE PRECISION NOT NULL,
  lon DOUBLE PRECISION NOT NULL,
  plus_code TEXT NOT NULL,
  created_at TIMESTAMP DEFAULT NOW(),
  CONSTRAINT unique_location_cache_lat_lon UNIQUE (lat, lon)
);

-- Grid cells with cached reverse-geocode metadata
CREATE TABLE IF NOT EXISTS grid_cells (
  id SERIAL PRIMARY KEY,
  cell_x INTEGER NOT NULL,
  cell_y INTEGER NOT NULL,
  location_data JSONB,
  CONSTRAINT unique_grid_cell UNIQUE (cell_x, cell_y)
);

-- Named locations (Points of Interest) per grid cell
CREATE TABLE IF NOT EXISTS named_locations (
  id SERIAL PRIMARY KEY,
  grid_cell_id INTEGER NOT NULL REFERENCES grid_cells(id) ON DELETE CASCADE,
  location_name VARCHAR(255) NOT NULL,
  location_type VARCHAR(100)
);

-- Indexes for performance
CREATE INDEX IF NOT EXISTS idx_messages_channel_id ON messages(channel_id);
CREATE INDEX IF NOT EXISTS idx_messages_expires_at ON messages(expires_at);
CREATE INDEX IF NOT EXISTS idx_messages_grid ON messages(grid_x, grid_y);
CREATE INDEX IF NOT EXISTS idx_named_locations_grid_cell_id ON named_locations(grid_cell_id);