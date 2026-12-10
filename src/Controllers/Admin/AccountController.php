<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Auth;
use App\Repositories\UserRepository;

final class AccountController extends Controller
{
    public function edit(): void
    {
        $this->view('admin/account.twig', ['user' => Auth::user()]);
    }

    public function update(): void
    {
        $d = $this->validate(['name' => 'required|max:120', 'current_password' => 'required', 'password' => 'min:10|same:password_confirmation'], '/admin/account');
        $user = Auth::user();
        $repo = new UserRepository();
        $full = $repo->findByEmail($user['email']);
        if (!password_verify((string) $_POST['current_password'], $full['password_hash'])) {
            $this->flash('error', 'Current password is wrong.');
            $this->redirect('/admin/account');
        }
        $patch = ['name' => $d['name']];
        if (!empty($_POST['password'])) {
            $patch['password_hash'] = password_hash((string) $_POST['password'], PASSWORD_DEFAULT);
        }
        $repo->update((int) $user['id'], $patch);
        $this->flash('success', 'Account updated.');
        $this->redirect('/admin/account');
    }
}
