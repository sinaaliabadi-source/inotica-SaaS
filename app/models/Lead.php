<?php

declare(strict_types=1);

final class Lead
{
    public function __construct(private readonly PDO $db) {}

    public function create(array $data): void
    {
        $statement = $this->db->prepare("INSERT INTO leads (type,name,mobile,email,company,message,source,status,ip_hash) VALUES (:type,:name,:mobile,:email,:company,:message,:source,'new',:ip_hash)");
        $statement->execute($data);
    }
}
