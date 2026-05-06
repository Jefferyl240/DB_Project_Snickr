<?php
require_once "../config/db.php";
require_once "../includes/layout.php";

require_login();

$current_uid = current_user_id();
$wid = intval($_GET["wid"] ?? 0);
$error = "";

/*
    First, check that the current user is already an admin
    of this workspace.
*/
$stmt = $pdo->prepare("
    SELECT w.wid, w.wname
    FROM workspaces w
    JOIN workspace_admins wa
        ON w.wid = wa.wid
    WHERE w.wid = :wid
      AND wa.uid = :current_uid
");
$stmt->execute([
    ":wid" => $wid,
    ":current_uid" => $current_uid
]);

$workspace = $stmt->fetch();

if (!$workspace) {
    die("You do not have permission to appoint admins for this workspace.");
}

/*
    Handle form submission.
*/
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $new_admin_uid = intval($_POST["new_admin_uid"] ?? 0);

    try {
        /*
            Insert the selected user into workspace_admins.
            The foreign key to workspace_memberships makes sure
            the selected user is already a workspace member.
        */
        $stmt = $pdo->prepare("
            INSERT INTO workspace_admins (wid, uid)
            VALUES (:wid, :new_admin_uid)
            ON CONFLICT DO NOTHING
        ");

        $stmt->execute([
            ":wid" => $wid,
            ":new_admin_uid" => $new_admin_uid
        ]);

        flash("Admin appointed successfully.");
        redirect("workspace.php?wid=" . $wid);

    } catch (PDOException $e) {
        $error = "Could not appoint admin. The selected user must be a workspace member.";
    }
}

/*
    List workspace members who are not already admins.
*/
$stmt = $pdo->prepare("
    SELECT u.uid, u.uname, u.email, u.nickname
    FROM users u
    JOIN workspace_memberships wm
        ON u.uid = wm.uid
    LEFT JOIN workspace_admins wa
        ON wm.wid = wa.wid
       AND wm.uid = wa.uid
    WHERE wm.wid = :wid
      AND wa.uid IS NULL
    ORDER BY u.uname
");
$stmt->execute([":wid" => $wid]);
$candidates = $stmt->fetchAll();

start_page("Appoint Admin");
?>

<p>
    Workspace:
    <strong><?= e($workspace["wname"]) ?></strong>
</p>

<?php if ($error): ?>
    <div class="error"><?= e($error) ?></div>
<?php endif; ?>

<?php if (!$candidates): ?>
    <p>There are no workspace members available to appoint as a new admin.</p>
<?php else: ?>
    <form method="post">
        <label>Select a workspace member</label>

        <select name="new_admin_uid" required>
            <?php foreach ($candidates as $user): ?>
                <option value="<?= e($user["uid"]) ?>">
                    <?= e($user["uname"]) ?>
                    —
                    <?= e($user["email"]) ?>
                    <?php if (!empty($user["nickname"])): ?>
                        (<?= e($user["nickname"]) ?>)
                    <?php endif; ?>
                </option>
            <?php endforeach; ?>
        </select>

        <button type="submit">Appoint as Admin</button>
    </form>
<?php endif; ?>

<p>
    <a href="workspace.php?wid=<?= e($wid) ?>">Back to Workspace</a>
</p>

<?php
end_page();
?>