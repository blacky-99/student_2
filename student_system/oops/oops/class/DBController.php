<?php
// class/DBController.php
class DBController {
    private string $host = "localhost";
    private string $user = "root";
    private string $password = "";
    private string $database = "student_2";
    private mysqli $conn;

    function __construct() {
        // خلّي mysqli يرمي استثناءات بدل التحذيرات (أسهل للتشخيص)
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        $this->conn = $this->connectDB();
    }

    private function connectDB(): mysqli {
        $conn = new mysqli($this->host, $this->user, $this->password, $this->database);
        // اضبط الترميز لدعم العربي والإيموجي
        $conn->set_charset("utf8mb4");
        return $conn;
    }

    /** تنفيذ استعلام بسيط بدون باراميترات (SELECT) ويرجع مصفوفة صفوف */
    public function runBaseQuery(string $query): array {
        $resultset = []; // ✅ تهيئة مسبقة
        try {
            $result = $this->conn->query($query);
            // قد يرجع false إذا الاستعلام خطأ – لكن مع report أعلاه بيُرمى استثناء
            if ($result instanceof mysqli_result) {
                while ($row = $result->fetch_assoc()) {
                    $resultset[] = $row;
                }
                $result->free();
            }
        } catch (\mysqli_sql_exception $e) {
            // رجّع مصفوفة فاضية بدل تحذير؛ تقدر تسجل الخطأ لو تبغى
            // error_log("runBaseQuery error: " . $e->getMessage());
            return [];
        }
        return $resultset;
    }

    /** تنفيذ استعلام Prepared (SELECT) مع باراميترات ويرجع مصفوفة صفوف */
    public function runQuery(string $query, string $param_type, array $param_value_array): array {
        $resultset = []; // ✅ تهيئة مسبقة
        try {
            $sql = $this->conn->prepare($query);
            $this->bindQueryParams($sql, $param_type, $param_value_array);
            $sql->execute();
            $result = $sql->get_result();
            if ($result instanceof mysqli_result) {
                while ($row = $result->fetch_assoc()) {
                    $resultset[] = $row;
                }
                $result->free();
            }
            $sql->close();
        } catch (\mysqli_sql_exception $e) {
            // error_log("runQuery error: " . $e->getMessage());
            return [];
        }
        return $resultset;
    }

    /** ربط الباراميترات ديناميكيًا */
    private function bindQueryParams(mysqli_stmt $sql, string $param_type, array $param_value_array): void {
        $param_value_reference = [];
        $param_value_reference[] = &$param_type;
        for ($i = 0; $i < count($param_value_array); $i++) {
            $param_value_reference[] = &$param_value_array[$i];
        }
        // bind_param يحتاج مراجع
        call_user_func_array([$sql, 'bind_param'], $param_value_reference);
    }

    /** INSERT يرجّع insert_id (أو 0 لو ما فيه) */
    public function insert(string $query, string $param_type, array $param_value_array): int {
        $insertId = 0;
        try {
            $sql = $this->conn->prepare($query);
            $this->bindQueryParams($sql, $param_type, $param_value_array);
            $sql->execute();
            $insertId = $sql->insert_id ?? 0;
            $sql->close();
        } catch (\mysqli_sql_exception $e) {
            // error_log("insert error: " . $e->getMessage());
            return 0;
        }
        return $insertId;
    }

    /** UPDATE/DELETE يرجّع عدد الصفوف المتأثرة */
    public function update(string $query, string $param_type, array $param_value_array): int {
        $affected = 0;
        try {
            $sql = $this->conn->prepare($query);
            $this->bindQueryParams($sql, $param_type, $param_value_array);
            $sql->execute();
            $affected = $sql->affected_rows ?? 0;
            $sql->close();
        } catch (\mysqli_sql_exception $e) {
            // error_log("update error: " . $e->getMessage());
            return 0;
        }
        return $affected;
    }
}
