# Đánh Giá Kiến Trúc & Thiết Kế Hệ Thống FitX (Architectural Review)

Tài liệu này đánh giá chi tiết tính đầy đủ, độ an toàn, chuẩn hóa dữ liệu, phân quyền RBAC và hiệu năng của hệ thống FitX dựa trên các tài liệu thiết kế hiện tại. Các phát hiện được phân loại theo mức độ nghiêm trọng: `CRITICAL` (Cần sửa ngay), `WARNING` (Cần lưu ý bổ sung), và `OPTIMIZATION` (Khuyến nghị tối ưu).

---

## 1. Kiểm Tra Tính Đầy Đủ Của Thực Thể & Bảng (Database Schema Gaps)

### 1.1. Thiếu bảng ghi nhận Lịch sử Check-in tại quầy
* **Mức độ: `CRITICAL`**
* **Chi tiết**: Trong `API.md` có endpoint `POST /api/v1/check-in/branch` để ghi nhận học viên quét mã QR ra vào chi nhánh. Tuy nhiên, trong `ERD.md` và mã DDL PostgreSQL **không hề có bảng lưu trữ nhật ký này**. Bảng `bookings` chỉ lưu check-in của buổi tập PT 1-on-1, không lưu lịch sử học viên đến tự tập.
* **Giải pháp**: Bổ sung bảng `member_checkins`:
  ```sql
  CREATE TABLE member_checkins (
      id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
      member_id UUID NOT NULL REFERENCES members(id) ON DELETE CASCADE,
      branch_id UUID NOT NULL REFERENCES branches(id) ON DELETE CASCADE,
      checkin_time TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
      checkout_time TIMESTAMPTZ,
      created_by UUID REFERENCES users(id)
  );
  ```

### 1.2. Thiếu cơ chế tạm dừng gói tập (Package Pausing/Freezing)
* **Mức độ: `WARNING`**
* **Chi tiết**: Nghiệp vụ gym thực tế luôn cho phép học viên tạm dừng gói tập (ví dụ: nghỉ ốm, đi công tác) trong tối đa N ngày. Cấu trúc bảng `member_packages` hiện tại chỉ có `start_date`, `end_date` cố định, dẫn đến không thể tính toán lại ngày hết hạn khi có yêu cầu tạm ngưng gói tập.
* **Giải pháp**: Tạo thêm bảng `package_pauses` để ghi nhận lịch sử tạm dừng:
  ```sql
  CREATE TABLE package_pauses (
      id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
      member_package_id UUID NOT NULL REFERENCES member_packages(id) ON DELETE CASCADE,
      paused_from DATE NOT NULL,
      paused_to DATE,
      reason TEXT,
      created_by UUID REFERENCES users(id)
  );
  ```

---

## 2. Đánh Giá Danh Sách Use Case (Use Case Gaps)

### 2.1. Thiếu Use Case "Đổi Huấn luyện viên phụ trách"
* **Mức độ: `WARNING`**
* **Chi tiết**: Chưa có luồng mô tả khi học viên yêu cầu đổi Coach. Khi quản lý gán Coach mới, cần xử lý các lịch hẹn đã đặt trước đó với Coach cũ.
* **Giải pháp**: Bổ sung Use Case: **UC-206: Thay đổi Huấn luyện viên phụ trách**. Khi thay đổi Coach, hệ thống bắt buộc phải:
  1. Hủy toàn bộ các lịch đặt (`bookings`) chưa diễn ra với Coach cũ.
  2. Giải phóng slot lịch tương ứng trong bảng `coach_schedules` của Coach cũ.

---

## 3. Đánh Giá Danh Sách API (API Specification Gaps)

### 3.1. Thiếu API truy vấn khung giờ rảnh của Coach
* **Mức độ: `CRITICAL`**
* **Chi tiết**: Để học viên có thể đặt lịch tập qua API `POST /api/v1/bookings`, giao diện app bắt buộc phải gọi một API hiển thị các khung giờ trống của Coach trong ngày/tuần đã chọn.
* **Giải pháp**: Bổ sung endpoint:
  * `GET /api/v1/coaches/{id}/available-slots?date=YYYY-MM-DD`
  * Trả về danh sách các `coach_schedules` có `is_booked = false` và chưa bị xóa mềm.

---

## 4. Quan Hệ Database & Chuẩn Hóa Dữ Liệu (Normalization Issues)

### 4.1. Vi phạm chuẩn hóa dữ liệu Inbody (Height Redundancy)
* **Mức độ: `OPTIMIZATION`**
* **Chi tiết**: Bảng `member_progress` lưu trữ chỉ số đo đạc hàng tuần chứa cột `height` (chiều cao). Tuy nhiên, chiều cao của học viên người lớn thực tế không thay đổi hoặc thay đổi cực ít theo tuần.
* **Giải pháp**: Di chuyển cột `height` sang bảng `members` để lưu trữ cố định trong hồ sơ cá nhân. Bảng `member_progress` chỉ tập trung lưu các chỉ số biến động động như `weight`, `body_fat`, `muscle_mass`.

### 4.2. Mảng Specialties vi phạm chuẩn hóa 1NF
* **Mức độ: `WARNING`**
* **Chi tiết**: Cột `coaches.specialties` lưu kiểu mảng `TEXT[]` của PostgreSQL. Điều này vi phạm Dạng chuẩn 1 (1NF - First Normal Form) do chứa thuộc tính đa trị.
* **Giải pháp**: Tách thành một bảng độc lập `specialties` và bảng trung gian `coach_specialties` (quan hệ N-N).

---

## 5. Phân Quyền & Bảo Mật (RBAC Security)

### 5.1. Nguy cơ rò rỉ dữ liệu giữa các Chi nhánh (Data Isolation Leak)
* **Mức độ: `CRITICAL`**
* **Chi tiết**: Rất nhiều API như `GET /api/v1/members/{id}` hay `GET /api/v1/users` chỉ kiểm tra Role (`manager`) mà chưa được cấu hình kiểm tra Middleware/Policy về mặt dữ liệu để giới hạn Manager chi nhánh A chỉ truy cập được dữ liệu chi nhánh A.
* **Giải pháp**: Xây dựng Laravel **Global Scopes** hoặc **Repository Criteria** tự động áp dụng `WHERE branch_id = auth()->user()->branch_id` khi người dùng hiện tại có vai trò `manager`.
