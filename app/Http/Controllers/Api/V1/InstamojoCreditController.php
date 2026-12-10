<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Payments\InstamojoGateway;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

final class InstamojoCreditController extends Controller
{
    public function __construct(private readonly InstamojoGateway $gateway) {}

    public function preview(Request $request): Response
    {
        $data = $request->validate(['credit_pack_id' => 'required|string', 'coupon_code' => 'nullable|string|max:255']);
        [$pack, $coupon, $discount] = $this->price($request->attributes->get('business')->id, $data['credit_pack_id'], $data['coupon_code'] ?? null);
        return ApiResponse::success($this->summary($pack, $coupon, $discount), 'Price calculated');
    }

    public function create(Request $request): Response
    {
        abort_unless(config('services.instamojo.enabled'), 503, 'Online payments are temporarily unavailable.');
        $business = $request->attributes->get('business');
        $data = $request->validate(['credit_pack_id' => 'required|string', 'coupon_code' => 'nullable|string|max:255']);
        [$pack, $coupon, $discount] = $this->price($business->id, $data['credit_pack_id'], $data['coupon_code'] ?? null);
        $total = max(0, (int) $pack->price_minor - $discount);
        abort_if($total < 900, 422, 'Payable amount must be at least ₹9 after discount.');
        $key = (string) ($request->header('Idempotency-Key') ?: $request->input('idempotency_key'));
        abort_if($key === '', 422, 'Idempotency-Key header is required.');
        [$order, $payment] = DB::transaction(function () use ($request, $business, $pack, $coupon, $discount, $total, $key) {
            $existing = DB::table('payments')->where('business_id', $business->id)->where('provider_payload->idempotency_key', $key)->first();
            if ($existing) return [DB::table('orders')->where('id', $existing->order_id)->first(), $existing];
            $orderId = DB::table('orders')->insertGetId(['public_id'=>(string)Str::ulid(),'business_id'=>$business->id,'user_id'=>$request->user()->id,'order_number'=>'CR-'.now()->format('YmdHis').'-'.Str::upper(Str::random(5)),'order_type'=>'credit_pack','subtotal_minor'=>$pack->price_minor,'tax_minor'=>0,'discount_minor'=>$discount,'total_minor'=>$total,'currency'=>$pack->currency,'status'=>'pending','coupon_id'=>$coupon?->id,'created_at'=>now(),'updated_at'=>now()]);
            $paymentId = DB::table('payments')->insertGetId(['public_id'=>(string)Str::ulid(),'business_id'=>$business->id,'order_id'=>$orderId,'provider'=>'instamojo','amount_minor'=>$total,'currency'=>$pack->currency,'status'=>'initiated','provider_payload'=>json_encode(['credit_pack_code'=>$pack->code,'credits'=>(int)$pack->credits,'idempotency_key'=>$key]),'created_at'=>now(),'updated_at'=>now()]);
            return [DB::table('orders')->where('id',$orderId)->first(), DB::table('payments')->where('id',$paymentId)->first()];
        });
        $meta = json_decode($payment->provider_payload, true) ?: [];
        if (empty($meta['checkout_url'])) {
            $remote = $this->gateway->createPaymentRequest(['amount'=>number_format($order->total_minor/100,2,'.',''),'purpose'=>'Dhanode AI Credits '.$order->order_number,'buyer_name'=>$request->user()->name,'email'=>$request->user()->email,'phone'=>$request->user()->mobile,'redirect_url'=>config('services.instamojo.redirect_url').'?order='.$order->public_id,'webhook'=>config('services.instamojo.webhook_url'),'send_email'=>false,'send_sms'=>false,'allow_repeated_payments'=>false]);
            $meta['checkout_url']=$remote['longurl'];
            DB::table('payments')->where('id',$payment->id)->update(['provider_order_id'=>$remote['id'],'provider_payload'=>json_encode($meta),'updated_at'=>now()]);
        }
        return ApiResponse::success(['order_id'=>$order->public_id,'checkout_url'=>$meta['checkout_url']], 'Proceed to secure payment', 201);
    }

    public function status(Request $request, string $business, string $order): Response
    {
        $row=DB::table('orders')->where('business_id',$request->attributes->get('business')->id)->where('public_id',$order)->first();
        abort_unless($row,404,'Order not found.'); $payment=DB::table('payments')->where('order_id',$row->id)->latest('id')->first();
        return ApiResponse::success(['order_id'=>$row->public_id,'order_status'=>$row->status,'payment_status'=>$payment?->status,'completed'=>$row->status==='paid','failed'=>in_array($row->status,['failed','cancelled'],true)],'Payment status loaded');
    }

    public function webhook(Request $request): Response
    {
        $payload=$request->all(); abort_unless($this->gateway->validWebhook($payload),401,'Invalid webhook signature.');
        $payment=DB::table('payments')->where('provider','instamojo')->where('provider_order_id',$payload['payment_request_id']??'')->first(); abort_unless($payment,404,'Payment not found.');
        if (($payload['status']??'')==='Credit') $this->complete($payment,$payload); else $this->fail($payment,$payload);
        return ApiResponse::success(null,'Webhook processed');
    }

    public function cancel(Request $request, string $business, string $order): Response
    {
        $row=DB::table('orders')->where('business_id',$request->attributes->get('business')->id)->where('user_id',$request->user()->id)->where('public_id',$order)->first();
        abort_unless($row,404,'Order not found.'); abort_if($row->status==='paid',409,'Completed payment cannot be cancelled.');
        DB::transaction(function()use($row){DB::table('orders')->where('id',$row->id)->update(['status'=>'cancelled','updated_at'=>now()]);DB::table('payments')->where('order_id',$row->id)->where('status','!=','paid')->update(['status'=>'cancelled','failed_at'=>now(),'failure_reason'=>'Cancelled by user','updated_at'=>now()]);});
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

    private function complete(object $payment,array $payload): void
    {
        DB::transaction(function()use($payment,$payload){$payment=DB::table('payments')->where('id',$payment->id)->lockForUpdate()->first();if($payment->status==='paid')return;$order=DB::table('orders')->where('id',$payment->order_id)->lockForUpdate()->first();abort_unless((int)round(((float)($payload['amount']??0))*100)===(int)$order->total_minor,422,'Payment amount mismatch.');$meta=json_decode($payment->provider_payload,true)?:[];$credits=(int)($meta['credits']??0);$wallet=DB::table('credit_wallets')->where('business_id',$order->business_id)->lockForUpdate()->first();if(!$wallet){$id=DB::table('credit_wallets')->insertGetId(['business_id'=>$order->business_id,'balance'=>0,'reserved_balance'=>0,'lifetime_purchased'=>0,'lifetime_consumed'=>0,'version'=>1,'created_at'=>now(),'updated_at'=>now()]);$wallet=DB::table('credit_wallets')->where('id',$id)->lockForUpdate()->first();}$after=$wallet->balance+$credits;DB::table('credit_wallets')->where('id',$wallet->id)->update(['balance'=>$after,'lifetime_purchased'=>$wallet->lifetime_purchased+$credits,'last_transaction_at'=>now(),'version'=>$wallet->version+1,'updated_at'=>now()]);DB::table('credit_transactions')->insert(['public_id'=>(string)Str::ulid(),'business_id'=>$order->business_id,'wallet_id'=>$wallet->id,'transaction_type'=>'purchase','direction'=>'credit','credits'=>$credits,'balance_before'=>$wallet->balance,'balance_after'=>$after,'reference_type'=>'order','reference_id'=>$order->public_id,'idempotency_key'=>'instamojo:'.($payload['payment_id']??$payment->id),'description'=>'Instamojo credit purchase','created_by'=>$order->user_id,'metadata'=>json_encode($meta),'created_at'=>now()]);DB::table('payments')->where('id',$payment->id)->update(['provider_payment_id'=>$payload['payment_id']??null,'status'=>'paid','paid_at'=>now(),'provider_payload'=>json_encode(array_merge($meta,['webhook'=>$payload])),'updated_at'=>now()]);DB::table('orders')->where('id',$order->id)->update(['status'=>'paid','updated_at'=>now()]);if($order->coupon_id){DB::table('coupon_uses')->insert(['coupon_id'=>$order->coupon_id,'business_id'=>$order->business_id,'order_id'=>$order->id,'discount_minor'=>$order->discount_minor,'used_at'=>now()]);DB::table('coupons')->where('id',$order->coupon_id)->increment('usage_count');}});
    }
    private function fail(object $payment,array $payload): void
    { DB::table('payments')->where('id',$payment->id)->where('status','!=','paid')->update(['status'=>'failed','failed_at'=>now(),'failure_reason'=>'Payment was unsuccessful.','provider_payload'=>json_encode(array_merge(json_decode($payment->provider_payload,true)?:[],['webhook'=>$payload])),'updated_at'=>now()]);DB::table('orders')->where('id',$payment->order_id)->where('status','!=','paid')->update(['status'=>'failed','updated_at'=>now()]); }
}
