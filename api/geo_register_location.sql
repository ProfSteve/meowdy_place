CREATE OR REPLACE FUNCTION geo.register_location(
  lat DOUBLE PRECISION,
  lon DOUBLE PRECISION
)
RETURNS TABLE (
  status TEXT,
  grid_id TEXT,
  city TEXT,
  grid_size DOUBLE PRECISION
)
AS $$
DECLARE
  grid TEXT;
  exists BOOLEAN;
  city_name TEXT;
  grid_size_val DOUBLE PRECISION;
BEGIN
  grid := meowdy.latlon_to_grid(lat, lon);
  SELECT EXISTS (
    SELECT 1 FROM meowdy.grid_metadata WHERE grid_id = grid
  ) INTO exists;

  IF NOT exists THEN
    -- Determine grid size
    grid_size_val := CASE
      WHEN lat > 40 THEN 0.005
      WHEN lat < 30 THEN 0.01
      ELSE 0.0075
    END;

    -- Insert new grid metadata
    INSERT INTO meowdy.grid_metadata (grid_id, lat, lon, grid_size)
    VALUES (grid, lat, lon, grid_size_val);
  END IF;

  RETURN QUERY SELECT 'success', grid, city_name, grid_size_val;
END;
$$ LANGUAGE plpgsql;