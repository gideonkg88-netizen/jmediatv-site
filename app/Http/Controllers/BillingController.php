<?php

namespace App\Http\Controllers;

use App\Exceptions\ApiException;
use App\Services\Jammo;
use Illuminate\Http\Request;

/** Subscribing with an M-Pesa STK push, then waiting for the PIN on the viewer's phone. */
class BillingController extends Controller
{
    public function __construct(private Jammo $jammo) {}

    public function plans()
    {
        return view('account.subscribe', [
            'plans' => $this->jammo->get('/billing/plans'),
            'sub' => $this->jammo->get('/billing/subscription'),
            'account' => $this->jammo->get('/me'),
        ]);
    }

    public function checkout(Request $request)
    {
        $data = $request->validate(['plan_code' => 'required|string', 'phone' => 'required|string|max:20'],
            ['phone.required' => 'Enter the M-Pesa number to charge.']);
        try {
            $payment = $this->jammo->post('/billing/checkout', $data);
        } catch (ApiException $e) {
            if ($e->errorCode === 'payment_in_progress' && !empty($e->body['payment_id'])) {
                return redirect()->route('payment', $e->body['payment_id']); // follow the one already waiting
            }
            return back()->withInput()->withErrors(['form' => $e->getMessage()]);
        }
        return redirect()->route('payment', $payment['id']);
    }

    public function payment(string $id)
    {
        return view('account.payment', ['payment' => $this->jammo->get('/billing/payments/' . rawurlencode($id))]);
    }

    public function status(string $id)
    {
        return response()->json($this->jammo->get('/billing/payments/' . rawurlencode($id)));
    }

    /** Dev only: the fake M-Pesa server's "PIN entered" or "cancelled". */
    public function simulate(Request $request, string $id)
    {
        abort_unless(config('jtv.dev_tools'), 404);
        $this->jammo->post('/dev/mpesa/payments/' . rawurlencode($id) . '/complete',
            ['result_code' => $request->boolean('cancel') ? 1032 : 0]);
        return redirect()->route('payment', $id);
    }

    public function payments()
    {
        return view('account.payments', ['payments' => $this->jammo->get('/billing/payments', ['limit' => 50])]);
    }
}
