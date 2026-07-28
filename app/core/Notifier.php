<?php

declare(strict_types=1);

final class Notifier
{
    public function __construct(private readonly string $storagePath) {}

    public function orderPaid(array $order): void
    {
        $line=json_encode(['time'=>date(DATE_ATOM),'event'=>'order_paid','order_code'=>(string)$order['order_code'],'mobile'=>(string)$order['customer_mobile'],'email'=>(string)$order['customer_email']],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
        $directory=rtrim($this->storagePath,'/').'/logs';if(!is_dir($directory)&&!mkdir($directory,0750,true)&&!is_dir($directory))return;
        file_put_contents($directory.'/notifications.log',$line.PHP_EOL,FILE_APPEND|LOCK_EX);
    }
}
