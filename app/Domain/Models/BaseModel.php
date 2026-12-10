<?php

declare(strict_types=1);

namespace App\Domain\Models;

use PDO;
use App\Helpers\Core\PDOService;
use App\Helpers\PaginationHelper;
use App\Helpers\DateTimeHelper;
use Exception;
use App\Helpers\WebServiceInvoker;

/**
 * A wrapper class for interacting with a MySQL DB using the PDO API.
 * This class can be extended for further customization.
 */
abstract class BaseModel
{

    /**
     * holds a handle to a database connection.
     */
    private ?PDO $db = null;

    /**
     * The index of the current page.
     */
    private int $current_page = 1;

    /**
     * Holds the number of records to include per page.
     */
    private int $records_per_page = 5;

    /**
     * Instantiates the PDO wrapper.
     *
     * @param PDOService $pdo A helper object that contains the
     *                        established DB connection.
     */
    public function __construct(PDOService $pdo)
    {
        $this->db = $pdo->getPDO();
    }

    /**
     * Validates a table name to prevent SQL injection.
     *
     * @param string $table The table name to validate
     * @throws InvalidArgumentException If table name is invalid
     */
    private function validateTableName(string $table): void
    {
        if (empty($table)) {
            throw new \InvalidArgumentException("Table name cannot be empty. Please provide a valid table name.");
        }

        if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $table)) {
            throw new \InvalidArgumentException(
                "Invalid table name: '$table'. " .
                    "Table names can only contain letters, numbers, and underscores, " .
                    "and must start with a letter or underscore. " .
                    "Example: 'users', 'user_profiles', 'Product_Categories'"
            );
        }
    }

    /**
     * Formats a database error message based on the SQLSTATE code.
     *
     * @param string $sqlState The SQLSTATE error code from PDO
     * @param string $originalMessage The original error message
     * @return string A user-friendly error message
     */
    private function formatDatabaseErrorMessage(string $sqlState, string $originalMessage): string
    {
        $errorMessages = [
            '42S02' => "Table not found. The database table referenced in your query does not exist. " .
                "Please make sure the database name, username, and password are correct in the config/env.php file. " .
                "If the config/env.php file is not found, please create it by copying the env.example.php file and renaming it to env.php.",
            '42S22' => "Column not found. The column referenced in your query does not exist in the table. " .
                "Please verify your column names match the database schema.",
            '23000' => "Integrity constraint violation. This usually means a duplicate key, foreign key violation, " .
                "or a required field is missing. Check your data for duplicates or missing required values.",
            '42000' => "SQL syntax error. There is an error in your SQL query syntax. " .
                "Please review the query structure and ensure all keywords and operators are correct.",
            'HY093' => "Invalid parameter binding. The number of bound parameters does not match the placeholders in your query.",
            '08006' => "Connection failure. The database connection was lost. Please check that the database server is running.",
            '28000' => "Authentication failed. Invalid database username or password. " .
                "Please verify your credentials in config/env.php.",
        ];

        $baseMessage = $errorMessages[$sqlState] ??
            "Database operation failed. This usually indicates a problem with your SQL query, " .
            "database connection, or data types. Check your query syntax and ensure the database is accessible.";

        return $baseMessage . " Original error: " . $originalMessage;
    }

    /**
     * Executes a SQL query with the provided arguments.
     *
     * This method prepares and executes a SQL statement, binding parameters appropriately
     * whether they are provided as an associative or indexed array.
     *
     * @param string $sql The SQL query to be executed.
     * @param array $args An optional array of parameters to bind to the SQL query.
     *                     If empty, the query is executed directly without parameter binding.
     * @return PDOStatement The PDOStatement object representing the prepared statement.
     */
    protected function run(string $sql, array $args = [])
    {
        try {
            if (empty($args)) {
                $stmt = $this->db->query($sql);
                if ($stmt === false) {
                    throw new Exception("Query execution failed. Check your SQL syntax and table/column names.");
                }
                return $stmt;
            }

            $stmt = $this->db->prepare($sql);
            if ($stmt === false) {
                throw new Exception("SQL statement preparation failed. This usually means there's a syntax error in your query.");
            }

            //check if args is associative or sequential?
            $is_assoc = !empty($args) && array_keys($args) !== range(0, count($args) - 1);
            if ($is_assoc) {
                foreach ($args as $key => $value) {
                    if (is_int($value)) {
                        $stmt->bindValue(":$key", $value, PDO::PARAM_INT);
                    } else {
                        $stmt->bindValue(":$key", $value);
                    }
                }
                if (!$stmt->execute()) {
                    throw new Exception("Statement execution failed. Check your parameter bindings and data types.");
                }
            } else {
                if (!$stmt->execute($args)) {
                    throw new Exception("Statement execution failed. Make sure your parameter array matches the number of placeholders in your query.");
                }
            }
            return $stmt;
        } catch (\Exception $e) {
            if ($e instanceof \PDOException) {
                $sqlState = $e->getCode();
                $message = $this->formatDatabaseErrorMessage((string) $sqlState, $e->getMessage());
                throw new \RuntimeException($message, 0, $e);
            }
            throw new \RuntimeException(
                "Database operation failed: " . $e->getMessage() . ". " .
                    "This usually indicates a problem with your SQL query, database connection, or data types. " .
                    "Check your query syntax and ensure the database is accessible.",
                0,
                $e
            );
        }
    }

    protected function paginate(string $sql, array $args = [], $fetchMode = PDO::FETCH_ASSOC): array
    {
        // 1. Find/compute the total number (aka the count) of rows that will be included in the result set
        // of the received query
        //
        // --
        // 2. Instantiate the PaginationHelper; pass:
        //      - page number
        //      - page size
        //      - & the count
        // --
        // 3. Get the offset from helper
        // --
        // 4. Append the LIMIT keyword to the query
        // --
        // 5. Execute the constrained query by executing fetchALL
        // --
        // 6. Get and combine the metadata retrieved from the PaginationHelper instance
        // --
        // 7. Return

        // 1.
        $count = $this->count($sql, $args);

        // 2.
        $paginationHelper = new PaginationHelper($this->current_page, $this->records_per_page, $count);

        // 3.
        $offset = $paginationHelper->getOffset();

        // 4.
        $sql .= " LIMIT $this->records_per_page OFFSET $offset";

        // 5.
        $paginatedData = $this->fetchAll($sql, $args);

        //6.
        $metadata = $paginationHelper->getPaginationMetadata();

        //7.
        $data = [
            'meta' => $metadata,
            'data' => $paginatedData
        ];

        return $data;
    }


    /**
     * Fetches all results from a SQL query as an array.
     *
     * This method executes a SQL query and returns the results in the specified fetch mode.
     *
     * @param string $sql The SQL query to be executed.
     * @param array $args An optional array of parameters to bind to the SQL query.
     * @param int $fetchMode The PDO fetch mode to use for the results. Defaults to PDO::FETCH_ASSOC.
     * @return array An array of results from the query, formatted according to the specified fetch mode.
     */
    protected function fetchAll(string $sql, array $args = [], $fetchMode = PDO::FETCH_ASSOC): array
    {
        return (array) $this->run($sql, $args)->fetchAll($fetchMode);
    }

    /**
     * Fetches a single result from a SQL query.
     *
     * This method executes a SQL query and returns a single result in the specified fetch mode.
     *
     * @param string $sql The SQL query to be executed.
     * @param array $conditions An optional array of parameters to bind to the SQL query.
     *                          It should contain the filtering options.
     * @param int $fetchMode The PDO fetch mode to use for the result. Defaults to PDO::FETCH_ASSOC.
     * @return mixed The result of the query, formatted according to the specified fetch mode, or false if no result is found.
     */
    protected function fetchSingle(string $sql, array $conditions = [], $fetchMode = PDO::FETCH_ASSOC)
    {
        return $this->run($sql, $conditions)->fetch($fetchMode);
    }


    /**
     * Counts the number of rows affected by a SQL query.
     *
     * This method executes a SQL query and returns the count of rows that were affected.
     *
     * @param string $sql The SQL query to be executed, typically a SELECT query.
     * @param array $args An optional array of parameters to bind to the SQL query.
     * @return int The number of rows affected by the query.
     */
    protected function count(string $sql, array $args = []): int
    {
        // count the records returned by the original filtered query. (more reliable and includes filtered collections and sub collections)
        $countSql = "SELECT COUNT(*) FROM ($sql) AS total_records";

        return (int) $this->run($countSql, $args)->fetchColumn();
    }

    /**
     * Retrieves the ID of the last inserted record.
     *
     * This method returns the ID generated by the last INSERT operation
     * performed by the current database connection.
     *
     * @return string The ID of the last inserted record, or an empty string if no record was inserted.
     */
    protected function lastInsertId(): string
    {
        return $this->db->lastInsertId();
    }

    /**
     * Inserts a new record into the specified table with the provided data.
     *
     * @param string $table The name of the table to insert the record into.
     * @param array $data An associative array of column-value pairs to insert
     *              (e.g., ["username"=>"frostybee", "email" =>"frostybee@me.com"]).
     * @return mixed The ID of the last inserted record or other relevant value,
     *               depending on the implementation.
     */
    protected function insert(string $table, array $data): mixed
    {
        $this->validateTableName($table);

        if (empty($data)) {
            throw new \InvalidArgumentException(
                "No data provided for insert operation. " .
                    "Please provide an associative array of column-value pairs. " .
                    "Example: ['name' => 'John', 'email' => 'john@example.com']"
            );
        }

        foreach (array_keys($data) as $column) {
            $this->validateTableName((string) $column);
        }

        //add columns into comma separated string
        $columns = implode(',', array_map(fn($s) => "`$s`", array_keys($data)));

        //get values
        $values = array_values($data);


        $placeholders = str_repeat('?,', count($data));
        $placeholders = rtrim($placeholders, ',');

        $this->run("INSERT INTO $table ($columns) VALUES ($placeholders)", $values);

        return $this->lastInsertId();
    }

    /**
     * Updates record(s) in the specified table based on the provided data and conditions.
     *
     * @param string $table The name of the table to update.
     * @param array $data An associative array of table column-value pairs to update (e.g.,
     *              ["username"=>"frostybee", "email" =>"frostybee@me.com"]).
     * @param array $where_conditions An associative array of conditions for the update
     *              (e.g., ["user_id"=> 3]).
     * @return int The number of rows affected by the update operation.
     */
    protected function update(string $table, array $data, array $where_conditions): int
    {
        $this->validateTableName($table);

        if (empty($data)) {
            throw new \InvalidArgumentException(
                "No data provided for update operation. " .
                    "Please provide an associative array of column-value pairs to update. " .
                    "Example: ['name' => 'Jane', 'email' => 'jane@example.com']"
            );
        }

        if (empty($where_conditions)) {
            throw new \InvalidArgumentException(
                "No WHERE conditions provided for update operation. " .
                    "This prevents accidental updates to all records. " .
                    "Please provide conditions like: ['id' => 5] or ['status' => 'active']"
            );
        }

        foreach (array_merge(array_keys($data), array_keys($where_conditions)) as $column) {
            $this->validateTableName((string) $column);
        }

        //merge data and where together
        $collection = array_merge($data, $where_conditions);

        //collect the values from collection
        $values = array_values($collection);

        //setup fields
        $field_parts = [];
        foreach ($data as $key => $value) {
            $field_parts[] = "`$key` = ?";
        }
        $field_details = implode(', ', $field_parts);

        //setup where
        $where_parts = [];
        foreach ($where_conditions as $key => $value) {
            $where_parts[] = "`$key` = ?";
        }
        $where_details = implode(' AND ', $where_parts);

        $stmt = $this->run("UPDATE $table SET $field_details WHERE $where_details", $values);

        return $stmt->rowCount();
    }

    /**
     * Deletes record(s) from the specified table based on the given conditions.
     *
     * @param string $table The name of the table from which to delete records.
     * @param array $where_conditions An associative array of conditions for the deletion
     * in the form of ['table_column' => 'value'] (e.g., ['user_id' => 3]).
     * @param int $limit The maximum number of records to delete. Default is 1.
     *
     * @return int The number of rows affected by the delete operation.
     */
    protected function delete(string $table, array $where_conditions, int $limit = 1): int
    {
        $this->validateTableName($table);

        if (empty($where_conditions)) {
            throw new \InvalidArgumentException(
                "No WHERE conditions provided for delete operation. " .
                    "This prevents accidental deletion of all records. " .
                    "Please provide conditions like: ['id' => 5] or ['status' => 'inactive']"
            );
        }

        foreach (array_keys($where_conditions) as $column) {
            $this->validateTableName((string) $column);
        }

        //collect the values from collection
        $values = array_values($where_conditions);

        //setup where
        $where_parts = [];
        foreach ($where_conditions as $key => $value) {
            $where_parts[] = "$key = ?";
        }
        $where_details = implode(' AND ', $where_parts);

        //if limit is a number use a limit on the query
        $limit_clause = is_numeric($limit) && $limit > 0 ? " LIMIT $limit" : "";

        $stmt = $this->run("DELETE FROM $table WHERE $where_details$limit_clause", $values);

        return $stmt->rowCount();
    }


    /**
     * Sets the pagination options for the current instance.
     *
     * @param int $current_page The current page number.
     * @param int $records_per_page The number of records to include per page.
     * @return void
     */
    public function setPaginationOptions(?int $current_page, ?int $records_per_page): void
    {
        $this->current_page = $current_page ?? $this->current_page;
        $this->records_per_page = $records_per_page ?? $this->records_per_page;
    }

    /**
     * A reusable function that uses an SQL query to get all tables about a collection
     * @param array $filters
     * @param string $tableName
     * @param array $filterConfig
     * @param array $sortableFields
     * @return array
     */
    protected function getCollection(
        array $filters,
        string $tableName,
        array $filterConfig = [],
        array $sortableFields = []
    ): array {

        $this->validateTableName($tableName);

        $sql = "SELECT * FROM $tableName WHERE 1=1";
        $params = [];

        $this->applyFilters(
            $sql,
            $params,
            $filters,
            $filterConfig,
            $tableName
        );

        $this->applySorting(
            $sql,
            $filters,
            $sortableFields,
            $tableName
        );
        return $this->paginate($sql, $params);
    }

    /**
     * Looks for the parameter "object_id" in the request and then returns the specific composite endpoint resource accordingly. If none are provided then the whole composite resource gets returned.
     * @param string $uri
     * @param mixed $filters
     * @return mixed
     */
    public function getListOfComposites(string $uri, $filters): mixed
    {
        $invoker = new WebServiceInvoker();
        $object_id = $filters["object_id"] ?? "";
        $response = [];
        if ($object_id === "") {
            try {
                $response = $invoker->invokeUri("$uri");
            } catch (\Throwable $th) {
                throw $th;
            }
        } else {
            try {
                $response = $invoker->invokeUri("$uri/$object_id");
            } catch (\Throwable $th) {
                throw $th;
            }
        }
        return $response;
    }

    /**
     * A reusable function that uses an SQL query to get a singleton resource of a specific collection by using the the collection_id argument
     * @param int $collection_id
     * @param string $tableName
     * @param string $id_column
     * @return array|false
     */
    protected function getCollectionById(int $collection_id, string $tableName, string $id_column): array | false
    {
        $this->validateTableName($tableName);
        $sql = "SELECT * FROM $tableName WHERE $id_column = :collection_id";
        return $this->fetchSingle($sql, ["collection_id" => $collection_id]);
    }

    /**
     * A reusable function that gets a collection's sub-collection based on that collection's unique ID
     *
     */
    protected function getSubCollection(
        int $parent_collection_id,
        string $parent_table,
        string $sub_table,
        string $id_column,
        array $filters = [],
        array $filterConfig = [],
        array $sortableFields = []
    ): array|false {

        $this->validateTableName($parent_table);
        $this->validateTableName($sub_table);
        $this->validateTableName($id_column);

        $sql = "SELECT $sub_table.*
                FROM $sub_table
                JOIN $parent_table
                    ON $sub_table.$id_column = $parent_table.$id_column
                WHERE $parent_table.$id_column = :parent_collection_id";

        $params = [
            'parent_collection_id' => $parent_collection_id
        ];

        $this->applyFilters(
            $sql,
            $params,
            $filters,
            $filterConfig,
            $sub_table
        );

        $this->applySorting(
            $sql,
            $filters,
            $sortableFields,
            $sub_table
        );

        return $this->paginate($sql, $params);
    }

    /**
     * Applies validated filters to an SQL query.
     *
     * @param string $sql The SQL query to modify.
     * @param array $params Bound SQL parameters.
     * @param array $filters Request query parameters.
     * @param array $config Allowed filters and their rules.
     * @param string $alias SQL table name or alias.
     * @return void
     */
    protected function applyFilters(
        string &$sql,
        array &$params,
        array $filters,
        array $config,
        string $alias
    ): void {

        $this->validateTableName($alias);

        foreach ($config as $parameter => $rule) {

            if (!array_key_exists($parameter, $filters)) {
                continue;
            }

            $value = $filters[$parameter];
            $column = $rule['column'];
            $type = $rule['type'];

            $this->validateTableName($column);

            if (!is_string($value) || $value === '') {
                throw new \InvalidArgumentException(
                    "Invalid value for $parameter."
                );
            }

            $placeholder = 'filter_' . $parameter;

            switch ($type) {

                case 'exact':
                case 'enum':

                    if (
                        $type === 'enum' &&
                        !in_array($value, $rule['allowed'], true)
                    ) {
                        throw new \InvalidArgumentException(
                            "Invalid option for $parameter."
                        );
                    }

                    $sql .= " AND $alias.$column = :$placeholder";
                    $params[$placeholder] = $value;
                    break;

                case 'contains':
                case 'startsWith':
                case 'endsWith':

                    // Escape SQL LIKE wildcards.
                    $escaped = str_replace(
                        ['!', '%', '_'],
                        ['!!', '!%', '!_'],
                        $value
                    );

                    if ($type === 'contains') {
                        $escaped = '%' . $escaped . '%';
                    } elseif ($type === 'startsWith') {
                        $escaped .= '%';
                    } else {
                        $escaped = '%' . $escaped;
                    }

                    $sql .= " AND $alias.$column LIKE :$placeholder ESCAPE '!'";
                    $params[$placeholder] = $escaped;
                    break;

                case 'boolean':

                    $boolValue = strtolower($value);

                    if (!in_array(
                        $boolValue,
                        ['true', 'false', '1', '0'],
                        true
                    )) {
                        throw new \InvalidArgumentException(
                            "Invalid boolean for $parameter."
                        );
                    }

                    $bool = in_array(
                        $boolValue,
                        ['true', '1'],
                        true
                    );

                    $sql .= " AND $alias.$column = :$placeholder";
                    $params[$placeholder] = (int) $bool;
                    break;

                case 'presence':

                    $boolValue = strtolower($value);

                    if (!in_array(
                        $boolValue,
                        ['true', 'false', '1', '0'],
                        true
                    )) {
                        throw new \InvalidArgumentException(
                            "Invalid boolean for $parameter."
                        );
                    }

                    $hasValue = in_array(
                        $boolValue,
                        ['true', '1'],
                        true
                    );

                    if ($hasValue) {
                        $sql .= " AND $alias.$column IS NOT NULL
                                AND $alias.$column <> ''";
                    } else {
                        $sql .= " AND ($alias.$column IS NULL
                                OR $alias.$column = '')";
                    }
                    break;

                case 'min':
                case 'max':

                    if (!ctype_digit($value)) {
                        throw new \InvalidArgumentException(
                            "Invalid number for $parameter."
                        );
                    }

                    $number = (int) $value;

                    if (
                        $number < $rule['minAllowed'] ||
                        $number > $rule['maxAllowed']
                    ) {
                        throw new \InvalidArgumentException(
                            "Value out of range for $parameter."
                        );
                    }

                    $operator = $type === 'min' ? '>=' : '<=';

                    $sql .= " AND $alias.$column $operator :$placeholder";
                    $params[$placeholder] = $number;
                    break;

                case 'date_after':
                case 'date_before':

                    if (!DateTimeHelper::isValidDate($value)) {
                        throw new \InvalidArgumentException(
                            "Invalid date for $parameter. Use YYYY-MM-DD."
                        );
                    }

                    $operator = $type === 'date_after' ? '>=' : '<=';

                    $sql .= " AND $alias.$column $operator :$placeholder";
                    $params[$placeholder] = $value;
                    break;

                case 'date_between':

                    $dates = explode(',', $value);

                    if (count($dates) !== 2) {
                        throw new \InvalidArgumentException(
                            "Invalid date range for $parameter."
                        );
                    }

                    $startDate = trim($dates[0]);
                    $endDate = trim($dates[1]);

                    if (
                        !DateTimeHelper::isValidDate($startDate) ||
                        !DateTimeHelper::isValidDate($endDate)
                    ) {
                        throw new \InvalidArgumentException(
                            "Invalid dates for $parameter. Use YYYY-MM-DD."
                        );
                    }

                    if ($startDate > $endDate) {
                        throw new \InvalidArgumentException(
                            "Start date cannot be after end date."
                        );
                    }

                    $startKey = $placeholder . '_start';
                    $endKey = $placeholder . '_end';

                    $sql .= " AND $alias.$column
                            BETWEEN :$startKey AND :$endKey";

                    $params[$startKey] = $startDate;
                    $params[$endKey] = $endDate;
                    break;

                default:
                    throw new \InvalidArgumentException(
                        "Unsupported filter type: $type."
                    );
            }
        }
    }


    /**
     * Applies sorting to an SQL query using approved columns.
     *
     * @param string $sql SQL query to modify.
     * @param array $filters Request query parameters.
     * @param array $sortableFields Approved columns.
     * @param string $alias SQL table name or alias.
     * @return void
     */
    protected function applySorting(
        string &$sql,
        array $filters,
        array $sortableFields,
        string $alias
    ): void {

        if (!array_key_exists('sort', $filters)) {
            return;
        }

        $sort = $filters['sort'];

        if (!is_string($sort) || $sort === '') {
            throw new \InvalidArgumentException(
                "Invalid sorting parameter."
            );
        }

        $descending = str_starts_with($sort, '-');
        $column = $descending ? substr($sort, 1) : $sort;

        if (!in_array($column, $sortableFields, true)) {
            throw new \InvalidArgumentException(
                "Invalid sorting field."
            );
        }

        $this->validateTableName($alias);
        $this->validateTableName($column);

        $direction = $descending ? 'DESC' : 'ASC';

        $sql .= " ORDER BY $alias.$column $direction";
    }
}
