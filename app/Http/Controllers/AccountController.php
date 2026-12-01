<?php

namespace App\Http\Controllers;

use App\Exceptions\ApiException;
use App\Services\Jammo;
use Illuminate\Http\Request;

class AccountController extends Controller
{
    public function __construct(private Jammo $jammo) {}

    public function index()
    {
        $account = $this->jammo->get('/me');
        $this->jammo->remember($account);
        return view('account.index', [
            'account' => $account,
            'sub' => $this->jammo->get('/billing/subscription'),
        ]);
    }

    public function profile()
    {
        return view('account.profile', ['account' => $this->jammo->get('/me')]);
    }

    public function updateProfile(Request $request)
    {
        $data = $request->validate(['display_name' => 'required|string|max:80', 'phone' => 'nullable|string|max:20']);
        try {
            $account = $this->jammo->patch('/me', ['display_name' => $data['display_name'], 'phone' => $data['phone'] ?? null]);
        } catch (ApiException $e) {
            return back()->withInput()->withErrors(['profile' => $e->getMessage()]);
        }
        $this->jammo->remember($account);
        return back()->with('profile_saved', true);
    }

    public function changePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => 'nullable|string',
            'new_password' => 'required|string|min:8',
        ], ['new_password.min' => 'Use at least 8 characters.']);
        try {
            $this->jammo->put('/me/password', array_filter($data, fn ($v) => $v !== null && $v !== ''),
                [403 => 'Your current password is wrong.']);
        } catch (ApiException $e) {
            return back()->withErrors(['password' => $e->getMessage()]);
        }
        return back()->with('password_saved', true);
    }

    public function devices()
    {
        return view('account.devices', ['devices' => $this->jammo->get('/me/devices')]);
    }

    public function signOutDevice(string $id)
    {
        $devices = $this->jammo->get('/me/devices');
        $this->jammo->delete('/me/devices/' . rawurlencode($id));
        $self = collect($devices)->firstWhere('id', $id)['this_device'] ?? false;
        if ($self) {
            $this->jammo->signOut();
            return redirect()->route('signin');
        }
        return back()->with('status', 'Signed out.');
    }

    public function linkTv(Request $request)
    {
        return view('account.link-tv', ['code' => strtoupper((string) $request->query('code', ''))]);
    }

    public function approveTv(Request $request)
    {
        $data = $request->validate(['code' => 'required|string|max:20']);
        $code = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $data['code']));
        if (strlen($code) === 8) {
            $code = substr($code, 0, 4) . '-' . substr($code, 4);
        }
        try {
            $r = $this->jammo->post('/auth/device/approve', ['user_code' => $code, 'approve' => true], [
                400 => "That code didn't work. Check the code on your TV, or get a new one there.",
            ]);
        } catch (ApiException $e) {
            return back()->withInput()->withErrors(['code' => $e->getMessage()]);
        }
        return back()->with('linked', $r['client'] ?? 'Your TV');
    }

    /** Public: explains what deleting removes; signed-in viewers can delete right here. */
    public function deleteForm()
    {
        $account = null;
        if ($this->jammo->signedIn()) {
            try {
                $account = $this->jammo->get('/me');
            } catch (\App\Exceptions\SignedOutException|ApiException) {
                $account = null;
            }
        }
        return view('legal.delete-account', ['account' => $account, 'deleted' => (bool) session('deleted')]);
    }

    public function delete(Request $request)
    {
        $data = $request->validate(['password' => 'nullable|string', 'confirm' => 'accepted'],
            ['confirm.accepted' => 'Tick the box to confirm you want to delete your account.']);
        try {
            $this->jammo->post('/me/delete', array_filter(['password' => $data['password'] ?? null]),
                [403 => 'Your password is wrong.']);
        } catch (ApiException $e) {
            return back()->withErrors(['delete' => $e->getMessage()]);
        }
        $this->jammo->signOut();
        return redirect()->route('delete-account')->with('deleted', true);
    }
}
