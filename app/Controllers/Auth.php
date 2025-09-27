<?php
namespace App\Controllers;

use CodeIgniter\RESTful\ResourceController;
use App\Models\UserModel;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Config\JWT as JWTConfig;

class Auth extends ResourceController
{
    // Register new user
    public function register()
    {
        $model = new UserModel();
        $data = $this->getRequestData();

        $rules = [
            'name'     => 'required|min_length[2]|max_length[100]',
            'email'    => 'required|valid_email|max_length[255]',
            'password' => 'required|min_length[6]|max_length[255]',
        ];

        if (!$this->validate($rules)) {
            return $this->failValidationErrors($this->validator->getErrors());
        }

        // Ensure email uniqueness
        if ($model->where('email', $data['email'])->first()) {
            return $this->fail('Email already in use', 409);
        }

        $userData = [
            'name'     => $data['name'],
            'email'    => $data['email'],
            'password' => password_hash($data['password'], PASSWORD_DEFAULT),
        ];

        try {
            $model->insert($userData);
        } catch (\Throwable $e) {
            return $this->failServerError('Could not register user');
        }

        return $this->respondCreated(['message' => 'User registered successfully']);
    }

    // Login and get JWT
    public function login()
    {
        $model = new UserModel();
        $data = $this->getRequestData();

        if (empty($data['email']) || empty($data['password'])) {
            return $this->failValidationErrors(['email' => 'Email required', 'password' => 'Password required']);
        }

        $user = $model->where('email', $data['email'])->first();
        if (!$user || !password_verify($data['password'], $user['password'])) {
            // Do not reveal which part failed
            return $this->fail('Invalid credentials', 401);
        }

        $jwt = $this->generateJWT($user);

        return $this->respond([
            'token' => $jwt,
            'expires_in' => $this->getJWTTTL(),
        ]);
    }

    // Protected profile endpoint
    public function profile()
    {
        $decoded = $this->decodeBearerToken();
        if ($decoded instanceof \CodeIgniter\HTTP\ResponseInterface) {
            return $decoded;
        }

        $model = new UserModel();
        $user = $model->find((int) $decoded->uid);
        if (!$user) {
            return $this->failNotFound('User not found');
        }

        return $this->respond(['user' => $this->presentUser($user)]);
    }

    // Delete own account
    public function deleteUser($id)
    {
        $decoded = $this->decodeBearerToken();
        if ($decoded instanceof \CodeIgniter\HTTP\ResponseInterface) {
            return $decoded;
        }

        $authId = (int) $decoded->uid;
        $targetId = (int) $id;

        if ($authId !== $targetId) {
            return $this->fail('Unauthorized', 403);
        }

        $model = new UserModel();
        if (!$model->find($targetId)) {
            return $this->failNotFound('User not found');
        }

        try {
            $model->delete($targetId);
        } catch (\Throwable $e) {
            return $this->failServerError('Could not delete user');
        }

        return $this->respondDeleted(['message' => 'User deleted successfully']);
    }

    // Update own account
    public function updateUser($id)
    {
        $decoded = $this->decodeBearerToken();
        if ($decoded instanceof \CodeIgniter\HTTP\ResponseInterface) {
            return $decoded;
        }

        $authId = (int) $decoded->uid;
        $targetId = (int) $id;

        if ($authId !== $targetId) {
            return $this->fail('Unauthorized', 403);
        }

        $payload = $this->getRequestData();
        if (!$payload) {
            return $this->fail('No data provided', 400);
        }

        // Allowed fields only
        $allowed = ['name', 'email', 'password'];
        $data = array_intersect_key($payload, array_flip($allowed));

        if (isset($data['password']) && $data['password'] !== '') {
            $data['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
        } else {
            unset($data['password']);
        }

        if (isset($data['email'])) {
            // Ensure new email not taken by another user
            $model = new UserModel();
            $existing = $model->where('email', $data['email'])->where('id !=', $targetId)->first();
            if ($existing) {
                return $this->fail('Email already in use', 409);
            }
        }

        if (empty($data)) {
            return $this->fail('No data to update', 400);
        }

        $model = new UserModel();
        if (!$model->find($targetId)) {
            return $this->failNotFound('User not found');
        }

        try {
            $model->update($targetId, $data);
        } catch (\Throwable $e) {
            return $this->failServerError('Could not update user');
        }

        return $this->respond(['message' => 'User updated successfully']);
    }

    // Helpers

    private function getRequestData(): array
    {
        // Try JSON first, but do not throw on parse errors
        try {
            $json = $this->request->getJSON(true);
        } catch (\Throwable $e) {
            log_message('error', 'JSON parse error: ' . $e->getMessage());
            $json = null;
        }
        if (is_array($json) && !empty($json)) {
            return $json;
        }

        // Fallbacks for form-data / x-www-form-urlencoded
        $post = $this->request->getPost();
        if (is_array($post) && !empty($post)) {
            return $post;
        }

        // Last resort: raw input (may contain query-like key=value pairs)
        $raw = $this->request->getRawInput();
        return is_array($raw) ? $raw : [];
    }

    private function getJWTConfig(): JWTConfig
    {
        return new JWTConfig();
    }

    private function getJWTTTL(): int
    {
        $config = $this->getJWTConfig();
        // If your Config\JWT defines $ttl, use it; fallback 3600
        return property_exists($config, 'ttl') && is_int($config->ttl) ? $config->ttl : 3600;
    }

    private function generateJWT(array $user): string
    {
        $config = $this->getJWTConfig();
        $key = $config->key;
        $ttl = $this->getJWTTTL();
        $now = time();

        $payload = [
            'iss'   => base_url(),
            'aud'   => base_url(),
            'iat'   => $now,
            'nbf'   => $now,
            'exp'   => $now + $ttl,
            'jti'   => bin2hex(random_bytes(12)),
            'uid'   => (int) $user['id'],
            'email' => $user['email'],
        ];

        return JWT::encode($payload, $key, 'HS256');
    }

    private function getBearerToken(): ?string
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

    private function decodeBearerToken()
    {
        $token = $this->getBearerToken();
        if (!$token) {
            return $this->fail('No token', 401);
        }

        try {
            $config = $this->getJWTConfig();
            return JWT::decode($token, new Key($config->key, 'HS256'));
        } catch (\Throwable $e) {
            return $this->fail('Invalid token', 401);
        }
    }

    private function presentUser(array $user): array
    {
        return [
            'id'    => (int) $user['id'],
            'name'  => $user['name'] ?? null,
            'email' => $user['email'] ?? null,
        ];
    }
}