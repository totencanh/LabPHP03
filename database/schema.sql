-- FoundIt — Campus Lost & Found (PHPLab03)
-- Import file này trong phpMyAdmin (tab SQL) hoặc CLI:
--   mysql -u root -p < database/schema.sql

CREATE DATABASE IF NOT EXISTS foundit
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE foundit;

DROP TABLE IF EXISTS items;
DROP TABLE IF EXISTS users;

-- Bảng người dùng: chỉ lưu password_hash (bcrypt), không lưu mật khẩu thô.
CREATE TABLE users (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username      VARCHAR(30)  NOT NULL UNIQUE,
  email         VARCHAR(120) NOT NULL UNIQUE,
  full_name     VARCHAR(100) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role          ENUM('admin','user') NOT NULL DEFAULT 'user',
  avatar        VARCHAR(100) NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Bảng tin nhặt được đồ (FoundIt)
CREATE TABLE items (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id     INT UNSIGNED NOT NULL,
  title       VARCHAR(120) NOT NULL,
  description TEXT         NOT NULL,
  category    VARCHAR(30)  NOT NULL,
  location    VARCHAR(100) NOT NULL,
  found_date  DATE         NOT NULL,
  status      ENUM('open','returned') NOT NULL DEFAULT 'open',
  photo       VARCHAR(100) NOT NULL,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_items_user FOREIGN KEY (user_id)
    REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_items_status_date (status, found_date DESC, id DESC),
  INDEX idx_items_category (category),
  INDEX idx_items_user (user_id)
) ENGINE=InnoDB;

-- Tài khoản mẫu (password_hash tạo bằng password_hash(..., PASSWORD_DEFAULT)):
--   admin   / Admin@123    (role admin)
--   student / Student@123  (role user)
--   lan     / Lan@12345    (role user)
INSERT INTO users (username, email, full_name, password_hash, role) VALUES
 ('admin',   'admin@foundit.local',   'Phòng Công tác SV', '$2y$10$fumsUHvJWTNajXk7taUgVOp5xTOTcOaOSEtFKOkOycJB1EUC1AYaO', 'admin'),
 ('student', 'student@foundit.local', 'Nguyễn Văn An',     '$2y$10$eLaIkrrfCzpJoITCuivVAOd0QfijaEuka1vWEwnpot6tPjFxgPMQC', 'user'),
 ('lan',     'lan@foundit.local',     'Lê Thị Lan',        '$2y$10$RiVftSmDq2Lu.saaTxahp.YCNEtpnN.Mldsrd9Idj.Qe1NracYP6m', 'user');

-- Dữ liệu mẫu: 9 tin open (để trang chủ có 2 trang với 8 tin/trang) + 1 tin returned (để lọc status)
INSERT INTO items (user_id, title, description, category, location, found_date, status, photo) VALUES
 (3, 'Tai nghe không dây hồng',
     'Hộp tai nghe không dây màu hồng, còn đủ 2 bên tai nghe, vỏ ngoài còn khá mới. Nhặt được trên bàn tự học tầng 1.',
     'electronics', 'Thư viện tầng 1', '2026-12-01', 'open', 'seed-earbuds.jpg'),
 (3, 'Áo khoác xanh rêu',
     'Áo khoác kaki màu xanh rêu size L để quên trên khán đài nhà thi đấu sau giờ thể dục buổi chiều.',
     'clothing', 'Nhà thi đấu', '2026-11-29', 'open', 'seed-jacket.jpg'),
 (2, 'Sạc laptop 65W',
     'Cục sạc laptop USB-C công suất 65W màu đen, dây sạc còn quấn gọn. Ai bỏ quên liên hệ nhận lại tại phòng CTSV.',
     'electronics', 'Phòng máy C3.05', '2026-11-28', 'open', 'seed-charger.jpg'),
 (3, 'Bình nước giữ nhiệt xanh',
     'Bình nước giữ nhiệt màu xanh nhạt dung tích 500ml để ở hộc bàn dãy giữa phòng A2.01.',
     'other', 'Phòng học A2.01', '2026-11-27', 'open', 'seed-bottle.jpg'),
 (2, 'Ô gấp màu tím',
     'Ô gấp gọn màu tím trơn còn nguyên bao đựng, nhặt được ở hàng ghế cuối hội trường B sau buổi hội thảo.',
     'other', 'Hội trường B', '2026-11-26', 'open', 'seed-umbrella.jpg'),
 (2, 'Chùm chìa khoá 3 chiếc',
     'Chùm chìa khoá gồm 1 chìa xe máy và 2 chìa phòng trọ có móc tròn màu bạc, rơi gần cổng ra bãi xe.',
     'other', 'Bãi xe máy cổng 2', '2026-11-24', 'open', 'seed-keys.jpg'),
 (3, 'Thẻ sinh viên khoa CNTT',
     'Thẻ sinh viên khoa Công nghệ Thông tin kèm dây đeo màu xanh dương, nhặt được cạnh máy in thư viện tầng 2.',
     'documents', 'Thư viện tầng 2', '2026-11-22', 'open', 'seed-card.jpg'),
 (2, 'Ví da màu nâu có thẻ ATM',
     'Ví da màu nâu kích thước nhỏ, bên trong có thẻ ngân hàng và một ít tiền lẻ. Chủ nhân liên hệ đọc đúng thông tin trên thẻ để nhận.',
     'wallet', 'Căng tin khu A', '2026-11-20', 'open', 'seed-wallet.jpg'),
 (3, 'Ba lô đen ngăn laptop',
     'Ba lô màu đen vải dù chống nước, bên trong có sổ tay và hộp bút, để quên ở ghế chờ sảnh nhà B.',
     'clothing', 'Sảnh nhà B', '2026-11-18', 'open', 'seed-backpack.jpg'),
 (2, 'Điện thoại màn hình lớn màu đen',
     'Điện thoại ốp lưng đen nhặt được ở ghế đá sân trường. Đã đối chiếu và bàn giao lại cho chủ nhân.',
     'electronics', 'Ghế đá trước toà C', '2026-11-15', 'returned', 'seed-phone.jpg');
