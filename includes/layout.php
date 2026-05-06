<?php
require_once __DIR__ . "/helpers.php";
require_once __DIR__ . "/auth.php";

function start_page($title = "snickr") {
    $safeTitle = e($title);
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <title><?= $safeTitle ?></title>
        <link rel="stylesheet" href="style.css">
    </head>
    <body>

    <header class="topbar">
        <div class="brand">
            <a href="dashboard.php">snickr</a>
        </div>

        <nav class="nav">
            <?php if (current_user_id()): ?>
                <a href="dashboard.php">Dashboard</a>
                <a href="profile.php">Profile</a>
                <a href="invitations.php">Invitations</a>
                <a href="search.php">Search</a>
                <a href="logout.php">Logout</a>
            <?php else: ?>
                <a href="index.php">Home</a>
                <a href="login.php">Login</a>
                <a href="register.php">Register</a>
            <?php endif; ?>
        </nav>
    </header>

    <main class="container">
        <?php show_flash(); ?>
        <h1><?= $safeTitle ?></h1>
    <?php
}

function end_page() {
    ?>
    </main>

    <footer class="footer">
        <p>Snickr Project</p>
    </footer>

    </body>
    </html>
    <?php
}
?>