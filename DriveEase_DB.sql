CREATE DATABASE IF NOT EXISTS DriveEase_DB CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE DriveEase_DB;

CREATE TABLE users (
 id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL,
 email VARCHAR(150) NOT NULL UNIQUE, phone VARCHAR(30) DEFAULT '', address VARCHAR(200) DEFAULT '',
 password_hash VARCHAR(255) NOT NULL, role ENUM('admin','customer') DEFAULT 'customer',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE categories (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) UNIQUE NOT NULL) ENGINE=InnoDB;

CREATE TABLE vehicles (
 id INT AUTO_INCREMENT PRIMARY KEY, category_id INT NOT NULL,
 name VARCHAR(100) NOT NULL, plate VARCHAR(20) UNIQUE NOT NULL,
 model_year INT NOT NULL, fuel VARCHAR(30), transmission VARCHAR(30), seats INT,
 rate INT NOT NULL, color CHAR(7), description VARCHAR(500),
 status ENUM('Active','Maintenance') DEFAULT 'Active',
 FOREIGN KEY(category_id) REFERENCES categories(id)
) ENGINE=InnoDB;


CREATE TABLE bookings (
 id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, vehicle_id INT NOT NULL,
 pickup DATE NOT NULL, due DATE NOT NULL, total BIGINT NOT NULL,
 status ENUM('Pending','Approved','Rejected','Ongoing','Completed','Cancelled') DEFAULT 'Pending',
 returned DATE, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(user_id) REFERENCES users(id), FOREIGN KEY(vehicle_id) REFERENCES vehicles(id),
 INDEX availability(vehicle_id,status,pickup,due)
) ENGINE=InnoDB;


INSERT INTO users(name,email,password_hash,role) VALUES
('Administrator','admin@driveease.test','$2y$12$lPT6TkYDRmq.5MGsiO/WNulebgNH5NOggYGcpvBFfTQ6RTpPXVJvq','admin'),
('Demo Customer','customer@driveease.test','$2y$12$ENwxEGdxmzUL8Ghm8IvRhOnpcgeKljT9tPpzsnFDd9nfKOUHlJTFi','customer');

INSERT INTO categories(name) VALUES ('Compact'),('Sedan'),('SUV');

INSERT INTO vehicles(category_id,name,plate,model_year,fuel,transmission,seats,rate,color,description) VALUES
(1,'Toyota Aqua','CAB-1201',2019,'Hybrid','Automatic',5,8000,'#138c89','A fuel-efficient compact for city trips.'),
(2,'Honda Civic','CBF-9841',2020,'Petrol','Automatic',5,11500,'#4568bc','Comfortable seating for longer drives.'),
(3,'Nissan X-Trail','CAX-2112',2018,'Hybrid','Automatic',7,15000,'#ce6534','Extra room for family holidays.'),
(1,'Suzuki Swift','CAC-4012',2021,'Petrol','Manual',5,7000,'#ab3551','Easy parking and responsive handling.'),
(2,'Toyota Corolla','CBJ-7300',2022,'Hybrid','Automatic',5,12500,'#596274','A quiet cabin for business travel.'),
(3,'Honda Vezel','CBK-1021',2020,'Hybrid','Automatic',5,13000,'#6461ab','A versatile crossover with a roomy boot.');

CREATE TABLE vehicle_photos (
    vehicle_id INT NOT NULL,
    slot TINYINT NOT NULL CHECK (slot BETWEEN 1 AND 3),
    mime VARCHAR(20) NOT NULL,
    image_data MEDIUMBLOB NOT NULL,
    PRIMARY KEY (vehicle_id, slot),
    FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE CASCADE
) ENGINE=InnoDB;
