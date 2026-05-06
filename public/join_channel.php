<?php
require_once "../config/db.php";
require_once "../includes/auth.php";
require_once "../includes/helpers.php";

require_login();
$uid = current_user_id();
$ch_id = intval($_GET["ch_id"] ?? 0);

try {
    $stmt = $pdo->prepare("
        INSERT INTO channel_membership (ch_id, wid, uid)
        SELECT c.ch_id, c.wid, :uid
        FROM channels c
        JOIN workspace_memberships wm
            ON c.wid = wm.wid
           AND wm.uid = :uid
        WHERE c.ch_id = :ch_id
          AND c.chtype = 'public'
        ON CONFLICT DO NOTHING
        RETURNING ch_id
    ");

    $stmt->execute([
        ":uid" => $uid,
        ":ch_id" => $ch_id
    ]);

    $row = $stmt->fetch();

    if ($row) {
        flash("Joined public channel.");
        redirect("channel.php?ch_id=" . $ch_id);
    } else {
        flash("Could not join channel.");
        redirect("dashboard.php");
    }
} catch (PDOException $e) {
    flash("Could not join channel.");
    redirect("dashboard.php");
}
?>