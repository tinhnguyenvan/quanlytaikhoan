# Bản tổng hợp

> Claude tổng hợp ngày 22/12/2026 từ [yêu cầu gốc](01-yeu-cau-goc.md).
> Trạng thái: **giao diện mockup đã được anh duyệt ngày 22/12/2026**. Phần 2 là điều anh đã yêu cầu, phần 3 là phần đã duyệt qua mockup, phần 4 là đề xuất của Claude và chưa được chốt.

## 1. Bài toán

Anh giữ tài khoản của 20 công ty trong Apple Notes và thấy bất tiện. Theo cách Claude hiểu, bất tiện nằm ở chỗ khó tìm, khó copy và dễ lẫn giữa các công ty. App cần giúp anh mở lên, tìm và copy đúng thông tin trong vài giây.

## 2. Anh đã yêu cầu

**Dữ liệu cần quản lý**

- Nhiều công ty (hiện có 20)
- Tài khoản VPS, domain, hosting
- Key
- Tài khoản email SMTP
- Thông tin kết nối database
- Đánh dấu tag để quản lý các môi trường: staging, prod (bổ sung 22/12/2026)

**Cách dùng**

- Vào sử dụng qua một domain duy nhất
- Đăng nhập bằng Google, chỉ Gmail được anh cấp quyền mới đăng nhập được (bổ sung 22/12/2026)
- Có tùy chọn share cho người dùng khác, share theo từng tài khoản (bổ sung 22/12/2026)
- Có nút copy nhanh vào clipboard
- Không upload file
- Giao diện đơn giản, sạch, phong cách Apple; trên mobile cũng giống app Apple

**Kỹ thuật**

- Database: anh đề xuất "mysqlite", Claude hiểu là SQLite

## 3. Đã duyệt qua mockup

Anh đã xem mockup và trả lời "Anh check ok rồi em" (22/12/2026).

- [Mockup mobile](https://claude.ai/artifact/6RMWQpHxB2W4ADZrDPKEhR#play-Mobile)
- [Mockup desktop](https://claude.ai/artifact/6RMWQpHxB2W4ADZrDPKEhR#play-Main)

Mockup dùng dữ liệu giả, đăng nhập Google và PIN chỉ là mô phỏng.

Bốn phần Claude đề xuất và hỏi anh giữ hay bỏ, nay ghi là **giữ**:

- Hỏi mã PIN hoặc Face ID trước khi xem mật khẩu, để mất Gmail không đồng nghĩa với mất hết.
- Nhắc sắp hết hạn.
- Nhập nhanh bằng cách dán text từ Apple Notes, để không phải gõ lại từng mục của 20 công ty.
- Người được share chỉ xem và copy, không sửa hay xóa.

> Lưu ý: anh trả lời ok chung, không trả lời từng mục. Việc câu ok gồm cả bốn phần này là cách hiểu của Claude.

## 4. Claude đề xuất, chưa chốt

### Các trường cho từng loại

| Loại | Trường đề xuất |
|---|---|
| VPS | IP, port, user, mật khẩu, nhà cung cấp, ngày hết hạn |
| Domain | Nhà đăng ký, tài khoản, DNS, ngày hết hạn |
| Hosting | Link quản trị, user, mật khẩu, gói, ngày hết hạn |
| Key | SSH key, API key, license (dán dạng text) |
| Email SMTP | Host, port, kiểu mã hóa, user, mật khẩu |
| Database | Loại, host, port, tên DB, user, mật khẩu |

### Bảo mật

- Mã hóa mật khẩu và key, khóa giải mã để tách khỏi database và bản backup.
- Mật khẩu mặc định bị che.

### Tính năng

- Mỗi trường có nút copy riêng.
- Tìm kiếm chung cho mọi công ty.

### Kỹ thuật

- Làm dạng web app.
- Đồng ý dùng SQLite: dữ liệu ít, chạy gọn trong một Docker container, dễ backup.

### Chia sẻ

- Chọn được nhiều tài khoản để share một lần, đỡ phải cấp từng cái.
- Thu hồi quyền lúc nào cũng được. Khi thu hồi nên đổi các mật khẩu người đó đã xem, vì họ có thể đã copy ra ngoài.

### Phạm vi bản đầu

- Giữ thật gọn: có chia sẻ ở mức đơn giản như trên, phân quyền chi tiết hơn để sau.

## 5. Góc phản biện

Bitwarden/Vaultwarden đã làm tốt phần lưu mật khẩu. App riêng chỉ đáng làm nếu tập trung vào cách xem theo công ty, trường riêng cho từng loại và ngày hết hạn. Claude nghiêng về làm riêng, với bản đầu thật gọn.

## 6. Câu hỏi còn mở

Hiện không còn câu hỏi nào. Các đề xuất ở phần 4 vẫn chưa được chốt.

## 7. Đã trả lời

- [x] **Ai sẽ dùng app?** Anh và những người được anh cấp quyền qua Gmail (22/12/2026).
- [x] **Share theo cả công ty hay từng tài khoản?** Từng tài khoản (22/12/2026).
