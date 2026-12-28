<?php
/**
 * Database klassi — MySQL/MariaDB ga PDO orqali ulanish, jadvallarni tayyorlash va yangilash
 */

class Database
{
    private ?PDO $pdo = null;

    /**
     * PDO ulanishini qaytaradi (kerak bo'lsa bazani avtomatik yaratadi).
     */
    public function getConnection(): PDO
    {
        if ($this->pdo !== null) {
            return $this->pdo;
        }

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        try {
            $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
            $this->pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            if (strpos($e->getMessage(), '1049') !== false) {
                $serverDsn = 'mysql:host=' . DB_HOST . ';charset=' . DB_CHARSET;
                $tempPdo = new PDO($serverDsn, DB_USER, DB_PASS, $options);
                $tempPdo->exec(
                    'CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci'
                );
                $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
                $this->pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
            } else {
                throw $e;
            }
        }

        $this->initializeSchemaIfNeeded($this->pdo);

        return $this->pdo;
    }

    /**
     * Jadvallar mavjud bo'lmasa yaratadi, eski bazalarni yangi ustunlar bilan moslashtiradi.
     */
    private function initializeSchemaIfNeeded(PDO $pdo): void
    {
        $tableCheck = $pdo->query("SHOW TABLES LIKE 'services'")->fetch();
        if (!$tableCheck) {
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS services (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    title VARCHAR(150) NOT NULL,
                    price INT NOT NULL DEFAULT 0,
                    short_desc VARCHAR(255) NOT NULL,
                    full_desc TEXT NOT NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

                CREATE TABLE IF NOT EXISTS destinations (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    name VARCHAR(120) NOT NULL,
                    category ENUM('tarixiy', 'tabiat') NOT NULL DEFAULT 'tarixiy',
                    short_desc VARCHAR(255) NOT NULL,
                    full_desc TEXT NOT NULL,
                    days VARCHAR(50) NOT NULL,
                    price INT NOT NULL,
                    max_seats INT NOT NULL DEFAULT 20,
                    image_path VARCHAR(255) NOT NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

                CREATE TABLE IF NOT EXISTS packages (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    name VARCHAR(100) NOT NULL,
                    title VARCHAR(150) NOT NULL,
                    price INT NOT NULL,
                    description VARCHAR(255) NOT NULL,
                    features TEXT NOT NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

                CREATE TABLE IF NOT EXISTS advice (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    topic_key VARCHAR(50) NOT NULL UNIQUE,
                    title VARCHAR(150) NOT NULL,
                    content TEXT NOT NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

                CREATE TABLE IF NOT EXISTS bookings (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    full_name VARCHAR(150) NOT NULL,
                    phone VARCHAR(50) NOT NULL,
                    destination_id INT NOT NULL,
                    package_id INT NOT NULL,
                    service_id INT NOT NULL,
                    travel_date DATE NOT NULL,
                    people_count INT NOT NULL DEFAULT 1,
                    total_price INT NOT NULL,
                    notes TEXT NULL,
                    status ENUM('Yangi', 'Tasdiqlandi', 'Bekor qilindi') NOT NULL DEFAULT 'Yangi',
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    CONSTRAINT fk_booking_destination FOREIGN KEY (destination_id) REFERENCES destinations(id) ON DELETE RESTRICT,
                    CONSTRAINT fk_booking_package FOREIGN KEY (package_id) REFERENCES packages(id) ON DELETE RESTRICT,
                    CONSTRAINT fk_booking_service FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE RESTRICT
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

                CREATE TABLE IF NOT EXISTS admins (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    username VARCHAR(80) NOT NULL UNIQUE,
                    password_hash VARCHAR(255) NOT NULL,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            ");

            $this->seedInitialData($pdo);
        }

        $this->ensureColumnsAndTables($pdo);

        $adminsTable = $pdo->query("SHOW TABLES LIKE 'admins'")->fetch();
        if ($adminsTable) {
            $adminCount = (int) $pdo->query("SELECT COUNT(*) FROM admins")->fetchColumn();
            if ($adminCount === 0) {
                $stmt = $pdo->prepare("INSERT INTO admins (username, password_hash) VALUES (?, ?)");
                $stmt->execute(['admin', password_hash('admin123', PASSWORD_DEFAULT)]);
            }
        }
    }

    /**
     * Avvaldan mavjud bazaga yangi ustunlar va jadvallarni xavfsiz qo'shadi.
     */
    private function ensureColumnsAndTables(PDO $pdo): void
    {
        if (!$this->columnExists($pdo, 'services', 'price')) {
            $pdo->exec("ALTER TABLE services ADD COLUMN price INT NOT NULL DEFAULT 100000 AFTER title");
            $defaultPrices = [
                'Sayohat tashkil qilish' => 100000,
                'Mehmonxona band qilish' => 150000,
                'Transport xizmatlari'   => 200000,
                'Gid xizmatlari'         => 120000,
            ];
            $upd = $pdo->prepare("UPDATE services SET price = ? WHERE title = ?");
            foreach ($defaultPrices as $title => $price) {
                $upd->execute([$price, $title]);
            }
        }

        if (!$this->columnExists($pdo, 'destinations', 'max_seats')) {
            $pdo->exec("ALTER TABLE destinations ADD COLUMN max_seats INT NOT NULL DEFAULT 20 AFTER price");
        }

        if (!$this->columnExists($pdo, 'bookings', 'travel_date')) {
            $pdo->exec("ALTER TABLE bookings ADD COLUMN travel_date DATE NULL AFTER service_id");
            $pdo->exec("UPDATE bookings SET travel_date = DATE(created_at) WHERE travel_date IS NULL");
            $pdo->exec("ALTER TABLE bookings MODIFY COLUMN travel_date DATE NOT NULL");
        }

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS login_attempts (
                id INT AUTO_INCREMENT PRIMARY KEY,
                ip_address VARCHAR(45) NOT NULL UNIQUE,
                attempts INT NOT NULL DEFAULT 0,
                locked_until DATETIME NULL,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
    }

    private function columnExists(PDO $pdo, string $table, string $column): bool
    {
        $stmt = $pdo->prepare(
            "SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?"
        );
        $stmt->execute([DB_NAME, $table, $column]);
        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * Boshlang'ich ma'lumotlarni jadvallarga kiritadi.
     */
    private function seedInitialData(PDO $pdo): void
    {
        $serviceStmt = $pdo->prepare("INSERT INTO services (title, price, short_desc, full_desc) VALUES (?, ?, ?, ?)");
        $services = [
            ['Sayohat tashkil qilish', 100000, "O'zbekistonning turli hududlariga guruhli va individual sayohatlar.", "Tayyor marshrutlar, oilaviy turlar va jamoaviy sayohat dasturlari tuzib beriladi."],
            ['Mehmonxona band qilish', 150000, "Sayohatchilar uchun mehmonxona, dam olish maskanlari va oromgohlar.", "Shahar markazidagi milliy mehmonxonalar va tog' bag'ridagi qulay dachalarni oldindan band qilamiz."],
            ['Transport xizmatlari', 200000, "Sayohat uchun avtobus, avtomobil va boshqa transport xizmatlari.", "Konditsionerli mikroavtobuslar, yengil mashinalar va vokzal/aeroportdan kutib olish xizmati mavjud."],
            ['Gid xizmatlari', 120000, "Tarixiy obidalar va diqqatga sazovor joylar bilan tanishtirish.", "Tajribali mahalliy gidlar har bir obida tarixi va qiziqarli rivoyatlarni so'zlab beradi."],
        ];
        foreach ($services as $row) {
            $serviceStmt->execute($row);
        }

        $destStmt = $pdo->prepare(
            "INSERT INTO destinations (name, category, short_desc, full_desc, days, price, max_seats, image_path) VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $destinations = [
            ['Samarqand', 'tarixiy', 'Registon maydoni, Shohi Zinda va tarixiy obidalar.', "Registon maydoni, Shohi Zinda majmuasi, Amir Temur maqbarasi va Bibixonim masjidi bo'ylab ekskursiya.", '3 kun', 1500000, 20, 'images/samarqand.jpg'],
            ['Buxoro', 'tarixiy', "Ark qal'asi, Minorai Kalon va qadimiy shahar.", "Ark qal'asi, Minorai Kalon, Labi Hovuz majmuasi va qadimiy savdo gumbazlari bo'ylab sayohat.", '3 kun', 1400000, 20, 'images/buxoro.jpg'],
            ['Xiva', 'tarixiy', "Ichan qal'a va qadimiy me'moriy yodgorliklar.", "Ichan qal'a muzey-qo'riqxonasi, Kalta Minor, Tosh Hovli saroyi va Xorazm milliy taomlari.", '2 kun', 1600000, 15, 'images/xiva.jpg'],
            ['Andijon', 'tarixiy', "Bobur merosi, tarixiy maskanlar va go'zal Farg'ona vodiysi.", "Bobur bog'i, Jome me'moriy majmuasi, Farg'ona vodiysining hunarmandchilik markazlari.", '2 kun', 1100000, 20, 'images/andijon.jpg'],
            ['Chorvoq', 'tabiat', "Tog'lar, ko'l va tabiat qo'ynida dam olish.", "Chorvoq suv ombori, Chimyon tog'lari, Amirsoy dor yo'li va toza tog' havosida dam olish.", '2 kun', 900000, 25, 'images/chorvoq.jpg'],
            ['Zomin', 'tabiat', "Tog'li hududlar, milliy bog' va toza tabiat.", "Zomin milliy bog'i, archazor o'rmonlar, osma ko'prik va shifobaxsh tog' tabiati.", '2 kun', 950000, 15, 'images/zomin.jpg'],
        ];
        foreach ($destinations as $row) {
            $destStmt->execute($row);
        }

        $pkgStmt = $pdo->prepare(
            "INSERT INTO packages (name, title, price, description, features) VALUES (?, ?, ?, ?, ?)"
        );
        $packages = [
            ['Ekonom', 'Ekonom paket', 800000, "Hamyonbop narxlarda O'zbekiston bo'ylab sayohat.", "Guruhli transport xizmati|3 yulduzli mehmonxona|Asosiy obidalarga kirish"],
            ['Standart', 'Standart paket', 1500000, "Transport, mehmonxona va gid xizmatlari.", "Qulay mikroavtobus va nonushta|4 yulduzli mehmonxona|Tajribali gid hamrohligi"],
            ['Premium', 'Premium paket', 2800000, "Qulay transport, sifatli mehmonxona va individual xizmatlar.", "Individual avtomobil va VIP kutib olish|5 yulduzli mehmonxona va ovqatlanish|Shaxsiy gid va maxsus dastur"],
        ];
        foreach ($packages as $row) {
            $pkgStmt->execute($row);
        }

        $adviceStmt = $pdo->prepare("INSERT INTO advice (topic_key, title, content) VALUES (?, ?, ?)");
        $adviceList = [
            ['prep', 'Sayohatga tayyorgarlik', "Sayohatdan oldin ob-havo ma'lumotini tekshiring, qulay poyabzal va mavsumga mos kiyim oling. Shaxsiy hujjatlar (pasport/ID-karta), quvvatlagich va kichik dorixona to'plamini unutmaslik tavsiya etiladi."],
            ['history', 'Tarixiy joylar haqida', "Samarqand, Buxoro va Xiva kabi qadimiy shaharlarga ertalabki soatlarda borish qulay — obidalar sokin bo'ladi va rasmga tushish uchun yorug'lik ajoyib bo'ladi. Gid xizmatidan foydalansangiz, tarixiy voqealarni yanada chuqurroq bilib olasiz."],
            ['safety', 'Sayohat xavfsizligi', "Tog'li hududlarga (Chorvoq, Zomin) chiqishda belgilangan yo'laklardan chetga chiqmang, suv zaxirasini oling va telefoningiz quvvati to'la ekanligiga ishonch hosil qiling. Qimmatbaho buyumlarni ehtiyot qiling."],
            ['tourism', "O'zbekiston turizmi", "O'zbekistonda ichki turizm bahor (aprel-may) va kuz (sentabr-oktabr) oylarida eng qulay hisoblanadi. Tezyurar poyezdlar va ichki aviaqatnovlar orqali shaharlar orasida tez hamda qulay harakatlanish mumkin."],
        ];
        foreach ($adviceList as $row) {
            $adviceStmt->execute($row);
        }
    }
}
