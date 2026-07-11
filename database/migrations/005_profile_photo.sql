-- Migration 005: Add profile_photo column to users table
-- Stores relative path to the user's passport-size profile photo

ALTER TABLE users ADD COLUMN profile_photo VARCHAR(255) DEFAULT NULL AFTER role;
