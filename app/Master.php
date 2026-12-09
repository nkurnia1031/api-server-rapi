<?php

/**
 *
 */

namespace app;

use app\Crud as Crud;
use app\Model\Anggota as Anggotas;
use app\Model\Rekening as Rekenings;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class Master
{
    public $models;
    public function __construct()
    {
        $this->models = (object) [];

        // $this->models->Pegawai = new Pegawais;
    }


  

  

    public static function cekToken($jwt)
    {
        // verifikasi token
        if ($jwt) {
            try {
                $decoded = JWT::decode($jwt, new Key($GLOBALS['jwtKey'], 'HS256'));

                $user = $decoded->sub;
                $_SESSION['admin'] = $user;
                // user berhasil diotentikasi

            } catch (\UnexpectedValueException $e) {
                // token tidak valid
                $response = [
                    'status' => false,
                    'data' => [
                        'msg' => 'Token tidak valid',
                    ],
                ];
                header('Content-Type: application/json');
                http_response_code(401);
                echo json_encode($response);
                die();
            }
        } else {
            // token tidak ditemukan di header
            $response = [
                'status' => false,
                'data' => [
                    'msg' => 'Token tidak ditemukan di header',
                ],
            ];
            header('Content-Type: application/json');
            http_response_code(401);
            echo json_encode($response);
            die();
        }
    }

    public function ApiLogin($Request = null, $Session = null, $blade = null)
    {
        header('Content-Type: application/json');

        try {
            $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

            if ($method === 'GET') {
                $token = $this->getBearerToken();
                if (!$token) {
                    http_response_code(401);
                    echo json_encode([
                        'status' => false,
                        'data' => [
                            'msg' => 'Belum login',
                        ],
                    ]);
                    return;
                }

                try {
                    $decoded = JWT::decode($token, new Key($GLOBALS['jwtKey'], 'HS256'));
                } catch (\Throwable $jwtError) {
                    http_response_code(401);
                    echo json_encode([
                        'status' => false,
                        'data' => [
                            'msg' => 'Sesi login sudah kedaluwarsa atau tidak valid.',
                        ],
                    ]);
                    return;
                }

                $subId = is_object($decoded->sub ?? null) ? ($decoded->sub->id ?? null) : null;
                if (!$subId) {
                    http_response_code(401);
                    echo json_encode([
                        'status' => false,
                        'data' => [
                            'msg' => 'Sesi login tidak valid.',
                        ],
                    ]);
                    return;
                }

                $db = DB::con();
                $rows = $db->run('SELECT * FROM users WHERE id = ? LIMIT 1', $subId);
                $dbUser = $rows[0] ?? null;

                if (!$dbUser || empty($dbUser->isActive)) {
                    http_response_code(401);
                    echo json_encode([
                        'status' => false,
                        'data' => [
                            'msg' => 'Akun Anda tidak aktif atau sudah tidak tersedia.',
                        ],
                    ]);
                    return;
                }

                $user = $this->normalizeUserForApi($dbUser);

                echo json_encode([
                    'status' => true,
                    'data' => [
                        'token' => $token,
                        'user' => $user,
                    ],
                ]);
                return;
            }

            $email = trim($Request->email ?? $Request->input->email ?? '');
            $password = (string) ($Request->password ?? $Request->input->password ?? '');

            if ($email === '' || $password === '') {
                http_response_code(422);
                echo json_encode([
                    'status' => false,
                    'data' => [
                        'msg' => 'Email dan password wajib diisi.',
                    ],
                ]);
                return;
            }

            $db = DB::con();
            $rows = $db->run('SELECT * FROM users WHERE email = ? LIMIT 1', $email);
            $user = $rows[0] ?? null;

            if (!$user || !$this->passwordMatches($password, $user->password ?? '')) {
                http_response_code(401);
                echo json_encode([
                    'status' => false,
                    'data' => [
                        'msg' => 'Email atau kata sandi tidak valid.',
                    ],
                ]);
                return;
            }

            if (empty($user->isActive)) {
                http_response_code(403);
                echo json_encode([
                    'status' => false,
                    'data' => [
                        'msg' => 'Akun Anda tidak aktif. Hubungi admin.',
                    ],
                ]);
                return;
            }

            $now = date('c');
            $db->update('users', [
                'lastLogin' => $now,
                'updatedAt' => $now,
            ], [
                'id' => $user->id,
            ]);

            $user->lastLogin = $now;
            $user->updatedAt = $now;
            $user = $this->normalizeUserForApi($user);

            $payload = [
                'iss' => $GLOBALS['baseURL'] ?? '',
                'iat' => time(),
                'exp' => time() + (60 * 60 * 12),
                'sub' => $user,
            ];

            $token = JWT::encode($payload, $GLOBALS['jwtKey'], 'HS256');
            $_SESSION['admin'] = $user;

            echo json_encode([
                'status' => true,
                'data' => [
                    'token' => $token,
                    'user' => $user,
                ],
            ]);
        } catch (\Throwable $e) {
            http_response_code(500);
            echo json_encode([
                'status' => false,
                'data' => [
                    'msg' => $e->getMessage(),
                ],
            ]);
        }
    }

    private function passwordMatches($password, $stored)
    {
        if ($stored === '') {
            return false;
        }

        return password_verify($password, $stored) || hash_equals((string) $stored, $password);
    }

    private function getBearerToken()
    {
        $headers = function_exists('apache_request_headers') ? apache_request_headers() : [];
        $headers = array_change_key_case($headers, CASE_LOWER);
        $authHeader = $headers['authorization']
            ?? $_SERVER['HTTP_AUTHORIZATION']
            ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION']
            ?? '';

        if (stripos($authHeader, 'Bearer ') !== 0) {
            return null;
        }

        return trim(substr($authHeader, 7));
    }

    private function normalizeUserForApi($user)
    {
        if (!$user) {
            return $user;
        }

        if (is_array($user)) {
            $user = (object) $user;
        }

        if (isset($user->isActive)) {
            $user->isActive = (bool) $user->isActive;
        }

        if (!isset($user->name) || $user->name === '') {
            $user->name = $user->email ?? $user->id ?? 'User';
        }

        if (!isset($user->display_label) || $user->display_label === '') {
            $user->display_label = $user->name;
        }

        $user->displayLabel = $user->display_label;
        $user->avatar = $user->avatar ?? null;

        if (empty($user->memberId)) {
            $user->memberId = null;
        }

        unset($user->password);

        return $user;
    }


    public function Logout($Request = null, $Session = null, $blade = null)
    {
        $_SESSION = [];

        if (session_status() === PHP_SESSION_ACTIVE) {
            @session_unset();
            @session_destroy();
        }

        @session_start();
        @session_regenerate_id(true);
        $_SESSION = [];

        header('Content-Type: application/json');
        echo json_encode([
            'status' => true,
            'data' => [
                'msg' => 'Logout berhasil.',
            ],
        ]);
    }


   
}

