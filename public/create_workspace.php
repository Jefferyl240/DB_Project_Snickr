<?php
require_once "../config/db.php";
require_once "../includes/layout.php";

require_login();
$uid = current_user_id();
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $wname = trim($_POST["wname"] ?? "");
    $description = trim($_POST["description"] ?? "");

    if ($wname === "") {
        $error = "Workspace name is required.";
    } else {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("
                INSERT INTO workspaces (wname, description, creator_id)
                VALUES (:wname, :description, :creator_id)
                RETURNING wid
            ");
            $stmt->execute([
                ":wname" => $wname,
                ":description" => $description,
                ":creator_id" => $uid
            ]);

            $workspace = $stmt->fetch();
            $wid = $workspace["wid"];

            $stmt = $pdo->prepare("
                INSERT INTO workspace_memberships (wid, uid)
                VALUES (:wid, :uid)
            ");
            $stmt->execute([
                ":wid" => $wid,
                ":uid" => $uid
            ]);

            $stmt = $pdo->prepare("
                INSERT INTO workspace_admins (wid, uid)
                VALUES (:wid, :uid)
            ");
            $stmt->execute([
                ":wid" => $wid,
                ":uid" => $uid
            ]);

            $pdo->commit();
            redirect("workspace.php?wid=" . $wid);
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "Could not create workspace.";
        }
    }
}

start_page("Create Workspace");
?>

<?php if ($error): ?>
    <div class="error"><?= e($error) ?></div>
<?php endif; ?>

<form method="post">
    <label>Workspace Name</label>
    <input type="text" name="wname" required>

    <label>Description</label>
    <textarea name="description"></textarea>

    <button type="submit">Create Workspace</button>
</form>

<?php
end_page();
?>