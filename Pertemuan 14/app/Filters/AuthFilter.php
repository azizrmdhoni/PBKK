<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

final class AuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        helper(['url', 'form', 'tiketin']);
        $id = session('account.id');
        $account = $id ? db_connect()->table('users AS u')->select('u.id, u.name, u.email, u.status, r.role_name AS role')
            ->join('roles AS r', 'r.id = u.role_id')->where('u.id', $id)->get()->getRowArray() : null;
        if (!$account || $account['status'] !== 'active') {
            session()->remove('account');
            return redirect()->to(site_url('login'))->with('error', 'Masuk untuk melanjutkan.');
        }
        session()->set('account', $account);
        if ($arguments && !in_array($account['role'], $arguments, true)) {
            return service('response')->setStatusCode(403)->setBody(view('error_page', [
                'title' => 'Akses dibatasi', 'message' => 'Akun Anda tidak memiliki akses ke halaman ini.',
            ]));
        }
        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        $response->setHeader('Cache-Control', 'no-store');
    }
}
