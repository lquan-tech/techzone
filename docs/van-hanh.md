# TECHZONE · Hướng dẫn cài đặt và vận hành

[Giới thiệu đồ án](../README.md) · [Website minh họa](https://filfelon.cv/)

Tài liệu này trình bày cách chạy thử với SQLite, cài đặt với MySQL, cấu hình các dịch vụ bên ngoài, quản lý dữ liệu mẫu và triển khai ứng dụng Laravel trên Railway.

---

## Mục lục

- [Tính năng](#tính-năng)
- [Công nghệ](#công-nghệ)
- [Yêu cầu hệ thống](#yêu-cầu-hệ-thống)
- [Chạy thử với SQLite](#chạy-thử-với-sqlite)
- [Cài đặt với MySQL](#cài-đặt-với-mysql)
- [Cấu hình `.env` quan trọng](#cấu-hình-env-quan-trọng)
- [Tài khoản demo](#tài-khoản-demo)
- [Thanh toán VietQR](#thanh-toán-vietqr)
- [Đăng nhập Google / Facebook](#đăng-nhập-google--facebook)
- [Dữ liệu & hình ảnh sản phẩm](#dữ-liệu--hình-ảnh-sản-phẩm)
- [Trợ lý AI](#trợ-lý-ai)
- [Các lệnh hay dùng](#các-lệnh-hay-dùng)
- [Cấu trúc thư mục](#cấu-trúc-thư-mục)
- [Kiểm thử tự động](#kiểm-thử-tự-động)
- [Bảo mật](#bảo-mật)
- [Triển khai trên Railway](#triển-khai-trên-railway)
- [Triển khai production thủ công](#triển-khai-production-thủ-công)

---

## Tính năng

### Cửa hàng

- **Trang chủ**: banner + hero product nổi bật, 6 danh mục chính, 8 sản phẩm nổi bật cân bằng đa ngành hàng (Laptop, MacBook, Điện thoại, Tablet, PC – Màn hình), sản phẩm mới nhất, thương hiệu, bài viết blog.
- **Danh mục & Bộ lọc cấu hình chuyên sâu (`ProductFilterService`)**:
  - Bộ lọc theo thiết bị (`Laptop`, `MacBook`, `Máy PC`, `Điện thoại`) tích hợp gọn trong bảng bộ lọc tông xanh chủ đạo, hỗ trợ **thu gọn / mở rộng** linh hoạt trên cả desktop và mobile.
  - **Laptop**: lọc theo Nhu cầu (`Gaming`, `Văn phòng`, `Đồ hoạ`, `Mỏng nhẹ`), Hãng, CPU (`Intel Core i3/i5/i7/i9/Ultra`, `Ryzen 5/7`, `Apple M2/M3/M4`), Chuẩn & dung lượng RAM, SSD, Card đồ hoạ (`RTX 4050/4060/4070/5050/5060/5070`, Onboard), Kích thước màn hình và Khoảng giá.
  - **MacBook**: lọc theo Dòng (`MacBook Air` / `MacBook Pro`), Chip Apple Silicon (`M2` / `M3` / `M4` / `M5` / `M4 Pro / Max`), Unified Memory (`8GB`–`36GB`), SSD, Kích thước màn hình (`13.6"`, `14.2"`, `15.3"`, `16.2"`).
  - **Máy PC**: lọc theo Nhu cầu (`PC Gaming`, `PC Đồ Hoạ`, `PC Giả Lập`, `PC AI`, `PC Mini`, `PC Văn Phòng`), Hãng (`PC Phong Vũ`, `PC STAR`, `ASRock`, `ASUS`, `MSI`, `GIGABYTE`, `Dell`, `HP`), CPU, RAM, SSD, VGA (`RTX 3050` → `RTX 5060 / 5060Ti`, `RTX 4080/4090`).
  - **Điện thoại**: lọc theo Hãng (`iPhone`, `Samsung`, `Xiaomi`, `OPPO`, `vivo / iQOO`, `realme`, `Google Pixel`), Nhu cầu, Bộ nhớ trong (`64GB`–`2TB`), RAM (`3GB`–`16GB`), Chip (`Apple A11` → `A20 / A20 Pro`, `Snapdragon`, `Dimensity`, `Exynos`), Màn hình, Dung lượng Pin (`< 4000 mAh` → `> 5000 mAh`).
  - Nhập giá chính xác bằng đồng hoặc dùng thanh trượt (bước 500.000₫) rồi bấm **Áp dụng giá**. Thang giá bao phủ cả phiên bản đắt nhất trong danh sách. Để trống giá tối đa nếu không giới hạn. Khi đổi cấu hình hoặc thứ tự sắp xếp, các điều kiện khác được giữ lại.
  - Hiển thị chip bộ lọc đang áp dụng kèm nút xoá từng điều kiện hoặc xoá tất cả.
- **Chi tiết sản phẩm & Chọn dung lượng**:
  - Các dòng điện thoại được **gộp gọn theo model**, hiển thị đầy đủ từ **iPhone X → iPhone 18 & iPhone Duo** cùng các flagship Android. Cho phép **chọn dung lượng (`64GB`–`2TB`) ngay bên trong trang sản phẩm**, tự động cập nhật giá, giảm giá, tồn kho và lưu phiên bản (`variant`) vào giỏ hàng / đơn hàng.
  - Gallery ảnh WebP nhiều góc chụp, bảng thông số kỹ thuật đầy đủ, sản phẩm liên quan.
- **Đánh giá & nhận xét**: khách vãng lai chờ quản trị viên duyệt. Chỉ tính điểm các nhận xét đang hiển thị. Nhãn “Đã mua hàng” yêu cầu đúng tài khoản và sản phẩm trong đơn đã hoàn thành. Sửa nhận xét đã bị ẩn không tự mở lại.
- **Tìm kiếm**: theo tên, SKU, mô tả; gợi ý sản phẩm tức thì khi gõ (AJAX) và hỗ trợ bộ lọc cấu hình ngay trên trang kết quả.
- **Tư vấn và so sánh**: `/chon-laptop` lấy tối đa 3 mẫu còn hàng theo nhu cầu và ngân sách. Ưu tiên giá thấp, dung lượng pin (Wh) hoặc hiệu năng (GPU rời rồi RAM lắp sẵn). Có thể hỏi trợ lý về đúng các mẫu này hoặc so sánh ngay. `/so-sanh` giữ tối đa 3 mẫu trong phiên, hiển thị giá theo dung lượng, chênh lệch với giá thấp nhất và cho ẩn các thông số giống nhau.
- **Bảo hành**: `/bao-hanh` tra bằng serial hoặc IMEI, không trả về thông tin người mua. `/chinh-sach` thông tin giao hàng, đổi trả.
- **Giỏ hàng**: thêm/sửa/xoá, nút tăng/giảm số lượng, **hỗ trợ thao tác vuốt trái để xoá trên mobile**, tự giữ giỏ cho khách vãng lai và gộp giỏ khi đăng nhập.
- **Thanh toán**: thông tin nhận hàng, COD, chuyển khoản ngân hàng qua VietQR, mã giảm giá, trừ kho an toàn trong transaction, sinh mã đơn hàng.
- **Tài khoản**: đăng ký, đăng nhập, đăng xuất, cập nhật hồ sơ & đổi mật khẩu (`/tai-khoan`), xem lịch sử đơn hàng (`/tai-khoan/don-hang`).
- **Blog**: danh sách và chi tiết bài viết.
- **Trợ lý AI**: chat tư vấn sản phẩm theo nhu cầu/ngân sách, tự động fallback chế độ quy tắc khi chưa cấu hình API key.

### Quản trị (`/admin`)

- `/admin`: doanh thu đơn hoàn thành và đã thu đủ trong 30 ngày (gồm phí giao hàng), mẫu bán chạy và cảnh báo khi kho chung **hoặc** một phiên bản của sản phẩm đang bán còn ≤ 5.
- **Chuyển đổi trong 30 ngày**: mỗi phiên chỉ tính một lần ở từng bước, kể cả đơn đã huỷ. Báo cáo theo thiết bị hiển thị tỷ lệ tìm kiếm trống (không tính chuyển trang), xem máy → thêm giỏ, vào thanh toán → đặt đơn và chuyển khoản → đã thu. Chỉ số cuối tính theo đơn chuyển khoản có số tiền dương và có thông tin thiết bị. Hệ thống bỏ qua các thao tác của quản trị viên, dùng mã phiên ngẫu nhiên và dọn mốc phiên sau 90 ngày.
- `/admin/san-pham`: tạo, sửa, ẩn sản phẩm; quản lý biến thể, giá, kho và bảo hành. Có thể xoá khi chưa có đơn, giỏ hàng, đánh giá tham chiếu. Nếu tồn kho đổi trong lúc sửa, tải lại biểu mẫu trước khi lưu.
- `/admin/danh-muc`: quản lý danh mục hai cấp, thương hiệu và mã giảm giá (theo giờ Việt Nam).
- `/admin/don-hang`: xác nhận → đóng gói (tuỳ chọn) → bàn giao vận chuyển → hoàn thành. Đơn chuyển khoản cần thu đủ trước khi đóng gói hoặc giao. Khi huỷ đơn hoặc nhận hàng trả, hệ thống hoàn kho và lượt mã đúng một lần. Lịch sử ghi tồn trước/sau theo sản phẩm và phiên bản. Với đơn đã thu tiền, hoàn tiền thực tế tại ngân hàng trước khi ghi nhận mã giao dịch hoàn. Sau khi giao, mở đơn để nhập serial / IMEI từng máy.
- `/admin/doi-soat`: tra cứu lịch sử SePay, nhập mã đơn và ghi chú để gán khoản chưa khớp cho một đơn chuyển khoản còn hạn, chưa thu và bằng đúng số tiền. Bỏ trống mã đơn nếu chỉ ghi nhận kết quả xử lý bên ngoài. Không thể dùng lại khoản đã xử lý.
- Quản lý ảnh sản phẩm (`/admin/san-pham/{product}/anh`): upload tối đa 10 ảnh/lần, tự chuẩn hoá WebP, xoá ảnh.
- Quản lý đánh giá (`/admin/danh-gia`): duyệt, ẩn hoặc xoá nhận xét của khách hàng.
- Bảo vệ phân quyền bằng middleware `EnsureAdmin` (`is_admin = 1`).

### Đăng nhập

- Đăng nhập bằng email/mật khẩu (session + CSRF + rate limit).
- Đăng nhập bằng **Google** và **Facebook** qua Laravel Socialite.
- Tự tạo tài khoản mới hoặc liên kết với tài khoản đã có theo email.

---

## Công nghệ

| Thành phần | Công nghệ |
|---|---|
| Back-end | PHP 8.2+ · Laravel 12 |
| Database | MySQL 8.0.21+ / MariaDB 10.6+ (production) · SQLite có JSON1 (local/test) |
| Front-end | Blade · CSS thuần · JavaScript tối giản |
| Đăng nhập social | Laravel Socialite (Google, Facebook) |
| Build front-end | Không bắt buộc (site dùng file tĩnh trong `public/`) |
| Kiểm thử | PHPUnit 11 · SQLite và MySQL |

---

## Yêu cầu hệ thống

- **PHP >= 8.2** với các extension: `openssl`, `pdo_mysql`, `mbstring`, `fileinfo`, `curl`, `gd` hỗ trợ JPEG/WebP và AVIF nếu tải ảnh AVIF. Cài `pdo_sqlite` để chạy bộ kiểm thử mặc định.
- **Composer 2**.
- **MySQL 8.0.21+** hoặc **MariaDB 10.6+** (hoặc dùng **SQLite** có JSON1 ở local).

Kiểm tra nhanh:

```bash
php -v
composer -V
mysql --version
```

---

## Chạy thử với SQLite

Cần PHP 8.2+, Composer 2 và `pdo_sqlite` có hỗ trợ JSON. Nếu đã giải nén mã nguồn, mở terminal tại thư mục chứa `artisan` và bắt đầu từ `composer install`.

```bash
git clone https://github.com/lquan-tech/techzone.git
cd techzone
composer install
php -r "file_exists('.env') || copy('.env.example', '.env');"
```

Trong `.env`, thay toàn bộ khối từ `DB_CONNECTION` đến `DB_PASSWORD` bằng `DB_CONNECTION=sqlite`. Khi không khai báo `DB_DATABASE`, Laravel dùng tệp mặc định `database/database.sqlite`.

```bash
php -r "file_exists('database/database.sqlite') || touch('database/database.sqlite');"
php artisan key:generate
php artisan migrate --seed
php artisan catalog:sync-external
php artisan serve
```

Với cơ sở dữ liệu trống, bộ dữ liệu mẫu tạo 377 sản phẩm đang hiển thị và [hai tài khoản demo](#tài-khoản-demo). Mở [cửa hàng](http://127.0.0.1:8000) trong cửa sổ thường và [trang quản trị](http://127.0.0.1:8000/admin) trong cửa sổ ẩn danh để dùng đồng thời hai tài khoản.

Để thử tính năng tự hủy đơn quá hạn, chạy `php artisan schedule:work` trong một terminal khác. Xem [Email và tác vụ nền](#email-và-tác-vụ-nền) để chạy hàng đợi gửi thư.

---

## Cài đặt với MySQL

### 1. Lấy mã nguồn

```bash
git clone https://github.com/lquan-tech/techzone.git
cd techzone
```

### 2. Cài dependency PHP

```bash
composer install
```

### 3. Tạo file môi trường

```bash
# Windows (PowerShell)
Copy-Item .env.example .env

# macOS / Linux
cp .env.example .env
```

Sinh khoá ứng dụng:

```bash
php artisan key:generate
```

### 4. Tạo database và cấu hình kết nối

Tạo database (ví dụ bằng MySQL CLI):

```sql
CREATE DATABASE techzone CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'techzone'@'localhost' IDENTIFIED BY 'Techzone@12345';
GRANT ALL PRIVILEGES ON techzone.* TO 'techzone'@'localhost';
FLUSH PRIVILEGES;
```

Mở `.env` và kiểm tra:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=techzone
DB_USERNAME=techzone
DB_PASSWORD=Techzone@12345
```

### 5. Tạo bảng, dữ liệu mẫu & đồng bộ catalog thật

```bash
php artisan migrate --seed
php artisan catalog:sync-external
```

- `php artisan migrate --seed`: tạo bảng, dữ liệu mẫu cốt lõi (73 sản phẩm gồm Laptop, MacBook, PC, Tablet và toàn bộ các dòng iPhone gộp dung lượng).
- `php artisan catalog:sync-external`: đồng bộ nhanh toàn bộ sản phẩm & ảnh thật WebP từ snapshot **MobileCity** + **PhongVu** (tương thích cả **SQLite** lẫn **MySQL**, không cần cào mạng lại). Xem chi tiết tại mục [Dữ liệu & hình ảnh sản phẩm](#dữ-liệu--hình-ảnh-sản-phẩm).

### 6. Chạy website

```bash
php artisan serve
```

Mở **<http://127.0.0.1:8000>**.

> **Quan trọng:** hãy dùng đúng host trong `APP_URL` (mặc định là `127.0.0.1`), đừng mở `localhost` nếu OAuth chỉ được cấu hình cho `127.0.0.1`. Ứng dụng đã tự chuyển host sai về host chuẩn, nhưng cấu hình OAuth trên Google/Meta vẫn phải khớp.

---

## Cấu hình `.env` quan trọng

| Biến | Ý nghĩa | Ví dụ |
|---|---|---|
| `APP_NAME` | Tên website | `TECHZONE` |
| `APP_URL` | URL gốc, dùng để tạo link và callback OAuth | `http://127.0.0.1:8000` |
| `APP_ENV` | Môi trường | `local` khi dev, `production` khi deploy |
| `APP_DEBUG` | Hiện lỗi chi tiết | `true` khi dev, `false` khi deploy |
| `SHOP_SUPPORT_PHONE` / `SHOP_SUPPORT_EMAIL` | Đầu mối liên hệ ở chân trang, chỉ hiển thị khi cấu hình | Điền số điện thoại và email hỗ trợ thực tế |
| `DB_*` | Kết nối MySQL | Xem phía trên |
| `SESSION_DRIVER` | Nơi lưu session | `database` |
| `SESSION_COOKIE` | Tên cookie session | `techzone_session` |
| `GOOGLE_CLIENT_ID` / `GOOGLE_CLIENT_SECRET` | OAuth Google | Lấy từ Google Cloud Console |
| `FACEBOOK_CLIENT_ID` / `FACEBOOK_CLIENT_SECRET` | OAuth Facebook | Lấy từ Meta for Developers |
| `AI_BASE_URL` / `AI_API_KEY` / `AI_MODEL` | API trợ lý AI (tuỳ chọn) | `https://api.deepseek.com/v1` |

Sau mỗi lần sửa `.env`, chạy:

```bash
php artisan config:clear
```

---

## Tài khoản demo

Các tài khoản dưới đây do `ContentSeeder` tạo khi khởi tạo cơ sở dữ liệu mẫu trên máy cá nhân.

| Vai trò | Email | Mật khẩu |
|---|---|---|
| Khách hàng | `khach@techzone.test` | `Khach@12345` |
| Quản trị | `admin@techzone.test` | `Admin@12345` |

Trang quản trị: **<http://127.0.0.1:8000/admin>**

Mã giảm giá mẫu:

- `WELCOME10` — giảm 10%, tối đa 500.000₫ cho đơn từ 5.000.000₫.
- `FREESHIP` — giảm 200.000₫ cho đơn từ 3.000.000₫.

---

## Thanh toán VietQR

Website hỗ trợ 2 hình thức:

- **COD**: thanh toán khi nhận hàng.
- **Chuyển khoản ngân hàng / VietQR**: sau khi đặt hàng, trang thành công hiển thị mã QR, số tài khoản, số tiền và nội dung chuyển khoản.

### Cấu hình

Thêm vào `.env` (local) hoặc biến môi trường trên Railway:

```dotenv
VIETQR_BANK_ID=970436
VIETQR_ACCOUNT_NO=0123456789
VIETQR_ACCOUNT_NAME=TECHZONE
VIETQR_TEMPLATE=compact2
```

- `VIETQR_BANK_ID`: mã BIN ngân hàng (6 chữ số), ví dụ:
  - Vietcombank: `970436`
  - Techcombank: `970407`
  - MB Bank: `970422`
  - ACB: `970416`
  - BIDV: `970418`
  - VietinBank: `970415`
  - TPBank: `970423`
  - VPBank: `970432`
- `VIETQR_ACCOUNT_NO`: số tài khoản nhận tiền.
- `VIETQR_ACCOUNT_NAME`: tên chủ tài khoản (viết hoa, không dấu).
- `VIETQR_TEMPLATE`: `compact2` (mặc định) hoặc `qr_only`.

Nếu chưa điền `VIETQR_BANK_ID` / `VIETQR_ACCOUNT_NO`, trang thành công vẫn hiển thị thông báo nhân viên sẽ gửi thông tin tài khoản.

### Đối soát tự động qua SePay

Ảnh VietQR chỉ chứa chỉ dẫn thanh toán. Để ghi nhận tiền tự động, tạo [webhook ngân hàng SePay](https://developer.sepay.vn/vi/sepay-webhooks/tich-hop-webhook):

1. Chọn tài khoản đúng với `VIETQR_ACCOUNT_NO`, sự kiện **Có tiền vào**, định dạng JSON, URL `https://<tên-miền>/api/payments/sepay`.
2. Chọn [HMAC-SHA256](https://developer.sepay.vn/vi/sepay-webhooks/xac-thuc). Cấu hình `SEPAY_WEBHOOK_SECRET` bằng secret của webhook và `SEPAY_GATEWAY` bằng trường `gateway` ngân hàng gửi (ví dụ `Vietcombank`). Để trống nếu chỉ đối soát bằng tay.
3. Nội dung chuyển khoản phải chứa một mã đơn `TT` + 6 chữ số + 8 ký tự chữ/số; nếu dùng bộ tách mã của SePay, trường `code` phải khớp trọn mã. Hệ thống kiểm chữ ký, thời gian ký (±5 phút), ngân hàng, tài khoản, chiều tiền, hạn đơn và số tiền. Chỉ nhận một lần cho mỗi `id` giao dịch. Trạng thái **đã thu** tách biệt với bước **xác nhận đơn** của nhân viên.
4. Thử bằng giao dịch mô phỏng trong [Test mode](https://developer.sepay.vn/vi/tien-ich-khac/test-mode). Các khoản sai mã, lệch tiền hoặc chuyển muộn được đưa vào `/admin/doi-soat`, không tự ghi nhận đã thu. Nếu thiếu cấu hình, endpoint trả 503.

Đơn chuyển khoản chưa thanh toán giữ hàng 30 phút; `orders:expire` chạy mỗi phút để huỷ đơn quá hạn và hoàn kho, lượt mã. Trang thanh toán kiểm tra trạng thái mỗi 15 giây khi đang mở. Khách vãng lai có thể tải lại hướng dẫn trong cùng phiên tối đa 2 giờ, hoặc dùng liên kết ký số 7 ngày trong email. Đơn có tài khoản yêu cầu đăng nhập đúng chủ đơn. Thời hạn truy cập không kéo dài thời gian giữ hàng.

### Email và tác vụ nền

Đặt `APP_URL` đúng tên miền công khai, `QUEUE_CONNECTION=database`, `MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS` và `MAIL_FROM_NAME`. Sau khi đổi biến môi trường, làm mới config và khởi động lại worker. `MAIL_MAILER=log` chỉ ghi email vào log. Email cập nhật được xếp hàng sau khi giao dịch tạo/cập nhật đơn đã commit.

Khi chạy ngoài Docker, ngoài web server cần hai tiến trình riêng:

```bash
php artisan schedule:work
php artisan queue:work --tries=3 --timeout=60
```

Có thể thay `schedule:work` bằng cron gọi `php artisan schedule:run` mỗi phút. Kiểm tra `php artisan schedule:list`, `php artisan queue:failed`.

### Nâng cấp lên API VietQR chính thức

Trang web đang dùng ảnh QR miễn phí từ `img.vietqr.io`. Nếu bạn có tài khoản merchant tại [vietqr.vn](https://vietqr.vn/merchant/request), có thể dùng API chính thức (`dev.vietqr.org` cho sandbox, `api.vietqr.org` cho production) để:

- Tạo QR động theo từng đơn hàng
- Nhận callback biến động số dư và tự động xác nhận thanh toán
- Đối soát giao dịch qua API Transaction Sync

API chính thức cần bộ credentials do VietQR cấp (username/password Basic Auth, access token, secret/checksum) và một URL callback HTTPS công khai. Repo chưa tích hợp sẵn vì cần tài khoản merchant thực tế.

### MoMo

MoMo cần tài khoản merchant/partner chính thức (`partnerCode`, `accessKey`, `secretKey`) và API tạo payment + webhook xác nhận. Repo hiện chưa tích hợp MoMo; nếu có bộ credentials, có thể bổ sung sau.

---

## Đăng nhập Google / Facebook

### Nguyên tắc chung

Đăng nhập social thất bại gần như luôn đến từ **một trong ba nguyên nhân**:

1. **Redirect URI không khớp 100%** với cấu hình trên Google/Meta (kể cả `http`/`https`, có/không `www`, cổng `:8000`).
2. **App đang ở chế độ Development/Testing** nhưng tài khoản đăng nhập không nằm trong danh sách tester.
3. **Host thay đổi giữa lúc bắt đầu và lúc callback** (ví dụ bắt đầu ở `localhost` rồi quay về `127.0.0.1`) làm mất `state` trong session.

Vì vậy, trước khi cấu hình, hãy chốt một URL duy nhất, ví dụ:

- Local: `http://127.0.0.1:8000`
- Production: `https://techzone.example.com`

### Cấu hình Google

1. Mở <https://console.cloud.google.com/apis/credentials>.
2. Chọn project → **Create Credentials** → **OAuth client ID** → **Web application**.
3. Đặt **Application name** là `TECHZONE` (tên này sẽ hiện trên màn hình đăng nhập Google).
4. Điền:

   **Authorized JavaScript origins**

   ```text
   http://127.0.0.1:8000
   ```

   **Authorized redirect URIs**

   ```text
   http://127.0.0.1:8000/auth/google/callback
   ```

   Khi deploy thêm:

   ```text
   https://techzone.example.com/auth/google/callback
   ```

5. Vào **OAuth consent screen**:
   - Chọn **External**.
   - Nếu app còn ở chế độ **Testing**, thêm email bạn dùng để đăng nhập vào **Test users**.
   - Muốn mở công khai, bấm **Publish app**.
6. Lấy **Client ID** và **Client secret**, điền vào `.env`:

   ```dotenv
   GOOGLE_CLIENT_ID=xxxx.apps.googleusercontent.com
   GOOGLE_CLIENT_SECRET=xxxx
   GOOGLE_REDIRECT_URI="${APP_URL}/auth/google/callback"
   ```

7. Chạy `php artisan config:clear` rồi thử lại.

### Cấu hình Facebook

1. Mở <https://developers.facebook.com/apps> → **Create app** → chọn **Consumer**.
2. Đặt **Display name** là `TECHZONE`.
3. Thêm product **Facebook Login** → **Settings**.
4. Ở **Valid OAuth Redirect URIs**, điền chính xác:

   ```text
   http://127.0.0.1:8000/auth/facebook/callback
   ```

   Khi deploy thêm:

   ```text
   https://techzone.example.com/auth/facebook/callback
   ```

5. Vào **App settings → Basic**, lấy **App ID** và **App Secret**.
6. Điền vào `.env`:

   ```dotenv
   FACEBOOK_CLIENT_ID=xxxx
   FACEBOOK_CLIENT_SECRET=xxxx
   FACEBOOK_REDIRECT_URI="${APP_URL}/auth/facebook/callback"
   ```

7. Chạy `php artisan config:clear` rồi thử lại.

**Lưu ý về chế độ hoạt động của Facebook:**

- **Development**: chỉ admin/tester của app mới đăng nhập được. Vào **App roles → Roles** để thêm tester.
- **Live**: cần có Privacy Policy, Terms, thông tin liên hệ và xin quyền `email` nếu muốn dùng email người dùng. Người dùng cũng phải đồng ý chia sẻ email.
- Nếu Facebook không trả về email, website sẽ báo lỗi thay vì tạo tài khoản rác. Người dùng có thể đăng nhập bằng mật khẩu hoặc cấp lại quyền email.

### Kiểm tra nhanh

Chạy:

```bash
php artisan config:clear
php artisan route:list
```

Mở trực tiếp các URL sau để xem provider có chấp nhận cấu hình không:

- Google: <http://127.0.0.1:8000/auth/google/redirect>
- Facebook: <http://127.0.0.1:8000/auth/facebook/redirect>

Nếu trình duyệt chuyển sang trang đăng nhập của Google/Facebook mà không báo lỗi ngay, phần redirect URI đã đúng. Lỗi (nếu có) sẽ xuất hiện sau khi bạn đăng nhập.

### Lỗi thường gặp

| Lỗi | Nguyên nhân | Cách sửa |
|---|---|---|
| `redirect_uri_mismatch` | Redirect URI trên Google không khớp | Copy đúng URI trong Console, không thêm/bớt dấu `/` |
| `URL Blocked: This redirect failed...` | Redirect URI chưa được whitelist trên Meta | Thêm đúng URI vào **Valid OAuth Redirect URIs** |
| `InvalidStateException` / “Phiên đăng nhập đã hết hạn” | Mất session do đổi host, mở nhiều tab, hoặc cookie bị chặn | Dùng một host duy nhất, bấm lại nút đăng nhập, không mở song song nhiều tab OAuth |
| `Access blocked` (Google) | App đang Testing và email không nằm trong Test users | Thêm email vào **Test users** hoặc Publish app |
| `App Not Active` / `API access blocked` (Facebook) | App bị hạn chế, chưa kích hoạt hoặc chưa chuyển Live | Tạo app mới, bật Facebook Login, cập nhật App ID/Secret |
| Facebook báo “không sử dụng kết nối bảo mật” / “isn't using a secure connection” | App đang bật **Enforce HTTPS** nhưng redirect URI là `http://` | Tắt **Enforce HTTPS** khi dev, hoặc chạy website bằng HTTPS (xem bên dưới) |
| `access_denied` | Người dùng bấm Huỷ hoặc từ chối quyền | Thử lại và đồng ý chia sẻ email |
| “Tài khoản Facebook không chia sẻ email” | Người dùng từ chối quyền `email` | Cấp lại quyền email hoặc đăng nhập bằng mật khẩu |

> Gặp lỗi khác? Mở `storage/logs/laravel.log` để xem chi tiết. Khi `APP_DEBUG=true`, website cũng hiển thị thêm thông báo lỗi gốc.

### Riêng lỗi Facebook “không sử dụng kết nối bảo mật”

Đây là lỗi **Enforce HTTPS** của Facebook, không phải lỗi Laravel. Cách sửa cho môi trường local:

1. Mở <https://developers.facebook.com/apps> và chọn app đang dùng.
2. Vào **Facebook Login → Settings**.
3. Tắt **Enforce HTTPS** (chọn **No**).
4. Ở **Valid OAuth Redirect URIs**, thêm chính xác:

   ```text
   http://127.0.0.1:8000/auth/facebook/callback
   ```

5. Bật **Client OAuth Login** và **Web OAuth Login**.
6. Chuyển app sang **Development** mode, sau đó vào **App roles → Roles** thêm tài khoản Facebook bạn dùng để test.
7. Bấm **Save**, đợi 1–2 phút rồi thử đăng nhập lại.

Nếu app bắt buộc HTTPS (ví dụ đã chuyển Live), hãy dùng một tunnel HTTPS để test local:

```bash
cloudflared tunnel --url http://localhost:8000
```

Cloudflared sẽ in ra một URL dạng `https://abcxyz.trycloudflare.com`. Khi đó cập nhật:

```dotenv
APP_URL=https://abcxyz.trycloudflare.com
FACEBOOK_REDIRECT_URI="${APP_URL}/auth/facebook/callback"
```

Đồng thời thêm URL callback HTTPS đó vào **Valid OAuth Redirect URIs** trên Facebook, rồi chạy `php artisan config:clear`.

### Cách hoạt động

- Tài khoản social được khớp theo cặp `provider + provider_user_id`.
- Nếu chưa có, hệ thống tìm user theo email:
  - Đã có user cùng email → liên kết tài khoản social vào user đó.
  - Chưa có user cùng email → tạo user mới với mật khẩu ngẫu nhiên, đánh dấu email đã xác thực.
- Nếu nhà cung cấp không trả về email (người dùng từ chối quyền), hệ thống báo lỗi thay vì tạo tài khoản rác.
- OAuth `state` do Socialite kiểm tra để chống CSRF.
- Route OAuth giới hạn 20 request/phút.
- Bảng dữ liệu: `social_accounts`.

---

## Dữ liệu & hình ảnh sản phẩm

### Nguồn dữ liệu & cấu trúc catalog

Danh mục của **TECHZONE** có 4 nguồn dữ liệu. Số sản phẩm hiển thị phụ thuộc vào các nguồn đã nạp và trạng thái của từng sản phẩm:

1. **Catalog cốt lõi (`CatalogSeeder`)**:
   - Bộ sản phẩm mẫu nền tảng gồm các dòng Laptop, MacBook (M2/M3/M4), PC Gaming, Tablet (`iPad Air M2`), và đầy đủ các đời **iPhone X → iPhone 18 & iPhone Duo** được gộp gọn theo từng dòng máy (chọn dung lượng `64GB`–`2TB` bên trong trang sản phẩm).
   - Lưu 72 ảnh studio thật tại `public/images/products/real/`.
2. **Điện thoại thật từ MobileCity (`mobilecity.vn`)**:
   - Lệnh `php artisan catalog:import-mobilecity` thu thập danh sách điện thoại chính hãng & flagship (Apple, Samsung, Xiaomi/Redmi/POCO, OPPO, OnePlus, vivo/iQOO, realme, Google Pixel, ASUS ROG Phone, Nothing), đọc trực tiếp bảng thông số & `phone_variants` để gộp tùy chọn dung lượng vào từng máy, đồng thời nâng cấp ảnh thật cho các dòng máy cốt lõi.
   - Lưu snapshot offline tại `database/data/mobilecity_phones.json` (**153 mẫu**) và ảnh WebP tại `public/images/catalog/mc/` (tối đa 900px).
3. **Laptop, MacBook, PC & Màn hình thật từ PhongVu (`phongvu.vn`)**:
   - Lệnh `php artisan catalog:import-phongvu` lấy dữ liệu Laptop (Gaming, Đồ hoạ, Văn phòng), MacBook (Air/Pro M2–M6, MacBook Neo), Máy PC (Gaming, Đồ hoạ, Văn phòng) và Màn hình từ Teko Discovery API & chi tiết `attributeGroups`.
   - Lưu snapshot offline tại `database/data/phongvu_catalog.json` (**182 sản phẩm**, đã khử trùng biến thể màu) và ảnh WebP tại `public/images/catalog/pv/`.
4. **Tablet & Phụ kiện (`catalog.sql`)**:
   - Dữ liệu bổ sung iPad & phụ kiện lưu tại `database/dumps/catalog.sql` và `public/images/catalog/`, có thể nạp trên MySQL demo mới qua `catalog:import-sql`.

### Đồng bộ catalog & làm mới dữ liệu

**Đồng bộ offline từ snapshot (khuyên dùng sau khi `migrate --seed`):**

```bash
php artisan catalog:sync-external
```

Lệnh này chạy siêu nhanh trên cả **SQLite** lẫn **MySQL** (không cần kết nối mạng hay extension GD):

- Mặc định giữ các bản ghi `TTC-*`. Chỉ thêm `--hide-legacy-ttc` khi chủ động ẩn dữ liệu demo cũ ở Điện thoại / Laptop / MacBook / PC.
- Nạp toàn bộ **153 điện thoại MobileCity** + **182 Laptop/MacBook/PC/Màn hình PhongVu** kèm bộ ảnh WebP thật.
- Với sản phẩm đã có, giữ giá, kho chung, phiên bản, số đã bán, thời hạn bảo hành, trạng thái hiển thị/nổi bật và ảnh do admin tải vào `uploads/`. Tên, mô tả, phân loại và ảnh từ catalog có thể được cập nhật. Không tự sinh đánh giá mẫu.

**Cào làm mới trực tiếp từ MobileCity & PhongVu (yêu cầu PHP GD + internet):**

```bash
php artisan catalog:import-mobilecity --per-brand=14
php artisan catalog:import-phongvu --scale=100
```

Cả hai lệnh tự động tải song song ảnh (`curl_multi`), nén WebP vào `public/images/catalog/mc/` & `pv/`, cập nhật DB và ghi đè snapshot JSON mới trong `database/data/`.

**Bảo vệ & khôi phục ảnh thật:**

```bash
php artisan catalog:restore-images
```

- Khôi phục ảnh WebP thật từ `catalog.sql` / `products/real/` / `mc/` / `pv/` và cân bằng 8 sản phẩm nổi bật trang chủ.
- `ProductImageGenerator` đã được khoá bảo vệ: **không bao giờ ghi đè placeholder SVG** lên sản phẩm đã có ảnh thật trên ổ đĩa.

### Ảnh thật cho sản phẩm

**Cách 1 — qua trang quản trị**

1. Đăng nhập `/admin` bằng tài khoản admin.
2. Vào **Sản phẩm** → **Quản lý ảnh**.
3. Chọn tối đa 10 ảnh (JPG/PNG/WebP/AVIF ≤ 4MB).

Ảnh đầu vào tối đa 25 megapixel, mỗi chiều tối đa 12.000px. Hệ thống chuẩn hoá về WebP, cạnh dài tối đa 1400px, lưu tại `public/images/products/uploads/`. Ảnh thật đầu tiên thay thế ảnh minh hoạ và trở thành ảnh đại diện. Gắn volume vào thư mục này khi dùng Docker.

**Cách 2 — nhập hàng loạt**

Đặt tên file theo slug sản phẩm: `<slug>.jpg`, `<slug>-1.jpg`, `<slug>-2.jpg`...

```bash
php artisan products:import-images "D:\anh-san-pham"
php artisan products:import-images "D:\anh-san-pham" --replace
```

**Cách 3 — nhập từ URL**

Tạo file CSV:

```csv
slug,url
msi-katana-15-b13v,https://cdn.nhaphanphoi.vn/anh/msi-katana-1.jpg
msi-katana-15-b13v,https://cdn.nhaphanphoi.vn/anh/msi-katana-2.jpg
```

Chạy:

```bash
php artisan products:import-urls "D:\urls.csv"
```

Chỉ nhận `http/https`, chặn địa chỉ nội bộ (chống SSRF), tối đa 10MB/ảnh, tối đa 3 redirect. Ảnh được tải về và lưu nội bộ, không hotlink.

> **Bản quyền ảnh:** chỉ dùng ảnh bạn tự chụp hoặc ảnh được nhà phân phối/hãng cấp phép. Không sao chép ảnh từ website khác khi chưa có quyền.

---

## Trợ lý AI

Widget chat nổi ở góc phải, có mặt trên toàn bộ trang shop.

- **Mặc định không cần API key**: trả lời theo quy tắc, nhận diện danh mục, ngân sách, từ khoá; gợi ý tối đa 3 sản phẩm kèm ảnh, giá, link.
- **Bật LLM** (tuỳ chọn): điền `.env`

  ```dotenv
  AI_BASE_URL=https://api.deepseek.com/v1
  AI_API_KEY=sk-...
  AI_MODEL=deepseek-chat
  ```

  Có thể dùng nhà cung cấp tương thích OpenAI:

  - OpenAI: `https://api.openai.com/v1`, model `gpt-4o-mini`
  - Gemini: `https://generativelanguage.googleapis.com/v1beta/openai`, model `gemini-3.5-flash-lite`

  Nếu API lỗi hoặc hết hạn mức, hệ thống tự quay về chế độ quy tắc.

**An toàn & chi phí**

- Key chỉ nằm server-side, không lộ ra client.
- Giới hạn 30 request/phút/IP, mỗi câu tối đa 500 ký tự, history tối đa 6 lượt.
- Prompt chỉ chứa tối đa 4 sản phẩm liên quan; yêu cầu model không bịa giá/thông số.
- Không lưu nội dung hội thoại vào database.

Endpoint: `POST /api/assistant/chat` (CSRF bắt buộc).

---

## Các lệnh hay dùng

| Lệnh | Tác dụng |
|---|---|
| `php artisan serve` | Chạy server dev tại `127.0.0.1:8000` |
| `php artisan migrate` | Chạy migration |
| `php artisan migrate:fresh --seed` | Xoá toàn bộ bảng, tạo lại và seed dữ liệu cốt lõi |
| `php artisan db:seed --class=CatalogSeeder` | Chạy lại CatalogSeeder (an toàn, giữ ảnh thật) |
| `php artisan catalog:sync-external` | Đồng bộ 335 sản phẩm MobileCity & PhongVu từ snapshot JSON |
| `php artisan catalog:hide-demo-reviews` | Đếm đánh giá mẫu cũ. Thêm `--apply` để ẩn, giữ bản ghi và ghi nhật ký |
| `php artisan catalog:import-mobilecity` | Tải mới dữ liệu & ảnh WebP điện thoại từ MobileCity |
| `php artisan catalog:import-phongvu` | Tải mới dữ liệu & ảnh WebP Laptop/MacBook/PC từ PhongVu |
| `php artisan catalog:restore-images` | Khôi phục ảnh WebP thật & cân bằng sản phẩm nổi bật trang chủ |
| `php artisan catalog:import-sql` | Nạp bổ sung Tablet/Phụ kiện từ `database/dumps/catalog.sql` (MySQL) |
| `php artisan products:missing-images` | Sinh ảnh SVG dự phòng cho sản phẩm bị thiếu thumbnail |
| `php artisan products:import-images <thư-mục>` | Nhập ảnh sản phẩm hàng loạt từ thư mục local |
| `php artisan products:import-urls <file.csv>` | Nhập ảnh từ file CSV URL |
| `php artisan config:clear` | Xoá cache config sau khi sửa `.env` |
| `php artisan route:list` | Liệt kê route |
| `php artisan test` | Chạy toàn bộ bộ kiểm thử |
| `php artisan shop:create-admin` | Tạo quản trị viên bằng lời nhắc tương tác |
| `php artisan orders:expire` | Xử lý ngay đơn chuyển khoản chưa thu đã quá hạn |
| `php artisan optimize:clear` | Xoá toàn bộ cache (config, route, view) |

---

## Cấu trúc thư mục

```text
techzone/
├── app/
│   ├── Console/Commands/       # ImportMobileCityCatalog, ImportPhongVuCatalog, SyncExternalCatalog, RestoreCatalogImages...
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Account/        # Hồ sơ, đổi mật khẩu & đơn hàng của khách
│   │   │   ├── Admin/          # Đơn, đối soát, bảo hành, sản phẩm, danh mục, mã giảm và đánh giá
│   │   │   ├── Auth/           # Đăng nhập, đăng ký, social OAuth
│   │   │   └── Storefront/     # Trang chủ, danh mục, bộ lọc, sản phẩm, giỏ, thanh toán, AI chat
│   │   └── Middleware/         # SecurityHeaders, EnsureAdmin, CanonicalHost
│   ├── Models/                 # Product, Category, Brand, Order, Cart, Review...
│   └── Services/
│       ├── Catalog/            # MobileCityImporter, PhongVuCatalogImporter, ExternalCatalogSyncService
│       ├── ProductFilterService.php
│       ├── ProductImageStorage.php
│       ├── RemoteImageFetcher.php
│       ├── AssistantService.php
│       ├── CartService.php
│       └── VietQrService.php
├── bootstrap/
├── config/
├── database/
│   ├── data/                   # Snapshot JSON: mobilecity_phones.json, phongvu_catalog.json
│   ├── dumps/                  # catalog.sql
│   ├── migrations/
│   └── seeders/                # CatalogSeeder, ContentSeeder, DatabaseSeeder
├── docker/
│   └── entrypoint.sh           # Migrate, cache, web, scheduler và queue worker
├── public/
│   ├── css/site.css
│   ├── js/site.js
│   └── images/
│       ├── catalog/            # mc/ (MobileCity), pv/ (PhongVu), & ảnh tablet/phụ kiện
│       └── products/real/      # Ảnh studio upload/chính hãng
├── resources/views/            # Blade templates
├── routes/web.php
├── tests/Feature/              # ConfigurationFilterTest, ExternalCatalogSyncTest, ProductReviewTest...
└── .env.example
```

---

## Kiểm thử tự động

Chạy toàn bộ bộ test (trên SQLite in-memory/test isolation):

```bash
php artisan test
```

Mặc định `phpunit.xml` dùng SQLite `:memory:`. Khi chạy trên MySQL, đặt biến môi trường trỏ đến **DB kiểm thử riêng có thể xoá** (`APP_ENV=testing`, `DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `DB_URL` trống). Bộ kiểm thử dùng `RefreshDatabase`, sẽ tạo lại các bảng. Phạm vi:

- `ConfigurationFilterTest`: bộ lọc PC, Laptop, MacBook, Điện thoại; gộp iPhone theo dòng; chọn dung lượng đến 2TB; thêm biến thể vào giỏ hàng; chip bộ lọc đang chọn.
- `ExternalCatalogSyncTest`: kiểm tra `catalog:sync-external` nạp đủ sản phẩm MobileCity & PhongVu, 0 placeholder SVG, toàn bộ file ảnh tồn tại trên ổ đĩa và lọc được `PC Văn phòng`, `RTX 5060`, `MacBook M5`.
- `CommerceTest`: kiểm tra biến thể, gộp giỏ, trừ/hoàn kho, giá, mã giảm, đối soát HMAC và chống lặp, phân quyền, email, so sánh, tư vấn, bảo hành và thống kê phiên. Dùng DB test riêng, mail giả lập; không cần kết nối ngân hàng.
- `ProductReviewTest`, `AccountProfileTest`, `CheckoutSuccessTest`, `SocialLoginTest`, `CanonicalHostTest`, `VietQrServiceTest`.

---

## Bảo mật

- **CSRF** cho các biểu mẫu và AJAX nhóm `web`. Webhook `POST /api/payments/sepay` không sử dụng phiên web; xác thực bằng HMAC trên timestamp và nguyên văn JSON.
- **Session cookie**: `HttpOnly`, `SameSite=Lax`; bật `Secure` khi chạy HTTPS (`SESSION_SECURE_COOKIE=true`).
- **Password hashing**: bcrypt cost 12.
- **Rate limit**:
  - Đăng nhập: 5 lần/phút/email + IP, 20 lần/phút/IP.
  - Đặt hàng: 10 lần/phút.
  - OAuth: 20 request/phút.
- **Security headers** (`app/Http/Middleware/SecurityHeaders.php`): `X-Content-Type-Options`, `X-Frame-Options: DENY`, `Referrer-Policy`, `Permissions-Policy`, CSP, HSTS khi HTTPS.
- **CSP**: JavaScript thực thi đặt trong `public/js/`. Dữ liệu sản phẩm dạng JSON-LD ở trang chi tiết.
- **Validation** server-side bằng `$request->validate()` + rule mật khẩu mạnh.
- **Chống mass assignment** bằng `$fillable`.
- **SQL injection**: dùng Eloquent/Query Builder, không nối chuỗi SQL từ input.
- **Chống SSRF** khi nhập ảnh từ URL; chặn địa chỉ nội bộ.
- **OAuth state** do Socialite kiểm tra (chống CSRF).
- **404 thật** cho URL không tồn tại.

> Không commit `.env` lên Git. Nếu lộ App Secret/OAuth secret, hãy thu hồi và tạo mới ngay.

---

## Triển khai trên Railway

Dự án dùng [Dockerfile](../Dockerfile), [docker/entrypoint.sh](../docker/entrypoint.sh) và [railway.json](../railway.json). Các URL bên dưới minh họa cách cấu hình cho `filfelon.cv`. Khi triển khai bản riêng, thay bằng tên miền của ứng dụng.

### 1. Đưa code lên GitHub

```bash
git add .
git commit -m "prepare Railway deployment"
git push
```

### 2. Tạo project trên Railway

1. Vào <https://railway.app> → **New Project** → **Deploy from GitHub repo**.
2. Chọn repo `techzone`.
3. Bấm **New** → **Database** → **MySQL** để tạo database.

### 3. Cấu hình biến môi trường

Mở service web → tab **Variables** → **Raw Editor**, dán:

```dotenv
APP_NAME=TECHZONE
APP_ENV=production
APP_DEBUG=false
APP_KEY=base64:...
APP_URL=https://filfelon.cv

DB_CONNECTION=mysql
DB_URL=${{MySQL.MYSQL_URL}}

SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
CACHE_STORE=database
QUEUE_CONNECTION=database
LOG_CHANNEL=stderr
FILESYSTEM_DISK=local
MAIL_MAILER=log
```

Chỉ tạo `APP_KEY` khi cài mới. Khi nâng cấp, giữ nguyên khoá để phiên và liên kết đã ký còn hiệu lực:

```bash
php artisan key:generate --show
```

Copy kết quả vào biến `APP_KEY`.

> Nếu service MySQL của bạn có tên khác `MySQL`, đổi `${{MySQL.MYSQL_URL}}` cho khớp. Có thể dùng riêng `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` nếu không muốn dùng `DB_URL`.

Thêm OAuth khi deploy thật:

```dotenv
GOOGLE_CLIENT_ID=...
GOOGLE_CLIENT_SECRET=...

FACEBOOK_CLIENT_ID=...
FACEBOOK_CLIENT_SECRET=...
```

> **Lưu ý:** trên Railway, không đặt `GOOGLE_REDIRECT_URI="${APP_URL}/..."` vì Railway không tự expand `${APP_URL}` như file `.env`. Nếu muốn đặt riêng, dùng URL đầy đủ, ví dụ:
>
> ```dotenv
> GOOGLE_REDIRECT_URI=https://filfelon.cv/auth/google/callback
> FACEBOOK_REDIRECT_URI=https://filfelon.cv/auth/facebook/callback
> ```
>
> Nếu bỏ trống hai biến này, Laravel sẽ tự dùng `APP_URL` + `/auth/google|facebook/callback`.

### 4. Tạo domain và cập nhật APP_URL

1. Vào service web → **Settings** → **Networking**. Tạo tên miền Railway hoặc kết nối tên miền riêng theo hướng dẫn DNS.
2. Đặt `APP_URL` thành URL HTTPS chính xác mà người dùng truy cập.
3. Bấm **Deploy** (hoặc **Redeploy**) để container chạy lại với biến mới.

### 5. Cập nhật callback OAuth

Thêm vào Google/Facebook:

```text
https://filfelon.cv/auth/google/callback
https://filfelon.cv/auth/facebook/callback
```

### 6. Nâng cấp dữ liệu

- Dùng MySQL 8.0.21+ (`JSON_TABLE`) hoặc SQLite có JSON1 cho local/test. Sao lưu DB hiện tại. `docker/entrypoint.sh` chạy `php artisan migrate --force --no-interaction`, tạo cache và khởi động web, scheduler, queue. Không tự seed, nhập SQL hay ghi đè danh mục khi restart.
- Có **5 migration**: ba tệp `2026_12_13_*` bổ sung vòng đời đơn, bảo hành, đối soát và phiên mua sắm; `2026_12_14_000001_add_conversion_dimensions` bổ sung thiết bị và số liệu tìm kiếm. Đơn cũ không tự gán hạn thanh toán, ngày hoàn thành, thiết bị hoặc serial. Khi huỷ đơn cũ, chỉ hoàn kho chung như cách phiên bản cũ đã trừ.
- `2026_12_14_000002_unique_cart_owners` bảo đảm mỗi tài khoản hoặc phiên khách chỉ có một giỏ khi nhiều yêu cầu đến đồng thời. Tạm ngừng ghi giỏ trong lúc nâng cấp. Giỏ trùng chủ được gộp theo sản phẩm **và** dung lượng, cộng số lượng, kiểm tra lại giá và kho khi thanh toán. Rollback chỉ gỡ hai ràng buộc duy nhất; cần bản sao lưu nếu muốn tách lại các giỏ cũ.
- Rà soát các đơn mở, kho chung và kho từng dung lượng. Hai giới hạn độc lập: một dung lượng chỉ bán được tối đa số nhỏ hơn giữa kho chung và kho của nó. Tổng có thể bán tối đa bằng số nhỏ hơn giữa kho chung và tổng kho phiên bản. Biểu mẫu quản trị hiện số máy chưa phân bổ nếu kho chung lớn hơn tổng kho phiên bản.
- Nếu là **demo mới với DB trống**, chạy một lần `php artisan db:seed --force`, rồi `php artisan catalog:sync-external`. Chỉ dùng `catalog:import-sql` và `catalog:restore-images` khi chủ động khởi tạo dữ liệu demo. Các lệnh này có thể đổi nội dung và trạng thái trưng bày.
- Với DB cũ, trang sản phẩm bỏ qua đúng đoạn mẫu cuối mô tả quảng cáo trả góp 0% và hiển thị thời hạn bảo hành từ trường hiện tại. Không cần nhập lại danh mục. Chạy `php artisan catalog:hide-demo-reviews` để kiểm đếm trước, rồi `php artisan catalog:hide-demo-reviews --apply` để ẩn các cặp nhận xét khách còn nguyên tên, số sao, nội dung mẫu, tạo cách nhau tối đa 60 giây và chưa sửa. Có thể xem lại ở `/admin/danh-gia?hidden=1`.
- Nếu là **cửa hàng mới**, tạo tài khoản quản trị qua `php artisan shop:create-admin` và nhập sản phẩm qua `/admin`. Không cần tài khoản mẫu.

### 7. Lưu ý khi vận hành

- **Ảnh tải lên**: trước khi nhận ảnh, gắn Railway Volume vào đúng `/var/www/html/public/images/products/uploads`. Không gắn lên thư mục cha vì sẽ che ảnh đi kèm bản build. Cấp quyền ghi, sao lưu volume cùng DB. Ảnh cũ trong `products/real/` giữ nguyên đường dẫn; sao lưu riêng các ảnh có trên máy chủ cũ nhưng chưa có trong Git. Trên staging, tải ảnh thử, redeploy và mở lại URL ảnh để xác nhận volume.
- Dockerfile cài GD với JPEG, WebP và AVIF để chuẩn hoá ảnh tải lên.
- Với DB demo cũ, thay mật khẩu quản trị trước khi mở truy cập công khai. Kiểm tra `/up`, `php artisan migrate:status`, `php artisan schedule:list`, `php artisan queue:failed` và luồng mua thử trên staging trước khi phát hành.
- **Không commit `.env`**; chỉ dùng biến môi trường trên Railway.
- Dockerfile này cũng dùng được cho **Render** (Web Service → Docker). Render không có MySQL native, cần MySQL ngoài (Aiven, TiDB, ...).

---

## Triển khai production thủ công

1. Trỏ document root của web server vào thư mục `public/`.
2. Cấu hình `.env`:

   ```dotenv
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://techzone.example.com
   SESSION_SECURE_COOKIE=true
   ```

3. Cập nhật redirect URI trên Google/Meta thành:

   ```text
   https://techzone.example.com/auth/google/callback
   https://techzone.example.com/auth/facebook/callback
   ```

4. Tối ưu:

   ```bash
   composer install --no-dev --optimize-autoloader
   php artisan migrate --force
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```

5. Bật HTTPS + HSTS, cấu hình scheduler và queue worker như mục **Email và tác vụ nền**, và sao lưu database định kỳ.

---

## Ghi chú

- Ảnh và dữ liệu sản phẩm dùng cho mục đích học tập / demo. Khi triển khai kinh doanh thật, thay bằng ảnh tự chụp hoặc ảnh được nhà phân phối cấp phép.
- Sản phẩm mới chưa có ảnh sẽ dùng ảnh minh hoạ SVG (fallback).
- Font tải từ Google Fonts; nếu chạy offline, bỏ link font trong layout và dùng font hệ thống.
