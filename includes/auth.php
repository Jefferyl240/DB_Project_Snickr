<!-- The auth.php file manages login sessions. It provides: require login(), current user id(), current username().
The require login() function is used at the beginning of protected pages. If a user is not logged in, the page
redirects to login.php. The logged-in user’s uid is stored in: $ SESSION[“uid”]. This session value is used
for all access-control checks. -->
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function require_login() {
    if (!isset($_SESSION["uid"])) {
        header("Location: login.php");
        exit;
    }
}

function current_user_id() {
    return $_SESSION["uid"] ?? null;
}

function current_username() {
    return $_SESSION["uname"] ?? "User";
}
?>