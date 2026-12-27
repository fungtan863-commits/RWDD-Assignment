<!-- Admin Navigation Bar -->
 <?php
// Label => file. Change the filenames to match yours.
$links = [
    'Home'         => 'navAdmin.php',
    'Members'      => 'members.php',
    'Achievements' => 'viewAchievements.php',
    'About'        => 'aboutus.php',
    'Logout'       => 'signout.php',
];
$current = basename($_SERVER['PHP_SELF']);
?>
<style>
    .topnav { display: flex; flex-wrap: wrap; justify-content: center; gap: 4px;
              padding: 10px 16px; background: #264653; font-family: "Segoe UI", sans-serif; }
    .topnav a, .topnav a:visited { color: #fafafa; text-decoration: none;
              padding: 8px 18px; border-radius: 8px; }
    .topnav a:hover, .topnav a:focus-visible, .topnav a.active { background: #95d5b2; color: #1b4332; }
    .topnav a.logout { margin-left: 24px; border: 1px solid #95d5b2; }
</style>

<nav class="topnav">
<?php foreach ($links as $label => $file): ?>
    <?php
    $class = '';
    if ($file === $current)     $class = 'active';
    if ($file === 'logout.php') $class = 'logout';
    ?>
    <a href="<?= $file ?>" class="<?= $class ?>"><?= $label ?></a>
<?php endforeach; ?>
</nav>
<hr>
    <a href="adminhomepage.php">Home</a> |
    <a href="members.php">Members</a> |
    <a href="viewAchievements.php">Achievements</a> |
    <a href="aboutus.php">About</a> |
    <a href="signout.php">Logout</a> |

<hr>