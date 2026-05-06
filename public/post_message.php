<?php
require_once "../config/db.php";
require_once "../includes/auth.php";
require_once "../includes/helpers.php";

require_login();

$uid = current_user_id();
$ch_id = intval($_POST["ch_id"] ?? 0);
$body = trim($_POST["body"] ?? "");

if ($body === "") {
    flash("Message cannot be empty.");
    redirect("channel.php?ch_id=" . $ch_id);
}

try {
    $stmt = $pdo->prepare("
        INSERT INTO messages (ch_id, sender_id, body)
        VALUES (:ch_id, :sender_id, :body)
    ");

    $stmt->execute([
        ":ch_id" => $ch_id,
        ":sender_id" => $uid,
        ":body" => $body
    ]);

    redirect("channel.php?ch_id=" . $ch_id);
} catch (PDOException $e) {
    flash("You are not allowed to post in this channel.");
    redirect("dashboard.php");
}
?>