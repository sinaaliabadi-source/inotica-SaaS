<?php

declare(strict_types=1);

final class Order
{
    public function __construct(private readonly PDO $db) {}

    public function create(int $productId,int $licenseId,string $package,array $customer): array
    {
        $prices=['file'=>'price_file','install'=>'price_install','custom'=>'price_custom'];if(!isset($prices[$package]))throw new InvalidArgumentException('بسته نامعتبر است.');$column=$prices[$package];
        $product=$this->db->prepare("SELECT p.id,p.title,p.{$column} package_price,l.id license_id,l.price_modifier FROM products p JOIN licenses l ON l.product_id=p.id AND l.is_active=1 WHERE p.id=:product_id AND p.status='published' AND l.id=:license_id LIMIT 1");
        $product->execute(['product_id'=>$productId,'license_id'=>$licenseId]);$item=$product->fetch();if(!$item)throw new InvalidArgumentException('محصول یا لایسنس معتبر نیست.');
        $total=(int)$item['package_price']+(int)$item['price_modifier'];$code='INO-'.date('ymd').'-'.strtoupper(bin2hex(random_bytes(4)));
        $this->db->beginTransaction();
        try {
            $order=$this->db->prepare("INSERT INTO orders (order_code,customer_name,customer_mobile,customer_email,subtotal,total_amount,status) VALUES (:code,:name,:mobile,:email,:subtotal,:total,'pending')");
            $order->execute(['code'=>$code,'name'=>$customer['name'],'mobile'=>$customer['mobile'],'email'=>$customer['email'],'subtotal'=>$total,'total'=>$total]);$orderId=(int)$this->db->lastInsertId();
            $orderItem=$this->db->prepare('INSERT INTO order_items (order_id,product_id,license_id,package_type,product_title,unit_price,quantity,total_price) VALUES (:order_id,:product_id,:license_id,:package,:title,:price,1,:total)');
            $orderItem->execute(['order_id'=>$orderId,'product_id'=>$productId,'license_id'=>$licenseId,'package'=>$package,'title'=>$item['title'],'price'=>$total,'total'=>$total]);$this->db->commit();
        } catch (Throwable $exception) {
            if($this->db->inTransaction())$this->db->rollBack();
            throw $exception;
        }
        return ['id'=>$orderId,'order_code'=>$code,'total_amount'=>$total,'customer_name'=>$customer['name'],'customer_mobile'=>$customer['mobile'],'customer_email'=>$customer['email']];
    }

    public function createPayment(int $orderId,int $amount,string $authority,array $request,array $response): void
    {
        $statement=$this->db->prepare("INSERT INTO payments (order_id,gateway,amount,authority,status,request_payload,response_payload) VALUES (:order_id,'zarinpal',:amount,:authority,'pending',:request,:response)");
        $statement->execute(['order_id'=>$orderId,'amount'=>$amount,'authority'=>$authority,'request'=>json_encode($request,JSON_UNESCAPED_UNICODE),'response'=>json_encode($response,JSON_UNESCAPED_UNICODE)]);
    }

    public function payment(string $authority): ?array
    {
        $statement=$this->db->prepare('SELECT p.*,o.order_code,o.customer_name,o.customer_mobile,o.customer_email,o.total_amount,o.status order_status FROM payments p JOIN orders o ON o.id=p.order_id WHERE p.authority=:authority LIMIT 1');$statement->execute(['authority'=>$authority]);return $statement->fetch()?:null;
    }

    public function markPaymentFailed(int $paymentId,array $response): void
    {
        $statement=$this->db->prepare("UPDATE payments SET status='failed',response_payload=:response WHERE id=:id AND status<>'verified'");$statement->execute(['response'=>json_encode($response,JSON_UNESCAPED_UNICODE),'id'=>$paymentId]);
    }

    public function completePayment(array $payment,string $refId,array $response): array
    {
        $this->db->beginTransaction();
        try {
            $lock=$this->db->prepare('SELECT status FROM payments WHERE id=:id FOR UPDATE');$lock->execute(['id'=>$payment['id']]);$status=$lock->fetchColumn();
            if($status!=='verified'){
                $update=$this->db->prepare("UPDATE payments SET status='verified',ref_id=:ref_id,response_payload=:response,verified_at=NOW() WHERE id=:id");$update->execute(['ref_id'=>$refId,'response'=>json_encode($response,JSON_UNESCAPED_UNICODE),'id'=>$payment['id']]);
                $order=$this->db->prepare("UPDATE orders SET status='paid',paid_at=NOW() WHERE id=:id AND status='pending'");$order->execute(['id'=>$payment['order_id']]);
                $items=$this->db->prepare('SELECT id FROM order_items WHERE order_id=:order_id');$items->execute(['order_id'=>$payment['order_id']]);
                $key=$this->db->prepare('INSERT IGNORE INTO license_keys (order_item_id,license_key,download_token,download_limit) VALUES (:item_id,:license_key,:token,5)');
                foreach($items->fetchAll() as $item)$key->execute(['item_id'=>$item['id'],'license_key'=>'LIC-'.strtoupper(bin2hex(random_bytes(16))),'token'=>bin2hex(random_bytes(32))]);
            }
            $this->db->commit();
        } catch (Throwable $exception) {
            if($this->db->inTransaction())$this->db->rollBack();
            throw $exception;
        }
        return $this->detailsById((int)$payment['order_id'])??[];
    }

    public function details(string $code,string $mobile): ?array
    {
        $statement=$this->db->prepare('SELECT id FROM orders WHERE order_code=:code AND customer_mobile=:mobile LIMIT 1');$statement->execute(['code'=>$code,'mobile'=>$mobile]);$id=$statement->fetchColumn();return $id?$this->detailsById((int)$id):null;
    }

    public function detailsById(int $id): ?array
    {
        $statement=$this->db->prepare('SELECT * FROM orders WHERE id=:id LIMIT 1');$statement->execute(['id'=>$id]);$order=$statement->fetch();if(!$order)return null;
        $items=$this->db->prepare('SELECT oi.*,lk.license_key,lk.download_token,lk.download_count,lk.download_limit FROM order_items oi LEFT JOIN license_keys lk ON lk.order_item_id=oi.id WHERE oi.order_id=:id');$items->execute(['id'=>$id]);$order['items']=$items->fetchAll();return $order;
    }

    public function download(string $token,int $ownedOrderId): ?array
    {
        $statement=$this->db->prepare("SELECT lk.id license_key_id,lk.download_count,lk.download_limit,o.id order_id,pf.storage_path,pf.original_name,pf.mime_type,pf.file_size FROM license_keys lk JOIN order_items oi ON oi.id=lk.order_item_id JOIN orders o ON o.id=oi.order_id JOIN product_files pf ON pf.id=(SELECT pf2.id FROM product_files pf2 WHERE pf2.product_id=oi.product_id AND pf2.is_active=1 ORDER BY pf2.created_at DESC LIMIT 1) WHERE lk.download_token=:token AND o.id=:order_id AND o.status IN ('paid','delivered') LIMIT 1");
        $statement->execute(['token'=>$token,'order_id'=>$ownedOrderId]);$file=$statement->fetch();if(!$file||(int)$file['download_count']>=(int)$file['download_limit'])return null;return $file;
    }

    public function countDownload(int $licenseKeyId): bool
    {
        $statement=$this->db->prepare('UPDATE license_keys SET download_count=download_count+1 WHERE id=:id AND download_count<download_limit');$statement->execute(['id'=>$licenseKeyId]);return $statement->rowCount()===1;
    }
}
