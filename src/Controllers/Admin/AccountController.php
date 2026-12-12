<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Auth;
use App\Core\Crypto;
use App\Core\Session;
use App\Core\Totp;
use App\Repositories\UserRepository;
use App\Services\Audit;

final class AccountController extends Controller
{
    public function edit(): void
    {
        $setupSecret = Session::get('totp_setup_secret');
        $this->view('admin/account.twig', [
            'user' => Auth::user(),
            'totp_setup' => $setupSecret ? [
                'secret' => $setupSecret,
                'uri' => Totp::uri($setupSecret, Auth::user()['email'], \App\Services\SettingsService::instance()->get('site_name', 'AlbaTech')),
            ] : null,
        ]);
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
        Audit::log('account.update', $user['email']);
        $this->flash('success', 'Account updated.');
        $this->redirect('/admin/account');
    }

    /** Step 1 of 2FA enrolment: mint a secret and park it in the session. */
    public function totpSetup(): void
    {
        Session::put('totp_setup_secret', Totp::newSecret());
        $this->redirect('/admin/account#twofa');
    }

    /** Step 2: user proves they can generate codes, then the secret is saved. */
    public function totpEnable(): void
    {
        $secret = (string) Session::get('totp_setup_secret', '');
        $code = (string) $this->request->input('code', '');
        if (!$secret || !Totp::verify($secret, $code)) {
            $this->flash('error', 'That code did not match. Check your authenticator and try again.');
            $this->redirect('/admin/account#twofa');
        }
        (new UserRepository())->update((int) Auth::id(), [
            'totp_secret_enc' => Crypto::encrypt($secret),
            'totp_enabled' => 1,
        ]);
        Session::forget('totp_setup_secret');
        Audit::log('account.2fa_on');
        $this->flash('success', 'Two-factor authentication is on. You will be asked for a code at every sign-in.');
        $this->redirect('/admin/account#twofa');
    }

    public function totpCancel(): void
    {
        Session::forget('totp_setup_secret');
        $this->redirect('/admin/account#twofa');
    }

    /** Turning 2FA off needs the password again, so a hijacked session can't strip it. */
    public function totpDisable(): void
    {
        $user = Auth::user();
        $full = (new UserRepository())->findByEmail($user['email']);
        $ok = password_verify((string) $this->request->input('current_password', ''), $full['password_hash'])
            && Totp::verify(Crypto::decrypt((string) $full['totp_secret_enc']), (string) $this->request->input('code', ''));
        if (!$ok) {
            $this->flash('error', 'Password or code wrong — two-factor is still on.');
            $this->redirect('/admin/account#twofa');
        }
        (new UserRepository())->update((int) $user['id'], ['totp_secret_enc' => null, 'totp_enabled' => 0]);
        Audit::log('account.2fa_off');
        $this->flash('success', 'Two-factor authentication turned off.');
        $this->redirect('/admin/account#twofa');
    }
}
