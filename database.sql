-- Tabel Users: Untuk menyimpan data login mahasiswa/pekerja
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabel Trips: Untuk menyimpan riwayat perjalanan & biaya (Fitur Cost Tracking)
CREATE TABLE trip_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    origin VARCHAR(100) NOT NULL,
    destination VARCHAR(100) NOT NULL,
    distance_km FLOAT NOT NULL,
    total_cost DECIMAL(10, 2) NOT NULL,
    transport_mode VARCHAR(50) DEFAULT 'Mixed',
    trip_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- (Opsional) Insert 1 User Dummy untuk Test Login
-- Username: admin, Password: password123 (nanti di hash, ini buat test aja)
INSERT INTO users (username, email, password) 
VALUES ('admin', 'admin@bintrax.com', 'password123');