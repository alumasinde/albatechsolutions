<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Auth;
use App\Core\Response;
use App\Core\Session;
use App\Repositories\UserRepository;
use App\Services\Audit;

final class UserController extends Controller
{
    public function index(): void
    {
        $this->authorize('users.manage');
        $this->view('admin/users/index.twig', ['rows' => (new UserRepository())->all()]);
    }

    public function create(): void
    {
        $this->authorize('users.manage');
        $this->view('admin/users/form.twig', ['item' => ['is_active' => 1], 'roles' => (new UserRepository())->roles()]);
    }

    public function store(): void
    {
        $this->authorize('users.manage');
        $d = $this->validate(['name' => 'required|max:120', 'email' => 'required|email|max:190', 'role_id' => 'required|int', 'password' => 'required|min:10'], '/admin/users/create');
        $repo = new UserRepository();
        if ($repo->emailTaken($d['email'])) {
            Session::withOld($d, ['email' => 'That email is already used.']);
            $this->redirect('/admin/users/create');
        }
        $repo->insert([
            'name' => $d['name'], 'email' => strtolower($d['email']), 'role_id' => (int) $d['role_id'],
            'password_hash' => password_hash((string) $_POST['password'], PASSWORD_DEFAULT), 'is_active' => !empty($d['is_active']) ? 1 : 0,
        ]);
        Audit::log('user.create', $d['email']);
        $this->flash('success', 'User added. Share the password with them securely.');
        $this->redirect('/admin/users');
    }

    public function edit(string $id): void
    {
        $this->authorize('users.manage');
        $item = (new UserRepository())->find((int) $id);
        if (!$item) {
            Response::abort(404);
        }
        $this->view('admin/users/form.twig', ['item' => $item, 'roles' => (new UserRepository())->roles()]);
    }

    public function update(string $id): void
    {
        $this->authorize('users.manage');
        $repo = new UserRepository();
        $user = $repo->find((int) $id);
        if (!$user) {
            Response::abort(404);
        }
        $d = $this->validate(['name' => 'required|max:120', 'email' => 'required|email|max:190', 'role_id' => 'required|int', 'password' => 'min:10'], "/admin/users/$id/edit");
        if ($repo->emailTaken($d['email'], (int) $id)) {
            $this->flash('error', 'That email is already used.');
            $this->redirect("/admin/users/$id/edit");
        }
        $patch = ['name' => $d['name'], 'email' => strtolower($d['email']), 'role_id' => (int) $d['role_id'], 'is_active' => !empty($d['is_active']) ? 1 : 0];
        if ((int) $id === Auth::id()) {
            unset($patch['role_id'], $patch['is_active']); // can't demote or disable yourself
        }
        if (!empty($_POST['password'])) {
            $patch['password_hash'] = password_hash((string) $_POST['password'], PASSWORD_DEFAULT);
        }
        $repo->update((int) $id, $patch);
        Audit::log('user.update', $user['email']);
        $this->flash('success', 'User saved.');
        $this->redirect('/admin/users');
    }

    public function destroy(string $id): void
    {
        $this->authorize('users.manage');
        if ((int) $id === Auth::id()) {
            $this->flash('error', "You can't delete your own account.");
            $this->redirect('/admin/users');
        }
        (new UserRepository())->softDelete((int) $id);
        Audit::log('user.delete', "user #$id");
        $this->flash('success', 'User removed.');
        $this->redirect('/admin/users');
    }
}
