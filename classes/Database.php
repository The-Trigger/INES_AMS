<?php
/**
 * Database Connection Class
 * Handles all database operations with PDO
 */

if (!defined('DB_HOST')) {
    require_once __DIR__ . '/../config/config.php';
}

if (!class_exists('Database')) {
    class Database {
    private $connection;
    private $host;
    private $dbname;
    private $username;
    private $password;
    private $charset;
    
    public function __construct() {
        $this->host = DB_HOST;
        $this->dbname = DB_NAME;
        $this->username = DB_USER;
        $this->password = DB_PASS;
        $this->charset = DB_CHARSET;
        
        $this->connect();
    }
    
    /**
     * Create database connection
     */
    private function connect() {
        try {
            $dsn = "mysql:host={$this->host};dbname={$this->dbname};charset={$this->charset}";
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES {$this->charset}"
            ];
            
            $this->connection = new PDO($dsn, $this->username, $this->password, $options);
        } catch (PDOException $e) {
            throw new Exception("Database connection failed: " . $e->getMessage());
        }
    }
    
    /**
     * Get database connection
     */
    public function getConnection() {
        return $this->connection;
    }
    
    /**
     * Prepare SQL statement
     */
    public function prepare($sql) {
        return $this->connection->prepare($sql);
    }
    
    /**
     * Execute query and return results
     */
    public function query($sql, $params = []) {
        try {
            $stmt = $this->connection->prepare($sql);
            $stmt->execute($params);
            return $stmt;
        } catch (PDOException $e) {
            throw new Exception("Query execution failed: " . $e->getMessage());
        }
    }
    
    /**
     * Fetch single row (alias of fetchRow)
     */
    public function fetchOne($sql, $params = []) {
        return $this->fetchRow($sql, $params);
    }

    /**
     * Fetch single row
     */
    public function fetchRow($sql, $params = []) {
        $stmt = $this->query($sql, $params);
        return $stmt->fetch();
    }
    
    /**
     * Fetch all rows
     */
    public function fetchAll($sql, $params = []) {
        $stmt = $this->query($sql, $params);
        return $stmt->fetchAll();
    }
    
    /**
     * Fetch a single column from the first row
     */
    public function fetchColumn($sql, $params = [], $column = 0) {
        $stmt = $this->query($sql, $params);
        $result = $stmt->fetch(PDO::FETCH_NUM);
        return $result !== false ? $result[$column] : false;
    }
    
    /**
     * Insert data and return last insert ID
     */
    public function insert($table, $data) {
        $columns = [];
        foreach (array_keys($data) as $key) {
            $columns[] = "`{$key}`";
        }
        $columns = implode(',', $columns);
        $placeholders = ':' . implode(', :', array_keys($data));
        
        $sql = "INSERT INTO {$table} ({$columns}) VALUES ({$placeholders})";
        $stmt = $this->connection->prepare($sql);
        
        foreach ($data as $key => $value) {
            $stmt->bindValue(":{$key}", $value);
        }
        
        $stmt->execute();
        return $this->connection->lastInsertId();
    }
    
    /**
     * Update data
     */
    public function update($table, $data, $where, $whereParams = []) {
        $setClause = [];
        foreach (array_keys($data) as $key) {
            $setClause[] = "`{$key}` = :{$key}";
        }
        $setClause = implode(', ', $setClause);
        
        $normalizedWhere = $where;
        $normalizedWhereParams = [];

        if (!empty($whereParams)) {
            if (strpos($where, '?') !== false) {
                $index = 0;
                foreach ($whereParams as $value) {
                    $placeholder = ':_where_param' . $index;
                    $normalizedWhere = preg_replace('/\?/', $placeholder, $normalizedWhere, 1);
                    $normalizedWhereParams[$placeholder] = $value;
                    $index++;
                }
            } else {
                $normalizedWhereParams = $whereParams;
            }
        }

        $sql = "UPDATE {$table} SET {$setClause} WHERE {$normalizedWhere}";
        $stmt = $this->connection->prepare($sql);
        
        foreach ($data as $key => $value) {
            $stmt->bindValue(":{$key}", $value);
        }
        
        foreach ($normalizedWhereParams as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        
        $stmt->execute();
        return $stmt->rowCount();
    }
    
    /**
     * Delete data
     */
    public function delete($table, $where, $whereParams = []) {
        $sql = "DELETE FROM {$table} WHERE {$where}";
        $stmt = $this->connection->prepare($sql);
        
        // Bind where parameters (handle both numeric and associative arrays)
        $paramIndex = 1;
        foreach ($whereParams as $key => $value) {
            if (is_numeric($key)) {
                $stmt->bindValue($paramIndex, $value);
                $paramIndex++;
            } else {
                $stmt->bindValue($key, $value);
            }
        }
        
        return $stmt->execute();
    }
    
    /**
     * Count records
     */
    public function count($table, $where = '', $whereParams = []) {
        $sql = "SELECT COUNT(*) as count FROM {$table}";
        if (!empty($where)) {
            $sql .= " WHERE {$where}";
        }
        
        $result = $this->fetchRow($sql, $whereParams);
        return $result['count'] ?? 0;
    }
    
    /**
     * Check if record exists
     */
    public function exists($table, $where, $whereParams = []) {
        return $this->count($table, $where, $whereParams) > 0;
    }
    
    /**
     * Begin transaction
     */
    public function beginTransaction() {
        return $this->connection->beginTransaction();
    }
    
    /**
     * Commit transaction
     */
    public function commit() {
        return $this->connection->commit();
    }
    
    /**
     * Rollback transaction
     */
    public function rollback() {
        return $this->connection->rollback();
    }
    
    /**
     * Get last insert ID
     */
    public function lastInsertId() {
        return $this->connection->lastInsertId();
    }
    
    /**
     * Execute raw SQL
     */
    public function exec($sql) {
        return $this->connection->exec($sql);
    }
    
    /**
     * Get table structure
     */
    public function getTableStructure($table) {
        return $this->fetchAll("DESCRIBE {$table}");
    }
    
    /**
     * Paginate results
     */
    public function paginate($sql, $params = [], $page = 1, $perPage = 20) {
        // Get total count
        $countSql = "SELECT COUNT(*) as total FROM ({$sql}) as count_table";
        $totalResult = $this->fetchRow($countSql, $params);
        $total = $totalResult['total'] ?? 0;
        
        // Calculate pagination
        $totalPages = ceil($total / $perPage);
        $offset = ($page - 1) * $perPage;
        
        // Get paginated results
        $paginatedSql = $sql . " LIMIT {$offset}, {$perPage}";
        $results = $this->fetchAll($paginatedSql, $params);
        
        return [
            'data' => $results,
            'pagination' => [
                'current_page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'total_pages' => $totalPages,
                'has_next' => $page < $totalPages,
                'has_prev' => $page > 1
            ]
        ];
    }
    
    /**
     * Search with filters
     */
    public function search($table, $searchFields, $searchTerm, $filters = [], $orderBy = 'id DESC', $limit = null) {
        $whereConditions = [];
        $params = [];
        
        // Add search conditions
        if (!empty($searchTerm) && !empty($searchFields)) {
            $searchConditions = [];
            foreach ($searchFields as $field) {
                $searchConditions[] = "{$field} LIKE :search";
            }
            $whereConditions[] = '(' . implode(' OR ', $searchConditions) . ')';
            $params[':search'] = "%{$searchTerm}%";
        }
        
        // Add filter conditions
        foreach ($filters as $field => $value) {
            if (!empty($value)) {
                $whereConditions[] = "{$field} = :filter_{$field}";
                $params[":filter_{$field}"] = $value;
            }
        }
        
        // Build SQL
        $sql = "SELECT * FROM {$table}";
        if (!empty($whereConditions)) {
            $sql .= " WHERE " . implode(' AND ', $whereConditions);
        }
        $sql .= " ORDER BY {$orderBy}";
        
        if ($limit) {
            $sql .= " LIMIT {$limit}";
        }
        
        return $this->fetchAll($sql, $params);
    }
    
    /**
     * Close connection
     */
    public function close() {
        $this->connection = null;
    }
    
    /**
     * Destructor
     */
    public function __destruct() {
        $this->close();
    }
}
}