-- Migration: Add counselor_id and specialization to staff_profiles
ALTER TABLE staff_profiles
  ADD COLUMN counselor_id VARCHAR(50) NULL AFTER contact_number,
  ADD COLUMN specialization VARCHAR(100) NULL AFTER counselor_id;
