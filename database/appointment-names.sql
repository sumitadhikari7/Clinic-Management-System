ALTER TABLE appointments
    MODIFY COLUMN patient_id INT DEFAULT NULL,
    ADD COLUMN visitor_name VARCHAR(100) DEFAULT NULL AFTER patient_id;
