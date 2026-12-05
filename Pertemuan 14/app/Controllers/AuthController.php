<?php

namespace App\Controllers;

use App\Services\BookingService;
use CodeIgniter\Database\Exceptions\DatabaseException;
use DomainException;

final class AuthController extends BaseController
{
    public function login(): string
    {
        return view('account_form', ['title' => 'Masuk', 'mode' => 'login', 'next' => $this->safeNext($this->query('next'))]);
    }

    public function register(): string
    {
        return view('account_form', ['title' => 'Buat akun', 'mode' => 'register', 'next' => $this->safeNext($this->query('next'))]);
    }

    public function forgot(): string
    {
        return view('account_form', ['title' => 'Lupa kata sandi', 'mode' => 'forgot']);
    }

    public function reset(string $token): string
    {
        if (!preg_match('/\A[a-f0-9]{64}\z/', $token)) {
            $this->notFound();
        }
        return view('account_form', ['title' => 'Atur ulang kata sandi', 'mode' => 'reset', 'token' => $token]);
    }

    public function processLogin()
    {
        $attempt = 'tiketin-login-' . sha1($this->request->getIPAddress());
        if (!service('throttler')->check($attempt, 10, MINUTE)) {
            return redirect()->back()->with('error', 'Terlalu banyak percobaan. Tunggu satu menit.');
        }
        $user = $this->db->table('users AS u')->select('u.*, r.role_name AS role')->join('roles AS r', 'r.id = u.role_id')
            ->where('u.email', strtolower($this->input('email')))->get()->getRowArray();
        if (!$user || $user['status'] !== 'active' || !password_verify($this->input('password'), $user['password'])) {
            return redirect()->back()->with('error', 'Email atau kata sandi tidak sesuai.');
        }
        return $this->signIn($user, $this->safeNext($this->input('next')));
    }

    public function processRegister()
    {
        if (!service('throttler')->check('tiketin-register-' . sha1($this->request->getIPAddress()), 6, MINUTE)) {
            return redirect()->back()->with('error', 'Terlalu banyak percobaan. Tunggu satu menit.');
        }
        $name = $this->input('name');
        $email = strtolower($this->input('email'));
        $password = $this->input('password');
        if (!$this->validateData(compact('name', 'email', 'password'), [
            'name' => 'required|min_length[2]|max_length[120]', 'email' => 'required|valid_email|max_length[190]|is_unique[users.email]',
            'password' => 'required|min_length[10]|max_length[72]',
        ]) || strlen($password) > 72) {
            return redirect()->back()->withInput()->with('error', 'Periksa nama, email yang belum terdaftar, dan panjang kata sandi.');
        }
        $role = $this->db->table('roles')->where('role_name', 'customer')->get()->getRow('id');
        try {
            $this->db->table('users')->insert(['name' => $name, 'email' => $email, 'password' => password_hash($password, PASSWORD_DEFAULT),
                'role_id' => $role, 'status' => 'active', 'created_at' => date('Y-m-d H:i:s')]);
        } catch (DatabaseException $exception) {
            if ($this->db->table('users')->where('email', $email)->countAllResults()) {
                return redirect()->back()->with('error', 'Email sudah terdaftar.');
            }
            throw $exception;
        }
        return $this->signIn(['id' => $this->db->insertID(), 'name' => $name, 'email' => $email,
            'role' => 'customer', 'status' => 'active'], $this->safeNext($this->input('next')));
    }

    public function logout()
    {
        session()->destroy();
        return redirect()->to(site_url('/'));
    }

    public function sendReset()
    {
        $email = strtolower($this->input('email'));
        $user = $this->db->table('users')->where(['email' => $email, 'status' => 'active'])->get()->getRowArray();
        if ($user && service('throttler')->check('tiketin-reset-' . sha1($this->request->getIPAddress()), 6, 600)) {
            $token = bin2hex(random_bytes(32));
            $service = $this->bookingService();
            $service->inTransaction(function () use ($user, $token, $service) {
                $service->lock('users', (int) $user['id']);
                $this->db->table('password_resets')->where('user_id', $user['id'])->delete();
                $this->db->table('password_resets')->insert(['user_id' => $user['id'], 'token_hash' => hash('sha256', $token),
                    'expires_at' => date('Y-m-d H:i:s', time() + 1800)]);
            });
            $mailer = service('email');
            $mailer->setTo($email);
            $mailer->setSubject('Atur ulang kata sandi Tiketin');
            $mailer->setMessage('Tautan berlaku 30 menit. Buka ' . site_url('reset-password/' . $token));
            try {
                if (!$mailer->send()) {
                    log_message('warning', 'Pengiriman email reset Tiketin gagal.');
                }
            } catch (\Throwable $exception) {
                log_message('warning', 'Pengiriman email reset Tiketin gagal.');
            }
        }
        return redirect()->to(site_url('forgot-password'))->with('success', 'Jika email terdaftar, tautan reset akan dikirim.');
    }

    public function changePassword()
    {
        $password = $this->input('password');
        $token = $this->input('token');
        if (strlen($password) < 10 || strlen($password) > 72 || $password !== $this->input('confirmation')
            || !preg_match('/\A[a-f0-9]{64}\z/', $token)) {
            return redirect()->back()->with('error', 'Kata sandi minimal 10 karakter dan konfirmasi harus sama.');
        }
        $hash = hash('sha256', $token);
        $reset = $this->db->table('password_resets')->where('token_hash', $hash)->get()->getRowArray();
        if (!$reset) {
            return redirect()->to(site_url('forgot-password'))->with('error', 'Tautan reset tidak berlaku.');
        }
        $service = $this->bookingService();
        try {
            $service->inTransaction(function () use ($service, $reset, $hash, $password) {
                $service->lock('users', (int) $reset['user_id']);
                $this->db->table('password_resets')->where('token_hash', $hash)->where('expires_at >', date('Y-m-d H:i:s'))->delete();
                if (!$this->db->affectedRows()) {
                    throw new DomainException('Tautan reset tidak berlaku.');
                }
                $this->db->table('users')->where('id', $reset['user_id'])->update(['password' => password_hash($password, PASSWORD_DEFAULT)]);
            });
        } catch (DomainException $exception) {
            return redirect()->to(site_url('forgot-password'))->with('error', $exception->getMessage());
        }
        return redirect()->to(site_url('login'))->with('success', 'Kata sandi berhasil diperbarui.');
    }

    public function profile(): string
    {
        $id = $this->account()['id'];
        $user = $this->db->table('users')->select('name, email, phone')->where('id', $id)->get()->getRowArray();
        $logs = $this->db->table('activity_logs')->where('user_id', $id)->orderBy('id', 'DESC')->get(12)->getResultArray();
        return view('profile', ['title' => 'Profil saya', 'panel' => true, 'user' => $user, 'logs' => $logs]);
    }

    public function updateProfile()
    {
        $id = $this->account()['id'];
        $name = $this->input('name');
        $phone = $this->input('phone');
        $password = $this->input('password');
        if (mb_strlen($name) < 2 || mb_strlen($name) > 120 || ($phone !== '' && !preg_match('/\A[+0-9 ().-]{6,32}\z/', $phone))) {
            return redirect()->back()->with('error', 'Periksa nama dan nomor telepon.');
        }
        $update = compact('name', 'phone');
        if ($password !== '') {
            $existing = $this->db->table('users')->where('id', $id)->get()->getRow('password');
            if (strlen($password) < 10 || strlen($password) > 72 || !password_verify($this->input('current_password'), $existing)) {
                return redirect()->back()->with('error', 'Periksa kata sandi lama dan pastikan kata sandi baru minimal 10 karakter.');
            }
            $update['password'] = password_hash($password, PASSWORD_DEFAULT);
        }
        $this->db->table('users')->where('id', $id)->update($update);
        $this->audit('profil', 'Memperbarui profil akun');
        return redirect()->to(site_url('profile'))->with('success', 'Profil tersimpan.');
    }

    private function signIn(array $user, string $next)
    {
        session()->regenerate(true);
        session()->set('account', array_intersect_key($user, array_flip(['id', 'name', 'email', 'role', 'status'])));
        $this->audit('masuk', 'Berhasil masuk ke Tiketin');
        return redirect()->to(site_url($next !== '' && $user['role'] === 'customer' ? $next : $user['role'] . '/dashboard'));
    }

    private function safeNext(string $next): string
    {
        return preg_match('/\Aevents\/[a-z0-9-]{1,185}\z/', $next) ? $next : '';
    }
}
