# Thiết Kế Hệ Thống Quản Lý Chuỗi Phòng Gym FitX

Tài liệu này trình bày chi tiết phân tích nghiệp vụ, kiến trúc hệ thống, thiết kế cơ sở dữ liệu, đặc tả API và lộ trình triển khai MVP cho hệ thống quản lý chuỗi phòng gym **FitX**.

---

## 1. Phân Tích Nghiệp Vụ Chi Tiết (Business Analysis)

### 1.1. Luồng Nghiệp Vụ Cốt Lõi (Core Workflows)

#### Luồng 1: Đăng Ký Học Viên & Mua Gói Tập
```mermaid
sequenceDiagram
    autonumber
    Học viên->>Quản lý cơ sở: Đăng ký thông tin & chọn gói tập
    Quản lý cơ sở->>Hệ thống: Tạo tài khoản & Gán gói tập (Trạng thái: Chờ thanh toán)
    Học viên->>Quản lý cơ sở: Thanh toán tiền mặt/chuyển khoản
    Quản lý cơ sở->>Hệ thống: Ghi nhận thanh toán (Tạo Transaction)
    Hệ thống->>Hệ thống: Kích hoạt Gói tập (Tự động tính ngày bắt đầu & hết hạn)
    Hệ thống-->>Học viên: Gửi email thông tin tài khoản và hóa đơn điện tử
```

#### Luồng 2: Phân Công Huấn Luyện Viên (Coach) & Thiết Lập Lịch Tập
1. **Gán Coach**: Quản lý cơ sở dựa vào nhu cầu (giảm cân, tăng cơ, trị liệu...) và lịch làm việc của Coach để phân công Coach phụ trách cho Học viên.
2. **Khởi tạo Tiến độ**: Coach thực hiện buổi cân đo đầu tiên (Inbody, chiều cao, cân nặng, chụp ảnh trước - Before) và ghi nhận vào hệ thống.
3. **Lập giáo án**: Coach tạo giáo án tập luyện cá nhân hóa (Workout Plan) gồm các buổi tập và bài tập chi tiết phù hợp với mục tiêu của học viên.

#### Luồng 3: Đặt Lịch, Điểm Danh & Check-in
1. **Đặt lịch**: Học viên truy cập app, xem các khung giờ trống trong lịch làm việc của Coach phụ trách và tiến hành đặt lịch (Booking).
2. **Xác nhận**: Hệ thống tự động xác nhận nếu khung giờ đó còn trống, hoặc gửi yêu cầu phê duyệt tới Coach (tùy cấu hình).
3. **Hủy lịch**: Học viên có quyền hủy lịch trước thời gian bắt đầu tối thiểu 2 giờ mà không bị phạt. Nếu hủy muộn (Late Cancel) hoặc không đến (No Show), buổi tập vẫn sẽ bị tính trừ vào gói tập.
4. **Check-in & Điểm danh**: 
   - Học viên đến cơ sở quét mã QR tại quầy để check-in vào phòng tập.
   - Khi vào buổi tập với Coach, Coach sẽ xác nhận điểm danh trên ứng dụng của Coach để xác nhận hoàn thành buổi tập.

---

### 1.2. Quy Tắc Nghiệp Vụ (Business Rules)
* **Phân quyền dữ liệu (Data Isolation)**:
  - *Quản lý cơ sở* chỉ được xem và thao tác trên dữ liệu (học viên, coach, doanh thu, lịch tập) thuộc cơ sở mình quản lý.
  - *Super Admin* có toàn quyền trên mọi cơ sở.
  - *Coach* chỉ xem được danh sách học viên mình phụ trách và lịch tập của cá nhân.
  - *Học viên* chỉ xem được thông tin cá nhân, giáo án, chỉ số cơ thể của bản thân và đặt lịch với duy nhất Coach được phân công.
* **Thời hạn gói tập**: Gói tập sau khi được thanh toán thành công mới được phép kích hoạt. Ngày bắt đầu mặc định là ngày kích hoạt hoặc ngày tùy chọn do Quản lý thiết lập nhưng không quá 30 ngày kể từ ngày thanh toán.
* **Định mức của Coach**: Một Coach tại một thời điểm không được nhận phụ trách vượt quá số lượng học viên định mức (ví dụ: tối đa 15 học viên hoạt động) để đảm bảo chất lượng phục vụ.

---

### 1.3. Yêu Cầu Phi Chức Năng (Non-functional Requirements)
* **Bảo mật (Security)**:
  - Xác thực qua JWT (JSON Web Token) cho Mobile App (Học viên/Coach) và Session/Token Cookie cho Web Admin (Super Admin/Manager).
  - Phân quyền theo vai trò dựa trên RBAC (Role-Based Access Control).
  - Mã hóa mật khẩu người dùng bằng thuật toán BCRYPT.
  - Bảo mật dữ liệu hình ảnh tiến độ (ảnh trước/sau) của học viên bằng cách sử dụng Signed URLs từ bộ lưu trữ đám mây (S3/Cloudinary), tránh rò rỉ dữ liệu riêng tư.
* **Hiệu năng (Performance)**:
  - Phản hồi API trung bình dưới 200ms đối với các tác vụ thông thường.
  - Hỗ trợ tối thiểu 500 yêu cầu đồng thời (requests per second) cho hệ thống MVP.
  - Database được thiết kế chỉ mục (Index) tối ưu cho các trường tìm kiếm thường xuyên như `phone`, `email`, `booking_date`, `branch_id`.
* **Khả năng mở rộng (Scalability)**:
  - Thiết kế database sẵn sàng cho việc phân tách cơ sở dữ liệu đọc/ghi (Read/Write Replica).
  - Kiến trúc Backend theo hướng Service-Repository để dễ dàng chuyển dịch sang microservices nếu cần.

---

## 2. Danh Sách Use Case

| Mã Use Case | Tên Use Case | Vai trò chính | Mô tả ngắn gọn |
| :--- | :--- | :--- | :--- |
| **UC-101** | Quản lý Cơ sở (CRUD) | Super Admin | Thêm mới, cập nhật thông tin hoặc tạm dừng hoạt động của các chi nhánh phòng gym. |
| **UC-102** | Quản lý Gói tập (CRUD) | Super Admin | Thiết lập các gói tập (Tháng, Quý, Năm), cấu hình giá tiền và quyền lợi đi kèm. |
| **UC-103** | Xem Báo cáo Doanh thu Hệ thống | Super Admin | Xem tổng hợp doanh thu theo thời gian, theo chi nhánh dưới dạng biểu đồ trực quan. |
| **UC-104** | Quản lý Tài khoản (User CRUD)| Super Admin | Cấp tài khoản quản lý cơ sở và cấu hình các quyền hạn. |
| **UC-201** | Tiếp nhận & Đăng ký Học viên | Quản lý cơ sở | Nhập thông tin học viên mới, kích hoạt gói tập, hỗ trợ gia hạn hoặc chuyển đổi gói. |
| **UC-202** | Quản lý Huấn luyện viên (Coach) | Quản lý cơ sở | Tuyển dụng, cập nhật thông tin Coach và thiết lập lịch làm việc cố định của Coach tại cơ sở. |
| **UC-203** | Phân công Huấn luyện viên | Quản lý cơ sở | Gán Coach cụ thể phụ trách cho Học viên dựa trên thời khóa biểu và chuyên môn. |
| **UC-204** | Xem Báo cáo Doanh thu Cơ sở | Quản lý cơ sở | Theo dõi các giao dịch thanh toán và doanh thu thực tế phát sinh tại chi nhánh mình quản lý. |
| **UC-301** | Xem Giáo án & Lập Lịch Tập | Coach | Xem danh sách học viên phụ trách, lập giáo án tập luyện chi tiết cho từng học viên. |
| **UC-302** | Ghi nhận Chỉ số Cơ thể | Coach | Nhập các chỉ số cân nặng, chiều cao, body fat, muscle mass, ảnh trước/sau và xuất báo cáo tiến trình (Inbody). |
| **UC-303** | Điểm danh & Nhận xét Buổi tập | Coach | Thực hiện điểm danh học viên đến tập và nhập nhận xét sau mỗi buổi tập hoàn thành. |
| **UC-401** | Xem Thông tin Cá nhân & Gói tập | Học viên | Xem thời hạn gói tập, số buổi tập còn lại, thông tin Coach phụ trách. |
| **UC-402** | Đặt lịch tập với Coach | Học viên | Xem lịch trống của Coach phụ trách và click đặt lịch hẹn tập. |
| **UC-403** | Theo dõi Tiến độ Tập luyện | Học viên | Xem biểu đồ thay đổi các chỉ số cơ thể qua các lần đo và xem giáo án hàng tuần. |

---

## 3. Thiết Kế ERD (Entity Relationship Diagram)

```mermaid
erDiagram
    BRANCHES ||--o{ USERS : "thuoc_co_so"
    BRANCHES ||--o{ MEMBERSHIP_PACKAGES : "ap_dung"
    
    USERS ||--o| MANAGERS : "la"
    USERS ||--o| COACHES : "la"
    USERS ||--o| MEMBERS : "la"
    
    COACHES ||--o{ MEMBERS : "phu_trach"
    COACHES ||--o{ COACH_SCHEDULES : "co_lich_trong"
    COACHES ||--o{ BOOKINGS : "day"
    
    MEMBERS ||--o{ MEMBER_PACKAGES : "so_huu"
    MEMBERS ||--o{ BOOKINGS : "dat"
    MEMBERS ||--o{ MEMBER_PROGRESS : "co_chi_so"
    MEMBERS ||--o{ WORKOUT_PLANS : "ap_dung"
    
    MEMBERSHIP_PACKAGES ||--o{ MEMBER_PACKAGES : "duoc_ban"
    MEMBER_PACKAGES ||--o{ TRANSACTIONS : "thanh_toan"
    
    COACH_SCHEDULES ||--o| BOOKINGS : "gan_voi"
    WORKOUT_PLANS ||--o{ WORKOUT_DETAILS : "chi_tiet"
```

---

## 4. Thiết Kế Database PostgreSQL (DDL)

Dưới đây là mã SQL khởi tạo cơ sở dữ liệu PostgreSQL. Hệ thống sử dụng khóa chính dạng `UUID` để đảm bảo tính an toàn dữ liệu, tránh bị thu thập dữ liệu qua việc đoán ID số tăng dần, và dễ dàng đồng bộ dữ liệu sau này.

```sql
-- Kích hoạt extension UUID
CREATE EXTENSION IF NOT EXISTS "uuid-ossp";

-- 1. Bảng Chi nhánh/Cơ sở (Branches)
CREATE TABLE branches (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    name VARCHAR(150) NOT NULL,
    address TEXT NOT NULL,
    phone VARCHAR(20) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE,
    status VARCHAR(20) NOT NULL DEFAULT 'active' CHECK (status IN ('active', 'inactive')),
    created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP
);

-- 2. Bảng Người dùng chung (Users - phục vụ phân quyền và định danh đăng nhập)
CREATE TABLE users (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    name VARCHAR(100) NOT NULL,
    phone VARCHAR(20) UNIQUE NOT NULL,
    avatar_url TEXT,
    role VARCHAR(20) NOT NULL CHECK (role IN ('super_admin', 'manager', 'coach', 'member')),
    status VARCHAR(20) NOT NULL DEFAULT 'active' CHECK (status IN ('active', 'inactive', 'suspended')),
    branch_id UUID REFERENCES branches(id) ON DELETE SET NULL, -- Null đối với Super Admin
    created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP
);

-- 3. Bảng Chi tiết Quản lý cơ sở (Managers)
CREATE TABLE managers (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    user_id UUID UNIQUE NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    branch_id UUID NOT NULL REFERENCES branches(id) ON DELETE CASCADE,
    notes TEXT,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP
);

-- 4. Bảng Chi tiết Huấn luyện viên (Coaches)
CREATE TABLE coaches (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    user_id UUID UNIQUE NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    branch_id UUID NOT NULL REFERENCES branches(id) ON DELETE CASCADE,
    specialties TEXT[], -- Danh sách chuyên môn (ví dụ: Weight Loss, Yoga, Powerlifting)
    bio TEXT,
    rating DECIMAL(3,2) DEFAULT 5.00 CHECK (rating >= 0 AND rating <= 5),
    status VARCHAR(20) NOT NULL DEFAULT 'active' CHECK (status IN ('active', 'inactive', 'on_leave')),
    created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP
);

-- 5. Bảng Chi tiết Học viên (Members)
CREATE TABLE members (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    user_id UUID UNIQUE NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    branch_id UUID NOT NULL REFERENCES branches(id) ON DELETE CASCADE,
    coach_id UUID REFERENCES coaches(id) ON DELETE SET NULL, -- Coach phụ trách hiện tại
    dob DATE NOT NULL,
    gender VARCHAR(10) CHECK (gender IN ('male', 'female', 'other')),
    address TEXT,
    emergency_contact VARCHAR(100),
    emergency_phone VARCHAR(20),
    status VARCHAR(20) NOT NULL DEFAULT 'active' CHECK (status IN ('active', 'inactive', 'expired')),
    created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP
);

-- 6. Bảng Gói tập mẫu (Membership Packages)
CREATE TABLE membership_packages (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    branch_id UUID REFERENCES branches(id) ON DELETE CASCADE, -- NULL nếu áp dụng toàn hệ thống
    name VARCHAR(100) NOT NULL,
    description TEXT,
    duration_months INT NOT NULL CHECK (duration_months >= 1),
    sessions_count INT NOT NULL CHECK (sessions_count >= 0), -- 0 nghĩa là không giới hạn số buổi tập với Coach
    price DECIMAL(12,2) NOT NULL CHECK (price >= 0),
    status VARCHAR(20) NOT NULL DEFAULT 'active' CHECK (status IN ('active', 'inactive')),
    created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP
);

-- 7. Bảng Gói tập học viên đã mua (Member Packages)
CREATE TABLE member_packages (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    member_id UUID NOT NULL REFERENCES members(id) ON DELETE CASCADE,
    package_id UUID NOT NULL REFERENCES membership_packages(id),
    price_paid DECIMAL(12,2) NOT NULL, -- Giá thực tế bán (sau khi áp dụng khuyến mãi)
    remaining_sessions INT NOT NULL, -- Số buổi tập PT còn lại
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'pending' CHECK (status IN ('pending', 'active', 'expired', 'cancelled')),
    created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT chk_dates CHECK (end_date >= start_date)
);

-- 8. Bảng Lịch rảnh đăng ký của Coach (Coach Schedules)
CREATE TABLE coach_schedules (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    coach_id UUID NOT NULL REFERENCES coaches(id) ON DELETE CASCADE,
    schedule_date DATE NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    is_booked BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT chk_times CHECK (end_time > start_time)
);

-- 9. Bảng Đặt lịch tập (Bookings)
CREATE TABLE bookings (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    member_id UUID NOT NULL REFERENCES members(id) ON DELETE CASCADE,
    coach_id UUID NOT NULL REFERENCES coaches(id) ON DELETE CASCADE,
    schedule_id UUID REFERENCES coach_schedules(id) ON DELETE SET NULL,
    booking_date DATE NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'pending' CHECK (status IN ('pending', 'confirmed', 'attended', 'absent', 'cancelled')),
    checkin_time TIMESTAMP WITH TIME ZONE,
    notes TEXT,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP
);

-- 10. Bảng Nhật ký Chỉ số Cơ thể (Member Progress)
CREATE TABLE member_progress (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    member_id UUID NOT NULL REFERENCES members(id) ON DELETE CASCADE,
    recorded_by UUID NOT NULL REFERENCES coaches(id), -- Ai ghi nhận (Coach nào)
    recorded_at DATE NOT NULL DEFAULT CURRENT_DATE,
    weight DECIMAL(5,2) NOT NULL, -- Cân nặng (kg)
    height DECIMAL(5,2) NOT NULL, -- Chiều cao (cm)
    body_fat DECIMAL(4,2), -- Tỷ lệ mỡ (%)
    muscle_mass DECIMAL(5,2), -- Khối lượng cơ (kg)
    bmi DECIMAL(4,2),
    before_photo_url TEXT,
    after_photo_url TEXT,
    notes TEXT,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP
);

-- 11. Bảng Giáo án tập luyện (Workout Plans)
CREATE TABLE workout_plans (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    member_id UUID NOT NULL REFERENCES members(id) ON DELETE CASCADE,
    coach_id UUID NOT NULL REFERENCES coaches(id) ON DELETE CASCADE,
    name VARCHAR(150) NOT NULL,
    description TEXT,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP
);

-- 12. Bảng Chi tiết các bài tập trong giáo án (Workout Details)
CREATE TABLE workout_details (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    plan_id UUID NOT NULL REFERENCES workout_plans(id) ON DELETE CASCADE,
    day_of_week INT NOT NULL CHECK (day_of_week BETWEEN 2 AND 8), -- 2: Thứ Hai, 8: Chủ Nhật
    exercise_name VARCHAR(150) NOT NULL,
    sets INT NOT NULL CHECK (sets > 0),
    reps INT NOT NULL CHECK (reps > 0),
    weight_kg DECIMAL(6,2),
    rest_seconds INT DEFAULT 60,
    notes TEXT
);

-- 13. Bảng Giao dịch Thanh toán (Transactions)
CREATE TABLE transactions (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    member_package_id UUID NOT NULL REFERENCES member_packages(id) ON DELETE CASCADE,
    amount DECIMAL(12,2) NOT NULL,
    payment_method VARCHAR(20) NOT NULL CHECK (payment_method IN ('cash', 'bank_transfer', 'credit_card', 'e_wallet')),
    status VARCHAR(20) NOT NULL DEFAULT 'completed' CHECK (status IN ('pending', 'completed', 'failed', 'refunded')),
    transaction_date TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    reference_no VARCHAR(100), -- Mã giao dịch ngân hàng / hóa đơn
    created_by UUID REFERENCES users(id) -- Nhân viên tạo giao dịch
);

-- Tạo các Index quan trọng tối ưu hóa tìm kiếm
CREATE INDEX idx_users_email ON users(email);
CREATE INDEX idx_users_phone ON users(phone);
CREATE INDEX idx_members_coach_id ON members(coach_id);
CREATE INDEX idx_bookings_date ON bookings(booking_date);
CREATE INDEX idx_bookings_coach_date ON bookings(coach_id, booking_date);
CREATE INDEX idx_coach_schedules_date ON coach_schedules(schedule_date);
CREATE INDEX idx_member_progress_member ON member_progress(member_id, recorded_at);
```

---

## 5. Danh Sách API RESTful Spec

Tất cả các API yêu cầu header `Authorization: Bearer <token>` ngoại trừ API đăng nhập. Dữ liệu trả về định dạng chuẩn JSON.

### 5.1. Authentication
* `POST /api/v1/auth/login`
  - Body: `{ "email": "admin@fitx.com", "password": "secure_password" }`
  - Response: `200 OK` | Gửi kèm `{ "token": "...", "user": { "id", "name", "role", "branch_id" } }`
* `POST /api/v1/auth/logout`
  - Response: `200 OK`

### 5.2. Quản Lý Cơ Sở (Branches) - Dành cho Super Admin
* `GET /api/v1/branches` (Hỗ trợ phân trang, lọc theo status)
* `GET /api/v1/branches/{id}`
* `POST /api/v1/branches`
  - Body: `{ "name": "FitX Quận 1", "address": "123 Nguyễn Huệ, Q1", "phone": "028777888", "email": "q1@fitx.vn" }`
* `PUT /api/v1/branches/{id}`
* `DELETE /api/v1/branches/{id}` (Chuyển trạng thái inactive thay vì xóa cứng)

### 5.3. Quản Lý Học Viên (Members)
* `GET /api/v1/members?branch_id=xxx&search=xxx` (Lọc theo chi nhánh, tìm kiếm tên/sđt)
* `POST /api/v1/members` (Tạo mới tài khoản user + hồ sơ member + gán gói tập)
  - Body:
    ```json
    {
      "email": "hocvien@gmail.com",
      "name": "Nguyen Van A",
      "phone": "0901234567",
      "dob": "1995-05-15",
      "gender": "male",
      "address": "456 CMT8, Q10",
      "branch_id": "uuid-branch-1",
      "package_id": "uuid-package-basic",
      "price_paid": 5000000,
      "start_date": "2026-06-05"
    }
    ```
* `PUT /api/v1/members/{id}`
* `POST /api/v1/members/{id}/assign-coach`
  - Body: `{ "coach_id": "uuid-coach-1" }`

### 5.4. Đặt Lịch & Điểm Danh (Bookings)
* `GET /api/v1/bookings?start_date=2026-06-01&end_date=2026-06-07` (Lấy danh sách lịch hẹn)
* `POST /api/v1/bookings` (Đặt lịch - Học viên hoặc Coach/Manager thực hiện hộ)
  - Body: `{ "member_id": "uuid", "coach_id": "uuid", "schedule_id": "uuid", "booking_date": "2026-06-03", "start_time": "08:00", "end_time": "09:00" }`
* `PUT /api/v1/bookings/{id}/status`
  - Body: `{ "status": "attended" }` (Các trạng thái: `confirmed`, `attended`, `absent`, `cancelled`)
  - Nghiệp vụ đi kèm: Nếu chuyển sang `attended` (hoặc `absent` không báo trước), tự động trừ 1 vào `remaining_sessions` trong `member_packages`.

### 5.5. Theo Dõi Tiến Độ (Progress) - Coach & Member
* `GET /api/v1/members/{member_id}/progress` (Lấy lịch sử đo chỉ số cơ thể)
* `POST /api/v1/members/{member_id}/progress` (Thêm lượt cân đo mới)
  - Body: `{ "weight": 72.5, "height": 175.0, "body_fat": 18.2, "muscle_mass": 34.0, "before_photo": "base64/file", "notes": "Tiến triển tốt, giảm mỡ nhanh" }`

### 5.6. Báo Cáo & Thống Kê (Reports)
* `GET /api/v1/reports/revenue?branch_id=xxx&start_date=xxx&end_date=xxx` (Doanh thu theo thời gian)
* `GET /api/v1/reports/coach-performance?branch_id=xxx` (Hiệu suất phục vụ của các coach - số buổi dạy, đánh giá)
* `GET /api/v1/reports/member-retention` (Tỷ lệ học viên gia hạn gói tập)

---

## 6. Cấu Trúc Backend Laravel (Laravel 10+)

Hệ thống Backend được xây dựng bằng **Laravel 10**, áp dụng **Repository Pattern** kết hợp với **Service Layer** nhằm tách biệt tuyệt đối Logic nghiệp vụ (Business Logic) khỏi tầng điều khiển (Controller) và tầng lưu trữ dữ liệu (Eloquent ORM).

### 6.1. Sơ Đồ Thư Mục Dự Án Laravel
```text
fitx-backend/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Api/
│   │   │   │   ├── AuthController.php
│   │   │   │   ├── BranchController.php
│   │   │   │   ├── MemberController.php
│   │   │   │   ├── BookingController.php
│   │   │   │   ├── ProgressController.php
│   │   │   │   └── ReportController.php
│   │   ├── Middleware/
│   │   │   └── RoleMiddleware.php (Kiểm tra vai trò người dùng)
│   │   └── Requests/ (Validate dữ liệu đầu vào của API)
│   │       ├── CreateMemberRequest.php
│   │       └── CreateBookingRequest.php
│   ├── Models/
│   │   ├── User.php
│   │   ├── Branch.php
│   │   ├── Member.php
│   │   ├── Coach.php
│   │   ├── Booking.php
│   │   └── MemberProgress.php
│   ├── Repositories/ (Tầng truy vấn dữ liệu trực tiếp)
│   │   ├── BaseRepositoryInterface.php
│   │   ├── Eloquent/
│   │   │   ├── BaseRepository.php
│   │   │   ├── MemberRepository.php
│   │   │   └── BookingRepository.php
│   │   └── MemberRepositoryInterface.php
│   └── Services/ (Tầng xử lý Logic nghiệp vụ chính)
│       ├── BookingService.php (Xử lý đặt lịch, trừ buổi tập, gửi thông báo)
│       ├── MembershipService.php (Tính toán ngày kích hoạt, thanh toán gói)
│       └── ReportService.php
├── database/
│   ├── migrations/ (Định nghĩa cấu trúc bảng)
│   └── seeders/ (Dữ liệu mẫu ban đầu)
├── routes/
│   └── api.php (Định nghĩa các RESTful Endpoints v1)
└── tests/ (Unit Tests & Integration Tests)
```

---

## 7. Cấu Trúc Frontend VueJS (Vue 3, Vite & Pinia)

Ứng dụng Frontend sử dụng **Vue 3** kết hợp công cụ build siêu tốc **Vite**, quản lý state bằng **Pinia**, router điều phối bằng **Vue Router** và giao diện tối ưu hóa bằng thư viện thành phần **PrimeVue** kết hợp với **Tailwind CSS**.

### 7.1. Sơ Đồ Thư Mục Dự Án VueJS
```text
fitx-frontend/
├── public/
├── src/
│   ├── assets/ (Logo, hình ảnh tĩnh, global css)
│   ├── components/ (Thành phần UI dùng chung)
│   │   ├── Common/
│   │   │   ├── AppHeader.vue
│   │   │   ├── AppSidebar.vue
│   │   │   └── CustomButton.vue
│   │   └── Charts/
│   │       └── ProgressChart.vue (Biểu đồ chỉ số Inbody)
│   ├── layouts/
│   │   ├── AdminLayout.vue (Bố cục cho Super Admin & Manager)
│   │   ├── CoachLayout.vue (Bố cục cho HLV)
│   │   └── MemberLayout.vue (Bố cục giao diện Học viên)
│   ├── router/
│   │   └── index.js (Định nghĩa routes và Navigation Guards kiểm tra phân quyền)
│   ├── services/ (Kết nối API HTTP qua Axios)
│   │   ├── api.js (Cấu hình Axios instance & Interceptors đính kèm Token)
│   │   ├── auth.service.js
│   │   ├── booking.service.js
│   │   └── member.service.js
│   ├── stores/ (Quản lý State tập trung)
│   │   ├── auth.js (Lưu thông tin đăng nhập, token, vai trò)
│   │   ├── branch.js
│   │   └── booking.js
│   ├── views/ (Các trang giao diện chính)
│   │   ├── Auth/
│   │   │   └── Login.vue
│   │   ├── Admin/
│   │   │   ├── Dashboard.vue
│   │   │   ├── BranchList.vue
│   │   │   └── RevenueReport.vue
│   │   ├── Coach/
│   │   │   ├── StudentList.vue
│   │   │   └── SetProgress.vue
│   │   └── Member/
│   │       ├── MyProfile.vue
│   │       ├── BookingCalendar.vue (Lịch đặt hẹn trực quan)
│   │       └── MyProgress.vue (Xem biểu đồ cân nặng & body fat)
│   ├── App.vue
│   └── main.js
├── tailwind.config.js
└── vite.config.js
```

---

## 8. Lộ Trình Phát Triển MVP (Minimum Viable Product)

Lộ trình được thiết kế trong vòng **10 tuần** để đưa ra bản chạy thử nghiệm thực tế (MVP) tập trung vào các tính năng cốt lõi nhất.

```mermaid
gantt
    title Lộ Trình Phát Triển MVP FitX (10 Tuần)
    dateFormat  YYYY-MM-DD
    section Giai đoạn 1: Foundation
    Thiết kế DB & API Spec       :active, p1, 2026-06-01, 7d
    Setup Backend & Auth        :p2, after p1, 7d
    Setup Frontend & UI Theme   :p3, after p1, 7d
    section Giai đoạn 2: Core Functions
    Quản lý Cơ sở & Gói tập     :p4, after p2, 10d
    Quản lý Học viên & Coach    :p5, after p4, 12d
    section Giai đoạn 3: Booking & Progress
    Lịch trống & Đặt lịch tập    :p6, after p5, 14d
    Ghi nhận Inbody & Tiến trình:p7, after p6, 10d
    section Giai đoạn 4: Launch MVP
    Báo cáo cơ bản & Kiểm thử   :p8, after p7, 7d
    Triển khai thử nghiệm (UAT) :p9, after p8, 7d
```

### Chi tiết các Giai đoạn:

1. **Giai đoạn 1: Khởi động & Nền tảng (Tuần 1 - 2)**
   - Setup dự án Laravel & VueJS. Cấu hình Docker Compose chạy PostgreSQL địa phương.
   - Thiết lập hệ thống Authentication (Đăng nhập, đăng xuất, phân quyền Middleware RBAC).
   - Thiết kế giao diện khung (Layouts) cho 3 nhóm đối tượng: Quản trị (Admin/Manager), Coach và Học viên (Responsive cho di động).

2. **Giai đoạn 2: Quản lý Nghiệp vụ Tĩnh (Tuần 3 - 5)**
   - Hoàn thiện nghiệp vụ Quản lý Cơ sở, Quản lý Gói tập (chỉ Super Admin chỉnh sửa).
   - Hoàn thiện nghiệp vụ Quản lý Học viên, Quản lý Coach tại cơ sở (Manager thực hiện).
   - Phân công Coach phụ trách cho Học viên.

3. **Giai đoạn 3: Tương tác Động - Đặt Lịch & Theo Dõi (Tuần 6 - 8)**
   - Phát triển chức năng Coach thiết lập lịch làm việc/khung giờ rảnh theo tuần.
   - Học viên truy cập ứng dụng web/mobile xem lịch của Coach và bấm Đặt lịch (Booking).
   - Tự động hóa điểm danh, trừ buổi tập khả dụng khi Coach xác nhận hoàn thành buổi tập.
   - Tính năng Coach cập nhật chỉ số cân nặng, chiều cao, body fat kèm ảnh Before/After. Vẽ biểu đồ biến động chỉ số cho học viên quan sát.

4. **Giai đoạn 4: Báo Cáo Cơ Bản & Đưa Vào Thử Nghiệm (Tuần 9 - 10)**
   - Xây dựng dashboard báo cáo doanh thu thực tế theo cơ sở/toàn chuỗi cho Super Admin và Manager.
   - Viết Unit Test cho các API cốt lõi (Đặt lịch, Tính trừ buổi tập, Kích hoạt gói tập).
   - Deploy thử nghiệm (UAT) tại 1 chi nhánh thực tế để đánh giá phản hồi, tối ưu UI/UX trước khi mở rộng toàn chuỗi.
