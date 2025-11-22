// FILE: /app/models/User.php
<?php

class User extends Model {
    protected $table = 'users';

    public function authenticate($email, $password) {
        $user = $this->findBy(['email' => $email]);

        if ($user && password_verify($password, $user['password'])) {
            $this->update($user['id'], [
                'last_login_at' => date('Y-m-d H:i:s')
            ]);

            return $user;
        }

        return false;
    }

    public function createUser($data) {
        if (isset($data['password'])) {
            $data['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
        }

        return $this->create($data);
    }

    public function updatePassword($userId, $newPassword) {
        return $this->update($userId, [
            'password' => password_hash($newPassword, PASSWORD_DEFAULT)
        ]);
    }

    public function getByTenant($tenantId) {
        return $this->where(['tenant_id' => $tenantId], 'created_at DESC');
    }

    public function countByTenant($tenantId) {
        return $this->count(['tenant_id' => $tenantId]);
    }
}
