<?php
require_once "../config/db.php";
require_once "../includes/layout.php";

require_login();
$uid = current_user_id();
$wid = intval($_GET["wid"] ?? 0);
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST["email"] ?? "");

    try {
        $stmt = $pdo->prepare("
            SELECT uid
            FROM users
            WHERE email = :email
        ");
        $stmt->execute([":email" => $email]);
        $invited = $stmt->fetch();

        if (!$invited) {
            throw new Exception("User not found.");
        }

        $stmt = $pdo->prepare("
            INSERT INTO workspace_invitation (wid, invited_uid, invited_by, status)
            VALUES (:wid, :invited_uid, :invited_by, 'pending')
        ");
        $stmt->execute([
            ":wid" => $wid,
            ":invited_uid" => $invited["uid"],
            ":invited_by" => $uid
        ]);

        flash("Workspace invitation sent.");
        redirect("workspace.php?wid=" . $wid);
    } catch (Exception $e) {
        $error = "Could not send invitation. Make sure you are an admin and the user exists.";
    }
}

start_page("Invite User to Workspace");
?>

<?php if ($error): ?>
    <div class="error"><?= e($error) ?></div>
<?php endif; ?>

<form method="post">
    <label>User Email</label>
    <input type="email" name="email" required>

    <button type="submit">Send Invitation</button>
</form>

<?php
end_page();
?>