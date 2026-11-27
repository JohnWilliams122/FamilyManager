<?php
declare(strict_types=1);

const APP_ROOT = __DIR__;
const APP_BASE = '/fm';
const CONFIG_FILE = APP_ROOT . '/storage/config.php';

if (PHP_VERSION_ID < 80200) { http_response_code(500); exit('Family Manager requires PHP 8.2 or newer.'); }

function app_url(string $path = ''): string { return APP_BASE . ($path === '' ? '/' : '/' . ltrim($path, '/')); }
function config(): array { static $config; if ($config === null) { if (!is_file(CONFIG_FILE)) return []; $config = require CONFIG_FILE; } return $config; }
function db(): PDO {
    static $pdo; if ($pdo) return $pdo; $c = config(); if (!$c) throw new RuntimeException('Application is not installed.');
    $dsn = sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', $c['db_host'], $c['db_name']);
    $pdo = new PDO($dsn, $c['db_user'], $c['db_pass'], [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]); return $pdo;
}
function start_secure_session(): void { if (session_status() === PHP_SESSION_ACTIVE) return; session_name('fm_session'); session_set_cookie_params(['lifetime'=>0,'path'=>APP_BASE.'/','secure'=>isset($_SERVER['HTTPS']),'httponly'=>true,'samesite'=>'Lax']); session_start(); }
function e(?string $value): string { return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function redirect(string $path): never { header('Location: '.app_url($path)); exit; }
function csrf_token(): string { start_secure_session(); return $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); }
function csrf_field(): string { return '<input type="hidden" name="csrf" value="'.e(csrf_token()).'">'; }
function verify_csrf(): void { start_secure_session(); if (!hash_equals($_SESSION['csrf'] ?? '', (string)($_POST['csrf'] ?? ''))) { http_response_code(419); exit('Your session expired. Please go back and try again.'); } }
function flash(string $message): void { start_secure_session(); $_SESSION['flash']=$message; }
function take_flash(): ?string { start_secure_session(); $m=$_SESSION['flash']??null; unset($_SESSION['flash']); return $m; }
function current_user(): ?array { start_secure_session(); if (empty($_SESSION['user_id'])) return null; $q=db()->prepare('SELECT id,name,email,is_admin FROM users WHERE id=? AND active=1'); $q->execute([$_SESSION['user_id']]); return $q->fetch() ?: null; }
function require_user(): array { $u=current_user(); if(!$u) redirect('login'); return $u; }
function require_admin(): array { $u=require_user(); if(!(int)$u['is_admin']) { http_response_code(403); exit('Dad/admin access only.'); } return $u; }
function is_admin(): bool { return (bool)((current_user()['is_admin'] ?? 0)); }
function request_path(): string { $path=parse_url($_SERVER['REQUEST_URI']??'/',PHP_URL_PATH)?:'/'; if(str_starts_with($path,APP_BASE))$path=substr($path,strlen(APP_BASE)); return '/'.trim($path,'/'); }
function post(string $key,string $default=''): string { return trim((string)($_POST[$key]??$default)); }
function post_int(string $key): int { return (int)($_POST[$key]??0); }
function ensure_family_features(): void {
    $pdo=db();
    $pdo->exec("CREATE TABLE IF NOT EXISTS birthdays (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,name VARCHAR(150) NOT NULL,birth_date DATE NOT NULL,member_id INT UNSIGNED NULL,notes VARCHAR(500) NULL,created_by INT UNSIGNED NOT NULL,created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,KEY birthday_month_day(birth_date),CONSTRAINT fk_birthday_member FOREIGN KEY(member_id) REFERENCES family_members(id) ON DELETE SET NULL,CONSTRAINT fk_birthday_user FOREIGN KEY(created_by) REFERENCES users(id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE IF NOT EXISTS timetable_entries (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,member_id INT UNSIGNED NOT NULL,day_of_week TINYINT UNSIGNED NOT NULL,start_time TIME NOT NULL,end_time TIME NOT NULL,title VARCHAR(200) NOT NULL,notes VARCHAR(500) NULL,created_by INT UNSIGNED NOT NULL,created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,KEY timetable_day_time(day_of_week,start_time),CONSTRAINT fk_timetable_member FOREIGN KEY(member_id) REFERENCES family_members(id) ON DELETE CASCADE,CONSTRAINT fk_timetable_user FOREIGN KEY(created_by) REFERENCES users(id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}
function ensure_wishlist_features(): void {
    $pdo=db();$columns=$pdo->query('SHOW COLUMNS FROM wishlist_items')->fetchAll(PDO::FETCH_COLUMN);
    if(!in_array('tags',$columns,true))$pdo->exec('ALTER TABLE wishlist_items ADD COLUMN tags VARCHAR(500) NULL AFTER notes');
    if(!in_array('preview_title',$columns,true))$pdo->exec('ALTER TABLE wishlist_items ADD COLUMN preview_title VARCHAR(500) NULL AFTER tags');
    if(!in_array('preview_description',$columns,true))$pdo->exec('ALTER TABLE wishlist_items ADD COLUMN preview_description VARCHAR(1000) NULL AFTER preview_title');
    if(!in_array('preview_image',$columns,true))$pdo->exec('ALTER TABLE wishlist_items ADD COLUMN preview_image TEXT NULL AFTER preview_description');
}
