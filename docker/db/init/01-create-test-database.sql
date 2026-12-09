-- Separate database for integration tests, so they never touch the dev data.
-- PostgreSQL runs this only when it starts on an empty data volume.
CREATE DATABASE hindsight_test OWNER hindsight;
