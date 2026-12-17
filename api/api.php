<?php
// ===== Settings: Vercel > Project > Settings > Environment Variables =====
define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('DB_PORT') ?: '3306');
define('DB_NAME', getenv('DB_NAME') ?: 'perfume_store');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');
define('APP_SECRET', getenv('APP_SECRET') ?: ''); // lambi random string (32+ characters)

ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

function send($data, int $code = 200): void {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function db(): PDO {
    static $pdo;
    if ($pdo) return $pdo;
    $options = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false];
    // Online database ke liye SSL lazmi hai
    if (!in_array(DB_HOST, ['127.0.0.1', 'localhost'], true)) {
        foreach (['/etc/pki/tls/certs/ca-bundle.crt', '/etc/ssl/certs/ca-certificates.crt', '/etc/ssl/cert.pem'] as $ca) {
            if (is_file($ca)) { $options[PDO::MYSQL_ATTR_SSL_CA] = $ca; break; }
        }
    }
    return $pdo = new PDO('mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER, DB_PASS, $options);
}

/* Vercel par PHP sessions save nahi rehte, is liye signed cookie use hoti hai */
function sign(string $data): string {
    if (strlen(APP_SECRET) < 32) send(['error' => 'APP_SECRET set nahi (32+ characters).'], 500);
    return hash_hmac('sha256', $data, APP_SECRET);
}

function setAuthCookie(string $value, int $expires): void {
    setcookie('auth', $value, ['expires' => $expires, 'path' => '/', 'httponly' => true, 'samesite' => 'Strict',
        'secure' => ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https']);
}

function auth(): ?array {
    [$data, $sig] = array_pad(explode('.', (string)($_COOKIE['auth'] ?? ''), 2), 2, '');
    if ($data === '' || !hash_equals(sign($data), $sig)) return null;
    $user = json_decode(base64_decode($data), true);
    return ($user && $user['exp'] > time()) ? $user : null;
}

// Sirf logged-in admin + sahi CSRF token
function guard(): void {
    $user = auth();
    if (!$user) send(['error' => 'Please login again.'], 401);
    if (!hash_equals($user['csrf'], $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')) {
        send(['error' => 'Invalid security token. Page refresh karein.'], 403);
    }
}

function body(): array {
    $data = json_decode(file_get_contents('php://input'), true);
    return is_array($data) ? $data : [];
}

// Server-side validation
function product(array $in): array {
    $text = function (string $key, int $max, string $label, bool $required = false) use ($in): string {
        $v = trim((string)($in[$key] ?? ''));
        if ($required && $v === '') send(['error' => "$label zaroori hai."], 422);
        if (preg_match_all('/./us', $v) > $max) send(['error' => "$label $max characters se zyada nahi ho sakta."], 422);
        return $v;
    };
    $number = function (string $key, string $label, float $min, float $max, bool $whole = true) use ($in) {
        $v = $in[$key] ?? '';
        if (!is_numeric($v) || $v < $min || $v > $max || ($whole && (float)$v != floor((float)$v))) {
            send(['error' => "$label sahi number likhein ($min se $max)."], 422);
        }
        return $whole ? (int)$v : round((float)$v, 2);
    };
    $category = (string)($in['category'] ?? '');
    if (!in_array($category, ['Women', 'Men', 'Unisex'], true)) send(['error' => 'Category sahi nahi.'], 422);
    $image = $text('image_url', 500, 'Image URL');
    if ($image !== '' && $image !== '#flora' && !preg_match('#^https?://\S+$#i', $image)) {
        send(['error' => 'Image URL http:// ya https:// se shuru ho (ya khali chhor dein).'], 422);
    }
    return [
        $text('name', 100, 'Name', true),
        $text('brand', 80, 'Brand', true),
        $category,
        $text('notes', 150, 'Notes'),
        $text('description', 300, 'Description'),
        $number('size_ml', 'Size', 1, 1000),
        $number('price', 'Price', 0, 1000000, false),
        $number('stock', 'Stock', 0, 100000),
        $image,
    ];
}

function find(int $id): array {
    $q = db()->prepare('SELECT * FROM products WHERE id = ?');
    $q->execute([$id]);
    return $q->fetch() ?: send(['error' => 'Product nahi mila.'], 404);
}

$action = $_GET['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];
$writes = ['login', 'logout', 'create', 'update', 'delete'];
if (in_array($action, $writes, true) && $method !== 'POST') send(['error' => 'POST required.'], 405);

try {
    switch ($action) {
        case 'products':
            send(db()->query('SELECT * FROM products ORDER BY id')->fetchAll());

        case 'me':
            $user = auth();
            send(['loggedIn' => (bool)$user, 'email' => $user['email'] ?? null, 'csrf' => $user['csrf'] ?? null]);

        case 'login':
            $in = body();
            $q = db()->prepare('SELECT * FROM admins WHERE email = ?');
            $q->execute([strtolower(trim((string)($in['email'] ?? '')))]);
            $admin = $q->fetch();
            if (!$admin || !password_verify((string)($in['password'] ?? ''), $admin['password_hash'])) {
                sleep(1); // brute force ko slow karne ke liye
                send(['error' => 'Email ya password ghalat hai.'], 401);
            }
            $expires = time() + 8 * 3600;
            $csrf = bin2hex(random_bytes(32));
            $data = base64_encode(json_encode(['email' => $admin['email'], 'csrf' => $csrf, 'exp' => $expires]));
            setAuthCookie($data . '.' . sign($data), $expires);
            send(['email' => $admin['email'], 'csrf' => $csrf]);

        case 'logout':
            guard();
            setAuthCookie('', 1);
            send(['ok' => true]);

        case 'create':
            guard();
            $values = product(body());
            db()->prepare('INSERT INTO products (name,brand,category,notes,description,size_ml,price,stock,image_url)
                           VALUES (?,?,?,?,?,?,?,?,?)')->execute($values);
            send(find((int)db()->lastInsertId()), 201);

        case 'update':
            guard();
            $in = body();
            $id = (int)($in['id'] ?? 0);
            find($id);
            $values = product($in);
            $values[] = $id;
            db()->prepare('UPDATE products SET name=?,brand=?,category=?,notes=?,description=?,size_ml=?,price=?,stock=?,image_url=?
                           WHERE id=?')->execute($values);
            send(find($id));

        case 'delete':
            guard();
            $id = (int)(body()['id'] ?? 0);
            find($id);
            db()->prepare('DELETE FROM products WHERE id = ?')->execute([$id]);
            send(['ok' => true]);

        default:
            send(['error' => 'Unknown action.'], 404);
    }
} catch (PDOException $e) {
    error_log($e->getMessage());
    send(['error' => 'Database connect nahi hui. Environment variables aur database.sql check karein.'], 500);
}
