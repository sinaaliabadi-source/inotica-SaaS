<?php

declare(strict_types=1);

final class CheckoutController
{
    private Order $orders;

    public function __construct(private readonly PDO $db,private readonly array $config)
    {
        $this->orders=new Order($db);
    }

    public function checkout(): void
    {
        Csrf::requireValid($this->post('_csrf',128));$this->rate('checkout',4,600);
        $customer=['name'=>$this->post('name',120),'mobile'=>$this->post('mobile',20),'email'=>$this->post('email',190)];
        if($customer['name']===''||!preg_match('/^09\d{9}$/',$customer['mobile'])||!filter_var($customer['email'],FILTER_VALIDATE_EMAIL))$this->fail('اطلاعات خریدار معتبر نیست.');
        $productId=$this->postInt('product_id');$licenseId=$this->postInt('license_id');$package=$this->post('package',20);
        try{$order=$this->orders->create($productId,$licenseId,$package,$customer);$settings=$this->settings();$gateway=new ZarinpalGateway($settings['merchant_id'],$settings['sandbox']);
            $callback=base_url('/payment/callback');$amountRial=(int)$order['total_amount']*10;$request=['amount'=>$amountRial,'callback_url'=>$callback,'description'=>'سفارش '.$order['order_code']];
            $response=$gateway->request($amountRial,$callback,$request['description'],$customer['mobile'],$customer['email']);$data=$response['data']??[];
            if((int)($data['code']??0)!==100||!is_string($data['authority']??null))throw new RuntimeException((string)($response['errors']['message']??'درخواست پرداخت پذیرفته نشد.'));
            $this->orders->createPayment((int)$order['id'],(int)$order['total_amount'],$data['authority'],$request,$response);$this->grant((int)$order['id']);RateLimiter::hit('checkout');header('Location: '.$gateway->paymentUrl($data['authority']));exit;
        }catch(Throwable $exception){error_log('checkout: '.$exception->getMessage());$this->fail('ایجاد پرداخت ممکن نشد. لطفاً کمی بعد دوباره تلاش کنید.');}
    }

    public function callback(): void
    {
        $authority=$this->get('Authority',100);$status=$this->get('Status',20);if(!preg_match('/^[A-Za-z0-9_-]{10,100}$/',$authority))$this->fail('شناسه پرداخت معتبر نیست.');
        $payment=$this->orders->payment($authority);if(!$payment)$this->fail('پرداخت موردنظر پیدا نشد.');$this->grant((int)$payment['order_id']);
        if($payment['status']==='verified'){$this->success($this->orders->detailsById((int)$payment['order_id'])??[]);}
        if(mb_strtoupper($status)!=='OK'){$this->orders->markPaymentFailed((int)$payment['id'],['callback_status'=>$status]);$this->fail('پرداخت توسط کاربر لغو شد.');}
        try{$settings=$this->settings();$gateway=new ZarinpalGateway($settings['merchant_id'],$settings['sandbox']);$response=$gateway->verify((int)$payment['total_amount']*10,$authority);$data=$response['data']??[];$code=(int)($data['code']??0);
            if(!in_array($code,[100,101],true)){$this->orders->markPaymentFailed((int)$payment['id'],$response);$this->fail('تأیید پرداخت ناموفق بود.');}
            $order=$this->orders->completePayment($payment,(string)($data['ref_id']??''),$response);(new Notifier((string)$this->config['app']['storage_path']))->orderPaid($order);$this->success($order);
        }catch(Throwable $exception){error_log('verify: '.$exception->getMessage());$this->fail('ارتباط برای تأیید پرداخت ناموفق بود؛ با پشتیبانی تماس بگیرید.');}
    }

    public function trackingForm(): void { $pageTitle='پیگیری سفارش';$flash=$_SESSION['_flash']??null;unset($_SESSION['_flash']);require dirname(__DIR__).'/views/orders/track.php'; }

    public function track(): void
    {
        Csrf::requireValid($this->post('_csrf',128));$this->rate('track-order',8,600);$code=mb_strtoupper($this->post('order_code',32));$mobile=$this->post('mobile',20);
        if(!preg_match('/^INO-[A-Z0-9-]+$/',$code)||!preg_match('/^09\d{9}$/',$mobile))$this->trackFail();$order=$this->orders->details($code,$mobile);RateLimiter::hit('track-order');if(!$order)$this->trackFail();$this->grant((int)$order['id']);header('Cache-Control: private, no-store');$pageTitle='جزئیات سفارش';require dirname(__DIR__).'/views/orders/show.php';
    }

    public function download(string $token): void
    {
        if(!preg_match('/^[a-f0-9]{64}$/',$token))$this->downloadDenied();$owned=$this->ownedOrderId();if($owned===null)$this->downloadDenied();$file=$this->orders->download($token,$owned);if(!$file)$this->downloadDenied();
        $storage=realpath((string)$this->config['app']['storage_path']);$path=realpath(rtrim((string)$this->config['app']['storage_path'],'/').'/'.$file['storage_path']);
        if($storage===false||$path===false||!str_starts_with($path,$storage.DIRECTORY_SEPARATOR)||!is_file($path)||!is_readable($path))$this->downloadDenied();
        if(!$this->orders->countDownload((int)$file['license_key_id']))$this->downloadDenied();
        $downloadName=basename((string)$file['original_name']);header('Content-Type: application/octet-stream');header('Content-Length: '.filesize($path));header("Content-Disposition: attachment; filename=product.zip; filename*=UTF-8''".rawurlencode($downloadName));header('X-Content-Type-Options: nosniff');header('Cache-Control: private, no-store');readfile($path);exit;
    }

    private function settings(): array
    {
        $statement=$this->db->prepare("SELECT setting_key,setting_value FROM settings WHERE setting_key IN ('zarinpal_merchant_id','zarinpal_sandbox')");$statement->execute();$values=[];foreach($statement->fetchAll() as $item)$values[$item['setting_key']]=$item['setting_value'];
        $merchant=trim((string)($values['zarinpal_merchant_id']??''));if($merchant==='')throw new RuntimeException('کلید زرین‌پال تنظیم نشده است.');return ['merchant_id'=>$merchant,'sandbox'=>($values['zarinpal_sandbox']??'1')==='1'];
    }

    private function grant(int $orderId): void { $_SESSION['order_access']=['order_id'=>$orderId,'expires_at'=>time()+3600]; }
    private function ownedOrderId(): ?int { $access=$_SESSION['order_access']??null;return is_array($access)&&($access['expires_at']??0)>=time()?(int)($access['order_id']??0):null; }
    private function success(array $order): never { header('Cache-Control: private, no-store');$pageTitle='پرداخت موفق';require dirname(__DIR__).'/views/orders/success.php';exit; }
    private function fail(string $message): never { $_SESSION['_flash']=['type'=>'error','message'=>$message];header('Location: '.base_url('/order/track'));exit; }
    private function trackFail(): never { $_SESSION['_flash']=['type'=>'error','message'=>'سفارشی با این کد و موبایل پیدا نشد.'];header('Location: '.base_url('/order/track'));exit; }
    private function downloadDenied(): never { http_response_code(403);exit('دسترسی به این فایل مجاز نیست یا سقف دانلود تمام شده است.'); }
    private function rate(string $key,int $max,int $seconds): void { if(RateLimiter::tooManyAttempts($key,$max,$seconds)){http_response_code(429);exit('تعداد درخواست‌ها بیش از حد مجاز است.');} }
    private function post(string $key,int $max): string { $value=$_POST[$key]??'';return is_string($value)?mb_substr(trim($value),0,$max):''; }
    private function postInt(string $key): int { $value=filter_input(INPUT_POST,$key,FILTER_VALIDATE_INT);return $value===false||$value===null?0:max(0,$value); }
    private function get(string $key,int $max): string { $value=filter_input(INPUT_GET,$key,FILTER_UNSAFE_RAW);return is_string($value)?mb_substr(trim($value),0,$max):''; }
}
