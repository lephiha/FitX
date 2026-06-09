# Thiết Kế Chi Tiết Database PostgreSQL - Hệ Thống FitX

Tài liệu này đặc tả chi tiết cơ sở dữ liệu PostgreSQL cho hệ thống quản lý chuỗi phòng gym **FitX**, bao gồm thực thể, sơ đồ ERD, Từ điển dữ liệu (Data Dictionary), mã nguồn DDL (PostgreSQL Schema) hỗ trợ Soft Delete & Audit Fields, và Lộ trình chạy Migration.

---

## 1. Danh Sách Thực Thể (Entities) & Bảng (Tables)

Hệ thống bao gồm các thực thể chính sau:

1. **Cơ sở (Branch)**: Lưu trữ thông tin các chi nhánh của chuỗi gym.
2. **Người dùng (User)**: Bảng định danh tập trung cho mọi vai trò (Super Admin, Manager, Coach, Member).
3. **Quản lý (Manager)**: Thực thể mở rộng của User có vai trò quản trị cơ sở.
4. **Huấn luyện viên (Coach)**: Thực thể mở rộng của User phụ trách chuyên môn huấn luyện.
5. **Học viên (Member)**: Thực thể mở rộng của User đại diện cho khách hàng tập luyện.
6. **Gói tập mẫu (Membership Package)**: Các gói dịch vụ do hệ thống cung cấp (ví dụ: Gói PT 24 buổi, Gói Thường 12 tháng).
7. **Gói tập của học viên (Member Package)**: Các hợp đồng/gói tập thực tế học viên đã mua và đang kích hoạt.
8. **Giao dịch (Transaction)**: Nhật ký thanh toán hóa đơn mua gói tập.
9. **Lịch làm việc của Coach (Coach Schedule)**: Các khung giờ trống đăng ký của Coach.
10. **Lịch đặt hẹn (Booking)**: Các cuộc hẹn tập luyện giữa Member và Coach.
11. **Giáo án (Workout Plan)**: Kế hoạch tập luyện trung và dài hạn cho Member.
12. **Chi tiết giáo án (Workout Detail)**: Chi tiết bài tập (Sets, Reps, Weight) trong giáo án.
13. **Tiến trình học viên (Member Progress)**: Nhật ký đo đạc chỉ số hình thể (Inbody) định kỳ.

---

## 2. Sơ Đồ ERD (Mermaid)

```mermaid
erDiagram
    branches ||--o{ users : "co"
    branches ||--o{ membership_packages : "ap_dung"
    branches ||--o{ member_checkins : "ghi_nhan_checkin"
    
    users ||--o| managers : "vai_tro_manager"
    users ||--o| coaches : "vai_tro_coach"
    users ||--o| members : "vai_tro_member"
    
    users ||--o{ users : "audit_created_by"
    users ||--o{ users : "audit_updated_by"
    users ||--o{ users : "audit_deleted_by"
    
    coaches ||--o{ members : "phu_trach"
    coaches ||--o{ coach_schedules : "dang_ky_lich"
    coaches ||--o{ bookings : "duoc_dat"
    coaches ||--o{ coach_specialties : "co_chuyen_mon"
    
    specialties ||--o{ coach_specialties : "thuoc_chuyen_mon"
    
    members ||--o{ member_packages : "dang_ky"
    members ||--o{ bookings : "thuc_hien"
    members ||--o{ member_progress : "theo_doi"
    members ||--o{ workout_plans : "nhan_giao_an"
    members ||--o{ member_checkins : "thuc_hien_checkin"
    
    membership_packages ||--o{ member_packages : "thuoc_loai"
    member_packages ||--o{ transactions : "sinh_ra"
    member_packages ||--o{ package_pauses : "tam_dung"
    
    coach_schedules ||--o| bookings : "chuyen_thanh"
    workout_plans ||--o{ workout_details : "bao_gom"
```

---

## 3. Từ Điển Dữ Liệu (Data Dictionary)

Tất cả các bảng đều hỗ trợ:
- **Soft Delete**: `deleted_at` (thời điểm xóa tạm), `deleted_by` (người thực hiện xóa). Các truy vấn thông thường sẽ lọc `deleted_at IS NULL`.
- **Audit Fields**: `created_at` (ngày tạo), `created_by` (người tạo), `updated_at` (ngày cập nhật), `updated_by` (người cập nhật).

### 3.1. Bảng `branches` (Cơ sở)
| Tên cột | Kiểu dữ liệu | Nullable | Khóa | Mô tả |
| :--- | :--- | :--- | :--- | :--- |
| `id` | UUID | NO | PK | Định danh duy nhất chi nhánh |
| `name` | VARCHAR(150) | NO | | Tên chi nhánh |
| `address` | TEXT | NO | | Địa chỉ chi nhánh |
| `phone` | VARCHAR(20) | NO | | Số điện thoại liên hệ (Unique nếu active) |
| `email` | VARCHAR(100) | YES | | Email liên hệ |
| `status` | VARCHAR(20) | NO | | Trạng thái (`active`, `inactive`) |
| `created_at` | TIMESTAMPTZ | NO | | Thời điểm tạo |
| `created_by` | UUID | YES | FK | Link tới `users.id` |
| `updated_at` | TIMESTAMPTZ | NO | | Thời điểm cập nhật cuối |
| `updated_by` | UUID | YES | FK | Link tới `users.id` |
| `deleted_at` | TIMESTAMPTZ | YES | | Thời điểm xóa mềm |
| `deleted_by` | UUID | YES | FK | Link tới `users.id` |

### 3.2. Bảng `users` (Người dùng hệ thống)
| Tên cột | Kiểu dữ liệu | Nullable | Khóa | Mô tả |
| :--- | :--- | :--- | :--- | :--- |
| `id` | UUID | NO | PK | Định danh người dùng |
| `email` | VARCHAR(100) | NO | | Email đăng nhập (Unique nếu active) |
| `password` | VARCHAR(255) | NO | | Mật khẩu băm (BCRYPT) |
| `name` | VARCHAR(100) | NO | | Họ và tên |
| `phone` | VARCHAR(20) | NO | | Số điện thoại (Unique nếu active) |
| `avatar_url` | TEXT | YES | | Link ảnh đại diện |
| `role` | VARCHAR(20) | NO | | Vai trò (`super_admin`, `manager`, `coach`, `member`) |
| `status` | VARCHAR(20) | NO | | Trạng thái (`active`, `suspended`) |
| `branch_id` | UUID | YES | FK | Thuộc chi nhánh nào (Link `branches.id`) |
| `created_at` | TIMESTAMPTZ | NO | | Thời điểm tạo |
| `created_by` | UUID | YES | FK | Link tới `users.id` |
| `updated_at` | TIMESTAMPTZ | NO | | Thời điểm cập nhật cuối |
| `updated_by` | UUID | YES | FK | Link tới `users.id` |
| `deleted_at` | TIMESTAMPTZ | YES | | Thời điểm xóa mềm |
| `deleted_by` | UUID | YES | FK | Link tới `users.id` |

### 3.3. Bảng `coaches` (Huấn luyện viên)
| Tên cột | Kiểu dữ liệu | Nullable | Khóa | Mô tả |
| :--- | :--- | :--- | :--- | :--- |
| `id` | UUID | NO | PK | Định danh Coach |
| `user_id` | UUID | NO | FK, Unique | Link tới `users.id` |
| `branch_id` | UUID | NO | FK | Nơi làm việc chính (Link `branches.id`) |
| `bio` | TEXT | YES | | Giới thiệu bản thân |
| `rating` | DECIMAL(3,2) | NO | | Điểm đánh giá (0.00 -> 5.00) |
| `status` | VARCHAR(20) | NO | | Trạng thái làm việc (`active`, `on_leave`, `inactive`) |
| `created_at` | TIMESTAMPTZ | NO | | Thời điểm tạo |
| `created_by` | UUID | YES | FK | Link tới `users.id` |
| `updated_at` | TIMESTAMPTZ | NO | | Thời điểm cập nhật cuối |
| `updated_by` | UUID | YES | FK | Link tới `users.id` |
| `deleted_at` | TIMESTAMPTZ | YES | | Thời điểm xóa mềm |
| `deleted_by` | UUID | YES | FK | Link tới `users.id` |

### 3.4. Bảng `members` (Học viên)
| Tên cột | Kiểu dữ liệu | Nullable | Khóa | Mô tả |
| :--- | :--- | :--- | :--- | :--- |
| `id` | UUID | NO | PK | Định danh học viên |
| `user_id` | UUID | NO | FK, Unique | Link tới `users.id` |
| `branch_id` | UUID | NO | FK | Đăng ký tại chi nhánh nào |
| `coach_id` | UUID | YES | FK | HLV phụ trách (Link `coaches.id`) |
| `dob` | DATE | NO | | Ngày sinh |
| `gender` | VARCHAR(10) | YES | | Giới tính |
| `height` | DECIMAL(5,2) | YES | | Chiều cao (cm) |
| `address` | TEXT | YES | | Địa chỉ nhà |
| `emergency_contact`| VARCHAR(100) | YES | | Tên người liên hệ khẩn cấp |
| `emergency_phone` | VARCHAR(20) | YES | | SĐT người liên hệ khẩn cấp |
| `status` | VARCHAR(20) | NO | | Trạng thái (`active`, `inactive`, `expired`) |
| `created_at` | TIMESTAMPTZ | NO | | Thời điểm tạo |
| `created_by` | UUID | YES | FK | Link tới `users.id` |
| `updated_at` | TIMESTAMPTZ | NO | | Thời điểm cập nhật cuối |
| `updated_by` | UUID | YES | FK | Link tới `users.id` |
| `deleted_at` | TIMESTAMPTZ | YES | | Thời điểm xóa mềm |
| `deleted_by` | UUID | YES | FK | Link tới `users.id` |

### 3.5. Bảng `bookings` (Lịch hẹn tập)
| Tên cột | Kiểu dữ liệu | Nullable | Khóa | Mô tả |
| :--- | :--- | :--- | :--- | :--- |
| `id` | UUID | NO | PK | Định danh lịch hẹn |
| `member_id` | UUID | NO | FK | Học viên đặt hẹn (Link `members.id`) |
| `coach_id` | UUID | NO | FK | Coach dạy hẹn (Link `coaches.id`) |
| `schedule_id` | UUID | YES | FK | Gắn với slot lịch trống (Link `coach_schedules.id`) |
| `booking_date` | DATE | NO | | Ngày tập |
| `start_time` | TIME | NO | | Giờ bắt đầu |
| `end_time` | TIME | NO | | Giờ kết thúc |
| `status` | VARCHAR(20) | NO | | Trạng thái (`pending`, `confirmed`, `attended`, `absent`, `cancelled`) |
| `checkin_time` | TIMESTAMPTZ | YES | | Giờ check-in thực tế |
| `notes` | TEXT | YES | | Ghi chú của buổi tập |
| `created_at` | TIMESTAMPTZ | NO | | Thời điểm tạo |
| `created_by` | UUID | YES | FK | Link tới `users.id` |
| `updated_at` | TIMESTAMPTZ | NO | | Thời điểm cập nhật cuối |
| `updated_by` | UUID | YES | FK | Link tới `users.id` |
| `deleted_at` | TIMESTAMPTZ | YES | | Thời điểm xóa mềm |
| `deleted_by` | UUID | YES | FK | Link tới `users.id` |

### 3.6. Bảng `specialties` (Chuyên môn huấn luyện)
| Tên cột | Kiểu dữ liệu | Nullable | Khóa | Mô tả |
| :--- | :--- | :--- | :--- | :--- |
| `id` | UUID | NO | PK | Định danh chuyên môn |
| `name` | VARCHAR(100) | NO | | Tên chuyên môn (ví dụ: Weight Loss, Yoga, Powerlifting) |
| `created_at` | TIMESTAMPTZ | NO | | Thời điểm tạo |
| `created_by` | UUID | YES | FK | Link tới `users.id` |
| `updated_at` | TIMESTAMPTZ | NO | | Thời điểm cập nhật cuối |
| `updated_by` | UUID | YES | FK | Link tới `users.id` |
| `deleted_at` | TIMESTAMPTZ | YES | | Thời điểm xóa mềm |
| `deleted_by` | UUID | YES | FK | Link tới `users.id` |

### 3.7. Bảng `coach_specialties` (Liên kết Huấn luyện viên - Chuyên môn)
| Tên cột | Kiểu dữ liệu | Nullable | Khóa | Mô tả |
| :--- | :--- | :--- | :--- | :--- |
| `coach_id` | UUID | NO | PK, FK | Link tới `coaches.id` |
| `specialty_id` | UUID | NO | PK, FK | Link tới `specialties.id` |

### 3.8. Bảng `member_checkins` (Lịch sử check-in tại quầy)
| Tên cột | Kiểu dữ liệu | Nullable | Khóa | Mô tả |
| :--- | :--- | :--- | :--- | :--- |
| `id` | UUID | NO | PK | Định danh bản ghi check-in |
| `member_id` | UUID | NO | FK | Học viên check-in (Link `members.id`) |
| `branch_id` | UUID | NO | FK | Cơ sở check-in (Link `branches.id`) |
| `checkin_time` | TIMESTAMPTZ | NO | | Thời gian quét mã vào phòng tập |
| `checkout_time` | TIMESTAMPTZ | YES | | Thời gian quét mã ra về |
| `created_at` | TIMESTAMPTZ | NO | | Thời điểm tạo |
| `created_by` | UUID | YES | FK | Link tới `users.id` |
| `updated_at` | TIMESTAMPTZ | NO | | Thời điểm cập nhật cuối |
| `updated_by` | UUID | YES | FK | Link tới `users.id` |
| `deleted_at` | TIMESTAMPTZ | YES | | Thời điểm xóa mềm |
| `deleted_by` | UUID | YES | FK | Link tới `users.id` |

### 3.9. Bảng `package_pauses` (Lịch sử tạm dừng gói tập)
| Tên cột | Kiểu dữ liệu | Nullable | Khóa | Mô tả |
| :--- | :--- | :--- | :--- | :--- |
| `id` | UUID | NO | PK | Định danh bản ghi tạm dừng |
| `member_package_id` | UUID | NO | FK | Gói tập được tạm dừng (Link `member_packages.id`) |
| `paused_from` | DATE | NO | | Ngày bắt đầu tạm dừng |
| `paused_to` | DATE | YES | | Ngày kết thúc tạm dừng dự kiến/thực tế |
| `reason` | TEXT | YES | | Lý do tạm dừng |
| `created_at` | TIMESTAMPTZ | NO | | Thời điểm tạo |
| `created_by` | UUID | YES | FK | Link tới `users.id` |
| `updated_at` | TIMESTAMPTZ | NO | | Thời điểm cập nhật cuối |
| `updated_by` | UUID | YES | FK | Link tới `users.id` |
| `deleted_at` | TIMESTAMPTZ | YES | | Thời điểm xóa mềm |
| `deleted_by` | UUID | YES | FK | Link tới `users.id` |

---

## 4. PostgreSQL Schema (DDL)

```sql
CREATE EXTENSION IF NOT EXISTS "uuid-ossp";

CREATE OR REPLACE FUNCTION update_updated_at_column()
RETURNS TRIGGER AS $$
BEGIN
    NEW.updated_at = CURRENT_TIMESTAMP;
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TABLE branches (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    name VARCHAR(150) NOT NULL,
    address TEXT NOT NULL,
    phone VARCHAR(20) NOT NULL,
    email VARCHAR(100),
    status VARCHAR(20) NOT NULL DEFAULT 'active' CHECK (status IN ('active', 'inactive')),
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    created_by UUID,
    updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by UUID,
    deleted_at TIMESTAMPTZ,
    deleted_by UUID
);

CREATE TABLE users (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    email VARCHAR(100) NOT NULL,
    password VARCHAR(255) NOT NULL,
    name VARCHAR(100) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    avatar_url TEXT,
    role VARCHAR(20) NOT NULL CHECK (role IN ('super_admin', 'manager', 'coach', 'member')),
    status VARCHAR(20) NOT NULL DEFAULT 'active' CHECK (status IN ('active', 'suspended')),
    branch_id UUID REFERENCES branches(id) ON DELETE SET NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    created_by UUID,
    updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by UUID,
    deleted_at TIMESTAMPTZ,
    deleted_by UUID
);

ALTER TABLE branches ADD CONSTRAINT fk_branches_created_by FOREIGN KEY (created_by) REFERENCES users(id);
ALTER TABLE branches ADD CONSTRAINT fk_branches_updated_by FOREIGN KEY (updated_by) REFERENCES users(id);
ALTER TABLE branches ADD CONSTRAINT fk_branches_deleted_by FOREIGN KEY (deleted_by) REFERENCES users(id);

ALTER TABLE users ADD CONSTRAINT fk_users_created_by FOREIGN KEY (created_by) REFERENCES users(id);
ALTER TABLE users ADD CONSTRAINT fk_users_updated_by FOREIGN KEY (updated_by) REFERENCES users(id);
ALTER TABLE users ADD CONSTRAINT fk_users_deleted_by FOREIGN KEY (deleted_by) REFERENCES users(id);

CREATE TABLE managers (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    user_id UUID UNIQUE NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    branch_id UUID NOT NULL REFERENCES branches(id) ON DELETE CASCADE,
    notes TEXT,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    created_by UUID REFERENCES users(id),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by UUID REFERENCES users(id),
    deleted_at TIMESTAMPTZ,
    deleted_by UUID REFERENCES users(id)
);

CREATE TABLE coaches (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    user_id UUID UNIQUE NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    branch_id UUID NOT NULL REFERENCES branches(id) ON DELETE CASCADE,
    bio TEXT,
    rating DECIMAL(3,2) NOT NULL DEFAULT 5.00 CHECK (rating >= 0 AND rating <= 5),
    status VARCHAR(20) NOT NULL DEFAULT 'active' CHECK (status IN ('active', 'on_leave', 'inactive')),
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    created_by UUID REFERENCES users(id),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by UUID REFERENCES users(id),
    deleted_at TIMESTAMPTZ,
    deleted_by UUID REFERENCES users(id)
);

CREATE TABLE members (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    user_id UUID UNIQUE NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    branch_id UUID NOT NULL REFERENCES branches(id) ON DELETE CASCADE,
    coach_id UUID REFERENCES coaches(id) ON DELETE SET NULL,
    dob DATE NOT NULL,
    gender VARCHAR(10) CHECK (gender IN ('male', 'female', 'other')),
    height DECIMAL(5,2) CHECK (height > 0),
    address TEXT,
    emergency_contact VARCHAR(100),
    emergency_phone VARCHAR(20),
    status VARCHAR(20) NOT NULL DEFAULT 'active' CHECK (status IN ('active', 'inactive', 'expired')),
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    created_by UUID REFERENCES users(id),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by UUID REFERENCES users(id),
    deleted_at TIMESTAMPTZ,
    deleted_by UUID REFERENCES users(id)
);

CREATE TABLE membership_packages (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    branch_id UUID REFERENCES branches(id) ON DELETE CASCADE,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    duration_months INT NOT NULL CHECK (duration_months >= 1),
    sessions_count INT NOT NULL CHECK (sessions_count >= 0),
    price DECIMAL(12,2) NOT NULL CHECK (price >= 0),
    status VARCHAR(20) NOT NULL DEFAULT 'active' CHECK (status IN ('active', 'inactive')),
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    created_by UUID REFERENCES users(id),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by UUID REFERENCES users(id),
    deleted_at TIMESTAMPTZ,
    deleted_by UUID REFERENCES users(id)
);

CREATE TABLE member_packages (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    member_id UUID NOT NULL REFERENCES members(id) ON DELETE CASCADE,
    package_id UUID NOT NULL REFERENCES membership_packages(id),
    price_paid DECIMAL(12,2) NOT NULL CHECK (price_paid >= 0),
    remaining_sessions INT NOT NULL CHECK (remaining_sessions >= 0),
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'pending' CHECK (status IN ('pending', 'active', 'expired', 'cancelled')),
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    created_by UUID REFERENCES users(id),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by UUID REFERENCES users(id),
    deleted_at TIMESTAMPTZ,
    deleted_by UUID REFERENCES users(id),
    CONSTRAINT chk_dates CHECK (end_date >= start_date)
);

CREATE TABLE transactions (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    member_package_id UUID NOT NULL REFERENCES member_packages(id) ON DELETE CASCADE,
    amount DECIMAL(12,2) NOT NULL CHECK (amount >= 0),
    payment_method VARCHAR(20) NOT NULL CHECK (payment_method IN ('cash', 'bank_transfer', 'credit_card', 'e_wallet')),
    status VARCHAR(20) NOT NULL DEFAULT 'completed' CHECK (status IN ('pending', 'completed', 'failed', 'refunded')),
    transaction_date TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    reference_no VARCHAR(100),
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    created_by UUID REFERENCES users(id),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by UUID REFERENCES users(id),
    deleted_at TIMESTAMPTZ,
    deleted_by UUID REFERENCES users(id)
);

CREATE TABLE coach_schedules (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    coach_id UUID NOT NULL REFERENCES coaches(id) ON DELETE CASCADE,
    schedule_date DATE NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    is_booked BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    created_by UUID REFERENCES users(id),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by UUID REFERENCES users(id),
    deleted_at TIMESTAMPTZ,
    deleted_by UUID REFERENCES users(id),
    CONSTRAINT chk_times CHECK (end_time > start_time)
);

CREATE TABLE bookings (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    member_id UUID NOT NULL REFERENCES members(id) ON DELETE CASCADE,
    coach_id UUID NOT NULL REFERENCES coaches(id) ON DELETE CASCADE,
    schedule_id UUID REFERENCES coach_schedules(id) ON DELETE SET NULL,
    booking_date DATE NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'pending' CHECK (status IN ('pending', 'confirmed', 'attended', 'absent', 'cancelled')),
    checkin_time TIMESTAMPTZ,
    notes TEXT,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    created_by UUID REFERENCES users(id),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by UUID REFERENCES users(id),
    deleted_at TIMESTAMPTZ,
    deleted_by UUID REFERENCES users(id),
    CONSTRAINT chk_booking_times CHECK (end_time > start_time)
);

CREATE TABLE member_progress (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    member_id UUID NOT NULL REFERENCES members(id) ON DELETE CASCADE,
    recorded_by UUID NOT NULL REFERENCES coaches(id) ON DELETE RESTRICT,
    recorded_at DATE NOT NULL DEFAULT CURRENT_DATE,
    weight DECIMAL(5,2) NOT NULL CHECK (weight > 0),
    body_fat DECIMAL(4,2) CHECK (body_fat >= 0 AND body_fat <= 100),
    muscle_mass DECIMAL(5,2) CHECK (muscle_mass > 0),
    bmi DECIMAL(4,2),
    before_photo_url TEXT,
    after_photo_url TEXT,
    notes TEXT,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    created_by UUID REFERENCES users(id),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by UUID REFERENCES users(id),
    deleted_at TIMESTAMPTZ,
    deleted_by UUID REFERENCES users(id)
);

CREATE TABLE workout_plans (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    member_id UUID NOT NULL REFERENCES members(id) ON DELETE CASCADE,
    coach_id UUID NOT NULL REFERENCES coaches(id) ON DELETE CASCADE,
    name VARCHAR(150) NOT NULL,
    description TEXT,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    created_by UUID REFERENCES users(id),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by UUID REFERENCES users(id),
    deleted_at TIMESTAMPTZ,
    deleted_by UUID REFERENCES users(id),
    CONSTRAINT chk_plan_dates CHECK (end_date >= start_date)
);

CREATE TABLE workout_details (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    plan_id UUID NOT NULL REFERENCES workout_plans(id) ON DELETE CASCADE,
    day_of_week INT NOT NULL CHECK (day_of_week BETWEEN 2 AND 8),
    exercise_name VARCHAR(150) NOT NULL,
    sets INT NOT NULL CHECK (sets > 0),
    reps INT NOT NULL CHECK (reps > 0),
    weight_kg DECIMAL(6,2) CHECK (weight_kg >= 0),
    rest_seconds INT DEFAULT 60 CHECK (rest_seconds >= 0),
    notes TEXT,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    created_by UUID REFERENCES users(id),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by UUID REFERENCES users(id),
    deleted_at TIMESTAMPTZ,
    deleted_by UUID REFERENCES users(id)
);

-- Bảng Chuyên môn huấn luyện (Specialties) - Chuẩn hóa 1NF từ coaches.specialties
CREATE TABLE specialties (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    name VARCHAR(100) UNIQUE NOT NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    created_by UUID REFERENCES users(id),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by UUID REFERENCES users(id),
    deleted_at TIMESTAMPTZ,
    deleted_by UUID REFERENCES users(id)
);

-- Bảng trung gian liên kết Coaches - Specialties (Quan hệ nhiều-nhiều)
CREATE TABLE coach_specialties (
    coach_id UUID NOT NULL REFERENCES coaches(id) ON DELETE CASCADE,
    specialty_id UUID NOT NULL REFERENCES specialties(id) ON DELETE CASCADE,
    PRIMARY KEY (coach_id, specialty_id)
);

-- Bảng Lịch sử Check-in tại quầy (Member Checkins) - Ghi nhận ra vào cơ sở
CREATE TABLE member_checkins (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    member_id UUID NOT NULL REFERENCES members(id) ON DELETE CASCADE,
    branch_id UUID NOT NULL REFERENCES branches(id) ON DELETE CASCADE,
    checkin_time TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    checkout_time TIMESTAMPTZ,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    created_by UUID REFERENCES users(id),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by UUID REFERENCES users(id),
    deleted_at TIMESTAMPTZ,
    deleted_by UUID REFERENCES users(id)
);

-- Bảng Nhật ký Tạm dừng gói tập (Package Pauses) - Freeze gói tập
CREATE TABLE package_pauses (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    member_package_id UUID NOT NULL REFERENCES member_packages(id) ON DELETE CASCADE,
    paused_from DATE NOT NULL,
    paused_to DATE,
    reason TEXT,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    created_by UUID REFERENCES users(id),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by UUID REFERENCES users(id),
    deleted_at TIMESTAMPTZ,
    deleted_by UUID REFERENCES users(id)
);

-- Tạo các Index quan trọng tối ưu hóa tìm kiếm
CREATE UNIQUE INDEX idx_users_email_active ON users(email) WHERE (deleted_at IS NULL);
CREATE UNIQUE INDEX idx_users_phone_active ON users(phone) WHERE (deleted_at IS NULL);
CREATE UNIQUE INDEX idx_branches_phone_active ON branches(phone) WHERE (deleted_at IS NULL);
CREATE INDEX idx_bookings_coach_date ON bookings(coach_id, booking_date) WHERE (deleted_at IS NULL);
CREATE INDEX idx_bookings_member_date ON bookings(member_id, booking_date) WHERE (deleted_at IS NULL);
CREATE INDEX idx_coach_schedules_coach_date ON coach_schedules(coach_id, schedule_date) WHERE (deleted_at IS NULL);
CREATE INDEX idx_member_progress_lookup ON member_progress(member_id, recorded_at) WHERE (deleted_at IS NULL);
CREATE INDEX idx_member_checkins_lookup ON member_checkins(member_id, checkin_time) WHERE (deleted_at IS NULL);
CREATE INDEX idx_package_pauses_lookup ON package_pauses(member_package_id) WHERE (deleted_at IS NULL);
CREATE INDEX idx_coach_specialties_specialty ON coach_specialties(specialty_id);

-- Các Trigger tự động cập nhật updated_at
CREATE TRIGGER trg_branches_updated_at BEFORE UPDATE ON branches FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER trg_users_updated_at BEFORE UPDATE ON users FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER trg_managers_updated_at BEFORE UPDATE ON managers FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER trg_coaches_updated_at BEFORE UPDATE ON coaches FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER trg_members_updated_at BEFORE UPDATE ON members FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER trg_membership_packages_updated_at BEFORE UPDATE ON membership_packages FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER trg_member_packages_updated_at BEFORE UPDATE ON member_packages FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER trg_transactions_updated_at BEFORE UPDATE ON transactions FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER trg_coach_schedules_updated_at BEFORE UPDATE ON coach_schedules FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER trg_bookings_updated_at BEFORE UPDATE ON bookings FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER trg_member_progress_updated_at BEFORE UPDATE ON member_progress FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER trg_workout_plans_updated_at BEFORE UPDATE ON workout_plans FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER trg_workout_details_updated_at BEFORE UPDATE ON workout_details FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER trg_specialties_updated_at BEFORE UPDATE ON specialties FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER trg_member_checkins_updated_at BEFORE UPDATE ON member_checkins FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER trg_package_pauses_updated_at BEFORE UPDATE ON package_pauses FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
```
