<?php
require_once "../config/db.php";
require_once "../includes/layout.php";

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    $stmt = $pdo->prepare("
        SELECT uid, uname, pwd_hash
        FROM users
        WHERE email = :email
    ");

    $stmt->execute([":email" => $email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user["pwd_hash"])) {
        $_SESSION["uid"] = $user["uid"];
        $_SESSION["uname"] = $user["uname"];
        redirect("dashboard.php");
    } else {
        $error = "Invalid email or password.";
    }
}

start_page("Login");
?>

<?php if ($error): ?>
    <div class="error"><?= e($error) ?></div>
<?php endif; ?>

<form method="post">
    <label>Email</label>
    <input type="email" name="email" required>

    <label>Password</label>
    <input type="password" name="password" required>

    <button type="submit">Login</button>
</form>

<?php
end_page();
?>