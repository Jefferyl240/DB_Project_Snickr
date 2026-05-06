<?php
require_once "../config/db.php";
require_once "../includes/layout.php";

require_login();
$uid = current_user_id();

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $type = $_POST["type"] ?? "";
    $id = intval($_POST["invitation_id"] ?? 0);
    $decision = $_POST["decision"] ?? "";

    if (!in_array($decision, ["accepted", "declined"])) {
        flash("Invalid decision.");
        redirect("invitations.php");
    }

    try {
        $pdo->beginTransaction();

        if ($type === "workspace") {
            $stmt = $pdo->prepare("
                SELECT invitation_id, wid
                FROM workspace_invitation
                WHERE invitation_id = :id
                  AND invited_uid = :uid
                  AND status = 'pending'
                FOR UPDATE
            ");
            $stmt->execute([
                ":id" => $id,
                ":uid" => $uid
            ]);
            $inv = $stmt->fetch();

            if (!$inv) {
                throw new Exception("Invitation not found.");
            }

            $stmt = $pdo->prepare("
                UPDATE workspace_invitation
                SET status = :decision
                WHERE invitation_id = :id
            ");
            $stmt->execute([
                ":decision" => $decision,
                ":id" => $id
            ]);

            if ($decision === "accepted") {
                $stmt = $pdo->prepare("
                    INSERT INTO workspace_memberships (wid, uid)
                    VALUES (:wid, :uid)
                    ON CONFLICT DO NOTHING
                ");
                $stmt->execute([
                    ":wid" => $inv["wid"],
                    ":uid" => $uid
                ]);
            }
        } elseif ($type === "channel") {
            $stmt = $pdo->prepare("
                SELECT invitation_id, ch_id, wid
                FROM channel_invitations
                WHERE invitation_id = :id
                  AND invited_user_id = :uid
                  AND status = 'pending'
                FOR UPDATE
            ");
            $stmt->execute([
                ":id" => $id,
                ":uid" => $uid
            ]);
            $inv = $stmt->fetch();

            if (!$inv) {
                throw new Exception("Invitation not found.");
            }

            $stmt = $pdo->prepare("
                UPDATE channel_invitations
                SET status = :decision
                WHERE invitation_id = :id
            ");
            $stmt->execute([
                ":decision" => $decision,
                ":id" => $id
            ]);

            if ($decision === "accepted") {
                $stmt = $pdo->prepare("
                    INSERT INTO channel_membership (ch_id, wid, uid)
                    VALUES (:ch_id, :wid, :uid)
                    ON CONFLICT DO NOTHING
                ");
                $stmt->execute([
                    ":ch_id" => $inv["ch_id"],
                    ":wid" => $inv["wid"],
                    ":uid" => $uid
                ]);
            }
        }

        $pdo->commit();
        flash("Invitation updated.");
    } catch (Exception $e) {
        $pdo->rollBack();
        flash("Could not update invitation.");
    }

    redirect("invitations.php");
}

$stmt = $pdo->prepare("
    SELECT wi.invitation_id, wi.invited_at, w.wname, u.uname AS invited_by_name
    FROM workspace_invitation wi
    JOIN workspaces w ON wi.wid = w.wid
    JOIN users u ON wi.invited_by = u.uid
    WHERE wi.invited_uid = :uid
      AND wi.status = 'pending'
    ORDER BY wi.invited_at DESC
");
$stmt->execute([":uid" => $uid]);
$workspaceInvites = $stmt->fetchAll();

$stmt = $pdo->prepare("
    SELECT ci.invitation_id, ci.invited_at, c.chname, w.wname, u.uname AS invited_by_name
    FROM channel_invitations ci
    JOIN channels c ON ci.ch_id = c.ch_id
    JOIN workspaces w ON ci.wid = w.wid
    JOIN users u ON ci.invited_by = u.uid
    WHERE ci.invited_user_id = :uid
      AND ci.status = 'pending'
    ORDER BY ci.invited_at DESC
");
$stmt->execute([":uid" => $uid]);
$channelInvites = $stmt->fetchAll();

start_page("Invitations");
?>

<h2>Workspace Invitations</h2>

<?php if (!$workspaceInvites): ?>
    <p>No pending workspace invitations.</p>
<?php endif; ?>

<?php foreach ($workspaceInvites as $inv): ?>
    <div class="card">
        <p>
            Workspace: <strong><?= e($inv["wname"]) ?></strong><br>
            Invited by: <?= e($inv["invited_by_name"]) ?><br>
            At: <?= e($inv["invited_at"]) ?>
        </p>

        <form method="post" class="inline-form">
            <input type="hidden" name="type" value="workspace">
            <input type="hidden" name="invitation_id" value="<?= e($inv["invitation_id"]) ?>">
            <button name="decision" value="accepted">Accept</button>
            <button name="decision" value="declined" class="secondary">Decline</button>
        </form>
    </div>
<?php endforeach; ?>

<h2>Channel Invitations</h2>

<?php if (!$channelInvites): ?>
    <p>No pending channel invitations.</p>
<?php endif; ?>

<?php foreach ($channelInvites as $inv): ?>
    <div class="card">
        <p>
            Workspace: <strong><?= e($inv["wname"]) ?></strong><br>
            Channel: #<?= e($inv["chname"]) ?><br>
            Invited by: <?= e($inv["invited_by_name"]) ?><br>
            At: <?= e($inv["invited_at"]) ?>
        </p>

        <form method="post" class="inline-form">
            <input type="hidden" name="type" value="channel">
            <input type="hidden" name="invitation_id" value="<?= e($inv["invitation_id"]) ?>">
            <button name="decision" value="accepted">Accept</button>
            <button name="decision" value="declined" class="secondary">Decline</button>
        </form>
    </div>
<?php endforeach; ?>

<?php
end_page();
?>