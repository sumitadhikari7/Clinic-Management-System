-- Apply to a database installed from the original dump before running the updated app.
SET @clinic_old_sql_mode = @@SESSION.sql_mode;
SET SESSION sql_mode = 'NO_ENGINE_SUBSTITUTION';

ALTER TABLE inventory MODIFY expiry_date DATE DEFAULT NULL;
ALTER TABLE patients MODIFY followup_date DATE DEFAULT NULL;

UPDATE inventory SET expiry_date = NULL WHERE expiry_date = '0000-00-00';
UPDATE patients SET followup_date = NULL WHERE followup_date = '0000-00-00';

SET SESSION sql_mode = @clinic_old_sql_mode;
