<?php
require_once "../config/db.php";
require_once "../includes/layout.php";

require_login();
$uid = current_user_id();

$stmt = $pdo->prepare("
    SELECT w.wid, w.wname, w.description
    FROM workspaces w
    JOIN workspace_memberships wm
        ON w.wid = wm.wid
    WHERE wm.uid = :uid
    ORDER BY w.wname
");
$stmt->execute([":uid" => $uid]);
$workspaces = $stmt->fetchAll();

start_page("Dashboard");
?>

<p>Welcome, <?= e(current_username()) ?>.</p>

<div class="actions">
    <a class="button" href="create_workspace.php">Create Workspace</a>
    <a class="button secondary" href="invitations.php">View Invitations</a>
</div>

<h2>Your Workspaces</h2>

<?php if (!$workspaces): ?>
    <p>You are not a member of any workspace yet.</p>
<?php else: ?>
    <div class="card-list">
        <?php foreach ($workspaces as $w): ?>
            <div class="card">
                <h3>
                    <a href="workspace.php?wid=<?= e($w["wid"]) ?>">
                        <?= e($w["wname"]) ?>
                    </a>
                </h3>
                <p><?= e($w["description"]) ?></p>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php
end_page();
?>