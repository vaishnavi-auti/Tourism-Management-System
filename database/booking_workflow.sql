ALTER TABLE bookings
    ADD COLUMN status VARCHAR(30) NOT NULL DEFAULT 'pending' AFTER message,
    ADD COLUMN admin_note TEXT DEFAULT NULL AFTER status,
    ADD COLUMN status_updated_at TIMESTAMP NULL DEFAULT NULL AFTER admin_note,
    ADD COLUMN price_per_person DECIMAL(10, 2) DEFAULT NULL AFTER status_updated_at,
    ADD COLUMN total_amount DECIMAL(10, 2) DEFAULT NULL AFTER price_per_person,
    ADD INDEX idx_bookings_status_date (status, travel_date),
    ADD INDEX idx_bookings_user_date (user_id, booking_date);

UPDATE bookings b
LEFT JOIN packages p ON p.package_name = b.package_name
SET b.price_per_person = p.price,
    b.total_amount = p.price * b.persons
WHERE b.price_per_person IS NULL;

CREATE TABLE booking_status_history (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    booking_id INT NOT NULL,
    old_status VARCHAR(30) DEFAULT NULL,
    new_status VARCHAR(30) NOT NULL,
    changed_by ENUM('system', 'customer', 'admin') NOT NULL,
    changed_by_id INT DEFAULT NULL,
    note TEXT DEFAULT NULL,
    changed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_booking_history_booking (booking_id, changed_at),
    CONSTRAINT fk_booking_history_booking
        FOREIGN KEY (booking_id) REFERENCES bookings (id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO booking_status_history (booking_id, old_status, new_status, changed_by, note, changed_at)
SELECT id, NULL, 'pending', 'system', 'Status initialized for an existing booking.', booking_date
FROM bookings;
