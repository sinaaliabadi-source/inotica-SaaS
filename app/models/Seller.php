<?php

declare(strict_types=1);

final class Seller
{
    public function __construct(private readonly PDO $db) {}

    public function findBySlug(string $slug): ?array
    {
        $statement = $this->db->prepare('SELECT s.* FROM sellers s WHERE s.slug=:slug LIMIT 1');
        $statement->execute(['slug'=>$slug]);
        $seller = $statement->fetch();
        if (!$seller) return null;
        $products = $this->db->prepare("SELECT p.*, c.name AS category_name, s.brand_name, s.slug AS seller_slug, s.rating AS seller_rating FROM products p JOIN categories c ON c.id=p.category_id JOIN sellers s ON s.id=p.seller_id WHERE p.seller_id=:id AND p.status='published' ORDER BY p.published_at DESC");
        $products->execute(['id'=>$seller['id']]);
        $seller['products'] = $products->fetchAll();
        $reviews = $this->db->prepare("SELECT r.*, u.name, p.title AS product_title FROM reviews r LEFT JOIN users u ON u.id=r.user_id JOIN products p ON p.id=r.product_id WHERE p.seller_id=:id AND r.status='approved' AND r.is_verified_purchase=1 ORDER BY r.created_at DESC LIMIT 10");
        $reviews->execute(['id'=>$seller['id']]);
        $seller['reviews'] = $reviews->fetchAll();
        return $seller;
    }
}
