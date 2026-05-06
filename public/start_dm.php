<?php
require_once "../config/db.php";
require_once "../includes/auth.php";
require_once "../includes/helpers.php";

require_login();

$current_uid = current_user_id();
$wid = intval($_GET["wid"] ?? 0);
$other_uid = intval($_GET["other_uid"] ?? 0);

if ($other_uid <= 0 || $other_uid === $current_uid) {
    flash("Invalid direct message target.");
    redirect("workspace.php?wid=" . $wid);
}

$user1 = min($current_uid, $other_uid);
$user2 = max($current_uid, $other_uid);

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("
        SELECT COUNT(*) AS member_count
        FROM workspace_memberships
        WHERE wid = :wid
          AND uid IN (:current_uid, :other_uid)
    ");
    $stmt->execute([
        ":wid" => $wid,
        ":current_uid" => $current_uid,
        ":other_uid" => $other_uid
    ]);

    $row = $stmt->fetch();

    if ((int)$row["member_count"] !== 2) {
        throw new Exception("Both users must be members of the workspace.");
    }


    $stmt = $pdo->prepare("
        SELECT ch_id
        FROM direct_channel_pairs
        WHERE user1_id = :user1
          AND user2_id = :user2
    ");
    $stmt->execute([
        ":user1" => $user1,
        ":user2" => $user2
    ]);

    $existing = $stmt->fetch();

    if ($existing) {
        $pdo->commit();
        redirect("channel.php?ch_id=" . $existing["ch_id"]);
    }

    $stmt = $pdo->prepare("
        SELECT uid, uname
        FROM users
        WHERE uid IN (:user1, :user2)
    ");
    $stmt->execute([
        ":user1" => $user1,
        ":user2" => $user2
    ]);

    $userRows = $stmt->fetchAll();

    $usernames = [];
    foreach ($userRows as $row) {
        $usernames[(int)$row["uid"]] = $row["uname"];
    }

    if (!isset($usernames[$user1]) || !isset($usernames[$user2])) {
        throw new Exception("Could not find both users.");
    }

    $dm_name = "dm-" . $usernames[$user1] . "-" . $usernames[$user2];

    $stmt = $pdo->prepare("
        INSERT INTO channels (wid, chname, chtype, creator_id)
        VALUES (:wid, :chname, 'direct', :creator_id)
        RETURNING ch_id
    ");
    $stmt->execute([
        ":wid" => $wid,
        ":chname" => $dm_name,
        ":creator_id" => $current_uid
    ]);

    $channel = $stmt->fetch();
    $ch_id = $channel["ch_id"];

    $stmt = $pdo->prepare("
        INSERT INTO direct_channel_pairs (ch_id, user1_id, user2_id)
        VALUES (:ch_id, :user1, :user2)
    ");
    $stmt->execute([
        ":ch_id" => $ch_id,
        ":user1" => $user1,
        ":user2" => $user2
    ]);

    $stmt = $pdo->prepare("
        INSERT INTO channel_membership (ch_id, wid, uid)
        VALUES
            (:ch_id, :wid, :user1),
            (:ch_id, :wid, :user2)
    ");
    $stmt->execute([
        ":ch_id" => $ch_id,
        ":wid" => $wid,
        ":user1" => $user1,
        ":user2" => $user2
    ]);

    $pdo->commit();

    redirect("channel.php?ch_id=" . $ch_id);

} catch (Exception $e) {
    $pdo->rollBack();
    flash("Could not start direct message. " . $e->getMessage());
    redirect("workspace.php?wid=" . $wid);
}
?>