<?php

declare(strict_types=1);

final class Need
{
    public function __construct(private readonly PDO $db) {}

    public function all(string $status = '', string $business = ''): array
    {
        $where = ["published_at IS NOT NULL"];
        $params = [];
        if ($status !== '') { $where[]='status=:status'; $params['status']=$status; }
        if ($business !== '') { $where[]='business_type LIKE :business'; $params['business']='%'.$business.'%'; }
        $statement = $this->db->prepare('SELECT * FROM needs WHERE '.implode(' AND ', $where).' ORDER BY created_at DESC');
        $statement->execute($params); return $statement->fetchAll();
    }

    public function create(array $data): void
    {
        $statement = $this->db->prepare("INSERT INTO needs (title,business_type,description,budget_min,budget_max,contact_name,contact_mobile,status,published_at) VALUES (:title,:business_type,:description,:budget_min,:budget_max,:contact_name,:contact_mobile,'open',NOW())");
        $statement->execute($data);
    }

    public function propose(int $needId, int $sellerId, int $amount, int $days, string $message): void
    {
        $statement = $this->db->prepare("INSERT INTO need_proposals (need_id,seller_id,proposed_amount,delivery_days,message,status)
            SELECT id,:seller_id,:amount,:days,:message,'pending' FROM needs WHERE id=:need_id AND status IN ('open','reviewing')
            ON DUPLICATE KEY UPDATE proposed_amount=VALUES(proposed_amount),delivery_days=VALUES(delivery_days),message=VALUES(message),status='pending'");
        $statement->execute(['seller_id'=>$sellerId,'amount'=>$amount,'days'=>$days,'message'=>$message,'need_id'=>$needId]);
    }
}
