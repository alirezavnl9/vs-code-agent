<?php
declare(strict_types=1);

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function money(int $amount): string
{
    return number_format($amount, 0, '.', '٬');
}

function normalize_persian_digits(string $value): string
{
    return strtr($value, [
        '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
        '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
        '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
    ]);
}

function cafe_menu(): array
{
    $products = [];
    $statement = database()->query('SELECT * FROM menu_products WHERE active = 1 ORDER BY sort_order, created_at, name');
    foreach ($statement->fetchAll() as $row) {
        $products[$row['id']] = [
            'id' => $row['id'],
            'name' => $row['name'],
            'description' => $row['description'],
            'price' => (int)$row['price'],
            'badge' => $row['badge'],
            'emoji' => $row['emoji'],
            'category' => $row['category'],
            'photo' => $row['photo'],
            'available' => (bool)$row['available'],
        ];
    }
    return $products;
}

function cafe_categories(): array
{
    return [
        'coffee' => 'قهوه',
        'drink' => 'نوشیدنی',
        'food' => 'غذا و صبحانه',
        'dessert' => 'شیرینی و دسر',
    ];
}

function default_menu_products(): array
{
    return [
        ['id' => 'espresso', 'name' => 'اسپرسو دبل', 'description' => 'دبل‌شات، غلیظ و جان‌دار', 'price' => 95000, 'badge' => 'پرفروش', 'emoji' => '☕', 'category' => 'coffee', 'photo' => 'https://images.unsplash.com/photo-1510707577719-ae7c14805e3a?auto=format&fit=crop&w=800&q=85'],
        ['id' => 'latte', 'name' => 'لاته‌ی نارنج', 'description' => 'اسپرسو، شیر بخار داده‌شده', 'price' => 145000, 'badge' => '', 'emoji' => '🥛', 'category' => 'coffee', 'photo' => 'https://images.unsplash.com/photo-1461023058943-07fcbe16d735?auto=format&fit=crop&w=800&q=85'],
        ['id' => 'matcha', 'name' => 'ماچا لاته', 'description' => 'ماچای ژاپنی با شیر تازه', 'price' => 165000, 'badge' => 'جدید', 'emoji' => '🍵', 'category' => 'drink', 'photo' => 'https://images.unsplash.com/photo-1515823064-d6e0c04616a7?auto=format&fit=crop&w=800&q=85'],
        ['id' => 'croissant', 'name' => 'کروسان کره‌ای', 'description' => 'لایه‌لایه، تازه از فر', 'price' => 125000, 'badge' => '', 'emoji' => '🥐', 'category' => 'dessert', 'photo' => 'https://images.unsplash.com/photo-1555507036-ab1f4038808a?auto=format&fit=crop&w=800&q=85'],
        ['id' => 'cake', 'name' => 'چیزکیک سن‌سباستین', 'description' => 'خامه‌ای با رویه‌ی کاراملی', 'price' => 185000, 'badge' => 'پیشنهاد ما', 'emoji' => '🍰', 'category' => 'dessert', 'photo' => 'https://images.unsplash.com/photo-1578985545062-69928b1d9587?auto=format&fit=crop&w=800&q=85'],
        ['id' => 'iced', 'name' => 'آیس‌لاته وانیل', 'description' => 'خنک و خوش‌عطر با وانیل طبیعی', 'price' => 155000, 'badge' => '', 'emoji' => '🧋', 'category' => 'drink', 'photo' => 'https://images.unsplash.com/photo-1461023058943-07fcbe16d735?auto=format&fit=crop&w=800&q=85'],
        ['id' => 'cappuccino', 'name' => 'کاپوچینو', 'description' => 'اسپرسو با فوم شیر مخملی', 'price' => 135000, 'badge' => '', 'emoji' => '☕', 'category' => 'coffee', 'photo' => 'https://images.unsplash.com/photo-1570968915860-54d5c301fa9f?auto=format&fit=crop&w=800&q=85'],
        ['id' => 'americano', 'name' => 'آمریکانو', 'description' => 'اسپرسو و آب داغ، ساده و خوش‌عطر', 'price' => 110000, 'badge' => '', 'emoji' => '☕', 'category' => 'coffee', 'photo' => 'https://images.unsplash.com/photo-1495474472287-4d71bcdd2085?auto=format&fit=crop&w=800&q=85'],
        ['id' => 'mocha', 'name' => 'موکا', 'description' => 'اسپرسو، شکلات و شیر گرم', 'price' => 165000, 'badge' => '', 'emoji' => '🍫', 'category' => 'coffee', 'photo' => 'https://images.unsplash.com/photo-1572490122747-3968b75cc699?auto=format&fit=crop&w=800&q=85'],
        ['id' => 'herbal-tea', 'name' => 'چای گیاهی روز', 'description' => 'ترکیب آرام‌بخش گیاهان معطر', 'price' => 95000, 'badge' => '', 'emoji' => '🫖', 'category' => 'drink', 'photo' => 'https://images.unsplash.com/photo-1544787219-7f47ccb76574?auto=format&fit=crop&w=800&q=85'],
        ['id' => 'lemonade', 'name' => 'لیموناد خانگی', 'description' => 'لیموترش تازه با نعناع و یخ', 'price' => 125000, 'badge' => 'خنک', 'emoji' => '🍋', 'category' => 'drink', 'photo' => 'https://images.unsplash.com/photo-1513558161293-cda2ea0811f3?auto=format&fit=crop&w=800&q=85'],
        ['id' => 'chicken-panini', 'name' => 'پنینی مرغ و پستو', 'description' => 'مرغ گریل‌شده، پنیر و سس پستو', 'price' => 285000, 'badge' => '', 'emoji' => '🥪', 'category' => 'food', 'photo' => 'https://images.unsplash.com/photo-1553909489-cd47e0ef937f?auto=format&fit=crop&w=800&q=85'],
        ['id' => 'avocado-toast', 'name' => 'تست آووکادو', 'description' => 'نان تست، آووکادو و سبزی تازه', 'price' => 245000, 'badge' => '', 'emoji' => '🥑', 'category' => 'food', 'photo' => 'https://images.unsplash.com/photo-1525351484163-7529414344d8?auto=format&fit=crop&w=800&q=85'],
        ['id' => 'brownie', 'name' => 'براونی شکلاتی', 'description' => 'براونی نرم با شکلات تلخ', 'price' => 135000, 'badge' => '', 'emoji' => '🍫', 'category' => 'dessert', 'photo' => 'https://images.unsplash.com/photo-1606313564200-e75d5e30476c?auto=format&fit=crop&w=800&q=85'],
        ['id' => 'cinnamon-roll', 'name' => 'رول دارچینی', 'description' => 'شیرینی گرم با دارچین و کرم لطیف', 'price' => 145000, 'badge' => '', 'emoji' => '🥮', 'category' => 'dessert', 'photo' => 'https://images.unsplash.com/photo-1509365465985-25d11c17e812?auto=format&fit=crop&w=800&q=85'],
    ];
}

function seed_menu_products(PDO $pdo): void
{
    if ((int)$pdo->query('SELECT COUNT(*) FROM menu_products')->fetchColumn() > 0) {
        return;
    }

    $statement = $pdo->prepare(
        'INSERT OR IGNORE INTO menu_products (id, name, description, price, category, photo, emoji, badge, active, sort_order, created_at)
         VALUES (:id, :name, :description, :price, :category, :photo, :emoji, :badge, 1, :sort_order, :created_at)'
    );
    $pdo->beginTransaction();
    try {
        foreach (default_menu_products() as $index => $product) {
            $statement->execute([
                ':id' => $product['id'],
                ':name' => $product['name'],
                ':description' => $product['description'],
                ':price' => $product['price'],
                ':category' => $product['category'],
                ':photo' => $product['photo'],
                ':emoji' => $product['emoji'],
                ':badge' => $product['badge'],
                ':sort_order' => $index,
                ':created_at' => date(DATE_ATOM),
            ]);
        }
        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
}

function add_menu_product(array $product): void
{
    $data = validate_menu_product($product);
    $photoFile = $_FILES['photo_file'] ?? [];
    $hasUploadedImage = is_array($photoFile) && ($photoFile['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK;
    $data['photo'] = store_product_image($photoFile, $data['photo']);
    $pdo = database();
    try {
        $statement = $pdo->prepare(
            'INSERT INTO menu_products (id, name, description, price, category, photo, emoji, badge, active, available, sort_order, created_at)
             VALUES (:id, :name, :description, :price, :category, :photo, :emoji, :badge, 1, 1, (SELECT COALESCE(MAX(sort_order), -1) + 1 FROM menu_products), :created_at)'
        );
        $statement->execute([
            ':id' => 'product_' . bin2hex(random_bytes(6)),
            ':name' => $data['name'],
            ':description' => $data['description'],
            ':price' => $data['price'],
            ':category' => $data['category'],
            ':photo' => $data['photo'],
            ':emoji' => $data['emoji'],
            ':badge' => $data['badge'],
            ':created_at' => date(DATE_ATOM),
        ]);
    } catch (Throwable $exception) {
        if ($hasUploadedImage) {
            delete_local_product_image($data['photo']);
        }
        throw $exception;
    }
}

function update_menu_product(array $product): void
{
    $id = product_form_value($product, 'id');
    if (!preg_match('/^(?:[a-z0-9-]{1,60}|product_[a-f0-9]{12})$/', $id)) {
        throw new RuntimeException('شناسه محصول معتبر نیست.');
    }

    $existingStatement = database()->prepare('SELECT * FROM menu_products WHERE id = :id');
    $existingStatement->execute([':id' => $id]);
    $existing = $existingStatement->fetch();
    if ($existing === false) {
        throw new RuntimeException('محصول موردنظر پیدا نشد.');
    }

    $data = validate_menu_product($product);
    $active = filter_var($product['active'] ?? '0', FILTER_VALIDATE_INT);
    $available = filter_var($product['available'] ?? '0', FILTER_VALIDATE_INT);
    if (!in_array($active, [0, 1], true) || !in_array($available, [0, 1], true)) {
        throw new RuntimeException('وضعیت نمایش یا موجودی محصول معتبر نیست.');
    }
    $existingPhoto = (string)$existing['photo'];
    $photoFile = $_FILES['photo_file'] ?? [];
    $newPhoto = store_product_image($photoFile, $data['photo']);
    $hasReplacementImage = is_array($photoFile) && ($photoFile['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK;
    $removePhoto = $newPhoto === ''
        && filter_var($product['remove_photo'] ?? '0', FILTER_VALIDATE_INT) === 1;
    $data['photo'] = $removePhoto ? '' : ($newPhoto !== '' ? $newPhoto : $existingPhoto);

    try {
        $statement = database()->prepare(
            'UPDATE menu_products
             SET name = :name, description = :description, price = :price, category = :category,
                 photo = :photo, emoji = :emoji, badge = :badge, active = :active, available = :available
             WHERE id = :id'
        );
        $statement->execute([
            ':name' => $data['name'],
            ':description' => $data['description'],
            ':price' => $data['price'],
            ':category' => $data['category'],
            ':photo' => $data['photo'],
            ':emoji' => $data['emoji'],
            ':badge' => $data['badge'],
            ':active' => $active,
            ':available' => $available,
            ':id' => $id,
        ]);
    } catch (Throwable $exception) {
        if ($hasReplacementImage) {
            delete_local_product_image($newPhoto);
        }
        throw $exception;
    }
    if ($removePhoto && is_local_product_photo($existingPhoto)) {
        if (!delete_local_product_image($existingPhoto)) {
            throw new RuntimeException('محصول ذخیره شد اما حذف فایل تصویر قبلی انجام نشد.');
        }
    }
    if ($hasReplacementImage && is_local_product_photo($existingPhoto) && $existingPhoto !== $newPhoto) {
        if (!delete_local_product_image($existingPhoto)) {
            throw new RuntimeException('محصول و تصویر جدید ذخیره شدند اما حذف تصویر قبلی انجام نشد.');
        }
    }
}

function validate_menu_product(array $product): array
{
    $categories = cafe_categories();
    $name = product_form_value($product, 'name');
    $description = product_form_value($product, 'description');
    $category = product_form_value($product, 'category');
    $priceValue = str_replace(['٬', ',', ' '], '', normalize_persian_digits(product_form_value($product, 'price')));
    $price = filter_var($priceValue, FILTER_VALIDATE_INT);
    $badge = product_form_value($product, 'badge');
    $photo = product_form_value($product, 'photo');

    if (mb_strlen($name) < 2 || mb_strlen($name) > 80) {
        throw new RuntimeException('نام محصول باید بین ۲ تا ۸۰ نویسه باشد.');
    }
    if (mb_strlen($description) < 3 || mb_strlen($description) > 240) {
        throw new RuntimeException('توضیحات محصول باید بین ۳ تا ۲۴۰ نویسه باشد.');
    }
    if ($price === false || $price < 1000 || $price > 100000000) {
        throw new RuntimeException('قیمت را به تومان و بین ۱٬۰۰۰ تا ۱۰۰٬۰۰۰٬۰۰۰ وارد کنید.');
    }
    if (!isset($categories[$category])) {
        throw new RuntimeException('دسته‌بندی محصول معتبر نیست.');
    }
    if (mb_strlen($badge) > 24) {
        throw new RuntimeException('برچسب محصول حداکثر ۲۴ نویسه باشد.');
    }
    if ($photo !== '') {
        if (is_local_product_photo($photo)) {
            $localPath = __DIR__ . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $photo);
            if (!is_file($localPath)) {
                throw new RuntimeException('فایل تصویر داخلی محصول پیدا نشد.');
            }
        } else {
            $scheme = parse_url($photo, PHP_URL_SCHEME);
            if (filter_var($photo, FILTER_VALIDATE_URL) === false || $scheme !== 'https') {
                throw new RuntimeException('نشانی تصویر باید یک لینک معتبر HTTPS باشد.');
            }
        }
    }

    $icons = ['coffee' => '☕', 'drink' => '🥤', 'food' => '🥪', 'dessert' => '🍰'];
    return ['name' => $name, 'description' => $description, 'price' => $price, 'category' => $category, 'photo' => $photo, 'emoji' => $icons[$category], 'badge' => $badge];
}

function is_local_product_photo(string $photo): bool
{
    return preg_match('/^uploads\\/products\\/[a-f0-9]{32}\\.(?:jpg|png|webp)$/', $photo) === 1;
}

function delete_local_product_image(string $photo): bool
{
    if (!is_local_product_photo($photo)) {
        return true;
    }
    $path = __DIR__ . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $photo);
    return !is_file($path) || unlink($path);
}

function store_product_image(mixed $upload, string $photoUrl): string
{
    if (!is_array($upload)) {
        throw new RuntimeException('اطلاعات فایل تصویر معتبر نیست.');
    }
    $error = $upload['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($error === UPLOAD_ERR_NO_FILE) {
        return $photoUrl;
    }
    if ($error !== UPLOAD_ERR_OK || !isset($upload['tmp_name'], $upload['size'])) {
        throw new RuntimeException('بارگذاری تصویر انجام نشد؛ دوباره تلاش کنید.');
    }
    if (!is_int($upload['error']) || !is_int($upload['size'])) {
        throw new RuntimeException('اطلاعات فایل تصویر معتبر نیست.');
    }
    if ((int)$upload['size'] <= 0 || (int)$upload['size'] > 5 * 1024 * 1024) {
        throw new RuntimeException('حجم تصویر باید حداکثر ۵ مگابایت باشد.');
    }
    if (!is_string($upload['tmp_name']) || !is_uploaded_file($upload['tmp_name'])) {
        throw new RuntimeException('فایل بارگذاری‌شده معتبر نیست.');
    }
    if (!extension_loaded('gd') || !class_exists('finfo')) {
        throw new RuntimeException('افزونه‌های GD و fileinfo برای بارگذاری امن تصویر لازم هستند.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file((string)$upload['tmp_name']);
    $formats = ['image/jpeg' => ['jpg', IMAGETYPE_JPEG], 'image/png' => ['png', IMAGETYPE_PNG], 'image/webp' => ['webp', IMAGETYPE_WEBP]];
    if (!isset($formats[$mime])) {
        throw new RuntimeException('فرمت تصویر باید JPG، PNG یا WebP باشد.');
    }
    $imageInfo = getimagesize((string)$upload['tmp_name']);
    if ($imageInfo === false || $imageInfo[2] !== $formats[$mime][1] || $imageInfo[0] > 6000 || $imageInfo[1] > 6000 || $imageInfo[0] * $imageInfo[1] > 20000000) {
        throw new RuntimeException('ابعاد یا محتوای فایل تصویر معتبر نیست.');
    }
    $contents = file_get_contents($upload['tmp_name']);
    $image = $contents === false ? false : imagecreatefromstring($contents);
    if ($image === false) {
        throw new RuntimeException('خواندن فایل تصویر ممکن نشد.');
    }

    $extension = $formats[$mime][0];
    $encoder = ['image/jpeg' => 'imagejpeg', 'image/png' => 'imagepng', 'image/webp' => 'imagewebp'][$mime];
    if (!function_exists($encoder)) {
        imagedestroy($image);
        throw new RuntimeException('پشتیبانی از این فرمت تصویر در PHP فعال نیست.');
    }
    $filename = bin2hex(random_bytes(16)) . '.' . $extension;
    $directory = __DIR__ . '/uploads/products';
    if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
        imagedestroy($image);
        throw new RuntimeException('پوشه‌ی بارگذاری تصویر در دسترس نیست.');
    }
    $destination = $directory . '/' . $filename;
    $saved = match ($mime) {
        'image/jpeg' => imagejpeg($image, $destination, 88),
        'image/png' => imagepng($image, $destination, 6),
        'image/webp' => imagewebp($image, $destination, 85),
    };
    imagedestroy($image);
    if (!$saved) {
        throw new RuntimeException('ذخیره‌ی تصویر محصول انجام نشد.');
    }
    return 'uploads/products/' . $filename;
}

function product_form_value(array $product, string $key): string
{
    $value = $product[$key] ?? '';
    if (!is_string($value)) {
        throw new RuntimeException('اطلاعات محصول معتبر نیست.');
    }
    return trim($value);
}

function list_menu_products(): array
{
    $statement = database()->query('SELECT * FROM menu_products ORDER BY sort_order, created_at, name');
    return array_map(static function (array $row): array {
        $row['price'] = (int)$row['price'];
        $row['active'] = (bool)$row['active'];
        return $row;
    }, $statement->fetchAll());
}

function update_menu_product_availability(string $id, bool $available): void
{
    $statement = database()->prepare('UPDATE menu_products SET available = :available WHERE id = :id');
    $statement->execute([':available' => $available ? 1 : 0, ':id' => $id]);
    if ($statement->rowCount() !== 1) {
        $exists = database()->prepare('SELECT 1 FROM menu_products WHERE id = :id');
        $exists->execute([':id' => $id]);
        if ($exists->fetchColumn() === false) {
            throw new RuntimeException('محصول موردنظر پیدا نشد.');
        }
    }
}

function update_menu_product_visibility(string $id, bool $active): void
{
    $statement = database()->prepare('UPDATE menu_products SET active = :active WHERE id = :id');
    $statement->execute([':active' => $active ? 1 : 0, ':id' => $id]);
    if ($statement->rowCount() !== 1) {
        $exists = database()->prepare('SELECT 1 FROM menu_products WHERE id = :id');
        $exists->execute([':id' => $id]);
        if ($exists->fetchColumn() === false) {
            throw new RuntimeException('محصول موردنظر پیدا نشد.');
        }
    }
}

function cart_details(array $menu, array $cart): array
{
    $items = [];
    $subtotal = 0;
    foreach ($cart as $id => $quantity) {
        if (!isset($menu[$id]) || !is_numeric($quantity)) {
            continue;
        }
        $quantity = max(0, min(10, (int)$quantity));
        if ($quantity === 0) {
            continue;
        }
        $product = $menu[$id];
        $lineTotal = $product['price'] * $quantity;
        $items[] = [
            'id' => $id,
            'name' => $product['name'],
            'emoji' => $product['emoji'],
            'price' => $product['price'],
            'quantity' => $quantity,
            'line_total' => $lineTotal,
            'available' => (bool)($product['available'] ?? true),
        ];
        $subtotal += $lineTotal;
    }
    return ['items' => $items, 'subtotal' => $subtotal];
}

function cafe_config(): array
{
    static $config;
    if ($config !== null) {
        return $config;
    }

    $envFile = __DIR__ . '/.env';
    if (is_file($envFile) && is_readable($envFile)) {
        foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
                continue;
            }
            [$key, $value] = explode('=', $line, 2);
            $key = trim($key);
            $value = trim(trim($value), "\"'");
            if (getenv($key) === false) {
                putenv($key . '=' . $value);
                $_ENV[$key] = $value;
            }
        }
    }

    $deliveryFeeValue = getenv('CAFE_DELIVERY_FEE');
    $deliveryFeeRaw = trim($deliveryFeeValue === false ? '35000' : $deliveryFeeValue);
    $deliveryFee = filter_var($deliveryFeeRaw, FILTER_VALIDATE_INT);
    if ($deliveryFee === false || $deliveryFee < 0) {
        throw new RuntimeException('مقدار CAFE_DELIVERY_FEE باید عدد صحیح و صفر یا بزرگ‌تر باشد.');
    }

    $config = [
        'merchant_id' => trim((string)(getenv('ZARINPAL_MERCHANT_ID') ?: '')),
        'app_url' => rtrim(trim((string)(getenv('APP_URL') ?: '')), '/'),
        'sandbox' => filter_var(getenv('ZARINPAL_SANDBOX') ?: 'false', FILTER_VALIDATE_BOOLEAN),
        'admin_password_hash' => trim((string)(getenv('ADMIN_PASSWORD_HASH') ?: '')),
        'database_path' => trim((string)(getenv('CAFE_DATABASE_PATH') ?: '')),
        'delivery_fee' => $deliveryFee,
        'timezone' => trim((string)(getenv('CAFE_TIMEZONE') ?: 'Asia/Tehran')),
        'cafe_address' => trim((string)(getenv('CAFE_ADDRESS') ?: '')),
        'cafe_hours' => trim((string)(getenv('CAFE_HOURS') ?: '')),
        'cafe_phone' => trim((string)(getenv('CAFE_PHONE') ?: '')),
        'cafe_map_url' => trim((string)(getenv('CAFE_MAP_URL') ?: '')),
    ];
    if (in_array($config['timezone'], timezone_identifiers_list(), true)) {
        date_default_timezone_set($config['timezone']);
    } else {
        throw new RuntimeException('مقدار CAFE_TIMEZONE معتبر نیست.');
    }
    return $config;
}

function start_cafe_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    session_name('narenj_cafe');
    session_set_cookie_params([
        'httponly' => true,
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Lax',
        'path' => '/',
    ]);
    session_start();
}

function send_security_headers(): void
{
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}

function verify_csrf(): void
{
    $token = (string)($_POST['csrf'] ?? '');
    if (!isset($_SESSION['csrf']) || !hash_equals((string)$_SESSION['csrf'], $token)) {
        throw new RuntimeException('نشست شما منقضی شده است. صفحه را تازه‌سازی و دوباره تلاش کنید.');
    }
}

function orders_file(): string
{
    return __DIR__ . '/storage/orders.json';
}

function database(): PDO
{
    static $pdo;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    if (!extension_loaded('pdo_sqlite')) {
        throw new RuntimeException('افزونه‌ی PDO SQLite برای ذخیره‌ی سفارش‌ها لازم است.');
    }

    $config = cafe_config();
    $path = $config['database_path'] !== '' ? $config['database_path'] : __DIR__ . '/storage/cafe.sqlite';
    if (!preg_match('/^(?:[A-Za-z]:[\\\\\/]|\/)/', $path)) {
        $path = __DIR__ . DIRECTORY_SEPARATOR . $path;
    }
    $directory = dirname($path);
    if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
        throw new RuntimeException('فضای ذخیره‌ی سفارش‌ها در دسترس نیست.');
    }

    $pdo = new PDO('sqlite:' . $path, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    $pdo->exec('PRAGMA foreign_keys = ON');
    $pdo->exec('PRAGMA busy_timeout = 5000');
    $pdo->exec('PRAGMA journal_mode = WAL');
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS orders (
            id TEXT PRIMARY KEY,
            created_at TEXT NOT NULL,
            updated_at TEXT NOT NULL,
            status TEXT NOT NULL,
            customer_name TEXT NOT NULL,
            phone TEXT NOT NULL,
            address TEXT NOT NULL DEFAULT \'\',
            fulfillment TEXT NOT NULL,
            items_json TEXT NOT NULL,
            subtotal INTEGER NOT NULL,
            shipping INTEGER NOT NULL,
            total INTEGER NOT NULL,
            amount_rial INTEGER NOT NULL,
            authority TEXT UNIQUE,
            ref_id TEXT,
            paid_at TEXT
        )'
    );
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_orders_created_at ON orders(created_at DESC)');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_orders_status ON orders(status)');
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS menu_products (
            id TEXT PRIMARY KEY,
            name TEXT NOT NULL,
            description TEXT NOT NULL,
            price INTEGER NOT NULL CHECK (price > 0),
            category TEXT NOT NULL,
            photo TEXT NOT NULL DEFAULT \'\',
            emoji TEXT NOT NULL,
            badge TEXT NOT NULL DEFAULT \'\',
            active INTEGER NOT NULL DEFAULT 1,
            sort_order INTEGER NOT NULL,
            created_at TEXT NOT NULL
        )'
    );
    $menuColumns = array_column($pdo->query('PRAGMA table_info(menu_products)')->fetchAll(), 'name');
    if (!in_array('available', $menuColumns, true)) {
        $pdo->exec('ALTER TABLE menu_products ADD COLUMN available INTEGER NOT NULL DEFAULT 1');
    }
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_menu_products_order ON menu_products(active, sort_order)');
    seed_menu_products($pdo);
    migrate_legacy_orders($pdo);
    return $pdo;
}

function migrate_legacy_orders(PDO $pdo): void
{
    $legacy = orders_file();
    if (!is_file($legacy) || !is_readable($legacy) || filesize($legacy) === 0) {
        return;
    }
    $orders = json_decode((string)file_get_contents($legacy), true);
    if (!is_array($orders) || $orders === []) {
        return;
    }

    $statement = $pdo->prepare(
        'INSERT OR IGNORE INTO orders
        (id, created_at, updated_at, status, customer_name, phone, address, fulfillment, items_json, subtotal, shipping, total, amount_rial, authority, ref_id, paid_at)
        VALUES (:id, :created_at, :updated_at, :status, :customer_name, :phone, :address, :fulfillment, :items_json, :subtotal, :shipping, :total, :amount_rial, :authority, :ref_id, :paid_at)'
    );
    $pdo->beginTransaction();
    try {
        foreach ($orders as $order) {
            if (!is_array($order) || empty($order['id']) || empty($order['customer']) || !is_array($order['items'] ?? null)) {
                continue;
            }
            insert_order($statement, $order);
        }
        $pdo->commit();
    } catch (Throwable $exception) {
        $pdo->rollBack();
        throw $exception;
    }
}

function insert_order(PDOStatement $statement, array $order): void
{
    $customer = is_array($order['customer'] ?? null) ? $order['customer'] : [];
    $createdAt = (string)($order['created_at'] ?? date(DATE_ATOM));
    $statement->execute([
        ':id' => (string)$order['id'],
        ':created_at' => $createdAt,
        ':updated_at' => (string)($order['updated_at'] ?? $createdAt),
        ':status' => (string)($order['status'] ?? 'pending'),
        ':customer_name' => (string)($customer['name'] ?? ''),
        ':phone' => (string)($customer['phone'] ?? ''),
        ':address' => (string)($customer['address'] ?? ''),
        ':fulfillment' => (string)($order['fulfillment'] ?? 'pickup'),
        ':items_json' => json_encode($order['items'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        ':subtotal' => (int)($order['subtotal'] ?? 0),
        ':shipping' => (int)($order['shipping'] ?? 0),
        ':total' => (int)($order['total'] ?? 0),
        ':amount_rial' => (int)($order['amount_rial'] ?? ((int)($order['total'] ?? 0) * 10)),
        ':authority' => $order['authority'] ?? null,
        ':ref_id' => $order['ref_id'] ?? null,
        ':paid_at' => $order['paid_at'] ?? null,
    ]);
}

function save_order(array $order): void
{
    $statement = database()->prepare(
        'INSERT INTO orders
        (id, created_at, updated_at, status, customer_name, phone, address, fulfillment, items_json, subtotal, shipping, total, amount_rial, authority, ref_id, paid_at)
        VALUES (:id, :created_at, :updated_at, :status, :customer_name, :phone, :address, :fulfillment, :items_json, :subtotal, :shipping, :total, :amount_rial, :authority, :ref_id, :paid_at)'
    );
    insert_order($statement, $order);
}

function hydrate_order(array $row): array
{
    return [
        'id' => $row['id'],
        'created_at' => $row['created_at'],
        'updated_at' => $row['updated_at'],
        'status' => $row['status'],
        'customer' => ['name' => $row['customer_name'], 'phone' => $row['phone'], 'address' => $row['address']],
        'fulfillment' => $row['fulfillment'],
        'items' => json_decode($row['items_json'], true, 512, JSON_THROW_ON_ERROR),
        'subtotal' => (int)$row['subtotal'],
        'shipping' => (int)$row['shipping'],
        'total' => (int)$row['total'],
        'amount_rial' => (int)$row['amount_rial'],
        'authority' => $row['authority'],
        'ref_id' => $row['ref_id'],
        'paid_at' => $row['paid_at'],
    ];
}

function find_order(string $id): ?array
{
    $statement = database()->prepare('SELECT * FROM orders WHERE id = :id');
    $statement->execute([':id' => $id]);
    $order = $statement->fetch();
    return $order === false ? null : hydrate_order($order);
}

function update_order(string $id, callable $update): void
{
    $pdo = database();
    $pdo->beginTransaction();
    try {
        $statement = $pdo->prepare('SELECT * FROM orders WHERE id = :id');
        $statement->execute([':id' => $id]);
        $row = $statement->fetch();
        if ($row === false) {
            throw new RuntimeException('سفارش موردنظر پیدا نشد.');
        }
        $order = $update(hydrate_order($row));
        $statement = $pdo->prepare(
            'UPDATE orders SET status = :status, authority = :authority, ref_id = :ref_id, paid_at = :paid_at, updated_at = :updated_at WHERE id = :id'
        );
        $statement->execute([
            ':status' => $order['status'],
            ':authority' => $order['authority'],
            ':ref_id' => $order['ref_id'],
            ':paid_at' => $order['paid_at'],
            ':updated_at' => date(DATE_ATOM),
            ':id' => $id,
        ]);
        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
}

function list_orders(string $status = '', string $search = '', int $limit = 100): array
{
    $sql = 'SELECT * FROM orders WHERE 1 = 1';
    $parameters = [];
    if ($status !== '') {
        $sql .= ' AND status = :status';
        $parameters[':status'] = $status;
    }
    if ($search !== '') {
        $sql .= ' AND (id LIKE :search OR customer_name LIKE :search OR phone LIKE :search)';
        $parameters[':search'] = '%' . $search . '%';
    }
    $sql .= ' ORDER BY created_at DESC LIMIT :limit';
    $statement = database()->prepare($sql);
    foreach ($parameters as $key => $value) {
        $statement->bindValue($key, $value, PDO::PARAM_STR);
    }
    $statement->bindValue(':limit', max(1, min(200, $limit)), PDO::PARAM_INT);
    $statement->execute();
    return array_map('hydrate_order', $statement->fetchAll());
}

function order_metrics(): array
{
    $row = database()->query(
        "SELECT
            COUNT(*) AS order_count,
            SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) AS pending_count,
            SUM(CASE WHEN status IN ('paid', 'preparing', 'ready', 'completed') THEN 1 ELSE 0 END) AS paid_count,
            SUM(CASE WHEN status IN ('paid', 'preparing', 'ready', 'completed') THEN total ELSE 0 END) AS paid_total
        FROM orders"
    )->fetch();
    return [
        'order_count' => (int)($row['order_count'] ?? 0),
        'pending_count' => (int)($row['pending_count'] ?? 0),
        'paid_count' => (int)($row['paid_count'] ?? 0),
        'paid_total' => (int)($row['paid_total'] ?? 0),
    ];
}

function update_order_status(string $id, string $nextStatus): void
{
    $transitions = [
        'paid' => 'preparing',
        'preparing' => 'ready',
        'ready' => 'completed',
    ];
    $pdo = database();
    $pdo->beginTransaction();
    try {
        $statement = $pdo->prepare('SELECT status FROM orders WHERE id = :id');
        $statement->execute([':id' => $id]);
        $currentStatus = $statement->fetchColumn();
        if ($currentStatus === false) {
            throw new RuntimeException('سفارش موردنظر پیدا نشد.');
        }
        if (($transitions[$currentStatus] ?? null) !== $nextStatus) {
            throw new RuntimeException('تغییر وضعیت انتخاب‌شده برای این سفارش مجاز نیست.');
        }
        $statement = $pdo->prepare('UPDATE orders SET status = :next, updated_at = :updated WHERE id = :id AND status = :current');
        $statement->execute([
            ':next' => $nextStatus,
            ':updated' => date(DATE_ATOM),
            ':id' => $id,
            ':current' => $currentStatus,
        ]);
        if ($statement->rowCount() !== 1) {
            throw new RuntimeException('وضعیت سفارش هم‌زمان تغییر کرده است؛ صفحه را تازه کنید.');
        }
        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
}

function is_admin_authenticated(): bool
{
    if (empty($_SESSION['admin_authenticated'])) {
        return false;
    }
    if ((int)($_SESSION['admin_last_activity'] ?? 0) < time() - 1800) {
        unset($_SESSION['admin_authenticated'], $_SESSION['admin_last_activity']);
        return false;
    }
    $_SESSION['admin_last_activity'] = time();
    return true;
}

function request_zarinpal(array $order): array
{
    $config = cafe_config();
    if ($config['merchant_id'] === '' || $config['app_url'] === '') {
        throw new RuntimeException('درگاه هنوز پیکربندی نشده است. ابتدا کلید پذیرنده و APP_URL را در فایل .env تنظیم کنید.');
    }
    if (!function_exists('curl_init')) {
        throw new RuntimeException('افزونه‌ی PHP cURL برای اتصال به درگاه لازم است.');
    }

    $base = $config['sandbox'] ? 'https://sandbox.zarinpal.com/pg/v4' : 'https://payment.zarinpal.com/pg/v4';
    $payload = [
        'merchant_id' => $config['merchant_id'],
        'amount' => $order['amount_rial'],
        'callback_url' => $config['app_url'] . '/index.php?payment=verify&order=' . rawurlencode($order['id']),
        'description' => 'پرداخت سفارش ' . $order['id'] . ' کافه نارنج',
        'metadata' => ['mobile' => $order['customer']['phone']],
    ];
    $response = zarinpal_post($base . '/payment/request.json', $payload);
    $code = (int)($response['data']['code'] ?? 0);
    $authority = (string)($response['data']['authority'] ?? '');
    if ($code !== 100 || $authority === '') {
        $message = (string)($response['errors']['message'] ?? 'درخواست پرداخت توسط درگاه پذیرفته نشد.');
        throw new RuntimeException($message . ' (کد ' . $code . ')');
    }

    $host = $config['sandbox'] ? 'https://sandbox.zarinpal.com' : 'https://payment.zarinpal.com';
    return ['authority' => $authority, 'url' => $host . '/pg/StartPay/' . rawurlencode($authority)];
}

function verify_zarinpal(string $authority, int $amount): array
{
    $config = cafe_config();
    if ($config['merchant_id'] === '' || !function_exists('curl_init')) {
        throw new RuntimeException('پیکربندی یا افزونه‌ی ارتباط با درگاه در دسترس نیست.');
    }
    $base = $config['sandbox'] ? 'https://sandbox.zarinpal.com/pg/v4' : 'https://payment.zarinpal.com/pg/v4';
    $response = zarinpal_post($base . '/payment/verify.json', [
        'merchant_id' => $config['merchant_id'],
        'amount' => $amount,
        'authority' => $authority,
    ]);
    return [
        'code' => (int)($response['data']['code'] ?? 0),
        'ref_id' => (string)($response['data']['ref_id'] ?? ''),
    ];
}

function zarinpal_post(string $url, array $payload): array
{
    $curl = curl_init($url);
    if ($curl === false) {
        throw new RuntimeException('اتصال به درگاه پرداخت آغاز نشد.');
    }
    curl_setopt_array($curl, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/json'],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
    ]);
    $body = curl_exec($curl);
    $status = (int)curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $error = curl_error($curl);
    curl_close($curl);

    if ($body === false) {
        throw new RuntimeException('ارتباط با درگاه برقرار نشد: ' . $error);
    }
    if ($status < 200 || $status >= 300) {
        throw new RuntimeException('درگاه با خطای HTTP ' . $status . ' پاسخ داد.');
    }
    $data = json_decode($body, true);
    if (!is_array($data)) {
        throw new RuntimeException('پاسخ درگاه قابل‌خواندن نیست.');
    }
    return $data;
}
