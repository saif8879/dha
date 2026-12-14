<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Billing\CheckoutService;
use App\Services\Billing\OrderSettlementService;
use App\Services\Payments\InstamojoGateway;
use App\Services\Payments\RazorpayGateway;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

final class InstamojoCreditController extends Controller
{
    public function __construct(private readonly InstamojoGateway $gateway, private readonly CheckoutService $checkout, private readonly OrderSettlementService $settlement) {}

    public function preview(Request $request): Response
    {
        $data = $request->validate(['credit_pack_id' => 'required|string', 'coupon_code' => 'nullable|string|max:255']);
        [$pack, $coupon, $discount] = $this->price($request->attributes->get('business')->id, $data['credit_pack_id'], $data['coupon_code'] ?? null);
        return ApiResponse::success($this->summary($pack, $coupon, $discount), 'Price calculated');
    }

    public function create(Request $request): Response
    {
        abort_unless($this->checkout->available(), 503, 'Online payments are temporarily unavailable.');
        $business = $request->attributes->get('business');
        $data = $request->validate(['credit_pack_id' => 'required|string', 'coupon_code' => 'nullable|string|max:255']);
        [$pack, $coupon, $discount] = $this->price($business->id, $data['credit_pack_id'], $data['coupon_code'] ?? null);
        $total = max(0, (int) $pack->price_minor - $discount);
        abort_if($total < 900, 422, 'Payable amount must be at least ₹9 after discount.');
        $key = (string) ($request->header('Idempotency-Key') ?: $request->input('idempotency_key'));
        abort_if($key === '', 422, 'Idempotency-Key header is required.');
        [$order, $payment] = $this->checkout->open((int) $business->id, (int) $request->user()->id, $key, [
            'order_number' => 'CR-'.now()->format('YmdHis').'-'.Str::upper(Str::random(5)), 'order_type' => 'credit_pack', 'subtotal_minor' => $pack->price_minor,
            'discount_minor' => $discount, 'total_minor' => $total, 'currency' => $pack->currency, 'coupon_id' => $coupon?->id,
        ], ['credit_pack_code' => $pack->code, 'credits' => (int) $pack->credits]);
        $checkoutUrl = $this->checkout->url($order, $payment, $request->user(), 'Dhanode AI Credits '.$order->order_number);
        return ApiResponse::success(['order_id'=>$order->public_id,'checkout_url'=>$checkoutUrl,'provider'=>$payment->provider], 'Proceed to secure payment', 201);
    }

    public function status(Request $request, string $business, string $order): Response
    {
        $row=DB::table('orders')->where('business_id',$request->attributes->get('business')->id)->where('public_id',$order)->first();
        abort_unless($row,404,'Order not found.'); $payment=DB::table('payments')->where('order_id',$row->id)->latest('id')->first();
        return ApiResponse::success(['order_id'=>$row->public_id,'order_status'=>$row->status,'payment_status'=>$payment?->status,'completed'=>$row->status==='paid','failed'=>in_array($row->status,['failed','cancelled','expired'],true)],'Payment status loaded');
    }

    public function webhook(Request $request): Response
    {
        $payload=$request->all(); abort_unless($this->gateway->validWebhook($payload),401,'Invalid webhook signature.');
        $payment=DB::table('payments')->where('provider','instamojo')->where('provider_order_id',$payload['payment_request_id']??'')->first(); abort_unless($payment,404,'Payment not found.');
        if (($payload['status']??'')==='Credit') $this->settlement->settleGatewayPayment((int) $payment->id, $payload); else $this->fail($payment,$payload);
        return ApiResponse::success(null,'Webhook processed');
    }

    public function cancel(Request $request, string $business, string $order, RazorpayGateway $razorpay): Response
    {
        $row=DB::table('orders')->where('business_id',$request->attributes->get('business')->id)->where('user_id',$request->user()->id)->where('public_id',$order)->first();
        abort_unless($row,404,'Order not found.'); abort_if($row->status==='paid',409,'Completed payment cannot be cancelled.');
        $link = DB::table('payments')->where('order_id', $row->id)->where('provider', 'razorpay')
            ->where('status', 'initiated')->value('provider_order_id');
        if ($link) {
            $razorpay->cancelLink($link);
        }
        DB::transaction(function () use ($row) {
            DB::table('payments')->where('order_id', $row->id)->where('status', '!=', 'paid')
                ->update(['status' => 'cancelled', 'failed_at' => now(), 'failure_reason' => 'Cancelled by user', 'updated_at' => now()]);
            abort_unless(DB::table('orders')->where('id', $row->id)->where('status', '!=', 'paid')
                ->update(['status' => 'cancelled', 'updated_at' => now()]), 409, 'Completed payment cannot be cancelled.');
        });
        return ApiResponse::success(['order_id'=>$row->public_id,'order_status'=>'cancelled'],'Payment cancelled');
    }

    private function price(int $businessId,string $packId,?string $code): array
    {
        $pack=DB::table('credit_packs')->where(fn($q)=>$q->where('public_id',$packId)->orWhere('code',$packId))->where('is_active',true)->first(); abort_unless($pack,422,'Credit pack is unavailable.');
        if (!$code) return [$pack,null,0];
        $coupon=DB::table('coupons')->whereRaw('UPPER(code) = ?',[Str::upper(trim($code))])->where('is_active',true)->where(fn($q)=>$q->whereNull('starts_at')->orWhere('starts_at','<=',now()))->where(fn($q)=>$q->whereNull('expires_at')->orWhere('expires_at','>=',now()))->first();
        abort_unless($coupon&&$coupon->discount_type==='percentage',422,'Coupon is invalid or expired.'); abort_if($coupon->minimum_order_minor&&$pack->price_minor<(int)$coupon->minimum_order_minor,422,'This package does not meet the coupon minimum.'); abort_if($coupon->usage_limit&&(int)$coupon->usage_count>=(int)$coupon->usage_limit,422,'Coupon usage limit reached.');
        $used=DB::table('coupon_uses')->where('coupon_id',$coupon->id)->where('business_id',$businessId)->count(); abort_if($coupon->per_business_limit&&$used>=(int)$coupon->per_business_limit,422,'Coupon already used for this business.');
        $basisPoints = $coupon->discount_basis_points ?? ((int) $coupon->discount_value * 100);
        $discount=(int)floor($pack->price_minor*min(10000,max(0,(int)$basisPoints))/10000); if($coupon->max_discount_minor)$discount=min($discount,(int)$coupon->max_discount_minor); return [$pack,$coupon,$discount];
    }

    private function summary(object $pack,?object $coupon,int $discount): array
    { return ['pack'=>collect((array)$pack)->except('id'),'coupon'=>$coupon?['code'=>$coupon->code,'name'=>$coupon->name,'discount_percent'=>(($coupon->discount_basis_points ?? ((int)$coupon->discount_value*100))/100)]:null,'subtotal_minor'=>(int)$pack->price_minor,'discount_minor'=>$discount,'tax_minor'=>0,'total_minor'=>max(0,(int)$pack->price_minor-$discount),'currency'=>$pack->currency]; }

    private function fail(object $payment,array $payload): void
    { DB::table('payments')->where('id',$payment->id)->where('status','!=','paid')->update(['status'=>'failed','failed_at'=>now(),'failure_reason'=>'Payment was unsuccessful.','provider_payload'=>json_encode(array_merge(json_decode($payment->provider_payload,true)?:[],['webhook'=>$payload])),'updated_at'=>now()]);DB::table('orders')->where('id',$payment->order_id)->where('status','!=','paid')->update(['status'=>'failed','updated_at'=>now()]); }
}
