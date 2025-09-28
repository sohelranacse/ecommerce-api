<?php
namespace App\Controllers;

use CodeIgniter\RESTful\ResourceController;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Config\JWT as JWTConfig;
use App\Models\UserModel;

class BaseApiController extends ResourceController
{
    /** @var \CodeIgniter\HTTP\IncomingRequest */
    protected $request;
    protected $helpers = ['text'];

    protected function getJWTConfig(): JWTConfig
    {
        return new JWTConfig();
    }

    protected function getRequestData(): array
    {
        // Try JSON first, but swallow parse errors
        try {
            $json = $this->request->getJSON(true);
        } catch (\Throwable $e) {
            log_message('error', 'JSON parse error: ' . $e->getMessage());
            $json = null;
        }
        if (is_array($json) && !empty($json)) {
            return $json;
        }

        $post = $this->request->getPost();
        if (is_array($post) && !empty($post)) {
            return $post;
        }

        $raw = $this->request->getRawInput();
        return is_array($raw) ? $raw : [];
    }

    protected function getBearerToken(): ?string
    {
        $header = $this->request->getHeaderLine('Authorization');
        if (!$header) {
            return null;
        }
        if (preg_match('/Bearer\s+(\S+)/i', $header, $m)) {
            return $m[1];
        }
        return null;
    }

    protected function decodeToken()
    {
        $token = $this->getBearerToken();
        if (!$token) {
            return $this->fail('No token', 401);
        }
        try {
            $config = $this->getJWTConfig();
            $algo = property_exists($config, 'algo') ? $config->algo : 'HS256';
            return JWT::decode($token, new Key($config->key, $algo));
        } catch (\Throwable $e) {
            return $this->fail('Invalid token', 401);
        }
    }

    protected function currentUserId()
    {
        $decoded = $this->decodeToken();
        if ($decoded instanceof \CodeIgniter\HTTP\ResponseInterface) {
            return $decoded;
        }
        return (int) ($decoded->uid ?? 0);
    }

    protected function currentUser()
    {
        $uid = $this->currentUserId();
        if ($uid instanceof \CodeIgniter\HTTP\ResponseInterface) {
            return $uid;
        }
        if ($uid <= 0) {
            return $this->fail('Unauthorized', 401);
        }
        $model = new UserModel();
        $user = $model->find($uid);
        if (!$user) {
            return $this->fail('User not found', 404);
        }
        return $user;
    }

    protected function requireAdmin()
    {
        $user = $this->currentUser();
        if ($user instanceof \CodeIgniter\HTTP\ResponseInterface) {
            return $user;
        }
        if (($user['role'] ?? 'user') !== 'admin') {
            return $this->fail('Forbidden', 403);
        }
        return $user;
    }
}
