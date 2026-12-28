-- Normalized POI schema for grid cells and named locations
SET search_path TO geonotes, public;

CREATE TABLE IF NOT EXISTS grid_cells (
    id SERIAL PRIMARY KEY,
    cell_x INTEGER NOT NULL,
    cell_y INTEGER NOT NULL,
    location_data JSONB,
    CONSTRAINT unique_grid_cell UNIQUE (cell_x, cell_y)
);

CREATE TABLE IF NOT EXISTS named_locations (
    id SERIAL PRIMARY KEY,
    grid_cell_id INTEGER NOT NULL REFERENCES grid_cells(id) ON DELETE CASCADE,
    location_name VARCHAR(255) NOT NULL,
    location_type VARCHAR(100)
);

CREATE INDEX IF NOT EXISTS idx_named_locations_grid_cell_id ON named_locations (grid_cell_id);

-- Example usage:
-- INSERT INTO grid_cells (cell_x, cell_y) VALUES (-229888, 436948)
-- ON CONFLICT (cell_x, cell_y) DO NOTHING;
-- INSERT INTO named_locations (grid_cell_id, location_name, location_type) VALUES
--     ((SELECT id FROM grid_cells WHERE cell_x = -229888 AND cell_y = 436948), 'Penn Station', 'Transit Hub');