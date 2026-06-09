# Thiết Kế Chi Tiết REST API - Hệ Thống FitX

Tài liệu này đặc tả chi tiết toàn bộ các RESTful API endpoints cho hệ thống FitX. Thiết kế tuân thủ mô hình **Laravel Resource Controller**, xác thực bằng **JWT (JSON Web Token)** và phân quyền theo vai trò **RBAC (Role-Based Access Control)**.

---

## 1. Nguyên Tắc Thiết Kế API & Phân Quyền (RBAC)

### 1.1. JWT Authentication
* Tất cả các API yêu cầu xác thực phải đính kèm Header:  
  `Authorization: Bearer <JWT_TOKEN>`
* API thành công trả về HTTP status code tương ứng (200, 201).
* Nếu Token hết hạn hoặc không hợp lệ, hệ thống trả về mã `401 Unauthorized`.
* Trả về `403 Forbidden` nếu vai trò không được phép truy cập resource đó.

### 1.2. Phân Quyền Vai Trò (Roles & Permissions)
* `super_admin`: Toàn quyền trên toàn bộ hệ thống (tất cả các chi nhánh).
* `manager`: Quyền quản lý trên chi nhánh (`branch_id`) được phân công. Có cơ chế **Cô lập dữ liệu (Data Isolation)** tự động áp dụng (xem mục 1.3).
* `coach`: Quyền thao tác với danh sách học viên mình phụ trách và lịch cá nhân tại chi nhánh đăng ký.
* `member`: Quyền thao tác và xem hồ sơ cá nhân, lịch tập và chỉ số của chính mình.

### 1.3. Cô Lập Dữ Liệu Chi Nhánh (Branch Data Isolation)
* Hệ thống bắt buộc phải thực hiện cô lập dữ liệu giữa các chi nhánh đối với vai trò `manager`:
  - **Tất cả các API truy vấn** (ví dụ: `GET /api/v1/members`, `GET /api/v1/users`, `GET /api/v1/bookings`, `GET /api/v1/reports/*`) khi được gọi bởi người dùng có vai trò `manager` phải được tự động giới hạn phạm vi truy xuất thông tin bằng cách thêm điều kiện lọc: `branch_id = auth()->user()->branch_id`.
  - **Tất cả các API tạo mới/cập nhật** (ví dụ: `POST /api/v1/members`, `PUT /api/v1/users/{id}`) phải kiểm tra xem thực thể đích có thuộc cùng chi nhánh `branch_id` của `manager` hay không. Nếu không trùng khớp, hệ thống phải trả về mã lỗi `403 Forbidden`.
* Đối với `super_admin`, cơ chế này sẽ được bỏ qua nhằm cho phép quản trị toàn bộ hệ thống.

---

## 2. Chi Tiết Các Nhóm API

### 2.1. Nhóm API: Xác Thực (Auth)

#### 1. Đăng nhập (POST `/api/v1/auth/login`)
* **Mô tả**: Xác thực tài khoản người dùng và sinh JWT Token.
* **Validation Rules**:
  - `email`: `required|string|email|max:100`
  - `password`: `required|string|min:6`
* **Response `200 OK`**:
  ```json
  {
    "status": "success",
    "access_token": "eyJhbGciOiJIUzI1NiIsIn...",
    "token_type": "bearer",
    "expires_in": 3600,
    "user": {
      "id": "7f8c5b36-5db2-4d2a-8c7e-97ef0cf4023f",
      "name": "Super Admin",
      "email": "admin@fitx.vn",
      "role": "super_admin",
      "branch_id": null
    }
  }
  ```

#### 2. Đăng xuất (POST `/api/v1/auth/logout`)
* **Mô tả**: Vô hiệu hóa JWT Token hiện tại.
* **Response `200 OK`**:
  ```json
  {
    "status": "success",
    "message": "Successfully logged out"
  }
  ```

#### 3. Refresh Token (POST `/api/v1/auth/refresh`)
* **Mô tả**: Làm mới JWT Token sắp hết hạn.
* **Response `200 OK`**: Trả về cấu trúc token mới tương tự như login.

#### 4. Xem thông tin cá nhân (GET `/api/v1/auth/me`)
* **Mô tả**: Lấy thông tin tài khoản đang đăng nhập dựa trên Token.
* **Response `200 OK`**: Thông tin chi tiết user kèm theo vai trò và chi nhánh (nếu có).

---

### 2.2. Nhóm API: Quản Lý Người Dùng (Users)

#### 1. Danh sách người dùng (GET `/api/v1/users`)
* **Params**: `page`, `limit`, `role`, `branch_id`, `search` (theo name/phone/email)
* **Response `200 OK`**:
  ```json
  {
    "data": [
      {
        "id": "8a3cf8d4-53c8-472b-8a7e-462319ef4bc2",
        "name": "Nguyen Van Manager",
        "email": "manager.q1@fitx.vn",
        "phone": "0987654321",
        "role": "manager",
        "branch_id": "c3a1b8d2-7c8a-4db3-90be-8e01cdab2f15",
        "status": "active",
        "created_at": "2026-06-02T14:14:19Z"
      }
    ],
    "meta": { "current_page": 1, "last_page": 5, "total": 45 }
  }
  ```

#### 2. Thêm mới người dùng (POST `/api/v1/users`)
* **Validation Rules**:
  - `email`: `required|string|email|max:100|unique:users,email,NULL,id,deleted_at,NULL`
  - `password`: `required|string|min:6`
  - `name`: `required|string|max:100`
  - `phone`: `required|string|max:20|unique:users,phone,NULL,id,deleted_at,NULL`
  - `role`: `required|string|in:super_admin,manager,coach,member`
  - `branch_id`: `nullable|uuid|exists:branches,id,deleted_at,NULL`
* **Response `201 Created`**: Trả về object user vừa tạo.

#### 3. Cập nhật người dùng (PUT `/api/v1/users/{id}`)
* **Validation Rules**:
  - `email`: `string|email|max:100|unique:users,email,{id},id,deleted_at,NULL`
  - `password`: `nullable|string|min:6`
  - `name`: `string|max:100`
  - `phone`: `string|max:20|unique:users,phone,{id},id,deleted_at,NULL`
  - `status`: `in:active,suspended`
* **Response `200 OK`**: Trả về dữ liệu cập nhật.

#### 4. Xóa người dùng (DELETE `/api/v1/users/{id}`)
* **Mô tả**: Thực hiện Soft Delete người dùng. Cập nhật `deleted_at` và `deleted_by`.
* **Response `200 OK`**: `{ "status": "success", "message": "User soft-deleted successfully" }`

---

### 2.3. Nhóm API: Cơ Sở/Chi Nhánh (Branches)

#### 1. Đọc danh sách cơ sở (GET `/api/v1/branches`)
* **Response `200 OK`**: Mảng chứa danh sách các chi nhánh đang `active`.

#### 2. Tạo chi nhánh (POST `/api/v1/branches`)
* **Validation Rules**:
  - `name`: `required|string|max:150`
  - `address`: `required|string`
  - `phone`: `required|string|max:20|unique:branches,phone,NULL,id,deleted_at,NULL`
  - `email`: `nullable|email|max:100`
* **Response `201 Created`**

#### 3. Chỉnh sửa chi nhánh (PUT `/api/v1/branches/{id}`)
* **Validation Rules**: tương tự POST nhưng bổ sung bỏ qua kiểm tra trùng phone của chính ID đang sửa.

---

### 2.4. Nhóm API: Huấn Luyện Viên (Coaches)

#### 1. Thêm hồ sơ HLV (POST `/api/v1/coaches`)
* **Validation Rules**:
  - `user_id`: `required|uuid|unique:coaches,user_id,NULL,id,deleted_at,NULL`
  - `branch_id`: `required|uuid|exists:branches,id,deleted_at,NULL`
  - `specialty_ids`: `required|array`
  - `specialty_ids.*`: `uuid|exists:specialties,id,deleted_at,NULL`
  - `bio`: `nullable|string`
* **Response `201 Created`**

#### 2. Lấy thông tin HLV chi tiết (GET `/api/v1/coaches/{id}`)
* **Response `200 OK`**: Lấy thông tin Coach lồng ghép thông tin tài khoản từ bảng `users`.

---

### 2.5. Nhóm API: Học Viên (Members)

#### 1. Đăng ký thông tin học viên (POST `/api/v1/members`)
* **Validation Rules**:
  - `user_id`: `required|uuid|unique:members,user_id,NULL,id,deleted_at,NULL`
  - `branch_id`: `required|uuid|exists:branches,id,deleted_at,NULL`
  - `dob`: `required|date|before:today`
  - `gender`: `required|string|in:male,female,other`
  - `height`: `nullable|numeric|min:1`
  - `address`: `nullable|string`
  - `emergency_contact`: `nullable|string|max:100`
  - `emergency_phone`: `nullable|string|max:20`
* **Response `201 Created`**

#### 2. Chỉ định hoặc thay đổi HLV phụ trách (POST `/api/v1/members/{id}/assign-coach`)
* **Mô tả**: Gán HLV cho học viên hoặc thực hiện đổi HLV phụ trách (UC-206).
* **Validation Rules**:
  - `coach_id`: `nullable|uuid|exists:coaches,id,deleted_at,NULL`
* **Nghiệp vụ đi kèm (UC-206)**: Khi đổi HLV mới, hệ thống tự động:
  1. Hủy toàn bộ các lịch đặt (`bookings`) chưa diễn ra (trạng thái `pending`, `confirmed`) với Coach cũ.
  2. Giải phóng slot lịch tương ứng (`is_booked = false`) trong bảng `coach_schedules` của Coach cũ.
* **Response `200 OK`**

---

### 2.6. Nhóm API: Gói Tập (Membership Packages)

#### 1. Thêm gói tập mới (POST `/api/v1/packages`)
* **Validation Rules**:
  - `name`: `required|string|max:100`
  - `description`: `nullable|string`
  - `duration_months`: `required|integer|min:1`
  - `sessions_count`: `required|integer|min:0`
  - `price`: `required|numeric|min:0`
  - `branch_id`: `nullable|uuid|exists:branches,id,deleted_at,NULL`
* **Response `201 Created`**

---

### 2.7. Nhóm API: Hợp Đồng Gói Tập Học Viên (Membership Contracts)

#### 1. Đăng ký mua gói tập mới (POST `/api/v1/contracts`)
* **Validation Rules**:
  - `member_id`: `required|uuid|exists:members,id,deleted_at,NULL`
  - `package_id`: `required|uuid|exists:membership_packages,id,deleted_at,NULL`
  - `price_paid`: `required|numeric|min:0`
  - `start_date`: `required|date|after_or_equal:today`
  - `payment_method`: `required|string|in:cash,bank_transfer,credit_card,e_wallet`
  - `reference_no`: `nullable|string|max:100`
* **Response `201 Created`**

#### 2. Tạm dừng gói tập (POST `/api/v1/contracts/{id}/pause`)
* **Mô tả**: Ghi nhận yêu cầu tạm dừng gói tập của học viên (freeze gói).
* **Validation Rules**:
  - `paused_from`: `required|date|after_or_equal:today`
  - `paused_to`: `nullable|date|after:paused_from`
  - `reason`: `nullable|string`
* **Response `200 OK`**: Trả về thông tin bản ghi tạm ngưng (`package_pauses`) và thời hạn mới của gói tập được tự động tính toán lại.

---

### 2.8. Nhóm API: Đăng Ký Lịch Rảnh & Hẹn Tập (Appointments)

#### 1. Đăng ký khung giờ làm việc của Coach (POST `/api/v1/coaches/{id}/schedules`)
* **Validation Rules**:
  - `schedules`: `required|array`
  - `schedules.*.schedule_date`: `required|date|after_or_equal:today`
  - `schedules.*.start_time`: `required|date_format:H:i`
  - `schedules.*.end_time`: `required|date_format:H:i|after:schedules.*.start_time`
* **Response `201 Created`**

#### 2. Học viên hoặc Coach đặt lịch tập (POST `/api/v1/bookings`)
* **Validation Rules**:
  - `member_id`: `required|uuid|exists:members,id,deleted_at,NULL`
  - `coach_id`: `required|uuid|exists:coaches,id,deleted_at,NULL`
  - `schedule_id`: `required|uuid|exists:coach_schedules,id,is_booked,false,deleted_at,NULL`
  - `booking_date`: `required|date|after_or_equal:today`
  - `start_time`: `required|date_format:H:i`
  - `end_time`: `required|date_format:H:i|after:start_time`
* **Response `201 Created`**

#### 3. Yêu cầu hủy lịch tập (PUT `/api/v1/bookings/{id}/cancel`)
* **Response `200 OK`**

#### 4. Lấy khung giờ rảnh của Coach (GET `/api/v1/coaches/{id}/available-slots`)
* **Mô tả**: Truy vấn các khung giờ trống/rảnh của Coach trong ngày được chọn để học viên đặt lịch tập.
* **Params**:
  - `date`: `required|date_format:Y-m-d`
* **Response `200 OK`**:
  ```json
  {
    "data": [
      {
        "id": "e67b9c1d-15db-40a2-9e90-c268fdfb52c0",
        "schedule_date": "2026-06-03",
        "start_time": "08:00",
        "end_time": "09:00"
      }
    ]
  }
  ```

---

### 2.9. Nhóm API: Giáo Án Tập Luyện (Training Plans)

#### 1. Tạo giáo án tập luyện (POST `/api/v1/workout-plans`)
* **Validation Rules**:
  - `member_id`: `required|uuid|exists:members,id,deleted_at,NULL`
  - `name`: `required|string|max:150`
  - `description`: `nullable|string`
  - `start_date`: `required|date`
  - `end_date`: `required|date|after_or_equal:start_date`
  - `details`: `required|array|min:1`
  - `details.*.day_of_week`: `required|integer|between:2,8`
  - `details.*.exercise_name`: `required|string|max:150`
  - `details.*.sets`: `required|integer|min:1`
  - `details.*.reps`: `required|integer|min:1`
  - `details.*.weight_kg`: `nullable|numeric|min:0`
  - `details.*.rest_seconds`: `nullable|integer|min:0`
* **Response `201 Created`**

---

### 2.10. Nhóm API: Điểm Danh & Check-in (Attendance)

#### 1. Check-in thẻ thành viên tại quầy (POST `/api/v1/check-in/branch`)
* **Mô tả**: Ghi nhận học viên quét mã QR ra vào chi nhánh.
* **Validation Rules**:
  - `member_id`: `required|uuid|exists:members,id,deleted_at,NULL`
  - `branch_id`: `required|uuid|exists:branches,id,deleted_at,NULL`
* **Response `200 OK`**: Trả về bản ghi checkin thành công và lưu vào bảng `member_checkins`.

#### 2. Điểm danh buổi tập PT (PUT `/api/v1/bookings/{id}/attendance`)
* **Validation Rules**:
  - `status`: `required|string|in:attended,absent`
  - `notes`: `nullable|string`
* **Response `200 OK`**

---

### 2.11. Nhóm API: Chỉ Số Hình Thể (Measurements)

#### 1. Lưu chỉ số đo hình thể (POST `/api/v1/members/{member_id}/progress`)
* **Validation Rules**:
  - `weight`: `required|numeric|min:1`
  - `body_fat`: `nullable|numeric|between:0,100`
  - `muscle_mass`: `nullable|numeric|min:0`
  - `before_photo`: `nullable|image|mimes:jpeg,png,jpg|max:2048`
  - `after_photo`: `nullable|image|mimes:jpeg,png,jpg|max:2048`
  - `notes`: `nullable|string`
* **Response `201 Created`**

---

### 2.12. Nhóm API: Báo Cáo (Reports)

#### 1. Báo cáo doanh thu (GET `/api/v1/reports/revenue`)
* **Params**: `branch_id`, `start_date`, `end_date`, `group_by`
* **Response `200 OK`**

#### 2. Báo cáo đánh giá & hiệu suất của Coach (GET `/api/v1/reports/coaches`)
* **Params**: `branch_id`
* **Response `200 OK`**
