# TECHZONE

Website thương mại điện tử bán **laptop, MacBook, điện thoại, tablet, PC – màn hình và phụ kiện**, xây dựng bằng **Laravel 12 + MySQL**. Giao diện dùng Blade + CSS thuần, không cần build front-end.

> Đây là dự án demo/portfolio. Dữ liệu và hình ảnh sản phẩm chỉ dùng cho mục đích tham khảo, không phải cửa hàng đang kinh doanh thật.

---

## Mục lục

- [Tính năng](#tính-năng)
- [Công nghệ](#công-nghệ)
- [Yêu cầu hệ thống](#yêu-cầu-hệ-thống)
- [Cài đặt nhanh](#cài-đặt-nhanh)
- [Cấu hình `.env` quan trọng](#cấu-hình-env-quan-trọng)
- [Tài khoản demo](#tài-khoản-demo)
- [Thanh toán VietQR](#thanh-toán-vietqr)
- [Đăng nhập Google / Facebook](#đăng-nhập-google--facebook)
- [Dữ liệu & hình ảnh sản phẩm](#dữ-liệu--hình-ảnh-sản-phẩm)
- [Các lệnh hay dùng](#các-lệnh-hay-dùng)
- [Cấu trúc thư mục](#cấu-trúc-thư-mục)
- [Bảo mật](#bảo-mật)
- [Triển khai production](#triển-khai-production)

---

## Tính năng

### Cửa hàng

- **Trang chủ**: banner, danh mục, sản phẩm nổi bật, hàng mới, blog.
- **Danh mục**: lọc theo thương hiệu + khoảng giá, sắp xếp, phân trang.
- **Chi tiết sản phẩm**: giá/khuyến mãi, tồn kho, thông số, mô tả, đánh giá, sản phẩm liên quan.
- **Tìm kiếm**: theo tên, SKU, mô tả; gợi ý sản phẩm ngay khi gõ (AJAX).
- **Giỏ hàng**: thêm/sửa/xoá, giữ giỏ cho khách vãng lai và tự gộp giỏ khi đăng nhập.
- **Thanh toán**: thông tin nhận hàng, COD, chuyển khoản ngân hàng qua VietQR, mã giảm giá, trừ kho an toàn, tạo mã đơn.
- **Tài khoản**: đăng ký, đăng nhập, đăng xuất, xem lịch sử đơn hàng.
- **Blog**: danh sách và chi tiết bài viết.
- **Trợ lý AI**: chat tư vấn sản phẩm theo nhu cầu/ngân sách, có chế độ trả lời theo quy tắc khi chưa cấu hình API key.

### Quản trị

- Danh sách sản phẩm.
- Quản lý ảnh sản phẩm: upload tối đa 10 ảnh/lần, tự chuẩn hoá WebP, xoá ảnh.
- Chỉ tài khoản có `is_admin = 1` mới vào được `/admin`.

### Đăng nhập

- Đăng nhập bằng email/mật khẩu (session + CSRF + rate limit).
- Đăng nhập bằng **Google** và **Facebook** qua Laravel Socialite.
- Tự tạo tài khoản mới hoặc liên kết với tài khoản đã có theo email.

---

## Công nghệ

| Thành phần | Công nghệ |
|---|---|
| Back-end | PHP 8.2+ · Laravel 12 |
| Database | MySQL 8.0+ / MariaDB 10.6+ |
| Front-end | Blade · CSS thuần · JavaScript tối giản |
| Đăng nhập social | Laravel Socialite (Google, Facebook) |
| Build front-end | Không bắt buộc (site dùng file tĩnh trong `public/`) |
| Kiểm thử | PHPUnit |

---

## Yêu cầu hệ thống

- **PHP >= 8.2** với các extension: `openssl`, `pdo_mysql`, `mbstring`, `fileinfo`, `curl`, `gd` (hoặc `imagick`).
- **Composer 2**.
- **MySQL 8.0+** hoặc **MariaDB 10.6+**.
- **Node.js >= 20.19** chỉ cần nếu bạn muốn dùng Vite; chạy website không cần Node.

Kiểm tra nhanh:

```bash
php -v
composer -V
mysql --version
```

---

## Cài đặt nhanh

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

### 5. Tạo bảng và dữ liệu mẫu

```bash
php artisan migrate --seed
```

Lệnh này tạo dữ liệu mẫu cơ bản. Để nạp đủ catalog 600+ sản phẩm, xem mục [Dữ liệu & hình ảnh sản phẩm](#dữ-liệu--hình-ảnh-sản-phẩm).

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

| Vai trò | Email | Mật khẩu |
|---|---|---|
| Khách hàng | `khach@techzone.test` | `Khach@12345` |
| Quản trị | `admin@techzone.test` | `Admin@12345` |

Trang quản trị: **<http://127.0.0.1:8000/admin>**

Mã giảm giá mẫu:

- `WELCOME10` — giảm 10%, tối đa 500.000₫
- `FREESHIP` — giảm 200.000₫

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

### Sản phẩm test QR

Entrypoint tự tạo sản phẩm test giá **10.000₫**:

```text
/san-pham/test-qr-10k
```

Sản phẩm nằm trong danh mục **Phụ kiện**. Lưu ý phí giao hàng mặc định là 50.000₫ cho đơn dưới 5 triệu, nên tổng đơn test sẽ là **60.000₫**. Mã QR sẽ hiển thị đúng số tiền này.

> VietQR chỉ hiển thị mã QR để khách chuyển khoản; hệ thống **chưa tự động xác nhận** thanh toán. Admin cần đối soát và cập nhật trạng thái đơn hàng.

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

### Catalog

- **609 sản phẩm** thuộc 6 nhóm chính:
  - Laptop: 111 (Văn phòng 45, Gaming 40, Đồ hoạ 26)
  - MacBook: 100
  - Điện thoại: 95
  - Tablet: 101
  - PC – Màn hình: 102
  - Phụ kiện: 100
- Ảnh được chuẩn hoá **WebP**, lưu tại `public/images/catalog/`.
- Dữ liệu (tên, ảnh, giá) lấy từ một website bán lẻ tham khảo, chỉ dùng cho demo nội bộ.

### Nạp lại catalog

```bash
php artisan catalog:import-ttc --per-category=100
```

Lệnh bỏ qua sản phẩm trùng tên nên chạy lại không bị nhân đôi. Lưu ý: `migrate:fresh --seed` chỉ tạo 18 sản phẩm mẫu; sau khi seed lại, chạy lệnh trên để nạp đủ catalog.

Trên Railway, catalog được nạp tự động từ `database/dumps/catalog.sql` bằng `php artisan catalog:import-sql`, không cần chạy lệnh import qua mạng.

### Ảnh thật cho sản phẩm

**Cách 1 — qua trang quản trị**

1. Đăng nhập `/admin` bằng tài khoản admin.
2. Vào **Sản phẩm** → **Quản lý ảnh**.
3. Chọn tối đa 10 ảnh (JPG/PNG/WebP/AVIF ≤ 4MB).

Ảnh được tự chuẩn hoá về WebP, cạnh dài tối đa 1400px, lưu tại `public/images/products/real/`. Ảnh thật đầu tiên sẽ thay thế ảnh minh hoạ và trở thành ảnh đại diện.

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
| `php artisan migrate:fresh --seed` | Xoá toàn bộ bảng, tạo lại và seed dữ liệu mẫu |
| `php artisan db:seed` | Chạy seeder |
| `php artisan config:clear` | Xoá cache config sau khi sửa `.env` |
| `php artisan route:list` | Liệt kê route |
| `php artisan catalog:import-ttc --per-category=100` | Nạp catalog tham khảo |
| `php artisan products:import-images <thư-mục>` | Nhập ảnh sản phẩm hàng loạt |
| `php artisan products:import-urls <file.csv>` | Nhập ảnh từ URL |
| `php artisan test` | Chạy test |
| `php artisan optimize:clear` | Xoá toàn bộ cache (config, route, view) |

---

## Cấu trúc thư mục

```text
techzone/
├── app/
│   ├── Console/Commands/       # Import catalog, ảnh sản phẩm
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Account/        # Đơn hàng của khách
│   │   │   ├── Admin/          # Quản trị sản phẩm, ảnh
│   │   │   ├── Auth/           # Đăng nhập, đăng ký, social
│   │   │   └── Storefront/     # Trang chủ, danh mục, sản phẩm, giỏ, thanh toán
│   │   └── Middleware/         # SecurityHeaders, EnsureAdmin, CanonicalHost
│   ├── Models/
│   └── Services/               # CartService, SocialLoginService, AssistantService...
├── bootstrap/
├── config/
├── database/
│   ├── migrations/
│   └── seeders/
├── public/
│   ├── css/site.css
│   ├── js/site.js
│   └── images/                 # Ảnh catalog, sản phẩm, banner
├── resources/views/            # Blade templates
├── routes/web.php
└── .env.example
```

---

## Bảo mật

- **CSRF** tự động cho toàn bộ POST/PATCH/DELETE (`@csrf`).
- **Session cookie**: `HttpOnly`, `SameSite=Lax`; bật `Secure` khi chạy HTTPS (`SESSION_SECURE_COOKIE=true`).
- **Password hashing**: bcrypt cost 12.
- **Rate limit**:
  - Đăng nhập: 5 lần/phút/email + IP, 20 lần/phút/IP.
  - Đặt hàng: 10 lần/phút.
  - OAuth: 20 request/phút.
- **Security headers** (`app/Http/Middleware/SecurityHeaders.php`): `X-Content-Type-Options`, `X-Frame-Options: DENY`, `Referrer-Policy`, `Permissions-Policy`, CSP, HSTS khi HTTPS.
- **CSP**: không có inline `<script>`; JS đặt trong `public/js/`.
- **Validation** server-side bằng `$request->validate()` + rule mật khẩu mạnh.
- **Chống mass assignment** bằng `$fillable`.
- **SQL injection**: dùng Eloquent/Query Builder, không nối chuỗi SQL từ input.
- **Chống SSRF** khi nhập ảnh từ URL; chặn địa chỉ nội bộ.
- **OAuth state** do Socialite kiểm tra (chống CSRF).
- **404 thật** cho URL không tồn tại.

> Không commit `.env` lên Git. Nếu lộ App Secret/OAuth secret, hãy thu hồi và tạo mới ngay.

---

## Deploy lên Railway (khuyến nghị)

Dự án đã có sẵn `Dockerfile`, `docker/entrypoint.sh` và `railway.json`. Railway hỗ trợ Docker + MySQL + HTTPS + domain miễn phí, phù hợp với Laravel hơn Vercel.

> **Vì sao không dùng Vercel?** Vercel không hỗ trợ PHP/Laravel chính thức. Runtime PHP cộng đồng cần MySQL bên ngoài, không có filesystem persistent cho ảnh upload, và dễ lỗi với session/cache. Railway/Render phù hợp hơn.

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
APP_URL=https://your-service.up.railway.app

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

Tạo `APP_KEY` mới:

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
> GOOGLE_REDIRECT_URI=https://techzone-production-d4b5.up.railway.app/auth/google/callback
> FACEBOOK_REDIRECT_URI=https://techzone-production-d4b5.up.railway.app/auth/facebook/callback
> ```
>
> Nếu bỏ trống hai biến này, Laravel sẽ tự dùng `APP_URL` + `/auth/google|facebook/callback`.

### 4. Tạo domain và cập nhật APP_URL

1. Vào service web → **Settings** → **Networking** → **Generate Domain**.
2. Copy domain Railway cấp, ví dụ `https://techzone-production.up.railway.app`.
3. Cập nhật `APP_URL` đúng domain đó.
4. Bấm **Deploy** (hoặc **Redeploy**) để container chạy lại với biến mới.

### 5. Cập nhật callback OAuth

Thêm vào Google/Facebook:

```text
https://techzone-production.up.railway.app/auth/google/callback
https://techzone-production.up.railway.app/auth/facebook/callback
```

### 6. Seed dữ liệu

Entrypoint tự chạy khi container khởi động:

- `php artisan migrate --seed` — tạo bảng + dữ liệu mẫu (18 sản phẩm)
- `php artisan catalog:import-sql` — nếu catalog còn ít hơn 100 sản phẩm, tự import `database/dumps/catalog.sql` (609 sản phẩm kèm ảnh thật)
- `php artisan products:missing-images` — sinh ảnh SVG cho sản phẩm nào bị thiếu file thumbnail

Lần deploy đầu sẽ tự có đủ 609 sản phẩm. Các lần redeploy sau command kiểm tra thấy đã đủ nên bỏ qua, không ghi đè dữ liệu.

Muốn import lại catalog từ đầu:

```bash
php artisan catalog:import-sql --force
```

### 7. Lưu ý khi vận hành

- **Ảnh upload từ trang admin** nằm trong filesystem của container; sẽ mất khi redeploy. Với dữ liệu thật, dùng S3/Cloudinary hoặc gắn Railway Volume. Ảnh catalog có sẵn trong repo vẫn được giữ.
- Image Railway hiện **chưa cài GD/WebP** để build ổn định, nên upload ảnh trong admin và lệnh `catalog:import-ttc` sẽ không chạy trên Railway. Ảnh catalog có sẵn vẫn hiển thị bình thường; muốn upload ảnh, dùng host khác hoặc thêm GD sau.
- **Đổi mật khẩu demo** `admin@techzone.test` sau khi deploy.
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

5. Bật HTTPS + HSTS, cấu hình queue worker nếu dùng job/email, và sao lưu database định kỳ.

---

## Ghi chú

- Ảnh và dữ liệu sản phẩm chỉ dùng cho demo. Khi triển khai thật, thay bằng ảnh từ nhà phân phối hoặc ảnh tự chụp.
- Sản phẩm mới chưa có ảnh sẽ dùng ảnh minh hoạ SVG (fallback).
- Font tải từ Google Fonts; nếu chạy offline, bỏ link font trong layout và dùng font hệ thống.
- Dữ liệu seed là hư cấu, dùng cho demo.
