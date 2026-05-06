<?php
require_once "../config/db.php";
require_once "../includes/layout.php";

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $uname = trim($_POST["uname"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $nickname = trim($_POST["nickname"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($uname === "" || $email === "" || $password === "") {
        $error = "Username, email, and password are required.";
    } else {
        $pwd_hash = password_hash($password, PASSWORD_DEFAULT);

        try {
            $stmt = $pdo->prepare("
                INSERT INTO users (uname, email, nickname, pwd_hash)
                VALUES (:uname, :email, :nickname, :pwd_hash)
                RETURNING uid, uname
            ");

            $stmt->execute([
                ":uname" => $uname,
                ":email" => $email,
                ":nickname" => $nickname,
                ":pwd_hash" => $pwd_hash
            ]);

            $user = $stmt->fetch();

            $_SESSION["uid"] = $user["uid"];
            $_SESSION["uname"] = $user["uname"];

            redirect("dashboard.php");
        } catch (PDOException $e) {
            $error = "Username or email already exists.";
        }
    }
}

start_page("Register");
?>

<?php if ($error): ?>
    <div class="error"><?= e($error) ?></div>
<?php endif; ?>

<form method="post">
    <label>Username</label>
    <input type="text" name="uname" required>

    <label>Email</label>
    <input type="email" name="email" required>

    <label>Nickname</label>
    <input type="text" name="nickname">

    <label>Password</label>
    <input type="password" name="password" required>

    <button type="submit">Register</button>
</form>

<?php
end_page();
?>