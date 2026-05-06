<?php
require_once "../config/db.php";
require_once "../includes/layout.php";

require_login();
$uid = current_user_id();
$ch_id = intval($_GET["ch_id"] ?? 0);

$stmt = $pdo->prepare("
    SELECT c.ch_id, c.chname, c.chtype, c.wid, w.wname
    FROM channels c
    JOIN workspaces w ON c.wid = w.wid
    JOIN channel_membership cm ON c.ch_id = cm.ch_id
    WHERE c.ch_id = :ch_id
      AND cm.uid = :uid
");
$stmt->execute([
    ":ch_id" => $ch_id,
    ":uid" => $uid
]);
$channel = $stmt->fetch();

if (!$channel) {
    die("You do not have access to this channel.");
}

$stmt = $pdo->prepare("
    SELECT m.mid, m.body, m.posted_at, u.uname
    FROM messages m
    JOIN users u ON m.sender_id = u.uid
    WHERE m.ch_id = :ch_id
    ORDER BY m.posted_at ASC, m.mid ASC
");
$stmt->execute([":ch_id" => $ch_id]);
$messages = $stmt->fetchAll();

start_page("#" . $channel["chname"]);
?>

<p>
    Workspace:
    <a href="workspace.php?wid=<?= e($channel["wid"]) ?>">
        <?= e($channel["wname"]) ?>
    </a>
</p>

<p>Type: <?= e($channel["chtype"]) ?></p>

<div class="message-list">
    <?php foreach ($messages as $m): ?>
        <div class="message">
            <div class="message-meta">
                <strong><?= e($m["uname"]) ?></strong>
                <span><?= e($m["posted_at"]) ?></span>
            </div>
            <p><?= e($m["body"]) ?></p>
        </div>
    <?php endforeach; ?>
</div>

<form method="post" action="post_message.php">
    <input type="hidden" name="ch_id" value="<?= e($ch_id) ?>">

    <label>New Message</label>
    <textarea name="body" required></textarea>

    <button type="submit">Post Message</button>
</form>

<?php
end_page();
?>