<?php
$localSessionPath = __DIR__ . '/cache/sessions';
if (!is_dir($localSessionPath)) {
    @mkdir($localSessionPath, 0777, true);
}
if (is_dir($localSessionPath) && is_writable($localSessionPath)) {
    session_save_path($localSessionPath);
}
session_start();
error_reporting(E_ALL & ~E_DEPRECATED);

// error_reporting(0);
// MODE_DEBUG allows to pinpoint troubles.
require_once "vendor/autoload.php";
require_once 'env.php';

$allowedOrigins = array_values(array_filter(array_map('trim', explode(',', $_ENV['ALLOWED_ORIGINS'] ?? ''))));
$requestOrigin = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($requestOrigin !== '' && in_array($requestOrigin, $allowedOrigins, true)) {
    header("Access-Control-Allow-Origin: {$requestOrigin}");
    header('Access-Control-Allow-Credentials: true');
    header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Authorization, Content-Type, X-Requested-With, Accept, Origin');
    header('Vary: Origin');
}

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    die();
}



require_once 'Link.php';
require_once 'vendor/phpqrcode/qrlib.php';

spl_autoload_register(function ($className) {
    $ds = DIRECTORY_SEPARATOR;
    $dir = __DIR__;

    // replace namespace separator with directory separator (prolly not required)
    $className = str_replace('\\', $ds, $className);

    // get full name of file containing the required class
    $file = "{$dir}{$ds}{$className}.php";

    // get file if it is readable
    if (is_readable($file)) {
        require_once $file;
    }
});

use eftec\bladeone\BladeOne;

$views = __DIR__ . '/views';
$cache = __DIR__ . '/cache';
$blade = new BladeOne($views, $cache, BladeOne::MODE_DEBUG);
// $blade->addInclude('Komponen.input', 'input');
$Session = $_SESSION;
$Request = json_decode(json_encode($_REQUEST));
if (!is_object($Request)) {
    $Request = (object) [];
}
$rawInput = file_get_contents('php://input');
$jsonInput = json_decode($rawInput);
if (json_last_error() === JSON_ERROR_NONE && is_object($jsonInput)) {
    foreach (get_object_vars($jsonInput) as $key => $value) {
        $Request->$key = $value;
    }
} elseif (in_array(strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET'), ['PUT', 'PATCH'], true)
    && strpos(strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? '')), 'application/x-www-form-urlencoded') !== false) {
    $formInput = [];
    parse_str($rawInput, $formInput);
    foreach ($formInput as $key => $value) {
        $Request->$key = json_decode(json_encode($value));
    }
}
$num = strripos($_SERVER['PHP_SELF'], 'index.php');
//dd($_SERVER['REQUEST_URI']);
$hal = substr($_SERVER['REQUEST_URI'], $num);
$hal = explode("?", $hal);
$hal = $hal[0];
if ($hal == '') {
    echo "<script>location.href = 'Dashboard';</script>";
    die();
}
if (empty($route[$hal])) {
    header('Content-Type: image/png');
    readfile('upload/no-img-placeholder.png');
    die();
};

$ctr = $route[$hal]['class'];
$hal2 = $route[$hal]['@'];
$akses = $route[$hal]['akses'];
$isApiRequest = strpos($hal, '-Api') !== false
    || strpos($hal, '-CRUD') !== false
    || strpos($hal, '-XLSX') !== false
    || $hal === ($GLOBALS['loginApiUrl'] ?? 'ApiLogin')
    || $hal === 'Logout';
$requestMethod = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$denyAccess = static function ($userRole, $reason) use ($hal, $requestMethod) {
    if ($userRole !== 'viewer') {
        return;
    }

    try {
        app\DB::con()->insert('log', [
            'tipe' => 'Security',
            'entitas' => $hal,
            'aksi' => 'Akses ditolak',
            'tambahan' => json_encode([
                'role' => 'viewer',
                'method' => $requestMethod,
                'reason' => $reason,
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'idAnggota' => $_SESSION['admin']->id ?? null,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    } catch (\Throwable $e) {
        // Security logging must never reveal details or change the denial response.
    }
};
if (!is_null($akses)) {
    $headers = function_exists('apache_request_headers') ? apache_request_headers() : [];
    $headers = array_change_key_case($headers, CASE_LOWER);
    $auth_header = $headers['authorization']
        ?? $_SERVER['HTTP_AUTHORIZATION']
        ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION']
        ?? null;

    if ($auth_header) {
        $jwt = str_replace("Bearer ", "", $auth_header);
        app\Master::cekToken($jwt);
        $Session = $_SESSION;
    }

    if (!isset($Session['admin'])) {
        if ($isApiRequest) {
            header('Content-Type: application/json');
            http_response_code(401);
            echo json_encode([
                'status' => false,
                'data' => [
                    'msg' => 'Token tidak ditemukan di header',
                ],
            ]);
            die();
        }

        echo "<script>location.href = 'Login';</script>";
        die();
    }

    if (!empty($akses)) {
        $userRole = $Session['admin']->role ?? null;
        $viewerReadOnly = !empty($route[$hal]['viewerReadOnly'] ?? false);
        $viewerMutation = $userRole === 'viewer' && (!$viewerReadOnly || $requestMethod !== 'GET');
        if (empty($userRole) || !in_array($userRole, $akses, true) || $viewerMutation) {
            $denyAccess($userRole, $viewerMutation ? 'viewer_read_only' : 'role_not_allowed');
            http_response_code(403);
            if ($isApiRequest) {
                header('Content-Type: application/json');
                echo json_encode([
                    'status' => false,
                    'data' => [
                        'msg' => 'Akses ditolak',
                    ],
                ]);
            } else {
                echo "Akses ditolak";
            }
            die();
        }
    }
}
$Controller = new $ctr;
$komponen = 'views/Komponen';
echo $Controller->$hal2($Request, $Session, $blade);

//include 'views/html.php';

/* Start to develop here. Best regards https://php-download.com/ */
