# Thiết Kế Kiến Trúc Source Code - Hệ Thống FitX

Tài liệu này định nghĩa cấu trúc thư mục, kiến trúc phân tầng, quy ước đặt tên và tiêu chuẩn lập trình (Coding Standard) cho cả phần Backend (Laravel 12) và Frontend (Vue 3, TypeScript).

---

## 1. Kiến Trúc Backend (Laravel 12)

Backend FitX áp dụng kiến trúc phân tầng kết hợp giữa **Repository Pattern**, **Service Layer**, và **Action Layer (Single Responsibility Actions)** để giữ cho mã nguồn dễ bảo trì, dễ viết kiểm thử (Unit Test) và tuân thủ nguyên tắc SOLID.

### 1.1. Luồng Đi Của Dữ Liệu (Data Flow)
```text
Request ➔ HTTP Controller ➔ Action Layer ➔ Service Layer ➔ Repository Layer ➔ Eloquent Model ➔ DB
```
* **Controller**: Chỉ làm nhiệm vụ tiếp nhận Request, gọi đúng **Action** hoặc **Service**, và trả về Response (thông qua Eloquent Resources). Không xử lý logic nghiệp vụ tại đây.
* **Action (Single Responsibility)**: Xử lý một nhiệm vụ duy nhất (ví dụ: `CreateBookingAction`). Giúp code dễ tái sử dụng ở các giao diện khác nhau (API, Web, Console Command).
* **Service**: Quản lý luồng nghiệp vụ phức tạp liên quan tới nhiều thực thể (ví dụ: `PaymentService` phối hợp giao dịch, gửi email hóa đơn, gia hạn gói tập).
* **Repository**: Cô lập tầng truy vấn cơ sở dữ liệu. Tất cả câu lệnh SQL/Eloquent (như `where`, `join`, `orderBy`) đều được viết tại đây, không viết ở Controller hay Service.

---

### 1.2. Cấu Trúc Thư Mục Backend
```text
fitx-backend/
├── app/
│   ├── Actions/                  # Lớp Action (mỗi file thực hiện một nhiệm vụ duy nhất)
│   │   ├── Auth/
│   │   │   └── LoginAction.php
│   │   ├── Booking/
│   │   │   ├── CreateBookingAction.php
│   │   │   └── CancelBookingAction.php
│   │   ├── Contract/
│   │   │   └── PausePackageAction.php # Tạm dừng gói tập
│   │   └── Progress/
│   │       └── RecordMeasurementAction.php
│   ├── Http/
│   │   ├── Controllers/
│   │   │   └── Api/
│   │   │       └── V1/
│   │   │           ├── AuthController.php
│   │   │           ├── BookingController.php
│   │   │           ├── MemberController.php
│   │   │           └── ContractController.php
│   │   ├── Middleware/
│   │   │   └── BranchIsolationMiddleware.php # Middleware cô lập dữ liệu
│   │   └── Requests/             # Form Requests validate dữ liệu đầu vào
│   │       └── Booking/
│   │           └── StoreBookingRequest.php
│   ├── Models/                   # Định nghĩa Eloquent Models & Relationships
│   │   ├── User.php
│   │   ├── Member.php
│   │   ├── Booking.php
│   │   ├── Specialty.php         # Model chuyên môn
│   │   ├── MemberCheckin.php     # Model check-in tại quầy
│   │   └── PackagePause.php      # Model tạm dừng gói tập
│   ├── Repositories/             # Tầng lưu trữ truy vấn dữ liệu
│   │   ├── Contracts/            # Định nghĩa Interfaces
│   │   │   ├── BaseRepositoryInterface.php
│   │   │   ├── UserRepositoryInterface.php
│   │   │   ├── BookingRepositoryInterface.php
│   │   │   ├── SpecialtyRepositoryInterface.php
│   │   │   ├── MemberCheckinRepositoryInterface.php
│   │   │   └── PackagePauseRepositoryInterface.php
│   │   └── Eloquent/             # Triển khai thực tế của Interfaces
│   │       ├── BaseRepository.php
│   │       ├── UserRepository.php
│   │       ├── BookingRepository.php
│   │       ├── SpecialtyRepository.php
│   │       ├── MemberCheckinRepository.php
│   │       └── PackagePauseRepository.php
│   ├── Services/                 # Tầng nghiệp vụ liên kết
│   │   ├── AttendanceService.php
│   │   └── PaymentService.php
│   └── Providers/
│       └── RepositoryServiceProvider.php # Đăng ký bind Interface với Eloquent Concrete
```

---

### 1.3. Tiêu Chuẩn Viết Code Backend (Laravel 12)
* **Khai báo nghiêm ngặt (Strict Types)**: Mỗi file PHP bắt buộc khai báo `declare(strict_types=1);` ở dòng đầu tiên.
* **Tiêu chuẩn PSR**: Tuân thủ chuẩn PSR-1, PSR-12 cho PHP code style.
* **Cô lập dữ liệu theo chi nhánh (Branch Data Isolation)**:
  - Hệ thống bắt buộc phải tự động lọc dữ liệu của chi nhánh đối với vai trò `manager`.
  - Triển khai **Eloquent Global Scope** (`app/Models/Scopes/BranchScope.php`) hoặc áp dụng tự động tại **Repository** khi thực hiện truy vấn:
    ```php
    // Ví dụ áp dụng Global Scope trong Model
    protected static function booted()
    {
        static::addGlobalScope('branch_filter', function (Builder $builder) {
            if (auth()->check() && auth()->user()->role === 'manager') {
                $builder->where('branch_id', auth()->user()->branch_id);
            }
        });
    }
    ```
  - Đối với các thao tác tạo/sửa đổi/xóa tài nguyên, Form Requests hoặc Policy phải xác thực quyền sở hữu chi nhánh:
    ```php
    public function authorize(): bool
    {
        $user = auth()->user();
        if ($user->role === 'manager') {
            return $this->route('member')->branch_id === $user->branch_id;
        }
        return true;
    }
    ```
* **Quy ước đặt tên (Naming Convention)**:
  - **Class / Interface / Controller / Model**: PascalCase (ví dụ: `BookingController`, `UserRepositoryInterface`).
  - **Methods / Variables**: camelCase (ví dụ: `getUserByEmail`, `activeMember`).
  - **Database columns / Relations**: snake_case (ví dụ: `branch_id`, `hasMany`).
  - **API Routes**: kebab-case (ví dụ: `/api/v1/member-packages`).

---

## 2. Kiến Trúc Frontend (Vue 3 + TypeScript + Tailwind)

Giao diện Frontend của FitX được tổ chức theo kiến trúc **Domain-Driven Modules** (còn gọi là kiến trúc phân hệ). Thay vì gom tất cả views vào một thư mục và components vào thư mục khác, chúng ta chia nhỏ ứng dụng thành các phân hệ nghiệp vụ độc lập.

### 2.1. Cấu Trúc Thư Mục Frontend
```text
fitx-frontend/
├── src/
│   ├── assets/                   # CSS, Fonts, Images
│   │   └── css/
│   │       └── main.css          # Cấu hình Tailwind CSS
│   ├── components/               # Các component dùng chung cho toàn dự án (Global UI)
│   │   ├── BaseButton.vue
│   │   ├── BaseInput.vue
│   │   └── BaseModal.vue
│   ├── layouts/                  # Bố cục giao diện hệ thống
│   │   ├── AdminLayout.vue
│   │   └── AuthLayout.vue
│   ├── modules/                  # Kiến trúc phân hệ (Domain-Driven Modules)
│   │   ├── auth/                 # Phân hệ Xác thực
│   │   │   ├── components/       # Component nội bộ của phân hệ
│   │   │   │   └── LoginForm.vue
│   │   │   ├── views/            # Các trang của phân hệ
│   │   │   │   └── LoginView.vue
│   │   │   ├── services/         # Kết nối API xác thực
│   │   │   │   └── auth.api.ts
│   │   │   ├── store/            # Pinia store quản lý trạng thái auth
│   │   │   │   └── auth.store.ts
│   │   │   ├── types.ts          # Định nghĩa TypeScript Types/Interfaces
│   │   │   └── routes.ts         # Routes của riêng phân hệ
│   │   ├── bookings/             # Phân hệ đặt lịch tập
│   │   └── members/              # Phân hệ quản lý học viên
│   ├── services/                 # Cấu hình HTTP Client (Axios) dùng chung
│   │   └── http-client.ts
│   ├── router/                   # Cấu hình Router tổng hợp từ các phân hệ
│   │   └── index.ts
│   ├── App.vue
│   └── main.ts
├── tailwind.config.js
├── tsconfig.json
└── vite.config.js
```

---

### 2.2. Tiêu Chuẩn Viết Code Frontend
* **Composition API**: Bắt buộc sử dụng cú pháp `<script setup lang="ts">`.
* **TypeScript Strict Mode**: Không sử dụng kiểu dữ liệu `any`. Định nghĩa rõ các Interface/Type cho DTO (Data Transfer Object) nhận được từ REST API.
* **Tailwind CSS Utility-First**: Hạn chế viết CSS tùy chỉnh trong thẻ `<style>`, ưu tiên dùng các class tiện ích của Tailwind. Nếu cần tùy biến cao, sử dụng các biến CSS chung (CSS Variables) định nghĩa tại `main.css`.
* **Quy ước đặt tên**:
  - **Component Files**: PascalCase và luôn có từ 2 từ trở lên để tránh trùng thẻ HTML mặc định (ví dụ: `MemberList.vue`, `BaseCard.vue`).
  - **Views Files**: Thêm hậu tố `View` (ví dụ: `DashboardView.vue`, `BookingView.vue`).
  - **Stores**: camelCase kèm hậu tố `Store` (ví dụ: `useAuthStore.ts`).
  - **Interfaces / Types**: PascalCase và bắt đầu bằng ký tự `I` hoặc đặt tên danh từ trực tiếp (ví dụ: `IUser`, `IBooking`).
* **Linter & Formatter**: Sử dụng ESLint chuẩn của Vue kết hợp Prettier để tự động hóa định dạng mã nguồn.
