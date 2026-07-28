<?php

declare(strict_types=1);

final class AdminRepository
{
    public function __construct(private readonly PDO $db) {}

    public function dashboard(): array
    {
        $sql = "SELECT
            (SELECT COUNT(*) FROM orders) orders_count,
            (SELECT COUNT(*) FROM leads WHERE status='new') leads_count,
            (SELECT COUNT(*) FROM needs WHERE status='open') open_needs_count,
            (SELECT COUNT(*) FROM products WHERE status='pending') pending_products_count";
        return $this->one($sql);
    }

    public function products(): array
    {
        return $this->all('SELECT p.id,p.title,p.slug,p.price_file,p.evaluation_level,p.status,p.updated_at,c.name category_name,s.brand_name FROM products p JOIN categories c ON c.id=p.category_id JOIN sellers s ON s.id=p.seller_id ORDER BY p.updated_at DESC');
    }

    public function product(int $id): ?array
    {
        $statement=$this->db->prepare('SELECT * FROM products WHERE id=:id LIMIT 1'); $statement->execute(['id'=>$id]);
        $item=$statement->fetch(); return $item ?: null;
    }

    public function productOptions(): array
    {
        return ['categories'=>$this->all('SELECT id,name FROM categories WHERE is_active=1 ORDER BY name'),'sellers'=>$this->all('SELECT id,brand_name FROM sellers ORDER BY brand_name')];
    }

    public function saveProduct(array $data, ?int $id): int
    {
        if ($id === null) {
            $sql="INSERT INTO products (seller_id,category_id,title,slug,short_description,description,price_file,price_install,price_custom,evaluation_level,status,deployment_type,featured,published_at) VALUES (:seller_id,:category_id,:title,:slug,:short_description,:description,:price_file,:price_install,:price_custom,:evaluation_level,:status,:deployment_type,:featured,IF(:status_date='published',NOW(),NULL))";
        } else {
            $sql="UPDATE products SET seller_id=:seller_id,category_id=:category_id,title=:title,slug=:slug,short_description=:short_description,description=:description,price_file=:price_file,price_install=:price_install,price_custom=:price_custom,evaluation_level=:evaluation_level,status=:status,deployment_type=:deployment_type,featured=:featured,published_at=IF(:status_date='published',COALESCE(published_at,NOW()),published_at) WHERE id=:id";
            $data['id']=$id;
        }
        $data['status_date']=$data['status'];
        $statement=$this->db->prepare($sql); $statement->execute($data);
        return $id ?? (int)$this->db->lastInsertId();
    }

    public function archiveProduct(int $id): void
    {
        $statement=$this->db->prepare("UPDATE products SET status='archived' WHERE id=:id"); $statement->execute(['id'=>$id]);
    }

    public function saveProductFile(int $productId, array $file): void
    {
        $statement=$this->db->prepare('INSERT INTO product_files (product_id,original_name,storage_path,mime_type,file_size,version,checksum_sha256,is_active) VALUES (:product_id,:original_name,:storage_path,:mime_type,:file_size,:version,:checksum,1)');
        $statement->execute(['product_id'=>$productId]+$file);
    }

    public function productFiles(int $productId): array
    {
        $statement=$this->db->prepare('SELECT id,original_name,mime_type,file_size,version,checksum_sha256,created_at FROM product_files WHERE product_id=:id AND is_active=1 ORDER BY created_at DESC');
        $statement->execute(['id'=>$productId]);
        return $statement->fetchAll();
    }

    public function saveEvaluation(int $productId, array $data, int $adminId): void
    {
        $sql="INSERT INTO evaluation_reports (product_id,security_status,installation_status,database_status,documentation_status,security_notes,installation_notes,database_notes,documentation_notes,evaluator_user_id)
            VALUES (:product_id,:security_status,:installation_status,:database_status,:documentation_status,:security_notes,:installation_notes,:database_notes,:documentation_notes,:admin_id)
            ON DUPLICATE KEY UPDATE security_status=VALUES(security_status),installation_status=VALUES(installation_status),database_status=VALUES(database_status),documentation_status=VALUES(documentation_status),security_notes=VALUES(security_notes),installation_notes=VALUES(installation_notes),database_notes=VALUES(database_notes),documentation_notes=VALUES(documentation_notes),evaluator_user_id=VALUES(evaluator_user_id)";
        $statement=$this->db->prepare($sql); $statement->execute(['product_id'=>$productId,'admin_id'=>$adminId]+$data);
    }

    public function evaluation(int $productId): ?array
    {
        $statement=$this->db->prepare('SELECT * FROM evaluation_reports WHERE product_id=:id'); $statement->execute(['id'=>$productId]); return $statement->fetch() ?: null;
    }

    public function sellers(): array { return $this->all('SELECT s.*,u.name,u.email,u.mobile,u.status user_status FROM sellers s JOIN users u ON u.id=s.user_id ORDER BY s.created_at DESC'); }
    public function setSellerVerification(int $id, bool $verified): void { $statement=$this->db->prepare('UPDATE sellers SET verified_at='.($verified?'NOW()':'NULL').' WHERE id=:id');$statement->execute(['id'=>$id]); }
    public function orders(): array { return $this->all('SELECT o.*,p.gateway,p.authority,p.ref_id,p.status payment_status FROM orders o LEFT JOIN payments p ON p.id=(SELECT MAX(p2.id) FROM payments p2 WHERE p2.order_id=o.id) ORDER BY o.created_at DESC'); }
    public function needs(): array { return $this->all('SELECT n.*,(SELECT COUNT(*) FROM need_proposals np WHERE np.need_id=n.id) proposals_count FROM needs n ORDER BY n.created_at DESC'); }
    public function proposals(int $needId): array { $s=$this->db->prepare('SELECT np.*,s.brand_name FROM need_proposals np JOIN sellers s ON s.id=np.seller_id WHERE np.need_id=:id ORDER BY np.created_at DESC');$s->execute(['id'=>$needId]);return $s->fetchAll(); }
    public function leads(): array { return $this->all('SELECT * FROM leads ORDER BY created_at DESC'); }
    public function reviews(): array { return $this->all('SELECT r.*,p.title product_title,u.name user_name FROM reviews r JOIN products p ON p.id=r.product_id LEFT JOIN users u ON u.id=r.user_id ORDER BY r.created_at DESC'); }
    public function tickets(): array { return $this->all('SELECT t.*,p.title product_title,s.brand_name,(SELECT COUNT(*) FROM ticket_messages tm WHERE tm.ticket_id=t.id) messages_count FROM tickets t LEFT JOIN products p ON p.id=t.product_id LEFT JOIN sellers s ON s.id=t.seller_id ORDER BY t.updated_at DESC'); }
    public function ticket(int $id): ?array { $s=$this->db->prepare('SELECT t.*,p.title product_title,s.brand_name FROM tickets t LEFT JOIN products p ON p.id=t.product_id LEFT JOIN sellers s ON s.id=t.seller_id WHERE t.id=:id');$s->execute(['id'=>$id]);$t=$s->fetch();if(!$t)return null;$m=$this->db->prepare('SELECT tm.*,u.name FROM ticket_messages tm LEFT JOIN users u ON u.id=tm.sender_user_id WHERE tm.ticket_id=:id ORDER BY tm.created_at');$m->execute(['id'=>$id]);$t['messages']=$m->fetchAll();return $t; }

    public function updateStatus(string $table, int $id, string $status): void
    {
        $allowed=['orders'=>['pending','paid','delivered','cancelled','refunded'],'needs'=>['open','reviewing','building','closed'],'need_proposals'=>['pending','accepted','rejected','withdrawn'],'leads'=>['new','contacted','qualified','closed'],'reviews'=>['pending','approved','rejected'],'tickets'=>['open','answered','closed'],'users'=>['active','inactive','blocked']];
        if (!isset($allowed[$table]) || !in_array($status,$allowed[$table],true)) throw new InvalidArgumentException('وضعیت نامعتبر است.');
        $statement=$this->db->prepare("UPDATE {$table} SET status=:status WHERE id=:id"); $statement->execute(['status'=>$status,'id'=>$id]);
    }

    public function replyTicket(int $ticketId, int $adminId, string $message): void
    {
        $this->db->beginTransaction();
        $s=$this->db->prepare("INSERT INTO ticket_messages (ticket_id,sender_user_id,sender_type,message) SELECT id,:admin_id,'admin',:message FROM tickets WHERE id=:id");$s->execute(['admin_id'=>$adminId,'message'=>$message,'id'=>$ticketId]);
        $u=$this->db->prepare("UPDATE tickets SET status='answered' WHERE id=:id");$u->execute(['id'=>$ticketId]);$this->db->commit();
    }

    public function settings(): array { return $this->all('SELECT setting_key,setting_value,is_secret FROM settings ORDER BY setting_key'); }
    private function all(string $sql): array { $statement=$this->db->prepare($sql);$statement->execute();return $statement->fetchAll(); }
    private function one(string $sql): array { $statement=$this->db->prepare($sql);$statement->execute();return $statement->fetch() ?: []; }

    public function saveSettings(array $values): void
    {
        $allowed=['site_phone','home_manifesto','consultation_text','zarinpal_merchant_id','zarinpal_sandbox'];
        $statement=$this->db->prepare('INSERT INTO settings (setting_key,setting_value,is_secret) VALUES (:key,:value,:secret) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value),is_secret=VALUES(is_secret)');
        foreach($values as $key=>$value){ if(!in_array($key,$allowed,true)||($key==='zarinpal_merchant_id'&&$value===''))continue;$statement->execute(['key'=>$key,'value'=>$value,'secret'=>$key==='zarinpal_merchant_id'?1:0]); }
    }
}
