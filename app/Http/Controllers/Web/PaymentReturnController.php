<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\Payments\RazorpayWebhook;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** The page Razorpay sends the customer back to after paying. */
class PaymentReturnController extends Controller
{
    public function razorpay(Request $request, RazorpayWebhook $razorpay): View
    {
        $query = $request->only(['razorpay_payment_id', 'razorpay_payment_link_id', 'razorpay_payment_link_reference_id', 'razorpay_payment_link_status', 'razorpay_signature']);
        // Any problem (Razorpay slow, details not matching) leaves the payment to the webhook: the page then says to check the orders.
        $payment = rescue(fn () => $razorpay->handleReturn($query));
        $paid = $payment && $payment->status === 'paid';
        $orderType = $paid ? DB::table('orders')->where('id', $payment->order_id)->value('order_type') : null;

        return view('payments.razorpay-return', [
            'paid' => $paid,
            'forCredits' => in_array($orderType, ['credit_top_up', 'credit_pack'], true),
        ]);
    }
}
