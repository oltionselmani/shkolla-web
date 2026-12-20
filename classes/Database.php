<?php

require_once __DIR__ . '/../config/bootstrap.php';

class Database {

    protected $conn;

    public function __construct() {

        // Gabimet e mysqli hidhen si exceptions, që të mos humbasin në heshtje.
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

        try {
            $this->conn = new mysqli(
                (string) app_config('DB_HOST', 'localhost'),
                (string) app_config('DB_USER', 'root'),
                (string) app_config('DB_PASS', ''),
                (string) app_config('DB_NAME', 'kuvendi-lezhes'),
                (int) app_config('DB_PORT', 3306)
            );
            $this->conn->set_charset('utf8mb4');
        } catch (mysqli_sql_exception $e) {
            error_log('Lidhja me databazen deshtoi: ' . $e->getMessage());
            http_response_code(500);
            die(APP_DEBUG
                ? 'Lidhja me databazë dështoi: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8')
                : 'Lidhja me databazë dështoi. Ju lutemi provoni më vonë.');
        }
    }

    /**
     * Ekzekuton një query me prepared statement.
     * $types: p.sh. "isi" (i = integer, s = string, d = double)
     */
    protected function run(string $sql, string $types = '', array $params = []): mysqli_stmt
    {
        $stmt = $this->conn->prepare($sql);
        if ($types !== '') {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        return $stmt;
    }

    protected function fetchAll(string $sql, string $types = '', array $params = []): array
    {
        return $this->run($sql, $types, $params)->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    protected function fetchOne(string $sql, string $types = '', array $params = []): ?array
    {
        $row = $this->run($sql, $types, $params)->get_result()->fetch_assoc();
        return $row ?: null;
    }

}
