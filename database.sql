CREATE DATABASE IF NOT EXISTS skybooking_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE skybooking_db;

-- 1. Bảng người dùng (Khách hàng & Quản trị viên)
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('user', 'admin') DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 2. Bảng hãng hàng không
CREATE TABLE airlines (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    code VARCHAR(10) NOT NULL,
    logo_color VARCHAR(20) DEFAULT '#0194F3'
);

-- 3. Bảng chuyến bay (Trong nước & Quốc tế)
CREATE TABLE flights (
    id INT AUTO_INCREMENT PRIMARY KEY,
    flight_code VARCHAR(20) NOT NULL,
    airline_id INT NOT NULL,
    flight_type ENUM('domestic', 'international') NOT NULL DEFAULT 'domestic',
    origin VARCHAR(100) NOT NULL,
    origin_code VARCHAR(10) NOT NULL,
    destination VARCHAR(100) NOT NULL,
    destination_code VARCHAR(10) NOT NULL,
    departure_time DATETIME NOT NULL,
    arrival_time DATETIME NOT NULL,
    base_price DECIMAL(12, 0) NOT NULL,
    seats_available INT DEFAULT 50,
    aircraft VARCHAR(50) DEFAULT 'Airbus A321',
    FOREIGN KEY (airline_id) REFERENCES airlines(id) ON DELETE CASCADE
);

-- 4. Bảng đơn đặt vé
CREATE TABLE bookings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    booking_code VARCHAR(15) NOT NULL UNIQUE,
    flight_id INT NOT NULL,
    passenger_name VARCHAR(100) NOT NULL,
    passenger_email VARCHAR(100) NOT NULL,
    passenger_phone VARCHAR(20) NOT NULL,
    seat_class ENUM('Economy', 'Business') DEFAULT 'Economy',
    passengers_count INT DEFAULT 1,
    total_price DECIMAL(12, 0) NOT NULL,
    payment_method ENUM('QR_Transfer', 'Card', 'Counter') DEFAULT 'QR_Transfer',
    status ENUM('confirmed', 'cancelled') DEFAULT 'confirmed',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (flight_id) REFERENCES flights(id) ON DELETE CASCADE
);

-- 5. Bảng hệ thống bình luận & đánh giá (Hỗ trợ đa cấp parent_id & kiểm duyệt)
CREATE TABLE comments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    flight_id INT NOT NULL,
    user_id INT NULL,
    author_name VARCHAR(100) NOT NULL,
    parent_id INT NULL DEFAULT NULL,
    rating TINYINT NULL CHECK (rating BETWEEN 1 AND 5),
    content TEXT NOT NULL,
    status ENUM('approved', 'pending', 'hidden') DEFAULT 'approved',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (flight_id) REFERENCES flights(id) ON DELETE CASCADE,
    FOREIGN KEY (parent_id) REFERENCES comments(id) ON DELETE CASCADE
);

-- ==========================================
-- DỮ LIỆU MẪU BAN ĐẦU
-- ==========================================

-- Tài khoản mẫu (Mật khẩu đều là: 123456)
INSERT INTO users (full_name, email, password, role) VALUES
('Quản trị viên SkyBooking', 'admin@skybooking.vn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
('Nguyễn Minh Anh', 'minhanh@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user'),
('Trần Quốc Bảo', 'quocbao@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user');

-- Hãng hàng không
INSERT INTO airlines (name, code, logo_color) VALUES
('Vietnam Airlines', 'VN', '#00558F'),
('Vietjet Air', 'VJ', '#E1251B'),
('Bamboo Airways', 'QH', '#00A651'),
('Singapore Airlines', 'SQ', '#F5A623'),
('Korean Air', 'KE', '#00256C');

-- Chuyến bay mẫu (Trong nước & Quốc tế)
INSERT INTO flights (flight_code, airline_id, flight_type, origin, origin_code, destination, destination_code, departure_time, arrival_time, base_price, seats_available, aircraft) VALUES
('VN215', 1, 'domestic', 'Hà Nội', 'HAN', 'TP. Hồ Chí Minh', 'SGN', '2026-12-05 08:00:00', '2026-12-05 10:10:00', 1850000, 42, 'Boeing 787-9'),
('VJ134', 2, 'domestic', 'TP. Hồ Chí Minh', 'SGN', 'Đà Nẵng', 'DAD', '2026-12-05 14:30:00', '2026-12-05 15:50:00', 980000, 35, 'Airbus A321neo'),
('QH102', 3, 'domestic', 'Hà Nội', 'HAN', 'Phú Quốc', 'PQC', '2026-12-06 09:15:00', '2026-12-06 11:25:00', 2150000, 28, 'Airbus A320'),
('SQ177', 4, 'international', 'Hà Nội', 'HAN', 'Singapore', 'SIN', '2026-12-07 12:35:00', '2026-12-07 17:05:00', 4650000, 30, 'Airbus A350-900'),
('KE480', 5, 'international', 'TP. Hồ Chí Minh', 'SGN', 'Seoul (Incheon)', 'ICN', '2026-12-08 23:10:00', '2026-12-09 06:20:00', 6890000, 22, 'Boeing 777-300ER');

-- Bình luận & Đánh giá mẫu cho chuyến bay VN215 (id = 1) và SQ177 (id = 4)
INSERT INTO comments (flight_id, user_id, author_name, parent_id, rating, content, status) VALUES
(1, 2, 'Nguyễn Minh Anh', NULL, 5, 'Bay đúng giờ, máy bay thân rộng Boeing 787 ngồi rất êm và thoải mái. Suất ăn nhẹ trên chuyến sáng khá ngon.', 'approved'),
(1, 3, 'Trần Quốc Bảo', NULL, 4, 'Thủ tục check-in trực tuyến nhanh gọn, tiếp viên nhiệt tình. Giá hơi cao vào cuối tuần nhưng đáng tiền.', 'approved'),
(1, 1, 'Hỗ trợ SkyBooking', 1, NULL, 'Cảm ơn bạn Minh Anh đã chia sẻ trải nghiệm thực tế cùng Vietnam Airlines trên SkyBooking!', 'approved'),
(4, 2, 'Nguyễn Minh Anh', NULL, 5, 'Dịch vụ của Singapore Airlines tuyến HAN - SIN thực sự xuất sắc, màn hình giải trí sắc nét, quá cảnh sân bay Changi rất tiện.', 'approved');