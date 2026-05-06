<?php
require_once "../config/db.php";
require_once "../includes/layout.php";

require_login();
$uid = current_user_id();
$wid = intval($_GET["wid"] ?? 0);
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $chname = trim($_POST["chname"] ?? "");
    $chtype = $_POST["chtype"] ?? "public";

    if ($chname === "") {
        $error = "Channel name is required.";
    } elseif (!in_array($chtype, ["public", "private"])) {
        $error = "Invalid channel type.";
    } else {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("
                WITH new_channel AS (
                    INSERT INTO channels (wid, chname, chtype, creator_id)
                    SELECT :wid, :chname, :chtype, :uid
                    WHERE EXISTS (
                        SELECT 1
                        FROM workspace_memberships
                        WHERE wid = :wid AND uid = :uid
                    )
                    RETURNING ch_id, wid, creator_id
                )
                INSERT INTO channel_membership (ch_id, wid, uid)
                SELECT ch_id, wid, creator_id
                FROM new_channel
                RETURNING ch_id
            ");

            $stmt->execute([
                ":wid" => $wid,
                ":chname" => $chname,
                ":chtype" => $chtype,
                ":uid" => $uid
            ]);

            $row = $stmt->fetch();

            if (!$row) {
                throw new Exception("Not authorized.");
            }

            $pdo->commit();
            redirect("channel.php?ch_id=" . $row["ch_id"]);
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "Could not create channel. Check authorization or duplicate name.";
        }
    }
}

start_page("Create Channel");
?>

<?php if ($error): ?>
    <div class="error"><?= e($error) ?></div>
<?php endif; ?>

<form method="post">
    <label>Channel Name</label>
    <input type="text" name="chname" required>

    <label>Channel Type</label>
    <select name="chtype">
        <option value="public">Public</option>
        <option value="private">Private</option>
    </select>

    <button type="submit">Create Channel</button>
</form>

<?php
end_page();
?>