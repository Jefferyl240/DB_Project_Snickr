<?php
require_once "../config/db.php";
require_once "../includes/layout.php";

require_login();
$uid = current_user_id();
$wid = intval($_GET["wid"] ?? 0);

$stmt = $pdo->prepare("
    SELECT w.*
    FROM workspaces w
    JOIN workspace_memberships wm
        ON w.wid = wm.wid
    WHERE w.wid = :wid
      AND wm.uid = :uid
");
$stmt->execute([
    ":wid" => $wid,
    ":uid" => $uid
]);
$workspace = $stmt->fetch();

if (!$workspace) {
    die("You do not have access to this workspace.");
}

$stmt = $pdo->prepare("
    SELECT
        c.ch_id,
        c.chname,
        c.chtype,
        CASE WHEN cm.uid IS NULL THEN false ELSE true END AS is_member
    FROM channels c
    LEFT JOIN channel_membership cm
        ON c.ch_id = cm.ch_id
       AND cm.uid = :uid
    LEFT JOIN workspace_admins wa
        ON c.wid = wa.wid
       AND wa.uid = :uid
    WHERE c.wid = :wid
      AND (
            c.chtype = 'public'
            OR cm.uid IS NOT NULL
            OR (c.chtype = 'private' AND wa.uid IS NOT NULL)
      )
    ORDER BY c.chtype, c.chname
");
$stmt->execute([
    ":wid" => $wid,
    ":uid" => $uid
]);
$channels = $stmt->fetchAll();

$stmt = $pdo->prepare("
    SELECT u.uid, u.uname, u.nickname, u.email
    FROM users u
    JOIN workspace_memberships wm
        ON u.uid = wm.uid
    WHERE wm.wid = :wid
    ORDER BY u.uname
");
$stmt->execute([":wid" => $wid]);
$members = $stmt->fetchAll();

$stmt = $pdo->prepare("
    SELECT 1
    FROM workspace_admins
    WHERE wid = :wid AND uid = :uid
");
$stmt->execute([
    ":wid" => $wid,
    ":uid" => $uid
]);
$isAdmin = (bool) $stmt->fetch();

$stmt = $pdo->prepare("
    SELECT u.uid, u.uname, u.email, u.nickname, wa.assigned_at
    FROM users u
    JOIN workspace_admins wa
        ON u.uid = wa.uid
    WHERE wa.wid = :wid
    ORDER BY u.uname
");
$stmt->execute([":wid" => $wid]);
$admins = $stmt->fetchAll();

start_page($workspace["wname"]);
?>

<p><?= e($workspace["description"]) ?></p>

<div class="actions">
    <a class="button" href="create_channel.php?wid=<?= e($wid) ?>">Create Channel</a>

    <?php if ($isAdmin): ?>
        <a class="button secondary" href="invite_workspace.php?wid=<?= e($wid) ?>">Invite User to Workspace</a>
        <a class="button secondary" href="appoint_admin.php?wid=<?= e($wid) ?>">Appoint Admin</a>
    <?php endif; ?>
</div>

<h2>Channels</h2>

<?php foreach ($channels as $c): ?>
    <div class="card">
        <h3>
            <?php if ($c["is_member"]): ?>
                <a href="channel.php?ch_id=<?= e($c["ch_id"]) ?>">
                    <?php if ($c["chtype"] === "direct"): ?>
                        DM
                    <?php else: ?>
                        #<?= e($c["chname"]) ?>
                    <?php endif; ?>
                </a>
            <?php else: ?>
                #<?= e($c["chname"]) ?>
            <?php endif; ?>
        </h3>

        <p>Type: <?= e($c["chtype"]) ?></p>

        <?php if ($c["is_member"] && $c["chtype"] === "private"): ?>
            <a href="invite_channel.php?ch_id=<?= e($c["ch_id"]) ?>">Invite to Private Channel</a>
        <?php elseif (!$c["is_member"] && $c["chtype"] === "public"): ?>
            <a href="join_channel.php?ch_id=<?= e($c["ch_id"]) ?>">Join Public Channel</a>
        <?php endif; ?>
    </div>
<?php endforeach; ?>

<h2>Workspace Members</h2>

<ul>
    <?php foreach ($members as $m): ?>
        <li>
            <?php
                $displayName = trim($m["nickname"] ?? "") !== ""
                    ? $m["nickname"] . " (" . $m["uname"] . ")"
                    : $m["uname"];
            ?>

            <?= e($displayName) ?> — <?= e($m["email"]) ?>

            <?php if ($m["uid"] != $uid): ?>
                <a class="button small" href="start_dm.php?wid=<?= e($wid) ?>&other_uid=<?= e($m["uid"]) ?>">
                    DM
                </a>
            <?php endif; ?>
        </li>
    <?php endforeach; ?>
</ul>

<h2>Workspace Admins</h2>

<ul>
    <?php foreach ($admins as $admin): ?>
        <li>
            <?= e($admin["uname"]) ?>
            —
            <?= e($admin["email"]) ?>
        </li>
    <?php endforeach; ?>
</ul>

<?php
end_page();
?>