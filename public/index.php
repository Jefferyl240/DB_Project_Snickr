<?php
require_once "../includes/layout.php";

start_page("Welcome to snickr");
?>

<p>snickr is a simple workspace and channel messaging system.</p>

<div class="actions">
    <a class="button" href="register.php">Create Account</a>
    <a class="button secondary" href="login.php">Login</a>
</div>

<?php
end_page();
?>