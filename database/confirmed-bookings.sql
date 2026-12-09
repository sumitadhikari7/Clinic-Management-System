ALTER TABLE appointments
    ADD COLUMN booking_slot_id INT UNSIGNED DEFAULT NULL,
    ADD COLUMN booking_request_revision INT UNSIGNED DEFAULT NULL,
    ADD COLUMN booking_phone VARCHAR(24) DEFAULT NULL,
    ADD UNIQUE KEY uq_appointment_booking_request (booking_slot_id, booking_request_revision);

CREATE TABLE IF NOT EXISTS booking_updates (
    id TINYINT UNSIGNED NOT NULL PRIMARY KEY,
    revision BIGINT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO booking_updates (id) VALUES (1) ON DUPLICATE KEY UPDATE id = VALUES(id);

START TRANSACTION;
INSERT INTO appointments (
    patient_id, visitor_name, doctor, appointment_date, appointment_time, status,
    booking_slot_id, booking_request_revision, booking_phone
)
SELECT NULL, guest_name, NULL, DATE(starts_at), TIME(starts_at), 'scheduled', slot_id, revision, guest_phone
FROM booking_slots
WHERE guest_status = 'confirmed';

UPDATE booking_slots
SET guest_status = NULL, guest_name = NULL, guest_phone = NULL, revision = revision + 1
WHERE guest_status = 'confirmed';
UPDATE booking_updates SET revision = revision + 1 WHERE id = 1;
COMMIT;
