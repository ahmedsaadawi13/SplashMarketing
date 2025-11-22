// FILE: /app/controllers/AuthController.php
<?php

class AuthController extends Controller {
    private $userModel;

    public function __construct() {
        parent::__construct();
        $this->userModel = new User();
    }

    public function showLogin() {
        if ($this->userId) {
            $this->redirect('/dashboard');
        }

        $this->view('auth/login', [
            'title' => 'Login',
            'csrf_token' => CSRFToken::generate()
        ]);
    }

    public function login() {
        $this->validateCSRF();

        $email = $this->sanitize($this->input('email'));
        $password = $this->input('password');

        if (empty($email) || empty($password)) {
            $_SESSION['error'] = 'Email and password are required';
            $this->redirect('/login');
        }

        $user = $this->userModel->authenticate($email, $password);

        if ($user) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['tenant_id'] = $user['tenant_id'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['user_name'] = $user['first_name'] . ' ' . $user['last_name'];

            ActivityLogger::log('login', 'User logged in', 'user', $user['id'], $user['tenant_id'], $user['id']);

            $this->redirect('/dashboard');
        } else {
            $_SESSION['error'] = 'Invalid email or password';
            $this->redirect('/login');
        }
    }

    public function logout() {
        ActivityLogger::log('logout', 'User logged out');

        session_destroy();
        $this->redirect('/login');
    }

    public function showRegister() {
        if ($this->userId) {
            $this->redirect('/dashboard');
        }

        $planModel = new SubscriptionPlan();
        $plans = $planModel->getActive();

        $this->view('auth/register', [
            'title' => 'Register',
            'plans' => $plans,
            'csrf_token' => CSRFToken::generate()
        ]);
    }

    public function register() {
        $this->validateCSRF();

        $email = $this->sanitize($this->input('email'));
        $password = $this->input('password');
        $firstName = $this->sanitize($this->input('first_name'));
        $lastName = $this->sanitize($this->input('last_name'));
        $companyName = $this->sanitize($this->input('company_name'));
        $planId = $this->input('plan_id');

        if (empty($email) || empty($password) || empty($firstName) || empty($lastName) || empty($companyName)) {
            $_SESSION['error'] = 'All fields are required';
            $this->redirect('/register');
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['error'] = 'Invalid email format';
            $this->redirect('/register');
        }

        $existing = $this->userModel->findBy(['email' => $email]);
        if ($existing) {
            $_SESSION['error'] = 'Email already registered';
            $this->redirect('/register');
        }

        try {
            $db = Database::getInstance()->getConnection();
            $db->beginTransaction();

            $tenantModel = new Tenant();
            $tenantId = $tenantModel->createTenant([
                'name' => $companyName,
                'email' => $email,
                'status' => 'active'
            ]);

            $userId = $this->userModel->createUser([
                'tenant_id' => $tenantId,
                'email' => $email,
                'password' => $password,
                'first_name' => $firstName,
                'last_name' => $lastName,
                'role' => 'tenant_admin',
                'status' => 'active'
            ]);

            $subscriptionModel = new Subscription();
            $subscriptionModel->createSubscription($tenantId, $planId, 'monthly', 14);

            $db->commit();

            $_SESSION['success'] = 'Registration successful! Please log in.';
            $this->redirect('/login');
        } catch (Exception $e) {
            $db->rollBack();
            $_SESSION['error'] = 'Registration failed. Please try again.';
            $this->redirect('/register');
        }
    }
}
