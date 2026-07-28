<?php

declare(strict_types=1);

final class ZarinpalGateway
{
    private string $apiBase;
    private string $payBase;

    public function __construct(private readonly string $merchantId, bool $sandbox)
    {
        $this->apiBase=$sandbox?'https://sandbox.zarinpal.com/pg/v4/payment':'https://api.zarinpal.com/pg/v4/payment';
        $this->payBase=$sandbox?'https://sandbox.zarinpal.com/pg/StartPay/':'https://www.zarinpal.com/pg/StartPay/';
    }

    public function request(int $amountRial, string $callbackUrl, string $description, string $mobile, string $email): array
    {
        return $this->post('/request.json',['merchant_id'=>$this->merchantId,'amount'=>$amountRial,'callback_url'=>$callbackUrl,'description'=>$description,'metadata'=>['mobile'=>$mobile,'email'=>$email]]);
    }

    public function verify(int $amountRial, string $authority): array
    {
        return $this->post('/verify.json',['merchant_id'=>$this->merchantId,'amount'=>$amountRial,'authority'=>$authority]);
    }

    public function paymentUrl(string $authority): string { return $this->payBase.rawurlencode($authority); }

    private function post(string $path, array $payload): array
    {
        if(!function_exists('curl_init'))throw new RuntimeException('افزونه cURL روی هاست فعال نیست.');
        $curl=curl_init($this->apiBase.$path);$json=json_encode($payload,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
        curl_setopt_array($curl,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>$json,CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>10,CURLOPT_TIMEOUT=>30,CURLOPT_HTTPHEADER=>['Accept: application/json','Content-Type: application/json','Content-Length: '.strlen($json)],CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2]);
        $body=curl_exec($curl);$status=(int)curl_getinfo($curl,CURLINFO_RESPONSE_CODE);$error=curl_error($curl);curl_close($curl);
        if(!is_string($body)||$body===''||$status<200||$status>=300)throw new RuntimeException('ارتباط با زرین‌پال ناموفق بود'.($error!==''?': '.$error:''));
        $response=json_decode($body,true,512,JSON_THROW_ON_ERROR);if(!is_array($response))throw new RuntimeException('پاسخ زرین‌پال معتبر نیست.');return $response;
    }
}
