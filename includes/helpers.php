<!-- The helpers.php file contains reusable helper functions. 
These functions are used to simplify common tasks throughout the application.
example: e() for escaping output, redirect() for redirecting to another page, and flash() for displaying temporary messages. -->
<?php
function e($value) {
    return htmlspecialchars($value ?? "", ENT_QUOTES, "UTF-8");
}

function redirect($url) {
    header("Location: " . $url);
    exit;
}

function flash($message) {
    $_SESSION["flash"] = $message;
}

function show_flash() {
    if (!empty($_SESSION["flash"])) {
        echo '<div class="flash">' . e($_SESSION["flash"]) . '</div>';
        unset($_SESSION["flash"]);
    }
}
?>