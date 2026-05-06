<?php
require_once "../config/db.php";
require_once "../includes/layout.php";

require_login();

$uid = current_user_id();
$error = "";
$success = "";

/*
    Load current user profile.
*/
$stmt = $pdo->prepare("
    SELECT uid, uname, email, nickname
    FROM users
    WHERE uid = :uid
");
$stmt->execute([":uid" => $uid]);
$user = $stmt->fetch();

if (!$user) {
    die("User not found.");
}

/*
    Handle profile update.
*/
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST["email"] ?? "");
    $nickname = trim($_POST["nickname"] ?? "");
    $new_password = $_POST["new_password"] ?? "";
    $confirm_password = $_POST["confirm_password"] ?? "";

    if ($email === "") {
        $error = "Email is required.";
    } elseif ($new_password !== "" && $new_password !== $confirm_password) {
        $error = "New password and confirmation do not match.";
    } else {
        try {
            if ($new_password !== "") {
                $pwd_hash = password_hash($new_password, PASSWORD_DEFAULT);

                $stmt = $pdo->prepare("
                    UPDATE users
                    SET email = :email,
                        nickname = :nickname,
                        pwd_hash = :pwd_hash
                    WHERE uid = :uid
                ");

                $stmt->execute([
                    ":email" => $email,
                    ":nickname" => $nickname,
                    ":pwd_hash" => $pwd_hash,
                    ":uid" => $uid
                ]);
            } else {
                $stmt = $pdo->prepare("
                    UPDATE users
                    SET email = :email,
                        nickname = :nickname
                    WHERE uid = :uid
                ");

                $stmt->execute([
                    ":email" => $email,
                    ":nickname" => $nickname,
                    ":uid" => $uid
                ]);
            }

            $success = "Profile updated successfully.";

            /*
                Reload updated user profile.
            */
            $stmt = $pdo->prepare("
                SELECT uid, uname, email, nickname
                FROM users
                WHERE uid = :uid
            ");
            $stmt->execute([":uid" => $uid]);
            $user = $stmt->fetch();

        } catch (PDOException $e) {
            $error = "Could not update profile. Email may already be used.";
        }
    }
}

start_page("Update Profile");
?>

<?php if ($error): ?>
    <div class="error"><?= e($error) ?></div>
<?php endif; ?>

<?php if ($success): ?>
    <div class="flash"><?= e($success) ?></div>
<?php endif; ?>

<form method="post">
    <label>Username</label>
    <input
        type="text"
        value="<?= e($user["uname"]) ?>"
        disabled
    >
    <p class="muted">Username cannot be changed after registration.</p>

    <label>Email</label>
    <input
        type="email"
        name="email"
        value="<?= e($user["email"]) ?>"
        required
    >

    <label>Nickname</label>
    <input
        type="text"
        name="nickname"
        value="<?= e($user["nickname"]) ?>"
    >

    <hr>

    <p class="muted">
        Leave password fields blank if you do not want to change your password.
    </p>

    <label>New Password</label>
    <input type="password" name="new_password">

    <label>Confirm New Password</label>
    <input type="password" name="confirm_password">

    <button type="submit">Save Profile</button>
</form>

<?php
end_page();
?>