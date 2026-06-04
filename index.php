<?php
// Простая авторизация
session_start();

// Надёжная загрузка бинарных данных по URL (cURL с авто-декодированием gzip/br)
function fetchBinary($url) {
    if (function_exists('curl_init')) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) PHP-cURL');
        curl_setopt($ch, CURLOPT_ENCODING, ''); // авто-декодирование gzip/deflate/br
        // Без проверки SSL можно раскомментировать на проблемных хостингах:
        // curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        // curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
        $data = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        if ($data !== false && $httpCode >= 200 && $httpCode < 300) {
            return $data;
        }
        return false;
    }
    // Fallback на file_get_contents
    $ctx = stream_context_create(['http' => [
        'method' => 'GET',
        'header' => "User-Agent: Mozilla/5.0\r\nAccept-Encoding: identity\r\n",
        'timeout' => 30
    ]]);
    $data = @file_get_contents($url, false, $ctx);
    return $data === false ? false : $data;
}

if (!isset($_SESSION['authorized'])) {
    if (isset($_POST['username']) && isset($_POST['password'])) {
        if ($_POST['username'] === 'admin' && $_POST['password'] === '121312') {
            $_SESSION['authorized'] = true;
        } else {
            $error = 'Неверные данные для входа';
        }
    }
    
    if (!isset($_SESSION['authorized'])) {
        ?>
        <!DOCTYPE html>
        <html lang="ru">
        <head>
        <meta charset="UTF-8">
        <title>Авторизация</title>
        <style>
            body { font-family: Arial, sans-serif; max-width: 400px; margin: 100px auto; padding: 20px; }
            .login-form { background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
            input { width: 100%; padding: 10px; margin: 10px 0; border: 1px solid #ddd; border-radius: 4px; }
            button { width: 100%; padding: 12px; background: #007bff; color: white; border: none; border-radius: 4px; cursor: pointer; }
            .error { color: red; margin: 10px 0; }
        </style>
        </head>
        <body>
        <div class="login-form">
            <h2>Вход в систему</h2>
            <?php if (isset($error)): ?><div class="error"><?php echo $error; ?></div><?php endif; ?>
            <form method="POST">
                <input type="text" name="username" placeholder="Имя пользователя" required>
                <input type="password" name="password" placeholder="Пароль" required>
                <button type="submit">Войти</button>
            </form>
        </div>
        </body>
        </html>
        <?php
        exit;
    }
}

// Обработка загрузки изображений
if (isset($_POST['action']) && $_POST['action'] === 'resize_images') {
    $resize_factor = isset($_POST['resize_factor']) ? (float)$_POST['resize_factor'] : 1.0;
    $image_urls = isset($_POST['image_urls']) ? explode("\n", trim($_POST['image_urls'])) : [];
    
    $results = [];
    $upload_dir = 'resized_images/';
    $base_url = 'https://atom74.ru/links/resized_images/';
    
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    
    foreach ($image_urls as $index => $url) {
        $url = trim($url);
        if ($url === '') continue;
        
        try {
            $image_content = fetchBinary($url);
            if ($image_content === false) {
                $results[] = "Ошибка загрузки: $url";
                continue;
            }
            
            // MIME и WEBP-детекция
            $imgInfo = @getimagesizefromstring($image_content);
            $mime = is_array($imgInfo) && isset($imgInfo['mime']) ? $imgInfo['mime'] : '';
            $tmpPath = parse_url($url, PHP_URL_PATH);
            $pathFromUrl = $tmpPath ? $tmpPath : '';
            $is_webp = (strpos($mime, 'image/webp') === 0) || (stripos($pathFromUrl, '.webp') !== false);

            // Создание изображения с учетом WEBP
            $image = false;
            if ($is_webp) {
                if (function_exists('imagecreatefromwebp')) {
                    $tmpFile = tempnam(sys_get_temp_dir(), 'webp_');
                    file_put_contents($tmpFile, $image_content);
                    $image = @imagecreatefromwebp($tmpFile);
                    @unlink($tmpFile);
                }
                if ($image === false && class_exists('Imagick')) {
                    try {
                        $im = new Imagick();
                        $im->readImageBlob($image_content);
                        $im->setImageFormat('jpeg');
                        $jpegBlob = $im->getImageBlob();
                        $image = @imagecreatefromstring($jpegBlob);
                        $im->clear();
                        $im->destroy();
                    } catch (Exception $e) {
                        $image = false;
                    }
                }
                if ($image === false) {
                    $image = @imagecreatefromstring($image_content);
                }
            } else {
                $image = @imagecreatefromstring($image_content);
            }
            if ($image === false) {
                $results[] = "Ошибка создания изображения: $url";
                continue;
            }

            $width = imagesx($image);
            $height = imagesy($image);

            // Размеры: если выбрано не менять размер, коэффициент будет 1.0
            if ($resize_factor <= 0) { $resize_factor = 1.0; }
            $new_width = (int)round($width * $resize_factor);
            $new_height = (int)round($height * $resize_factor);
            if ($new_width <= 0) $new_width = $width;
            if ($new_height <= 0) $new_height = $height;

            // Куда сохраняем (имя/расширение)
            if ($is_webp) {
                // Всегда JPEG при входном WEBP
                $extension = 'jpg';
            } else {
                $extension = 'jpg';
                if (stripos($pathFromUrl, '.png') !== false || strpos((string)$mime, 'image/png') === 0) $extension = 'png';
                elseif (stripos($pathFromUrl, '.gif') !== false || strpos((string)$mime, 'image/gif') === 0) $extension = 'gif';
            }

            $filename = 'resized_' . $index . '_' . time() . '.' . $extension;
            $filepath = $upload_dir . $filename;

            // Подготовка холста
            $new_image = imagecreatetruecolor($new_width, $new_height);

            if ($extension === 'png') {
                // Прозрачность PNG
                imagealphablending($new_image, false);
                imagesavealpha($new_image, true);
                $transparent = imagecolorallocatealpha($new_image, 255, 255, 255, 127);
                imagefilledrectangle($new_image, 0, 0, $new_width, $new_height, $transparent);
            } else {
                // Для JPEG заливаем белым фон (на случай прозрачности исходника)
                $white = imagecolorallocate($new_image, 255, 255, 255);
                imagefilledrectangle($new_image, 0, 0, $new_width, $new_height, $white);
            }

            // Копируем/ресэмплим (если resize_factor == 1, просто копия по тем же размерам)
            imagecopyresampled($new_image, $image, 0, 0, 0, 0, $new_width, $new_height, $width, $height);

            // Сохранение
            $success = false;
            if ($extension === 'png') {
                $success = imagepng($new_image, $filepath);
            } elseif ($extension === 'gif') {
                $success = imagegif($new_image, $filepath);
            } else {
                $success = imagejpeg($new_image, $filepath, 90);
            }

            if ($success) {
                $results[] = $base_url . $filename;
            } else {
                $results[] = "Ошибка сохранения: $url";
            }

            imagedestroy($image);
            imagedestroy($new_image);

        } catch (Exception $e) {
            $results[] = "Ошибка обработки: $url - " . $e->getMessage();
        }
    }
    
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'results' => $results]);
    exit;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<title>Преобразователь ссылок и ресайзер изображений</title>
<style>
    body { 
        font-family: Arial, sans-serif; 
        max-width: 1000px; 
        margin: auto; 
        padding: 20px; 
        background: #f5f5f5;
    }
    .container { 
        background: white;
        padding: 25px;
        border-radius: 8px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        margin-bottom: 20px;
    }
    .tabs {
        display: flex;
        margin-bottom: 20px;
        border-bottom: 2px solid #e9ecef;
    }
    .tab {
        padding: 12px 24px;
        background: #f8f9fa;
        border: none;
        cursor: pointer;
        border-radius: 6px 6px 0 0;
        margin-right: 5px;
        transition: all 0.3s ease;
    }
    .tab.active {
        background: #007bff;
        color: white;
    }
    .tab:hover:not(.active) {
        background: #e9ecef;
    }
    .tab-content {
        display: none;
    }
    .tab-content.active {
        display: block;
    }
    textarea { 
        width: 100%; 
        height: 200px; 
        margin-bottom: 15px; 
        padding: 12px;
        border: 2px solid #e9ecef;
        border-radius: 6px;
        font-family: monospace;
        resize: vertical;
    }
    textarea:focus {
        outline: none;
        border-color: #007bff;
    }
    .result { 
        white-space: pre-wrap; 
        background: #f8f9fa; 
        padding: 15px; 
        border: 1px solid #dee2e6; 
        margin-top: 15px; 
        border-radius: 6px;
        font-family: monospace;
        max-height: 400px;
        overflow-y: auto;
    }
    button { 
        padding: 12px 24px; 
        margin: 5px; 
        border: none;
        border-radius: 6px;
        cursor: pointer;
        font-size: 14px;
        transition: all 0.3s ease;
    }
    button[type="submit"] {
        background: #28a745;
        color: white;
    }
    button[type="submit"]:hover {
        background: #218838;
    }
    .copy-btn { 
        background: #17a2b8; 
        color: white; 
    }
    .copy-btn:hover { 
        background: #138496; 
    }
    .download-btn {
        background: #6c757d;
        color: white;
    }
    .download-btn:hover {
        background: #5a6268;
    }
    .status {
        padding: 10px;
        margin: 10px 0;
        border-radius: 6px;
        font-weight: bold;
    }
    .status.success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
    .status.error   { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
    .status.info    { background: #d1ecf1; color: #0c5460; border: 1px solid #bee5eb; }
    .resize-options {
        margin: 15px 0;
        padding: 15px;
        background: #f8f9fa;
        border-radius: 6px;
        border: 1px solid #dee2e6;
    }
    .resize-options label { margin-right: 20px; font-weight: bold; }
    .resize-options input[type="radio"] { margin-right: 5px; }
    .loading { display: none; text-align: center; padding: 20px; color: #6c757d; }
    .spinner { border: 4px solid #f3f3f3; border-top: 4px solid #007bff; border-radius: 50%; width: 40px; height: 40px; animation: spin 1s linear infinite; margin: 0 auto 10px; }
    @keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
</style>
</head>
<body>
<div class="container">
    <h2>Инструменты для работы с ссылками и изображениями</h2>
    
    <div class="tabs">
        <button class="tab active" onclick="showTab('links', this)">Преобразователь ссылок</button>
        <button class="tab" onclick="showTab('images', this)">Ресайзер изображений</button>
    </div>
    
    <div id="links" class="tab-content active">
        <h3>Преобразователь ссылок Яндекс.Маркет → партнёрские</h3>
        
        <form id="mainForm" onsubmit="processLinks(event)">
            <label>Вставьте ссылки (по одной в строке):</label><br>
            <textarea id="mainLinks" name="links" placeholder="https://market.yandex.ru/product/123&#10;https://market.yandex.ru/product/456"></textarea><br>
            <label>Доп. параметр subid (необязательно):</label><br>
            <input type="text" id="subid" placeholder="например: campaign123" style="width: 100%; padding: 10px; margin: 10px 0; border: 2px solid #e9ecef; border-radius: 6px;">
            <button type="submit">Преобразовать</button>
            <div id="mainButtons" style="display: none;">
                <button type="button" class="download-btn" onclick="downloadLinks()">Скачать .txt</button>
                <button type="button" class="copy-btn" onclick="copyMainResults()">Скопировать</button>
            </div>
        </form>

        <textarea id="mainResult" class="result" style="display: none;" readonly></textarea>
    </div>
    
    <div id="images" class="tab-content">
        <h3>Ресайзер изображений (уменьшение/без изменения)</h3>
        
        <form id="imageForm" onsubmit="resizeImages(event)">
            <label>Вставьте ссылки на изображения (по одной в строке):</label><br>
            <textarea id="imageUrls" name="image_urls" placeholder="https://example.com/image1.jpg&#10;https://example.com/image2.webp"></textarea><br>
            
            <div class="resize-options">
                <label>Коэффициент:</label>
                <input type="radio" name="resize_factor" value="1" checked> Не менять размер
                <input type="radio" name="resize_factor" value="0.333"> 1/3 (в 3 раза меньше)
                <input type="radio" name="resize_factor" value="0.2"> 1/5 (в 5 раз меньше)
                <input type="radio" name="resize_factor" value="0.143"> 1/7 (в 7 раз меньше)
            </div>
            
            <button type="submit">Обработать изображения</button>
            <div id="imageButtons" style="display: none;">
                <button type="button" class="download-btn" onclick="downloadImageResults()">Скачать .txt</button>
                <button type="button" class="copy-btn" onclick="copyImageResults()">Скопировать</button>
            </div>
        </form>

        <div id="imageLoading" class="loading">
            <div class="spinner"></div>
            <div>Обработка изображений...</div>
        </div>

        <textarea id="imageResult" class="result" style="display: none;" readonly></textarea>
    </div>
</div>

<script>
// Настройки
const TEMPLATE_URL = 'https://rzekl.com/g/my89i8zkr27f27b5937fb62ed2b196/?erid=25H8d7vbP8SRTvJ4Q27doN&ulp=';

let mainResults = '';
let imageResults = '';

function showTab(tabName, trigger) {
    document.querySelectorAll('.tab-content').forEach(tab => tab.classList.remove('active'));
    document.querySelectorAll('.tab').forEach(tab => tab.classList.remove('active'));
    document.getElementById(tabName).classList.add('active');
    if (trigger) { trigger.classList.add('active'); }
}

async function processLinks(event) {
    event.preventDefault();
    const linksText = document.getElementById('mainLinks').value.trim();
    if (!linksText) { showStatus('Введите ссылки для обработки', 'error'); return; }
    const links = linksText.split('\n').filter(link => link.trim() !== '');
    if (links.length === 0) { showStatus('Не найдено ссылок для обработки', 'error'); return; }
    showStatus(`Обработка ${links.length} ссылок...`, 'info');
    const processed = [];
    const subidValue = (document.getElementById('subid')?.value || '').trim();
    for (let i = 0; i < links.length; i++) {
        const cleanUrl = links[i].trim().split('?')[0];
        const encoded = encodeURIComponent(cleanUrl);
        let finalUrl = TEMPLATE_URL + encoded;
        if (subidValue) { finalUrl += `&subid=${encodeURIComponent(subidValue)}`; }
        processed.push(finalUrl);
    }
    mainResults = processed.join('\n');
    document.getElementById('mainResult').value = mainResults;
    document.getElementById('mainResult').style.display = 'block';
    document.getElementById('mainButtons').style.display = 'block';
    showStatus(`Обработано ${processed.length} ссылок!`, 'success');
}

async function resizeImages(event) {
    event.preventDefault();
    const imageUrlsText = document.getElementById('imageUrls').value.trim();
    if (!imageUrlsText) { showStatus('Введите ссылки на изображения для обработки', 'error'); return; }
    const imageUrls = imageUrlsText.split('\n').filter(u => u.trim() !== '');
    if (imageUrls.length === 0) { showStatus('Не найдено ссылок на изображения', 'error'); return; }
    const resizeFactor = document.querySelector('input[name="resize_factor"]:checked').value;
    showStatus(`Обработка ${imageUrls.length} изображений (коэф. ${resizeFactor})...`, 'info');
    document.getElementById('imageLoading').style.display = 'block';
    document.getElementById('imageResult').style.display = 'none';
    document.getElementById('imageButtons').style.display = 'none';
    try {
        const formData = new FormData();
        formData.append('action', 'resize_images');
        formData.append('resize_factor', resizeFactor);
        formData.append('image_urls', imageUrlsText);
        const response = await fetch('', { method: 'POST', body: formData });
        const result = await response.json();
        if (result.success) {
            imageResults = result.results.join('\n');
            document.getElementById('imageResult').value = imageResults;
            document.getElementById('imageResult').style.display = 'block';
            document.getElementById('imageButtons').style.display = 'block';
            showStatus(`Обработано ${result.results.length} изображений!`, 'success');
        } else {
            showStatus('Ошибка при обработке изображений', 'error');
        }
    } catch (e) {
        showStatus('Ошибка при обработке изображений: ' + e.message, 'error');
    } finally {
        document.getElementById('imageLoading').style.display = 'none';
    }
}

function copyMainResults() {
    const el = document.getElementById('mainResult');
    if (!el || !el.value.trim()) { showStatus('Нет результатов для копирования', 'error'); return; }
    el.focus(); el.select(); el.setSelectionRange(0, el.value.length);
    const ok = document.execCommand('copy');
    showStatus(ok ? 'Скопировано в буфер обмена!' : 'Не удалось скопировать автоматически', ok ? 'success' : 'error');
}

function copyImageResults() {
    const el = document.getElementById('imageResult');
    if (!el || !el.value.trim()) { showStatus('Нет результатов для копирования', 'error'); return; }
    el.focus(); el.select(); el.setSelectionRange(0, el.value.length);
    const ok = document.execCommand('copy');
    showStatus(ok ? 'Скопировано в буфер обмена!' : 'Не удалось скопировать автоматически', ok ? 'success' : 'error');
}

function downloadLinks() {
    if (!mainResults) { showStatus('Нет результатов для скачивания', 'error'); return; }
    const blob = new Blob([mainResults], { type: 'text/plain;charset=utf-8' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a'); a.href = url; a.download = 'links.txt'; document.body.appendChild(a); a.click(); document.body.removeChild(a); URL.revokeObjectURL(url);
    showStatus('Файл скачан!', 'success');
}

function downloadImageResults() {
    if (!imageResults) { showStatus('Нет результатов для скачивания', 'error'); return; }
    const blob = new Blob([imageResults], { type: 'text/plain;charset=utf-8' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a'); a.href = url; a.download = 'resized_images_links.txt'; document.body.appendChild(a); a.click(); document.body.removeChild(a); URL.revokeObjectURL(url);
    showStatus('Файл скачан!', 'success');
}

function showStatus(message, type) {
    const existing = document.querySelector('.status'); if (existing) existing.remove();
    const status = document.createElement('div'); status.className = `status ${type}`; status.textContent = message;
    const header = document.querySelector('h2'); header.parentNode.insertBefore(status, header.nextSibling);
    setTimeout(() => { if (status.parentNode) status.remove(); }, 5000);
}
</script>
</body>
</html>

<?php
// Простая авторизация
session_start();

if (!isset($_SESSION['authorized'])) {
    if (isset($_POST['username']) && isset($_POST['password'])) {
        if ($_POST['username'] === 'admin' && $_POST['password'] === '121312') {
            $_SESSION['authorized'] = true;
        } else {
            $error = 'Неверные данные для входа';
        }
    }
    
    if (!isset($_SESSION['authorized'])) {
        ?>
        <!DOCTYPE html>
        <html lang="ru">
        <head>
        <meta charset="UTF-8">
        <title>Авторизация</title>
        <style>
            body { font-family: Arial, sans-serif; max-width: 400px; margin: 100px auto; padding: 20px; }
            .login-form { background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
            input { width: 100%; padding: 10px; margin: 10px 0; border: 1px solid #ddd; border-radius: 4px; }
            button { width: 100%; padding: 12px; background: #007bff; color: white; border: none; border-radius: 4px; cursor: pointer; }
            .error { color: red; margin: 10px 0; }
        </style>
        </head>
        <body>
        <div class="login-form">
            <h2>Вход в систему</h2>
            <?php if (isset($error)): ?><div class="error"><?php echo $error; ?></div><?php endif; ?>
            <form method="POST">
                <input type="text" name="username" placeholder="Имя пользователя" required>
                <input type="password" name="password" placeholder="Пароль" required>
                <button type="submit">Войти</button>
            </form>
        </div>
        </body>
        </html>
        <?php
        exit;
    }
}

// Обработка загрузки изображений
if (isset($_POST['action']) && $_POST['action'] === 'resize_images') {
    $resize_factor = isset($_POST['resize_factor']) ? (float)$_POST['resize_factor'] : 1.0;
    $image_urls = isset($_POST['image_urls']) ? explode("\n", trim($_POST['image_urls'])) : [];
    
    $results = [];
    $upload_dir = 'resized_images/';
    $base_url = 'https://atom74.ru/links/resized_images/';
    
    // Создаем папку если её нет
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    
    foreach ($image_urls as $index => $url) {
        $url = trim($url);
        if (empty($url)) continue;
        
        try {
            // Загружаем изображение
            $image_content = file_get_contents($url);
            if ($image_content === false) {
                $results[] = "Ошибка загрузки: $url";
                continue;
            }
            
            // Определяем MIME-тип, чтобы понять WEBP и пр.
            $imgInfo = @getimagesizefromstring($image_content);
            $mime = is_array($imgInfo) && isset($imgInfo['mime']) ? $imgInfo['mime'] : '';
            $tmpPath2 = parse_url($url, PHP_URL_PATH);
            $pathFromUrl = $tmpPath2 ? $tmpPath2 : '';
            $is_webp = (strpos($mime, 'image/webp') === 0) || (stripos($pathFromUrl, '.webp') !== false);

            // Создаем изображение (c поддержкой WEBP)
            $image = false;
            if ($is_webp) {
                if (function_exists('imagecreatefromwebp')) {
                    $tmpFile = tempnam(sys_get_temp_dir(), 'webp_');
                    file_put_contents($tmpFile, $image_content);
                    $image = @imagecreatefromwebp($tmpFile);
                    @unlink($tmpFile);
                }
                if ($image === false && class_exists('Imagick')) {
                    try {
                        $im = new Imagick();
                        $im->readImageBlob($image_content);
                        $im->setImageFormat('jpeg');
                        $jpegBlob = $im->getImageBlob();
                        $image = @imagecreatefromstring($jpegBlob);
                        $im->clear();
                        $im->destroy();
                    } catch (Exception $e) { $image = false; }
                }
                if ($image === false) { $image = @imagecreatefromstring($image_content); }
            } else {
                $image = @imagecreatefromstring($image_content);
            }
            if ($image === false) {
                $results[] = "Ошибка создания изображения: $url";
                continue;
            }

            // Получаем размеры
            $width = imagesx($image);
            $height = imagesy($image);
            
            // Вычисляем новые размеры (уменьшение)
            $new_width = (int)($width * $resize_factor);
            $new_height = (int)($height * $resize_factor);
            
            // Создаем новое изображение
            $new_image = imagecreatetruecolor($new_width, $new_height);
            
            // Сохраняем прозрачность для PNG
            imagealphablending($new_image, false);
            imagesavealpha($new_image, true);
            $transparent = imagecolorallocatealpha($new_image, 255, 255, 255, 127);
            imagefilledrectangle($new_image, 0, 0, $new_width, $new_height, $transparent);
            
            // Ресайзим
            imagecopyresampled($new_image, $image, 0, 0, 0, 0, $new_width, $new_height, $width, $height);
            
            // Генерируем имя файла
            // Если вход — WEBP, конвертируем в JPEG
            if ($is_webp) {
                $extension = 'jpg';
            } else {
                $extension = 'jpg';
                if (strpos($url, '.png') !== false) $extension = 'png';
                elseif (strpos($url, '.gif') !== false) $extension = 'gif';
            }
            
            $filename = 'resized_' . $index . '_' . time() . '.' . $extension;
            $filepath = $upload_dir . $filename;
            
            // Сохраняем
            $success = false;
            if ($extension === 'png') {
                $success = imagepng($new_image, $filepath);
            } elseif ($extension === 'gif') {
                $success = imagegif($new_image, $filepath);
            } else {
                $success = imagejpeg($new_image, $filepath, 90);
            }
            
            if ($success) {
                $results[] = $base_url . $filename;
            } else {
                $results[] = "Ошибка сохранения: $url";
            }
            
            // Освобождаем память
            imagedestroy($image);
            imagedestroy($new_image);
            
        } catch (Exception $e) {
            $results[] = "Ошибка обработки: $url - " . $e->getMessage();
        }
    }
    
    // Возвращаем результат в JSON
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'results' => $results]);
    exit;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<title>Преобразователь ссылок и ресайзер изображений</title>
<style>
    body { 
        font-family: Arial, sans-serif; 
        max-width: 1000px; 
        margin: auto; 
        padding: 20px; 
        background: #f5f5f5;
    }
    .container { 
        background: white;
        padding: 25px;
        border-radius: 8px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        margin-bottom: 20px;
    }
    .tabs {
        display: flex;
        margin-bottom: 20px;
        border-bottom: 2px solid #e9ecef;
    }
    .tab {
        padding: 12px 24px;
        background: #f8f9fa;
        border: none;
        cursor: pointer;
        border-radius: 6px 6px 0 0;
        margin-right: 5px;
        transition: all 0.3s ease;
    }
    .tab.active {
        background: #007bff;
        color: white;
    }
    .tab:hover:not(.active) {
        background: #e9ecef;
    }
    .tab-content {
        display: none;
    }
    .tab-content.active {
        display: block;
    }
    textarea { 
        width: 100%; 
        height: 200px; 
        margin-bottom: 15px; 
        padding: 12px;
        border: 2px solid #e9ecef;
        border-radius: 6px;
        font-family: monospace;
        resize: vertical;
    }
    textarea:focus {
        outline: none;
        border-color: #007bff;
    }
    .result { 
        white-space: pre-wrap; 
        background: #f8f9fa; 
        padding: 15px; 
        border: 1px solid #dee2e6; 
        margin-top: 15px; 
        border-radius: 6px;
        font-family: monospace;
        max-height: 400px;
        overflow-y: auto;
    }
    button { 
        padding: 12px 24px; 
        margin: 5px; 
        border: none;
        border-radius: 6px;
        cursor: pointer;
        font-size: 14px;
        transition: all 0.3s ease;
    }
    button[type="submit"] {
        background: #28a745;
        color: white;
    }
    button[type="submit"]:hover {
        background: #218838;
    }
    .copy-btn { 
        background: #17a2b8; 
        color: white; 
        border: none; 
        cursor: pointer; 
    }
    .copy-btn:hover { 
        background: #138496; 
    }
    .download-btn {
        background: #6c757d;
        color: white;
    }
    .download-btn:hover {
        background: #5a6268;
    }
    .status {
        padding: 10px;
        margin: 10px 0;
        border-radius: 6px;
        font-weight: bold;
    }
    .status.success {
        background: #d4edda;
        color: #155724;
        border: 1px solid #c3e6cb;
    }
    .status.error {
        background: #f8d7da;
        color: #721c24;
        border: 1px solid #f5c6cb;
    }
    .status.info {
        background: #d1ecf1;
        color: #0c5460;
        border: 1px solid #bee5eb;
    }
    .progress {
        width: 100%;
        height: 20px;
        background: #e9ecef;
        border-radius: 10px;
        overflow: hidden;
        margin: 10px 0;
    }
    .progress-bar {
        height: 100%;
        background: #007bff;
        transition: width 0.3s ease;
        width: 0%;
    }
    .resize-options {
        margin: 15px 0;
        padding: 15px;
        background: #f8f9fa;
        border-radius: 6px;
        border: 1px solid #dee2e6;
    }
    .resize-options label {
        margin-right: 20px;
        font-weight: bold;
    }
    .resize-options input[type="radio"] {
        margin-right: 5px;
    }
    .loading {
        display: none;
        text-align: center;
        padding: 20px;
        color: #6c757d;
    }
    .spinner {
        border: 4px solid #f3f3f3;
        border-top: 4px solid #007bff;
        border-radius: 50%;
        width: 40px;
        height: 40px;
        animation: spin 1s linear infinite;
        margin: 0 auto 10px;
    }
    @keyframes spin {
        0% { transform: rotate(0deg); }
        100% { transform: rotate(360deg); }
    }
</style>
</head>
<body>
<div class="container">
    <h2>Инструменты для работы с ссылками и изображениями</h2>
    
    <div class="tabs">
        <button class="tab active" onclick="showTab('links', this)">Преобразователь ссылок</button>
        <button class="tab" onclick="showTab('images', this)">Ресайзер изображений</button>
    </div>
    
    <!-- Вкладка преобразования ссылок -->
    <div id="links" class="tab-content active">
        <h3>Преобразователь ссылок Яндекс.Маркет → партнёрские</h3>
        
        <form id="mainForm" onsubmit="processLinks(event)">
            <label>Вставьте ссылки (по одной в строке):</label><br>
            <textarea id="mainLinks" name="links" placeholder="https://market.yandex.ru/product/123&#10;https://market.yandex.ru/product/456"></textarea><br>
            <label>Доп. параметр subid (необязательно):</label><br>
            <input type="text" id="subid" placeholder="например: campaign123" style="width: 100%; padding: 10px; margin: 10px 0; border: 2px solid #e9ecef; border-radius: 6px;">
            <button type="submit">Преобразовать</button>
            <div id="mainButtons" style="display: none;">
                <button type="button" class="download-btn" onclick="downloadLinks()">Скачать .txt</button>
                <button type="button" class="copy-btn" onclick="copyMainResults()">Скопировать</button>
            </div>
        </form>

        <textarea id="mainResult" class="result" style="display: none;" readonly></textarea>
    </div>
    
    <!-- Вкладка ресайза изображений -->
    <div id="images" class="tab-content">
        <h3>Ресайзер изображений (уменьшение)</h3>
        
        <form id="imageForm" onsubmit="resizeImages(event)">
            <label>Вставьте ссылки на изображения (по одной в строке):</label><br>
            <textarea id="imageUrls" name="image_urls" placeholder="https://example.com/image1.jpg&#10;https://example.com/image2.png"></textarea><br>
            
            <div class="resize-options">
                <label>Коэффициент уменьшения:</label>
                <input type="radio" name="resize_factor" value="0.333" checked> 1/3 (в 3 раза меньше)
                <input type="radio" name="resize_factor" value="0.2"> 1/5 (в 5 раз меньше)
                <input type="radio" name="resize_factor" value="0.143"> 1/7 (в 7 раз меньше)
            </div>
            
            <button type="submit">Обработать изображения</button>
            <div id="imageButtons" style="display: none;">
                <button type="button" class="download-btn" onclick="downloadImageResults()">Скачать .txt</button>
                <button type="button" class="copy-btn" onclick="copyImageResults()">Скопировать</button>
            </div>
        </form>

        <div id="imageLoading" class="loading">
            <div class="spinner"></div>
            <div>Обработка изображений...</div>
        </div>

        <textarea id="imageResult" class="result" style="display: none;" readonly></textarea>
    </div>
</div>

<script>
// Настройки
const TEMPLATE_URL = 'https://rzekl.com/g/my89i8zkr27f27b5937fb62ed2b196/?erid=25H8d7vbP8SRTvJ4Q27doN&ulp=';

// Глобальные переменные
let mainResults = '';
let imageResults = '';

// Переключение вкладок
function showTab(tabName, trigger) {
    // Скрываем все вкладки
    document.querySelectorAll('.tab-content').forEach(tab => {
        tab.classList.remove('active');
    });
    document.querySelectorAll('.tab').forEach(tab => {
        tab.classList.remove('active');
    });
    
    // Показываем выбранную вкладку
    document.getElementById(tabName).classList.add('active');
    if (trigger) { trigger.classList.add('active'); }
}

// Основная обработка ссылок
async function processLinks(event) {
    event.preventDefault();
    
    const linksText = document.getElementById('mainLinks').value.trim();
    if (!linksText) {
        showStatus('Введите ссылки для обработки', 'error');
        return;
    }
    
    const links = linksText.split('\n').filter(link => link.trim() !== '');
    if (links.length === 0) {
        showStatus('Не найдено ссылок для обработки', 'error');
        return;
    }
    
    showStatus(`Обработка ${links.length} ссылок...`, 'info');
    
    const processed = [];
    
    const subidValue = (document.getElementById('subid')?.value || '').trim();

    for (let i = 0; i < links.length; i++) {
        const link = links[i].trim();
        if (link === '') continue;
        
        // 1. Обрезаем всё после ?
        const cleanUrl = link.split('?')[0];
        
        // 2. Кодируем для параметра
        const encoded = encodeURIComponent(cleanUrl);
        
        // 3. Формируем партнёрскую ссылку
        let finalUrl = TEMPLATE_URL + encoded;
        if (subidValue) {
            finalUrl += `&subid=${encodeURIComponent(subidValue)}`;
        }
        processed.push(finalUrl);
        
        // Обновляем прогресс
        updateProgress((i + 1) / links.length * 100);
    }
    
    mainResults = processed.join('\n');
    
    console.log('mainResults установлен:', mainResults.substring(0, 100) + '...');
    console.log('mainResults length:', mainResults.length);
    
    // Показываем результат
    document.getElementById('mainResult').value = mainResults;
    document.getElementById('mainResult').style.display = 'block';
    document.getElementById('mainButtons').style.display = 'block';
    
    showStatus(`Обработано ${processed.length} ссылок!`, 'success');
    hideProgress();
}

// Обработка изображений
async function resizeImages(event) {
    event.preventDefault();
    
    const imageUrlsText = document.getElementById('imageUrls').value.trim();
    if (!imageUrlsText) {
        showStatus('Введите ссылки на изображения для обработки', 'error');
        return;
    }
    
    const imageUrls = imageUrlsText.split('\n').filter(url => url.trim() !== '');
    if (imageUrls.length === 0) {
        showStatus('Не найдено ссылок на изображения для обработки', 'error');
        return;
    }
    
    const resizeFactor = document.querySelector('input[name="resize_factor"]:checked').value;
    
    showStatus(`Обработка ${imageUrls.length} изображений с коэффициентом ${resizeFactor} (уменьшение)...`, 'info');
    
    // Показываем индикатор загрузки
    document.getElementById('imageLoading').style.display = 'block';
    document.getElementById('imageResult').style.display = 'none';
    document.getElementById('imageButtons').style.display = 'none';
    
    try {
        const formData = new FormData();
        formData.append('action', 'resize_images');
        formData.append('resize_factor', resizeFactor);
        formData.append('image_urls', imageUrlsText);
        
        const response = await fetch('', {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        
        if (result.success) {
            imageResults = result.results.join('\n');
            
            // Показываем результат
            document.getElementById('imageResult').value = imageResults;
            document.getElementById('imageResult').style.display = 'block';
            document.getElementById('imageButtons').style.display = 'block';
            
            showStatus(`Обработано ${result.results.length} изображений!`, 'success');
        } else {
            showStatus('Ошибка при обработке изображений', 'error');
        }
        
    } catch (error) {
        console.error('Ошибка:', error);
        showStatus('Ошибка при обработке изображений: ' + error.message, 'error');
    } finally {
        // Скрываем индикатор загрузки
        document.getElementById('imageLoading').style.display = 'none';
    }
}

// Простая функция копирования результатов ссылок
function copyMainResults() {
    const resultTextarea = document.getElementById('mainResult');
    
    if (!resultTextarea || !resultTextarea.value.trim()) {
        showStatus('Нет результатов для копирования', 'error');
        return;
    }
    
    // Выделяем весь текст в textarea и копируем
    resultTextarea.focus();
    resultTextarea.select();
    resultTextarea.setSelectionRange(0, resultTextarea.value.length);
    
    try {
        const successful = document.execCommand('copy');
        if (successful) {
            showStatus('Скопировано в буфер обмена!', 'success');
        } else {
            showStatus('Не удалось скопировать автоматически', 'error');
        }
    } catch (err) {
        showStatus('Ошибка копирования', 'error');
        console.error('Ошибка:', err);
    }
}

// Функция копирования результатов изображений
function copyImageResults() {
    const resultTextarea = document.getElementById('imageResult');
    
    if (!resultTextarea || !resultTextarea.value.trim()) {
        showStatus('Нет результатов для копирования', 'error');
        return;
    }
    
    // Выделяем весь текст в textarea и копируем
    resultTextarea.focus();
    resultTextarea.select();
    resultTextarea.setSelectionRange(0, resultTextarea.value.length);
    
    try {
        const successful = document.execCommand('copy');
        if (successful) {
            showStatus('Скопировано в буфер обмена!', 'success');
        } else {
            showStatus('Не удалось скопировать автоматически', 'error');
        }
    } catch (err) {
        showStatus('Ошибка копирования', 'error');
        console.error('Ошибка:', err);
    }
}

// Скачивание файла со ссылками
function downloadLinks() {
    if (!mainResults) {
        showStatus('Нет результатов для скачивания', 'error');
        return;
    }
    
    const blob = new Blob([mainResults], { type: 'text/plain;charset=utf-8' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = 'links.txt';
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    URL.revokeObjectURL(url);
    
    showStatus('Файл скачан!', 'success');
}

// Скачивание файла с результатами изображений
function downloadImageResults() {
    if (!imageResults) {
        showStatus('Нет результатов для скачивания', 'error');
        return;
    }
    
    const blob = new Blob([imageResults], { type: 'text/plain;charset=utf-8' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = 'resized_images_links.txt';
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    URL.revokeObjectURL(url);
    
    showStatus('Файл скачан!', 'success');
}

// Вспомогательные функции
function showStatus(message, type) {
    // Удаляем предыдущий статус
    const existingStatus = document.querySelector('.status');
    if (existingStatus) {
        existingStatus.remove();
    }
    
    const status = document.createElement('div');
    status.className = `status ${type}`;
    status.textContent = message;
    
    // Вставляем после заголовка
    const header = document.querySelector('h2');
    header.parentNode.insertBefore(status, header.nextSibling);
    
    // Автоматически скрываем через 5 секунд
    setTimeout(() => {
        if (status.parentNode) {
            status.remove();
        }
    }, 5000);
}

function updateProgress(percent) {
    let progressBar = document.querySelector('.progress-bar');
    if (!progressBar) {
        const progress = document.createElement('div');
        progress.className = 'progress';
        progress.innerHTML = '<div class="progress-bar"></div>';
        
        const header = document.querySelector('h2');
        header.parentNode.insertBefore(progress, header.nextSibling);
        
        progressBar = progress.querySelector('.progress-bar');
    }
    
    progressBar.style.width = percent + '%';
}

function hideProgress() {
    const progress = document.querySelector('.progress');
    if (progress) {
        progress.remove();
    }
}

// Инициализация
document.addEventListener('DOMContentLoaded', function() {
    console.log('Инструменты загружены');
    
    // Тестовая функция для проверки копирования
    window.testCopy = async function() {
        console.log('Тестируем копирование...');
        const testText = 'Тестовый текст для копирования ' + Date.now();
        
        try {
            // Пробуем современный Clipboard API
            if (navigator.clipboard && window.isSecureContext) {
                await navigator.clipboard.writeText(testText);
                showStatus('Тест: Скопировано через Clipboard API!', 'success');
                return;
            }
        } catch (err) {
            console.log('Clipboard API не сработал:', err);
        }
        
        // Fallback
        try {
            const textArea = document.createElement('textarea');
            textArea.value = testText;
            textArea.style.position = 'fixed';
            textArea.style.left = '-999999px';
            textArea.style.top = '-999999px';
            document.body.appendChild(textArea);
            textArea.select();
            
            const successful = document.execCommand('copy');
            if (successful) {
                showStatus('Тест: Скопировано через fallback!', 'success');
            } else {
                showStatus('Тест: Fallback не сработал', 'error');
            }
            
            document.body.removeChild(textArea);
        } catch (err) {
            showStatus('Тест: Все методы не сработали', 'error');
        }
    };
    
    console.log('Добавлена тестовая функция testCopy() - вызовите её в консоли для проверки');
});
</script>
</body>
</html>

