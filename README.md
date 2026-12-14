# TECHZONE – Website bán thiết bị công nghệ

**Đồ án cuối kỳ** · [Xem website](https://filfelon.cv/) · [Chọn laptop](https://filfelon.cv/chon-laptop) · [Tra cứu bảo hành](https://filfelon.cv/bao-hanh)

<!--
## Thông tin đồ án

| Học phần | Lớp | Giảng viên hướng dẫn |
| --- | --- | --- |
| … | … | … |

| Sinh viên thực hiện | MSSV | Phần việc phụ trách |
| --- | --- | --- |
| … | … | … |
-->

TECHZONE là website bán thiết bị công nghệ. Đồ án tập trung vào hai bài toán: giúp người mua **chọn đúng cấu hình trong ngân sách** và giúp cửa hàng **bán đúng phiên bản, đúng giá** ngay cả khi nhiều khách cùng đặt hàng.

## Bài toán và thuật toán

<details>
<summary><strong>01 · Tìm kiếm và lọc</strong> — Gõ “512 GB” thì giá nào xuất hiện?</summary>

Khi tìm [iPhone 16 Pro Max 512 GB](https://filfelon.cv/tim-kiem?q=iphone+16+pro+max+512+gb), khách cần biết giá bản **512GB**, dù bản 256GB cùng tên có giá thấp hơn.

![Gợi ý hiển thị đúng bản iPhone 16 Pro Max 512GB với giá 38.690.000 đồng](docs/images/goi-y-tim-kiem.png)

1. **Chờ người dùng ngừng gõ ([debounce][debounce]).** Khi khách ngừng gõ 250 mili giây và ô tìm kiếm có ít nhất hai ký tự, trình duyệt gửi yêu cầu lấy gợi ý. Máy chủ trả về tối đa tám kết quả. Nếu khách gõ tiếp, trình duyệt hủy yêu cầu cũ và bỏ qua phản hồi không còn khớp.
2. **Chuẩn hóa truy vấn.** Biểu thức chính quy tách dung lượng khỏi tên máy. `512 GB`, `512gb` và `512GB` cùng trở thành điều kiện `512gb`. Hệ thống dùng các từ còn lại để tìm sản phẩm.
3. **Lọc trên cùng một phiên bản.** Khi [giới hạn giá ở 35 triệu](https://filfelon.cv/tim-kiem?q=iphone+16+pro+max+512+gb&price_max=35000000), máy mới bản 512GB giá 38.690.000₫ bị loại, dù bản 256GB chỉ có giá 32.990.000₫. Trong lần kiểm tra ngày 14/12/2026, kết quả vẫn có **iPhone 16 Pro Max cũ 512GB** vì giá của chính phiên bản đó là **23.800.000₫**.

Các lựa chọn cùng nhóm kết hợp bằng **OR**, các nhóm khác nhau kết hợp bằng **AND**. Ví dụ: `(Dell OR ASUS) AND RAM 16GB AND giá từ 10 đến 20 triệu`. Máy ghi `2 x 8GB (tối đa 64GB)` khớp với 16GB RAM đang lắp.

[Xử lý khi gõ](public/js/site.js#L118-L195) · [Bộ lọc](app/Services/ProductFilterService.php) · [Truy vấn Boolean][boolean] · [Chuẩn hóa từ khóa][terms]

</details>

<details>
<summary><strong>02 · Xếp hạng laptop</strong> — Vì sao máy 12 triệu có thể đứng trước máy 10 triệu?</summary>

**Sắp xếp theo nhiều khóa.** Hệ thống loại máy hết hàng, vượt ngân sách hoặc không phù hợp nhu cầu. Sau đó, hệ thống sắp xếp các máy còn lại và lấy tối đa ba kết quả. Chỉ khi tiêu chí trước bằng nhau mới xét tiêu chí tiếp theo.

| Lựa chọn của khách | Thứ tự so sánh |
| --- | --- |
| Giá thấp | Giá tăng dần |
| Dung lượng pin | Wh giảm dần → giá tăng dần |
| Hiệu năng | Có GPU rời trước → RAM lắp sẵn giảm dần → giá tăng dần |

Nếu mọi tiêu chí trên đều bằng nhau, mã định danh sản phẩm nhỏ hơn được xếp trước.

**Ví dụ từ bộ kiểm thử:** bốn máy đều còn hàng, có 16GB RAM và nằm trong ngân sách 20 triệu.

| Máy | Giá | Dung lượng pin | Đồ họa |
| :---: | ---: | ---: | --- |
| A | 10 triệu | 50 Wh | Tích hợp |
| B | 11 triệu | 90 Wh | Tích hợp |
| C | 12 triệu | 53,8 Wh | RTX 4060 |
| D | 13 triệu | 75 Wh | Tích hợp |

Ưu tiên **giá** cho kết quả **A → B → C**. Đổi sang **pin**, thứ tự là **B → D → C**. Chọn **hiệu năng**, kết quả là **C → A → B**. Máy C đứng đầu nhờ GPU rời. A và B có cùng loại đồ họa và dung lượng RAM nên máy rẻ hơn đứng trước.

**Nếu khách hỏi trực tiếp trong khung chat?** Với câu “Laptop gaming dưới 20 triệu”, [trợ lý](app/Services/AssistantService.php#L52-L126) tách ngân sách và xác định nhóm laptop chơi game. Trợ lý tìm máy khớp **tất cả** từ khóa trước. Nếu không có kết quả, trợ lý thử khớp **ít nhất một** từ, rồi mới bỏ điều kiện từ khóa. Cả ba lượt đều giữ giới hạn giá, nhóm sản phẩm và yêu cầu còn hàng.

Thử cùng ngân sách 20 triệu trên danh mục hiện tại: [Ưu tiên pin](https://filfelon.cv/chon-laptop?need=all&budget=20&priority=battery) · [Ưu tiên hiệu năng](https://filfelon.cv/chon-laptop?need=all&budget=20&priority=performance)

[Cách xếp hạng](app/Services/LaptopAdvisor.php) · [Dữ liệu ví dụ](tests/Feature/CommerceTest.php#L434-L472) · [Sắp xếp nhiều khóa][sorting]

</details>

<details>
<summary><strong>03 · So sánh sản phẩm</strong> — Vì sao bảng ẩn hàng bảo hành nhưng giữ hàng RAM?</summary>

Khi khách so sánh tối đa ba máy, hệ thống [lấy hợp các nhãn thông số](app/Http/Controllers/Storefront/ShoppingToolsController.php#L39-L49) để tạo các hàng của bảng. Với mỗi hàng, hệ thống đếm số giá trị khác nhau.

![Ba laptop cùng bảo hành 24 tháng. Hai máy có giá cao hơn mẫu Dell 3.000.000 đồng](docs/images/so-sanh.png)

Khi bật **Chỉ hiện điểm khác biệt**, hàng *Bảo hành* sẽ ẩn vì chỉ có một giá trị là 24 tháng. Hàng *RAM* vẫn hiện vì có cả máy 16GB và 32GB. Hệ thống lấy giá thấp nhất làm mốc nên cả ASUS và Gigabyte đều hiện mức chênh **32.990.000₫ − 29.990.000₫ = 3.000.000₫**.

**Khi xem ảnh trên điện thoại**, làm sao phân biệt vuốt ảnh với cuộn trang?

- **Nhận diện hướng vuốt.** Ảnh chỉ đổi khi độ dịch chuyển ngang lớn hơn **40 px** và lớn hơn độ dịch chuyển dọc. Vuốt ngang 50 px nhưng dọc 80 px vẫn giữ nguyên ảnh.
- **Duyệt ảnh theo vòng tròn.** Đánh số `n` ảnh từ `0` đến `n − 1`. Với `bước = +1` hoặc `−1`, chỉ số mới là `(chỉ số hiện tại + bước + n) % n`. Nếu có bốn ảnh, lùi từ ảnh số 0 sẽ tới ảnh số 3 và tiến từ ảnh số 3 sẽ về ảnh số 0.

[Thao tác vuốt](public/js/store.js#L4-L28) · [Bảng so sánh](resources/views/compare.blade.php#L37-L62) · [Sự kiện chạm][touch] · [Phép lấy phần dư][remainder]

</details>

<details>
<summary><strong>04 · Giỏ hàng</strong> — Gộp sai hai phiên bản có thể làm lệch 5.700.000₫</summary>

Khách lưu một máy 256GB trong tài khoản rồi đăng xuất. Lần sau, khách thêm bản 512GB trước khi đăng nhập lại. Hai máy có cùng mã sản phẩm nhưng khác đơn giá.

**Gộp theo khóa ghép.** Với mỗi dòng trong giỏ khách, hệ thống tìm dòng có cùng cặp `(mã sản phẩm, dung lượng)` trong giỏ tài khoản. Nếu trùng cả hai, cộng số lượng. Nếu khác dung lượng, giữ thành hai dòng.

| Cách gộp | Phép tính | Tổng tiền |
| --- | --- | ---: |
| Chỉ xét mã sản phẩm, tính nhầm hai máy 256GB | 2 × 32.990.000₫ | 65.980.000₫ |
| Xét cả dung lượng | 32.990.000₫ + 38.690.000₫ | **71.680.000₫** |

Khách quyết định bỏ bản 256GB. Mã `WELCOME10` giảm 10% cho đơn từ 5 triệu, tối đa 500.000₫. Đơn được miễn phí giao hàng nên số tiền cuối cùng là **38.690.000₫ − 500.000₫ = 38.190.000₫**.

| Chọn bản 512GB | Hai phiên bản sau đăng nhập | Chỉ mua bản 512GB |
| :---: | :---: | :---: |
| <img src="docs/images/chon-phien-ban.png" width="230" alt="Chọn máy 512GB giá 38.690.000 đồng"> | <img src="docs/images/gio-hang.png" width="230" alt="Giỏ có hai dòng riêng, tổng 71.680.000 đồng"> | <img src="docs/images/thanh-toan.png" width="230" alt="Áp mã giảm giá, còn 38.190.000 đồng"> |

**Nếu khách sửa giỏ ở tab khác?** Khi báo giá, hệ thống sắp các dòng theo mã dòng rồi tính dấu vân tay SHA-256 từ mã dòng, dung lượng, số lượng và đơn giá. Khi đặt hàng, máy chủ tính lại và đối chiếu cả dấu vân tay lẫn tổng tiền. Nếu giỏ đã đổi, khách được yêu cầu kiểm tra lại.

[Gộp giỏ](app/Services/CartService.php#L91-L123) · [Tính giảm giá](app/Models/Coupon.php#L28-L60) · [Đối chiếu báo giá](app/Services/CheckoutService.php#L17-L57) · [Hàm băm SHA][sha]

</details>

<details>
<summary><strong>05 · Tồn kho</strong> — Hai khách cùng đặt chiếc máy cuối cùng thì sao?</summary>

**Hai giới hạn tồn kho.** Số máy có thể bán cho một phiên bản bằng `min(tồn kho chung, tồn kho phiên bản)`. Trong [ca kiểm thử cảnh báo tồn kho](tests/Feature/CommerceTest.php#L245-L261), kho chung còn 25 máy nhưng bản 512GB chỉ còn 2. Khách mua được tối đa 2 máy 512GB và quản trị viên thấy cảnh báo **512GB: 2**. Tổng số máy bán ra của mẫu này, tính chung mọi dung lượng, không được vượt 25.

**Xử lý đồng thời trên MySQL.** Giả sử hai khách A và B cùng thấy bản 512GB còn một máy. A giành được khóa trước:

| Thời điểm | Khách A | Khách B |
| --- | --- | --- |
| 1 | Khóa bản ghi sản phẩm, đọc tồn kho là 1. | Yêu cầu đặt hàng chờ khóa. |
| 2 | Trừ kho, tạo đơn và hoàn tất giao dịch. | Đọc lại tồn kho sau khi khóa được giải phóng. |
| 3 | Nhận mã đơn. | Thấy tồn kho bằng 0, nhận thông báo thiếu hàng. |

Hệ thống tạo đơn, trừ kho và ghi nhận lượt dùng mã giảm giá trong cùng một giao dịch. Nếu một mặt hàng không đủ số lượng, các thay đổi trước đó trong giao dịch đều được hoàn tác.

[Kiểm tra tồn kho](app/Models/Product.php#L167-L187) · [Tạo đơn](app/Services/CheckoutService.php#L38-L97) · [Khóa bản ghi InnoDB][locking] · [Giao dịch và hoàn tác][commit]

</details>

<details>
<summary><strong>06 · Chuyển khoản</strong> — Một lần chuyển tiền, hai thông báo thanh toán</summary>

VietQR giúp người mua điền thông tin chuyển khoản. Sau khi tiền vào tài khoản, SePay có thể gửi lại cùng một thông báo cho cửa hàng. Hệ thống cần nhận ra thông báo đã xử lý.

1. **Xác thực.** Kiểm tra mã xác thực HMAC-SHA256 trên thời điểm gửi và nội dung gốc của thông báo, sau đó kiểm tra ngân hàng, tài khoản và chiều tiền vào.
2. **Loại trùng.** Mỗi giao dịch có một mã tham chiếu duy nhất. Nếu mã đã tồn tại, thông báo lặp không làm thay đổi đơn lần nữa. Đây là nguyên tắc *xử lý lặp cho cùng kết quả* (idempotency).
3. **Đối soát.** Chỉ tự ghi nhận đã thu khi mã đơn, số tiền và hạn thanh toán đều hợp lệ. Khoản sai số tiền, thiếu mã đơn hoặc đến muộn được chuyển cho quản trị viên kiểm tra.

Trong [ca kiểm thử giao dịch 701](tests/Feature/CommerceTest.php#L266-L313), cùng một thông báo hợp lệ được gửi hai lần. Nhật ký chỉ ghi **một** lần thu tiền.

[Bộ xử lý SePay](app/Http/Controllers/SePayWebhookController.php) · [HMAC][hmac] · [Idempotent Receiver][idempotent] · [Xác thực webhook SePay][sepay]

</details>

<details>
<summary><strong>07 · Giao hàng và bảo hành</strong> — Đơn đã xác nhận có được giao ngay?</summary>

**Máy trạng thái hữu hạn.** Mỗi trạng thái đơn chỉ cho phép một số thao tác tiếp theo. Hệ thống theo dõi riêng trạng thái giao hàng và trạng thái thanh toán.

| Tình huống | Thao tác được phép |
| --- | --- |
| Đơn vừa tạo | Xác nhận hoặc hủy. |
| Đã xác nhận, chọn trả khi nhận hàng (COD) | Đóng gói hoặc bàn giao ngay cho đơn vị vận chuyển. |
| Đã xác nhận, chọn chuyển khoản nhưng chưa trả đủ | Chưa được đóng gói hoặc giao. Nếu sau 30 phút kể từ lúc đặt vẫn chưa thanh toán, [tác vụ định kỳ](routes/console.php) hủy đơn, hoàn kho và trả lại lượt dùng mã giảm giá đúng một lần. |
| Đã thu tiền nhưng sau đó hủy đơn | Hoàn kho và chuyển thanh toán sang **Chờ hoàn tiền** cho đến khi quản trị viên xác nhận đã hoàn tiền. |
| Đang giao | Ghi nhận đã giao và thu đủ tiền, hoặc ghi nhận hàng trả về để hoàn kho. |
| Hoàn thành | Đăng ký serial hoặc IMEI cho từng máy có bảo hành. |

**Tra cứu theo thiết bị.** Nếu một dòng đơn hàng có hai máy, quản trị viên được đăng ký tối đa hai serial khác nhau. Hạn bảo hành tính từ ngày hoàn thành đơn. Người tra cứu chỉ thấy sản phẩm, tình trạng và thời hạn bảo hành.

[Quy tắc chuyển trạng thái](app/Services/OrderWorkflow.php) · [Đăng ký bảo hành](app/Http/Controllers/Admin/WarrantyController.php) · [Định nghĩa máy trạng thái][fsm]

</details>

## Thiết kế và kiểm chứng

<details>
<summary><strong>Kiến trúc và cơ sở dữ liệu</strong> — Từ giao diện đến sơ đồ quan hệ</summary>

| Thành phần | Công nghệ và nhiệm vụ |
| --- | --- |
| Giao diện | [Blade](resources/views), HTML, [CSS](public/css) và [JavaScript](public/js) hiển thị sản phẩm, cập nhật giá, xử lý thao tác chạm và gợi ý tìm kiếm. |
| Ứng dụng | PHP 8.2+ và Laravel 12 theo mô hình MVC. [Controller](app/Http/Controllers) nhận yêu cầu, [Service](app/Services) xử lý nghiệp vụ, [Model](app/Models) truy cập dữ liệu qua Eloquent. |
| Lưu trữ | MySQL cho hệ thống triển khai. SQLite và MySQL đều được dùng để kiểm thử. |

### Quan hệ dữ liệu chính

```mermaid
erDiagram
    users |o--o| carts : "sở hữu"
    carts ||--o{ cart_items : "chứa"
    products ||--o{ cart_items : "được chọn"
    users |o--o{ orders : "đặt"
    orders ||--|{ order_items : "gồm"
    products |o--o{ order_items : "được bán"
    order_items ||--o{ warranties : "bảo hành từng máy"
    orders |o--o{ bank_transfers : "đối soát"
```

- **Giỏ khách** gắn với phiên truy cập. Sau đăng nhập, mỗi tài khoản có tối đa một giỏ. Một đơn hàng vẫn có thể thuộc về khách vãng lai.
- **Phiên bản sản phẩm** nằm trong mảng `storage_options` của cột JSON `products.specs`. [Truy vấn biến thể](app/Models/Product.php#L131-L149) dùng `JSON_TABLE()` trên MySQL và `json_each()` trên SQLite để xét riêng giá, dung lượng và số lượng của từng phiên bản.
- **Lịch sử đơn hàng** giữ tên máy, mã hàng, phiên bản, đơn giá và thời hạn bảo hành tại lúc mua trong `order_items`. Thay đổi giá trong danh mục sau đó không làm thay đổi đơn cũ.

[Cấu trúc bảng và ràng buộc](database/migrations) · [Quan hệ Eloquent][eloquent] · [Ký hiệu sơ đồ ER][erd]

</details>

<details>
<summary><strong>Kết quả kiểm thử và giới hạn</strong> — Những tình huống nào đã được kiểm chứng?</summary>

Tại phiên bản [9e061bd](https://github.com/lquan-tech/techzone/commit/9e061bdede1a50640d2f5e792d7b93d596d3bdfa), cùng một [bộ kiểm thử](tests) đạt **64/64 ca, 559 phép kiểm tra** trên từng hệ quản trị SQLite và MySQL 8.4.

| Tình huống | Kết quả quan sát |
| --- | --- |
| [Gộp giỏ và thay đổi số lượng sau khi báo giá](tests/Feature/CommerceTest.php#L156-L169) | Hai dung lượng vẫn riêng biệt. Báo giá cũ bị từ chối, không tạo đơn. |
| [Tác vụ hủy đơn hết hạn chạy hai lần](tests/Feature/CommerceTest.php#L180-L201) | Kho và lượt sử dụng mã giảm giá chỉ được hoàn một lần. |
| [Tư vấn với ngân sách 20 triệu](tests/Feature/CommerceTest.php#L434-L448) | Chọn máy 19,9 triệu còn hàng; loại máy 18 triệu hết hàng và máy 21 triệu vượt ngân sách. |
| [Tra cứu bảo hành](tests/Feature/CommerceTest.php#L399-L417) | Kết quả hiển thị đúng phiên bản, không tiết lộ số điện thoại hay mã đơn của khách. |

**Trình diễn trên máy cá nhân.** Đơn COD ở mục 04 đã hoàn thành với số tiền **38.190.000₫**. Khi tra cứu số máy mẫu `TZ-DEMO-001`, hệ thống hiển thị bảo hành từ **14/12/2026** đến **14/12/2027**. Các ảnh minh họa được chụp trên dữ liệu mẫu.

**Phạm vi kiểm chứng.** Kiểm thử SePay dùng thông báo mô phỏng có chữ ký. Kiểm thử email dùng bộ gửi thử nghiệm.

**Hướng phát triển.** Dung lượng pin tính bằng Wh chưa thể cho biết chính xác số giờ sử dụng. Có thể bổ sung số liệu đo thời lượng pin và hiệu năng thực tế để cải thiện thứ hạng laptop. Với đơn hàng, bước tiếp theo là đồng bộ trạng thái theo mã vận đơn.

</details>

## Tài liệu tham khảo

<details>
<summary><strong>A · Thuật toán, truy hồi thông tin và xử lý giao dịch</strong></summary>

1. **C. D. Manning, P. Raghavan và H. Schütze (2008).** *Introduction to Information Retrieval*. Cambridge University Press. [Chương 1: Boolean retrieval][boolean] và [Chương 2: The term vocabulary and postings lists][terms]. Cơ sở cho việc tách từ, chuẩn hóa truy vấn và kết hợp điều kiện AND/OR ở mục 01.
2. **R. Sedgewick và K. Wayne (2011).** *Algorithms*, ấn bản 4, Addison-Wesley. [Mục 2.5: Sorting Applications][sorting], phần *Items with multiple keys*. Cơ sở để xây dựng thứ tự ưu tiên khi xếp hạng laptop ở mục 02.
3. **NIST.** *Dictionary of Algorithms and Data Structures*, mục [Finite State Machine][fsm]. Mô hình trạng thái, sự kiện và phép chuyển dùng để mô tả vòng đời đơn hàng ở mục 07.
4. **G. Hohpe và B. Woolf.** *Enterprise Integration Patterns*, mẫu [Idempotent Receiver][idempotent]. Cách nhận diện và loại bỏ thông báo trùng ở mục 06.
5. **D. Eastlake và T. Hansen (2011).** [RFC 6234: US Secure Hash Algorithms][sha]. Tham khảo SHA-256 dùng để phát hiện thay đổi nội dung giỏ ở mục 04.
6. **H. Krawczyk, M. Bellare và R. Canetti (1997).** [RFC 2104: HMAC – Keyed-Hashing for Message Authentication][hmac]. Cơ sở xác thực thông báo bằng khóa bí mật. [SePay Developer: Xác thực webhook][sepay] quy định cách áp dụng HMAC-SHA256 cho dữ liệu chuyển khoản ở mục 06.

</details>

<details>
<summary><strong>B · Ngôn ngữ, giao diện web, Laravel và kiểm thử</strong></summary>

| Tác giả / tổ chức | Tài liệu | Nội dung đối chiếu |
| --- | --- | --- |
| PHP Documentation Group | *PHP Manual*: [Mảng](https://www.php.net/manual/en/language.types.array.php), [so sánh](https://www.php.net/manual/en/language.operators.comparison.php), [preg_match](https://www.php.net/manual/en/function.preg-match.php) | Lưu thông số, so sánh khóa xếp hạng và nhận diện dung lượng. |
| PHP Documentation Group | [hash](https://www.php.net/manual/en/function.hash.php) và [hash_hmac](https://www.php.net/manual/en/function.hash-hmac.php) | Phân biệt dấu vân tay của giỏ với mã xác thực thông báo thanh toán. |
| MDN Web Docs | HTML: [Biểu mẫu](https://developer.mozilla.org/en-US/docs/Web/HTML/Reference/Elements/form) · CSS: [Media queries](https://developer.mozilla.org/en-US/docs/Web/CSS/Guides/Media_queries/Using) | Nhập dữ liệu thanh toán và bố cục thích ứng với kích thước màn hình. |
| MDN Web Docs | JavaScript: [Debounce][debounce], [Fetch](https://developer.mozilla.org/en-US/docs/Web/API/Fetch_API/Using_Fetch), [AbortController](https://developer.mozilla.org/en-US/docs/Web/API/AbortController), [Touch events][touch], [Remainder][remainder] | Gợi ý tìm kiếm, hủy yêu cầu cũ và điều khiển thư viện ảnh. |
| Laravel 12 | [Blade](https://laravel.com/docs/12.x/blade), [Eloquent Relationships][eloquent], [sortBy](https://laravel.com/docs/12.x/collections#method-sortby), [unique](https://laravel.com/docs/12.x/collections#method-unique) | Hiển thị dữ liệu, mô hình hóa quan hệ, sắp xếp và so sánh sản phẩm. |
| Laravel 12 | [Database Transactions](https://laravel.com/docs/12.x/database#database-transactions), [Pessimistic Locking](https://laravel.com/docs/12.x/queries#pessimistic-locking), [Task Scheduling](https://laravel.com/docs/12.x/scheduling) | Chốt đơn, khóa dữ liệu và xử lý đơn hết hạn. |
| PHPUnit 11.5 và Laravel 12 | [Writing Tests for PHPUnit](https://docs.phpunit.de/en/11.5/writing-tests-for-phpunit.html), [HTTP Tests](https://laravel.com/docs/12.x/http-tests), [Database Testing](https://laravel.com/docs/12.x/database-testing) | Kiểm tra phản hồi HTTP, trạng thái đơn và thay đổi trong cơ sở dữ liệu. |

</details>

<details>
<summary><strong>C · Cơ sở dữ liệu, sơ đồ ER và nguồn dữ liệu sản phẩm</strong></summary>

- **Oracle, *MySQL 8.4 Reference Manual*.** [§14.4.3 Logical Operators](https://docs.oracle.com/cd/E17952_01/mysql-8.4-en/logical-operators.html) và [§14.17.6 JSON Table Functions](https://docs.oracle.com/cd/E17952_01/mysql-8.4-en/json-table-functions.html): kết hợp điều kiện lọc và tách các phiên bản trong JSON thành từng dòng.
- **Oracle, *MySQL 8.4 Reference Manual*.** [§1.7.3.1 PRIMARY KEY and UNIQUE Index Constraints](https://docs.oracle.com/cd/E17952_01/mysql-8.4-en/constraint-primary-key.html), [§15.3.1 COMMIT và ROLLBACK][commit], [§17.7.2.4 Locking Reads][locking]: bảo đảm mã giao dịch duy nhất và kiểm soát các yêu cầu đồng thời.
- **SQLite Documentation.** [JSON Functions and Operators](https://www.sqlite.org/json1.html#jeach) và [Transaction](https://www.sqlite.org/lang_transaction.html): truy vấn biến thể bằng `json_each()` và xử lý giao dịch trong môi trường kiểm thử.
- **Mermaid.** [Entity Relationship Diagrams][erd]: cách biểu diễn số lượng liên kết giữa các bảng trong sơ đồ ER.
- **Dữ liệu minh họa.** [MobileCity](https://mobilecity.vn/) là nguồn tham khảo cho [danh mục điện thoại](database/data/mobilecity_phones.json), [Phong Vũ](https://phongvu.vn/) cho [laptop, PC và màn hình](database/data/phongvu_catalog.json). [Dữ liệu mẫu của đồ án](database/seeders) bổ sung sản phẩm, giá và mã giảm giá cho các tình huống minh họa.

</details>

[boolean]: https://doi.org/10.1017/CBO9780511809071.002
[terms]: https://doi.org/10.1017/CBO9780511809071.003
[debounce]: https://developer.mozilla.org/en-US/docs/Glossary/Debounce
[sorting]: https://algs4.cs.princeton.edu/25applications/
[touch]: https://developer.mozilla.org/en-US/docs/Web/API/Touch_events
[remainder]: https://developer.mozilla.org/en-US/docs/Web/JavaScript/Reference/Operators/Remainder
[sha]: https://www.rfc-editor.org/info/rfc6234/
[locking]: https://docs.oracle.com/cd/E17952_01/mysql-8.4-en/innodb-locking-reads.html
[commit]: https://docs.oracle.com/cd/E17952_01/mysql-8.4-en/commit.html
[hmac]: https://www.rfc-editor.org/info/rfc2104/
[idempotent]: https://www.enterpriseintegrationpatterns.com/patterns/messaging/IdempotentReceiver.html
[sepay]: https://developer.sepay.vn/vi/sepay-webhooks/xac-thuc
[fsm]: https://xlinux.nist.gov/dads/HTML/finiteStateMachine.html
[eloquent]: https://laravel.com/docs/12.x/eloquent-relationships
[erd]: https://mermaid.js.org/syntax/entityRelationshipDiagram.html
