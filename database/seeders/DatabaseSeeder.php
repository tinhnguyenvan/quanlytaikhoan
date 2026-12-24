<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\Item;
use App\Support\Email;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use RuntimeException;

/** Dữ liệu giả để xem thử giao diện. Chỉ chạy được khi database còn trống. */
class DatabaseSeeder extends Seeder
{
    private const COMPANIES = ['An Phát', 'Bình Minh', 'Cửu Long Foods', 'Đại Nam Logistics', 'Đông Á Print', 'Gia Hưng', 'Hải Đăng Travel', 'Hoà Bình Steel', 'Khang An Clinic', 'Lam Sơn Coffee', 'Mai Linh Spa', 'Minh Châu Edu', 'Nam Việt Solar', 'Ngọc Hà Garden', 'Phú Quý Gold', 'Sao Mai Media', 'Tân Tiến Auto', 'Thiên Long Pharma', 'Trường Sơn Build', 'Việt Hoa Textile'];

    public function run(): void
    {
        if (Company::exists()) {
            throw new RuntimeException('Database đã có công ty, không trộn dữ liệu giả vào.');
        }

        foreach (self::COMPANIES as $i => $name) {
            $company = Company::create(['name' => $name]);
            $slug = Str::slug($name, '');
            $domain = $slug.'.example';
            $due = fn (int $k) => today()->addDays(($i * 37 + $k * 53 + 5) % 340)->toDateString();
            $pass = fn (int $n) => "ViDu-{$slug}-0{$n}";
            $add = function (string $type, string $tag, string $name, array $fields, array $emails = []) use ($company) {
                $item = (new Item(['company_id' => $company->id, 'type' => $type, 'tag' => $tag, 'name' => $name]))->fillFields($fields);
                $item->save();
                foreach ($emails as $email) {
                    $item->shares()->create(['email' => $email, 'email_key' => Email::key($email)]);
                }
            };

            $add('vps', 'prod', 'Web server chính', ['ip' => '203.0.113.'.(10 + $i), 'port' => '22', 'user' => 'root', 'pass' => $pass(1), 'provider' => 'Nhà cung cấp A', 'exp' => $due(1)]);
            if ($i % 3 !== 2) {
                $add('vps', 'staging', 'Server thử nghiệm', ['ip' => '198.51.100.'.(10 + $i), 'port' => '2222', 'user' => 'deploy', 'pass' => $pass(2), 'provider' => 'Nhà cung cấp B', 'exp' => $due(2)], $i < 3 ? ['linh.vidu@gmail.com'] : []);
            }
            $add('domain', 'prod', $domain, ['domain' => $domain, 'registrar' => 'Nhà đăng ký A', 'user' => 'admin@'.$domain, 'pass' => $pass(3), 'dns' => 'ns1.dns.example, ns2.dns.example', 'exp' => $due(0)]);
            if ($i % 2) {
                $add('hosting', 'prod', 'Hosting website', ['url' => 'https://cp.'.$domain, 'user' => $slug, 'pass' => $pass(4), 'plan' => 'Business 20 GB', 'exp' => $due(4)]);
            }
            $add('db', 'prod', 'Database chính', ['engine' => 'PostgreSQL', 'host' => 'db.'.$domain, 'port' => '5432', 'dbname' => $slug.'_prod', 'user' => $slug.'_app', 'pass' => $pass(5)]);
            if ($i % 3 === 0) {
                $add('db', 'staging', 'Database thử nghiệm', ['engine' => 'MySQL', 'host' => 'db-stg.'.$domain, 'port' => '3306', 'dbname' => $slug.'_stg', 'user' => $slug.'_stg', 'pass' => $pass(6)], $i === 0 ? ['linh.vidu@gmail.com', 'minh.vidu@gmail.com'] : []);
            }
            if ($i % 4 !== 3) {
                $add('smtp', 'prod', 'Email gửi thông báo', ['host' => 'smtp.'.$domain, 'port' => '587', 'enc' => 'STARTTLS', 'user' => 'noreply@'.$domain, 'pass' => $pass(7)]);
            }
            if ($i % 2 === 0) {
                $add('key', 'prod', 'SSH key deploy', ['kind' => 'SSH key', 'value' => 'ssh-ed25519 KEY-VI-DU-KHONG-PHAI-KEY-THAT deploy@'.$domain]);
            }
        }
    }
}
