<?php

class DBConn {
	// DB connection needs 4 parameter (+ port)
	private $host = "127.0.0.1";
	private $username = "root";
	private $password = "";
	private $db_name = "novacart_db";
	private $port = 3306;

	function connect() {
		try {
			$conn = new mysqli($this->host, $this->username, $this->password, $this->db_name, $this->port);
		} catch (mysqli_sql_exception $e) {
			error_log($e->getMessage());
			http_response_code(500);
			die(json_encode(["success" => false, "message" => "Database error. Check that MySQL is running and novacart_db is imported.", "errors" => new stdClass()]));
		}
		$conn->set_charset("utf8mb4");
		$conn->options(MYSQLI_OPT_INT_AND_FLOAT_NATIVE, true);   // numbers arrive as numbers in JSON
		$conn->query("SET time_zone = '+06:00'");   // Dhaka, same as PHP
		return $conn;
	}
}
