<?php
require_once "../config/db.php";
require_once "../includes/layout.php";

require_login();
$uid = current_user_id();

$q = trim($_GET["q"] ?? "");
$results = [];

if ($q !== "") {
    $stmt = $pdo->prepare("
        SELECT
            m.mid,
            m.body,
            m.posted_at,
            sender.uname AS sender_name,
            c.ch_id,
            c.chname,
            w.wid,
            w.wname
        FROM messages m
        JOIN channels c ON m.ch_id = c.ch_id
        JOIN workspaces w ON c.wid = w.wid
        JOIN workspace_memberships wm
            ON wm.wid = w.wid
           AND wm.uid = :uid
        JOIN channel_membership cm
            ON cm.ch_id = c.ch_id
           AND cm.uid = :uid
        JOIN users sender
            ON m.sender_id = sender.uid
        WHERE m.body ILIKE :keyword
        ORDER BY m.posted_at DESC, m.mid DESC
    ");

    $stmt->execute([
        ":uid" => $uid,
        ":keyword" => "%" . $q . "%"
    ]);

    $results = $stmt->fetchAll();
}

start_page("Search Messages");
?>

<form method="get">
    <label>Keyword</label>
    <input type="text" name="q" value="<?= e($q) ?>" placeholder="Example: perpendicular">
    <button type="submit">Search</button>
</form>

<?php if ($q !== ""): ?>
    <h2>Results for “<?= e($q) ?>”</h2>

    <?php if (!$results): ?>
        <p>No accessible messages found.</p>
    <?php endif; ?>

    <?php foreach ($results as $r): ?>
        <div class="message">
            <div class="message-meta">
                <strong><?= e($r["sender_name"]) ?></strong>
                <span><?= e($r["posted_at"]) ?></span>
            </div>

            <p><?= e($r["body"]) ?></p>

            <p class="muted">
                Workspace:
                <a href="workspace.php?wid=<?= e($r["wid"]) ?>">
                    <?= e($r["wname"]) ?>
                </a>
                |
                Channel:
                <a href="channel.php?ch_id=<?= e($r["ch_id"]) ?>">
                    #<?= e($r["chname"]) ?>
                </a>
            </p>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

<?php
end_page();
?>