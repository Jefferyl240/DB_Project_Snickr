<!-- The db.php file creates the PostgreSQL connection using PDO. Its responsibilities are: store database host,
database name, database user, and password, create a PDO object, set PDO error handling to exceptions,
set the default fetch mode to associative arrays. -->
<?php
$host = "localhost";
$dbname = "snickr";
$user = "postgres";
$password = $DB_password;

try {
    $pdo = new PDO(
        "pgsql:host=$host;dbname=$dbname",
        $user,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );
} catch (PDOException $e) {
    die("Database connection failed.");
}
?>
