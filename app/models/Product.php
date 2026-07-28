<?php

declare(strict_types=1);

final class Product
{
    public function __construct(private readonly PDO $db)
    {
    }

    public function featured(int $limit = 6): array
    {
        $statement = $this->db->prepare("SELECT p.*, c.name AS category_name, s.brand_name, s.slug AS seller_slug, s.rating AS seller_rating
            FROM products p JOIN categories c ON c.id=p.category_id JOIN sellers s ON s.id=p.seller_id
            WHERE p.status='published' AND p.featured=1 ORDER BY p.published_at DESC LIMIT :limit");
        $statement->bindValue('limit', $limit, PDO::PARAM_INT);
        $statement->execute();
        return $statement->fetchAll();
    }

    public function paginate(array $filters, int $page, int $perPage = 9): array
    {
        $where = ["p.status='published'"];
        $params = [];
        if (($filters['q'] ?? '') !== '') {
            $where[] = '(p.title LIKE :query_title OR p.short_description LIKE :query_description)';
            $params['query_title'] = '%' . $filters['q'] . '%';
            $params['query_description'] = '%' . $filters['q'] . '%';
        }
        if (($filters['category'] ?? '') !== '') {
            $where[] = 'c.slug=:category';
            $params['category'] = $filters['category'];
        }
        if (($filters['evaluation'] ?? '') !== '') {
            $where[] = 'p.evaluation_level=:evaluation';
            $params['evaluation'] = $filters['evaluation'];
        }
        if (($filters['deployment'] ?? '') !== '') {
            $where[] = '(p.deployment_type=:deployment OR p.deployment_type=\'all\')';
            $params['deployment'] = $filters['deployment'];
        }
        if (($filters['license'] ?? '') !== '') {
            $where[] = 'EXISTS (SELECT 1 FROM licenses lx WHERE lx.product_id=p.id AND lx.type=:license AND lx.is_active=1)';
            $params['license'] = $filters['license'];
        }
        if (($filters['min_price'] ?? '') !== '') {
            $where[] = 'p.price_file>=:min_price';
            $params['min_price'] = (int) $filters['min_price'];
        }
        if (($filters['max_price'] ?? '') !== '') {
            $where[] = 'p.price_file<=:max_price';
            $params['max_price'] = (int) $filters['max_price'];
        }
        $orders = ['newest'=>'p.published_at DESC', 'price_asc'=>'p.price_file ASC', 'price_desc'=>'p.price_file DESC', 'popular'=>'p.views_count DESC'];
        $order = $orders[$filters['sort'] ?? 'newest'] ?? $orders['newest'];
        $condition = implode(' AND ', $where);
        $count = $this->db->prepare("SELECT COUNT(*) FROM products p JOIN categories c ON c.id=p.category_id WHERE {$condition}");
        $count->execute($params);
        $total = (int) $count->fetchColumn();
        $offset = max(0, ($page - 1) * $perPage);
        $statement = $this->db->prepare("SELECT p.*, c.name AS category_name, s.brand_name, s.slug AS seller_slug, s.rating AS seller_rating
            FROM products p JOIN categories c ON c.id=p.category_id JOIN sellers s ON s.id=p.seller_id
            WHERE {$condition} ORDER BY {$order} LIMIT :limit OFFSET :offset");
        foreach ($params as $key => $value) {
            $statement->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $statement->bindValue('limit', $perPage, PDO::PARAM_INT);
        $statement->bindValue('offset', $offset, PDO::PARAM_INT);
        $statement->execute();
        return ['items'=>$statement->fetchAll(), 'total'=>$total, 'pages'=>(int) max(1, ceil($total / $perPage)), 'page'=>$page];
    }

    public function findBySlug(string $slug): ?array
    {
        $statement = $this->db->prepare("SELECT p.*, c.name AS category_name, s.id AS seller_id, s.brand_name, s.slug AS seller_slug, s.bio AS seller_bio,
            s.logo_path AS seller_logo, s.rating AS seller_rating, s.sales_count, s.products_count
            FROM products p JOIN categories c ON c.id=p.category_id JOIN sellers s ON s.id=p.seller_id
            WHERE p.slug=:slug AND p.status='published' LIMIT 1");
        $statement->execute(['slug'=>$slug]);
        $product = $statement->fetch();
        if (!$product) return null;
        $product['licenses'] = $this->related('SELECT * FROM licenses WHERE product_id=:id AND is_active=1 ORDER BY price_modifier', $product['id']);
        $product['evaluation'] = $this->relatedOne('SELECT * FROM evaluation_reports WHERE product_id=:id LIMIT 1', $product['id']);
        $product['reviews'] = $this->related("SELECT r.*, u.name FROM reviews r LEFT JOIN users u ON u.id=r.user_id WHERE r.product_id=:id AND r.status='approved' AND r.is_verified_purchase=1 ORDER BY r.created_at DESC", $product['id']);
        $update = $this->db->prepare('UPDATE products SET views_count=views_count+1 WHERE id=:id');
        $update->execute(['id'=>$product['id']]);
        return $product;
    }

    public function categories(): array
    {
        $statement = $this->db->prepare('SELECT name,slug FROM categories WHERE is_active=1 ORDER BY sort_order,name');
        $statement->execute();
        return $statement->fetchAll();
    }

    private function related(string $sql, int|string $id): array
    {
        $statement = $this->db->prepare($sql); $statement->execute(['id'=>$id]); return $statement->fetchAll();
    }

    private function relatedOne(string $sql, int|string $id): ?array
    {
        $items = $this->related($sql, $id); return $items[0] ?? null;
    }
}
