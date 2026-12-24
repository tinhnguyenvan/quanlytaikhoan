# Quản lý tài khoản

Một app riêng để giữ tài khoản của nhiều công ty ở một chỗ: VPS, domain, hosting, database, email SMTP và key.
Mở được trên điện thoại và máy tính, bấm một cái là copy, và chỉ Gmail được cấp quyền mới vào xem được.

![App trên máy tính](docs/images/16-may-tinh.png)

Mọi công ty, IP và mật khẩu trong các ảnh ở đây đều là dữ liệu giả.

**Bạn cần phần nào?**

- Được người khác share tài khoản và chỉ cần dùng: đọc [Dùng app hằng ngày](#dùng-app-hằng-ngày).
- Cài app lần đầu: bắt đầu từ [Cài đặt trên máy của bạn](#cài-đặt-trên-máy-của-bạn).
- Đưa app lên internet để dùng trên điện thoại: xem [Đưa lên domain](#đưa-lên-domain).
- Gặp lỗi: xem [Khi gặp trục trặc](#khi-gặp-trục-trặc).

## App hoạt động thế nào

Chủ tài khoản nhập mọi thứ một lần, rồi share từng tài khoản cho đúng Gmail cần dùng. Đi theo số từ 1 đến 9:

![Sơ đồ: chủ tài khoản đăng nhập, thêm công ty và tài khoản, copy, share, thu hồi. Người được share đăng nhập đúng Gmail, xem và copy, mất quyền khi bị thu hồi](docs/images/00-flow.png)

Cách làm từng bước có ảnh ở phần [Dùng app hằng ngày](#dùng-app-hằng-ngày).

---

## Cài đặt trên máy của bạn

Không cần biết lập trình. Bạn chỉ cần chép từng lệnh bên dưới, dán vào cửa sổ lệnh rồi nhấn Enter.

### Bước 1. Cài Docker Desktop

Docker là phần mềm giúp app chạy được mà không phải cài thêm gì khác.

1. Tải bản hợp với máy: [Mac](https://docs.docker.com/desktop/setup/install/mac-install/) hoặc [Windows](https://docs.docker.com/desktop/setup/install/windows-install/).
2. Cài như phần mềm bình thường rồi mở Docker Desktop lên.
3. Đợi tới khi Docker báo đang chạy (**Engine running**). Mỗi lần dùng app trên máy này, Docker phải đang mở.

### Bước 2. Mở cửa sổ lệnh trong thư mục app

- **Mac:** mở app **Terminal**, gõ `cd` và một dấu cách, kéo thư mục app thả vào cửa sổ đó, rồi nhấn Enter.
- **Windows:** cài [Git for Windows](https://git-scm.com/downloads/win), sau đó bấm chuột phải vào thư mục app và chọn **Open Git Bash here**.

Để kiểm tra đã vào đúng chỗ, chạy lệnh `ls`. Bạn phải thấy tên `compose.yaml` và `setup.sh` trong danh sách.

### Bước 3. Tạo file cấu hình

Thay địa chỉ trong lệnh bằng Gmail của bạn. Đây sẽ là Gmail của **chủ tài khoản**, người thấy và sửa được tất cả.

```sh
./setup.sh ten-cua-ban@gmail.com
```

Khi xong, màn hình hiện:

```text
Đã tạo .env. Cất VAULT_KEY trong file này vào một nơi an toàn khác.
```

> **Quan trọng.** `VAULT_KEY` là chìa khóa mở mọi mật khẩu trong app. Mất nó là mất hết mật khẩu đã lưu, không ai lấy lại được.
> Xem khóa bằng lệnh `grep VAULT_KEY .env`, rồi cất một bản ở nơi khác, ví dụ viết ra giấy bỏ két.

### Bước 4. Bật app bằng Docker Compose

```sh
docker compose up -d --build
```

Lần đầu mất vài phút vì phải tải về. Các lần sau chỉ vài giây. Kiểm tra bằng lệnh:

```sh
docker compose ps
```

Thấy chữ `Up` và `healthy` là app đã chạy.

### Bước 5. Đăng nhập lần đầu

Lúc này app chưa nối với Google, nên bạn tạo một link đăng nhập dùng một lần (đúng Gmail ở bước 3):

```sh
docker compose exec app php artisan vault:login-link ten-cua-ban@gmail.com
```

Chép đường link hiện ra, dán vào trình duyệt. Link dùng được một lần trong 5 phút, hết hạn thì chạy lại lệnh.

App sẽ hỏi bạn đặt **mã PIN bốn số**, nhập hai lần. Từ nay mỗi lần xem mật khẩu app sẽ hỏi mã này.

<img src="docs/images/02-dat-pin.png" width="260" alt="Màn hình đặt mã PIN">

Vậy là xong. Địa chỉ app trên máy này là <http://localhost:8080>.

### Muốn nghịch thử trước?

Lệnh này nạp 20 công ty giả để bạn bấm thử. Nó chỉ chạy khi app chưa có công ty nào.

```sh
docker compose exec app php artisan db:seed --force
```

Thử xong thì xóa sạch để nhập dữ liệu thật:

```sh
docker compose down -v
docker compose up -d
```

> **Cẩn thận.** `docker compose down -v` xóa **toàn bộ** dữ liệu trong app. Đã nhập dữ liệu thật rồi thì đừng chạy lệnh này.

### Các lệnh hay dùng

| Muốn làm gì | Lệnh |
|---|---|
| Bật app | `docker compose up -d` |
| Tắt app, dữ liệu vẫn còn | `docker compose stop` |
| Xem app có đang chạy không | `docker compose ps` |
| Xem lỗi | `docker compose logs --tail 50 app` |
| Cập nhật sau khi có code mới | `docker compose up -d --build` |
| Áp dụng sau khi sửa file `.env` | `docker compose up -d` |

---

## Dùng app hằng ngày

### Đăng nhập

Mở địa chỉ app rồi bấm **Đăng nhập bằng Google**. Gmail chưa được cấp quyền thì không vào được, lúc đó hãy nhờ chủ tài khoản share.

<img src="docs/images/01-dang-nhap.png" width="260" alt="Màn hình đăng nhập">

**Đưa app ra màn hình chính iPhone:** mở app bằng Safari, bấm nút Chia sẻ của Safari, chọn **Thêm vào MH chính**. App sẽ có biểu tượng riêng như app thường.

### Làm quen màn hình chính

<img src="docs/images/03-man-hinh-chinh.png" width="280" alt="Màn hình chính có đánh số">

1. Tài khoản của bạn: đổi PIN, bật Face ID, giao diện tối, đăng xuất.
2. Thêm công ty hoặc tài khoản mới.
3. Tìm nhanh. Gõ không dấu cũng được.
4. Bấm vào một công ty để xem các tài khoản bên trong. Dòng chữ đỏ báo có mục sắp hết hạn.
5. Chuyển giữa Công ty, Tìm kiếm, Hết hạn và Chia sẻ.

### Xem và copy

<img src="docs/images/07-xem-tai-khoan.png" width="280" alt="Màn hình một tài khoản"> <img src="docs/images/09-nhap-pin.png" width="280" alt="Màn hình nhập PIN">

1. Bấm biểu tượng hai ô vuông để copy đúng dòng đó, rồi dán vào nơi cần dùng.
2. Bấm con mắt để hiện mật khẩu. App hỏi mã PIN trước. Muốn copy thì không cần hiện mật khẩu ra.
3. Copy sẵn cả câu lệnh SSH. Với database thì nút này copy chuỗi kết nối.
4. Share tài khoản này cho người khác.
5. Sửa hoặc xóa.

Nhập PIN một lần thì xem được trong 5 phút, sau đó mật khẩu tự ẩn đi.

### Thêm công ty và tài khoản

Bấm dấu **+**, rồi chọn một trong ba mục. Lần đầu thì thêm công ty trước (số 3).

<img src="docs/images/04-them-moi.png" width="280" alt="Bảng thêm mới"> <img src="docs/images/05-dien-form.png" width="280" alt="Form thêm tài khoản">

Khi chọn **Thêm tài khoản**, điền theo thứ tự trong ảnh bên phải:

1. Chọn loại: VPS, Domain, Hosting, Database, Email SMTP hoặc Key. Vuốt ngang để thấy hết.
2. Đặt tên dễ nhớ.
3. Chọn công ty.
4. Đánh dấu môi trường: **Prod** là đang chạy thật, **Staging** là bản thử nghiệm.
5. Điền thông tin. Ô nào không có thì bỏ trống. Có ngày hết hạn thì app sẽ nhắc.
6. Bấm **Lưu**.

### Chuyển từ Apple Notes sang

Không cần gõ lại. Copy ghi chú cũ, bấm **+**, chọn **Dán từ Notes**.

<img src="docs/images/06-dan-tu-notes.png" width="280" alt="Dán từ Notes">

1. Dán ghi chú vào đây. Mỗi dòng nên có dạng `Tên: giá trị`, ví dụ `IP: 1.2.3.4` hoặc `MK: abc`.
2. Xem app nhận ra những gì.
3. Bấm **Tiếp** để kiểm tra lại rồi lưu. Dòng nào app không hiểu sẽ được liệt kê ở bước sau, không bị mất.

Mỗi lần dán một tài khoản.

### Share cho người khác

Bạn chọn từng tài khoản để share, người kia **chỉ** thấy những tài khoản đó. Họ xem và copy được, không sửa hay xóa được.

<img src="docs/images/10-chon-nhieu.png" width="280" alt="Chọn nhiều tài khoản"> <img src="docs/images/11-share.png" width="280" alt="Cấp quyền cho Gmail">

Ảnh trái, chọn tài khoản:

1. Trong một công ty, bấm **Chọn**. Có thể bấm **Chọn hết**.
2. Chạm vào từng tài khoản muốn share.
3. Bấm nút **Share**.

Ảnh phải, cấp quyền:

1. Gõ Gmail của người đó.
2. Bấm **Cấp**. App hỏi mã PIN nếu cần.
3. Bấm **Thu hồi** nếu không muốn cho ai đó xem nữa.

Sau đó gửi cho họ địa chỉ app, họ đăng nhập bằng đúng Gmail đó và tự đặt PIN của mình. Màn hình của họ chỉ có những gì được share:

<img src="docs/images/15-nguoi-duoc-share.png" width="260" alt="Màn hình của người được share">

### Xem ai đang được share, thu hồi quyền

Vào tab **Chia sẻ**.

<img src="docs/images/12-dang-chia-se.png" width="280" alt="Danh sách đang chia sẻ">

1. Bấm vào một người để xem họ thấy những gì.
2. Thu hồi một tài khoản.
3. Thu hồi tất cả của người đó.

Người bị thu hồi mất quyền ngay. Nhưng họ có thể đã copy mật khẩu từ trước, nên **hãy đổi những mật khẩu đó** ở nơi dùng thật.

### Tìm kiếm và nhắc hết hạn

<img src="docs/images/14-tim-kiem.png" width="280" alt="Tìm kiếm"> <img src="docs/images/13-het-han.png" width="280" alt="Danh sách hết hạn">

- **Tìm kiếm** tìm theo tên công ty, IP, domain, user. App không tìm trong mật khẩu.
- **Hết hạn** xếp các mục theo ngày. Số đỏ trên tab là số mục hết hạn trong 30 ngày tới hoặc đã quá hạn. App chỉ nhắc ở đây, chưa gửi email.

### Bật Face ID, đổi PIN

Bấm vào chữ cái tròn ở góc trên bên trái.

<img src="docs/images/08-cai-dat.png" width="280" alt="Bảng tài khoản">

Máy có Face ID hoặc Touch ID sẽ có thêm dòng **Mở khóa bằng Face ID, Touch ID**. Dòng này chỉ hiện khi app chạy ở địa chỉ `https://` hoặc `localhost`.

Trên máy tính, cách dùng giống hệt, chỉ khác là mọi thứ nằm trên một màn hình:

1. Tìm kiếm. 2. Chọn công ty. 3. Chọn tài khoản. 4. Copy. 5. Thêm mới. (Xem ảnh đầu trang.)

---

## Nối đăng nhập Google

Làm một lần. Xong bước này, bạn và người được share mới bấm được nút **Đăng nhập bằng Google**.
Trang của Google bằng tiếng Anh và có thể đổi giao diện theo thời gian.

1. Mở [Google Auth Platform](https://console.cloud.google.com/auth/clients), đăng nhập Google. Nếu được hỏi thì tạo một project mới, tên gì cũng được.
2. Lần đầu, Google yêu cầu khai báo app. Điền tên app và email của bạn, phần **Audience** chọn **External**.
3. Vào mục **Clients**, bấm **Create client**, loại chọn **Web application**.
4. Ở phần **Authorized redirect URIs**, thêm địa chỉ dưới đây, chép đúng từng ký tự:
   - Dùng trên máy: `http://localhost:8080/auth/google/callback`
   - Dùng với domain: `https://ten-mien-cua-ban/auth/google/callback`
5. Bấm **Create**. Chép ngay **Client ID** và **Client secret**, vì Google chỉ cho xem đủ Client secret một lần.
6. Vào mục **Audience**, bấm **Publish app**. Nếu để ở chế độ Testing thì chỉ những Gmail bạn khai với Google mới đăng nhập được.
7. Mở file `.env` trong thư mục app và điền vào hai dòng:

   ```text
   GOOGLE_CLIENT_ID=dán Client ID vào đây
   GOOGLE_CLIENT_SECRET=dán Client secret vào đây
   ```

   File này bị ẩn. Trên Mac, mở bằng lệnh `open -e .env`. Trên Windows, dùng `notepad .env`.
8. Chạy `docker compose up -d` để app nhận cấu hình mới.

Google có thể mất từ 5 phút tới vài giờ mới nhận thay đổi. Publish app không làm lộ dữ liệu: người ngoài vẫn bị app chặn vì không có trong danh sách được cấp quyền.

---

## Đưa lên domain

Để dùng trên điện thoại và share cho người khác, app cần chạy trên một server có tên miền. Phần này nên nhờ người quen với server.

Cần có: một server Linux đã cài Docker, cổng 80 và 443 còn trống, và tên miền đã trỏ bản ghi A về IP của server.

1. Chép thư mục app lên server rồi làm **bước 3** ở phần cài đặt. Nếu đã có dữ liệu ở máy cũ, xem [Chuyển sang máy khác](#chuyển-sang-máy-khác).
2. Sửa hai dòng trong `.env`:

   ```text
   APP_URL=https://ten-mien-cua-ban
   DOMAIN=ten-mien-cua-ban
   ```

3. Bật app kèm phần HTTPS:

   ```sh
   docker compose --profile domain up -d --build
   ```

App tự xin và tự gia hạn chứng chỉ HTTPS. Đợi khoảng một phút rồi mở `https://ten-mien-cua-ban`.
Nhớ thêm địa chỉ của domain vào Google như [bước 4 ở trên](#nối-đăng-nhập-google).

Trên server, lần nào cũng phải có `--profile domain` trong lệnh `docker compose up`.

<details>
<summary>Server đã có sẵn nginx</summary>

Bỏ `--profile domain`, chạy `docker compose up -d --build`, rồi trỏ nginx có HTTPS vào cổng 8080:

```nginx
location / {
    proxy_pass http://127.0.0.1:8080;
    proxy_set_header Host $host;
    proxy_set_header X-Forwarded-For $remote_addr;
    proxy_set_header X-Forwarded-Proto $scheme;
    proxy_set_header X-Forwarded-Host $host;
}
```

</details>

---

## Sao lưu

Nên làm mỗi tuần, và trước khi cập nhật app.

```sh
docker compose exec app php artisan vault:backup /vault/backup
docker compose cp app:/vault/backup ./backup
```

File sao lưu nằm trong thư mục `backup`. Chép nó sang ổ khác.

- Cất `VAULT_KEY` ở **nơi khác** với file sao lưu. Có file mà không có khóa thì không đọc được mật khẩu.
- Mật khẩu và key trong file đã mã hóa, nhưng IP, user, tên database thì không, nên vẫn phải giữ kín.

### Chuyển sang máy khác

1. Trên máy mới, chép thư mục app, **file `.env` cũ** và file sao lưu sang. Không chạy `setup.sh`, vì nó tạo khóa mới.
2. Chạy các lệnh sau, thay tên file cho đúng:

   ```sh
   docker compose up -d --build
   docker compose stop app
   docker compose cp ./backup/TEN-FILE.sqlite app:/vault/database.sqlite
   docker compose run --rm --user root --entrypoint chown app www-data:www-data /vault/database.sqlite
   docker compose start app
   ```

Các lệnh này thay dữ liệu đang có trên máy mới bằng dữ liệu trong file sao lưu.

---

## Khi gặp trục trặc

| Bạn thấy | Cách xử lý |
|---|---|
| `Cannot connect to the Docker daemon` | Docker Desktop chưa mở. Mở lên, đợi chạy xong rồi thử lại. |
| `env file ... .env not found` | Chưa làm bước 3. Chạy `./setup.sh`. |
| `Đã có file .env, không ghi đè` | Đã làm bước 3 rồi, sang bước 4. Đừng xóa `.env`, trong đó có khóa. |
| `port is already allocated` | Cổng 8080 đang bị phần mềm khác dùng. Trong `.env`, đổi `APP_PORT=8081` và `APP_URL=http://localhost:8081`, rồi chạy `docker compose up -d`. |
| Trình duyệt không mở được app | Chạy `docker compose ps`. Không thấy `Up` thì chạy `docker compose logs --tail 50 app` để xem lỗi. |
| "Chưa cấu hình đăng nhập Google" | Làm phần [Nối đăng nhập Google](#nối-đăng-nhập-google), hoặc dùng link ở bước 5. |
| Google báo `redirect_uri_mismatch` | Địa chỉ ở bước 4 của phần Google không khớp `APP_URL` trong `.env`. Sửa cho giống nhau từng ký tự. |
| "Gmail chưa được cấp quyền" | Chủ tài khoản chưa share, hoặc bạn đăng nhập nhầm Gmail. |
| Nhập sai PIN quá nhiều lần | Sai 5 lần thì khóa 15 phút, lần sau khóa lâu gấp đôi. Đợi rồi thử lại. |
| Quên PIN | Người quản lý server chạy `docker compose exec app php artisan vault:reset-pin gmail@gmail.com`. Mật khẩu đã lưu không mất. |
| Bấm copy mà hiện "Chạm để copy" | Chạm vào dòng đó một lần nữa. Trình duyệt chỉ cho copy ngay khi bạn chạm. |

---

## Dành cho lập trình viên

Laravel 13, Vue 3, SQLite, FrankenPHP. Một container chạy app, thêm Caddy khi dùng `--profile domain`. Yêu cầu gốc nằm ở [plan](plan/).

```sh
composer install && npm install
./setup.sh ten@gmail.com && touch database/database.sqlite && php artisan migrate
npm run dev & php artisan serve
php artisan test && npm test
```

- Thêm loại tài khoản hoặc trường mới ở `config/vault.php`, server và giao diện cùng đọc file đó.
- Mật khẩu và nội dung key mã hóa AES-256-GCM bằng `VAULT_KEY`, tách khỏi `APP_KEY`. API danh sách không trả về chúng.
- Xem, copy mật khẩu, sửa, xóa và cấp quyền share đều được server kiểm tra PIN hoặc Face ID, mỗi lần mở khóa được 5 phút.
- Quyền share được kiểm tra lại ở mọi request, nên thu hồi có hiệu lực cả với phiên đang mở.
