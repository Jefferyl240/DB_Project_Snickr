<?php
require_once "../config/db.php";
require_once "../includes/layout.php";

require_login();

$uid = current_user_id();
$ch_id = intval($_GET["ch_id"] ?? 0);
$error = "";


$stmt = $pdo->prepare("
    SELECT ch_id, wid, chname, chtype, creator_id
    FROM channels
    WHERE ch_id = :ch_id
");
$stmt->execute([":ch_id" => $ch_id]);
$channel = $stmt->fetch();

if (!$channel) {
    die("Channel not found.");
}


if ($channel["chtype"] === "public") {
    die("Public channels do not require invitations. Workspace members can join public channels directly.");
}

if ($channel["chtype"] === "direct") {
    die("Direct channels cannot have additional invited users.");
}

if ($channel["chtype"] !== "private") {
    die("Invalid channel type.");
}


$stmt = $pdo->prepare("
    SELECT 1
    FROM workspace_admins
    WHERE wid = :wid
      AND uid = :uid
");
$stmt->execute([
    ":wid" => $channel["wid"],
    ":uid" => $uid
]);
$isAdmin = (bool) $stmt->fetch();


$isCreator = ((int)$channel["creator_id"] === (int)$uid);

if (!$isCreator && !$isAdmin) {
    start_page("Access Denied");
    ?>

    <div class="error">
        Only the private channel creator or a workspace administrator can invite users to this private channel.
    </div>

    <p>
        Private channels are invite-only. You need to be either the channel creator or a workspace administrator to invite additional members.
    </p>

    <p>
        <a href="channel.php?ch_id=<?= e($ch_id) ?>">Back to Channel</a>
    </p>

    <?php
    end_page();
    exit;
}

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

        if ((int)$invited["uid"] === (int)$uid) {
            throw new Exception("You cannot invite yourself.");
        }


        $stmt = $pdo->prepare("
            SELECT 1
            FROM workspace_memberships
            WHERE wid = :wid
              AND uid = :invited_uid
        ");
        $stmt->execute([
            ":wid" => $channel["wid"],
            ":invited_uid" => $invited["uid"]
        ]);

        if (!$stmt->fetch()) {
            throw new Exception("Invited user is not a workspace member.");
        }


        $stmt = $pdo->prepare("
            SELECT 1
            FROM channel_membership
            WHERE ch_id = :ch_id
              AND uid = :invited_uid
        ");
        $stmt->execute([
            ":ch_id" => $channel["ch_id"],
            ":invited_uid" => $invited["uid"]
        ]);

        if ($stmt->fetch()) {
            throw new Exception("User is already a member of this channel.");
        }


        $stmt = $pdo->prepare("
            INSERT INTO channel_invitations
                (ch_id, wid, invited_user_id, invited_by, status)
            VALUES
                (:ch_id, :wid, :invited_user_id, :invited_by, 'pending')
        ");

        $stmt->execute([
            ":ch_id" => $channel["ch_id"],
            ":wid" => $channel["wid"],
            ":invited_user_id" => $invited["uid"],
            ":invited_by" => $uid
        ]);

        flash("Private channel invitation sent.");
        redirect("channel.php?ch_id=" . $ch_id);

    } catch (Exception $e) {
        $error = "Could not send invitation: " . $e->getMessage();
    }
}

start_page("Invite User to Private Channel #" . $channel["chname"]);
?>

<?php if ($error): ?>
    <div class="error"><?= e($error) ?></div>
<?php endif; ?>

<p>
    Only the channel creator or a workspace admin can invite users to this private channel.
</p>

<form method="post">
    <label>User Email</label>
    <input type="email" name="email" required>

    <button type="submit">Send Private Channel Invitation</button>
</form>

<p>
    <a href="channel.php?ch_id=<?= e($ch_id) ?>">Back to Channel</a>
</p>

<?php
end_page();
?>