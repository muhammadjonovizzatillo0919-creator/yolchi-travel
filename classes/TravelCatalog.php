<?php
/**
 * TravelCatalog modeli — Xizmatlar, manzillar, paketlar va maslahatlarni o'qish
 */

class TravelCatalog
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function getServices(): array
    {
        $stmt = $this->pdo->query("SELECT id, title, short_desc, full_desc FROM services ORDER BY id ASC");
        return $stmt->fetchAll();
    }

    public function getDestinations(string $category = 'all', string $search = ''): array
    {
        $sql = "SELECT id, name, category, short_desc, full_desc, days, price, image_path FROM destinations WHERE 1=1";
        $params = [];

        if ($category === 'tarixiy' || $category === 'tabiat') {
            $sql .= " AND category = ?";
            $params[] = $category;
        }

        $search = trim($search);
        if ($search !== '') {
            $sql .= " AND (name LIKE ? OR short_desc LIKE ?)";
            $like = '%' . $search . '%';
            $params[] = $like;
            $params[] = $like;
        }

        $sql .= " ORDER BY id ASC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public function getPackages(): array
    {
        $stmt = $this->pdo->query("SELECT id, name, title, price, description, features FROM packages ORDER BY price ASC");
        return $stmt->fetchAll();
    }

    public function getAdviceList(): array
    {
        $stmt = $this->pdo->query("SELECT id, topic_key, title, content FROM advice ORDER BY id ASC");
        return $stmt->fetchAll();
    }

    public function findDestinationById(int $id): ?array
    {
        $stmt = $this->pdo->prepare("SELECT id, name FROM destinations WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findPackageById(int $id): ?array
    {
        $stmt = $this->pdo->prepare("SELECT id, name, price FROM packages WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findServiceById(int $id): ?array
    {
        $stmt = $this->pdo->prepare("SELECT id, title FROM services WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }
}
