<?php
/**
 * TravelCatalog modeli — Xizmatlar, manzillar, paketlar va maslahatlar CRUD amallari
 */

class TravelCatalog
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    // =========================================
    // XIZMATLAR (Services)
    // =========================================
    public function getServices(): array
    {
        $stmt = $this->pdo->query("SELECT id, title, price, short_desc, full_desc FROM services ORDER BY id ASC");
        return $stmt->fetchAll();
    }

    public function findServiceById(int $id): ?array
    {
        $stmt = $this->pdo->prepare("SELECT id, title, price, short_desc, full_desc FROM services WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function createService(string $title, int $price, string $shortDesc, string $fullDesc): int
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO services (title, price, short_desc, full_desc) VALUES (?, ?, ?, ?)"
        );
        $stmt->execute([$title, $price, $shortDesc, $fullDesc]);
        return (int) $this->pdo->lastInsertId();
    }

    public function updateService(int $id, string $title, int $price, string $shortDesc, string $fullDesc): bool
    {
        $stmt = $this->pdo->prepare(
            "UPDATE services SET title = ?, price = ?, short_desc = ?, full_desc = ? WHERE id = ?"
        );
        $stmt->execute([$title, $price, $shortDesc, $fullDesc, $id]);
        return true;
    }

    public function deleteService(int $id): bool
    {
        $stmt = $this->pdo->prepare("DELETE FROM services WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->rowCount() > 0;
    }

    // =========================================
    // MANZILLAR (Destinations)
    // =========================================
    public function getDestinations(string $category = 'all', string $search = ''): array
    {
        $sql = "SELECT id, name, category, short_desc, full_desc, days, price, max_seats, image_path FROM destinations WHERE 1=1";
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

    public function findDestinationById(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            "SELECT id, name, category, short_desc, full_desc, days, price, max_seats, image_path FROM destinations WHERE id = ?"
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function createDestination(
        string $name,
        string $category,
        string $shortDesc,
        string $fullDesc,
        string $days,
        int $price,
        int $maxSeats,
        string $imagePath
    ): int {
        $stmt = $this->pdo->prepare("
            INSERT INTO destinations (name, category, short_desc, full_desc, days, price, max_seats, image_path)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$name, $category, $shortDesc, $fullDesc, $days, $price, $maxSeats, $imagePath]);
        return (int) $this->pdo->lastInsertId();
    }

    public function updateDestination(
        int $id,
        string $name,
        string $category,
        string $shortDesc,
        string $fullDesc,
        string $days,
        int $price,
        int $maxSeats,
        string $imagePath
    ): bool {
        $stmt = $this->pdo->prepare("
            UPDATE destinations
            SET name = ?, category = ?, short_desc = ?, full_desc = ?, days = ?, price = ?, max_seats = ?, image_path = ?
            WHERE id = ?
        ");
        $stmt->execute([$name, $category, $shortDesc, $fullDesc, $days, $price, $maxSeats, $imagePath, $id]);
        return true;
    }

    public function deleteDestination(int $id): bool
    {
        $stmt = $this->pdo->prepare("DELETE FROM destinations WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->rowCount() > 0;
    }

    // =========================================
    // PAKETLAR (Packages)
    // =========================================
    public function getPackages(): array
    {
        $stmt = $this->pdo->query("SELECT id, name, title, price, description, features FROM packages ORDER BY price ASC");
        return $stmt->fetchAll();
    }

    public function findPackageById(int $id): ?array
    {
        $stmt = $this->pdo->prepare("SELECT id, name, title, price, description, features FROM packages WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function createPackage(string $name, string $title, int $price, string $description, string $features): int
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO packages (name, title, price, description, features) VALUES (?, ?, ?, ?, ?)"
        );
        $stmt->execute([$name, $title, $price, $description, $features]);
        return (int) $this->pdo->lastInsertId();
    }

    public function updatePackage(int $id, string $name, string $title, int $price, string $description, string $features): bool
    {
        $stmt = $this->pdo->prepare(
            "UPDATE packages SET name = ?, title = ?, price = ?, description = ?, features = ? WHERE id = ?"
        );
        $stmt->execute([$name, $title, $price, $description, $features, $id]);
        return true;
    }

    public function deletePackage(int $id): bool
    {
        $stmt = $this->pdo->prepare("DELETE FROM packages WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->rowCount() > 0;
    }

    // =========================================
    // MASLAHATLAR (Advice)
    // =========================================
    public function getAdviceList(): array
    {
        $stmt = $this->pdo->query("SELECT id, topic_key, title, content FROM advice ORDER BY id ASC");
        return $stmt->fetchAll();
    }
}
