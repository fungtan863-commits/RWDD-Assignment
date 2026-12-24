<style>
    html,
    body {
        margin: 0;
        padding: 0;
    }

    .site-header,
    .site-header * {
        box-sizing: border-box;
    }

    .site-header a {
    display: flex;
    align-items: center;
    justify-content: center;
}

    /* Desktop mode (above 430px) */
    .site-header {
        position: sticky;
        top: 0;
        left: 0;
        width: 100%;
        z-index: 1000;
        background-color: #95d5b2;
        display: flex;
        align-items: center;
        justify-content: center;
        height: 80px;
        padding: 10px 32px;
    }

    .site-header__profile {
        position: absolute;
        right: 32px;
        width: 48px;
        height: 48px;
        object-fit: contain;
        display: block;
    }

    .site-header__logo {
        height: 60px;
        width: auto;
        max-width: calc(100% - 140px);
        object-fit: contain;
        display: block;
        border-radius: 4px;
    }

    /* Phone mode (430px and below) */
    @media (max-width: 430px) {
        .site-header {
            height: 85px;
            padding: 8px 14px;
        }

        .site-header__profile {
            right: 14px;
            width: 69px;
            height: 69px;
        }

        .site-header__logo {
            height: 69px;
            max-width: calc(100% - 120px);
        }
    }
</style>

<header class="site-header">
    <a href="profile.php">
        <img
        class="site-header__profile"
        src="images/user-profile.png"
        alt="User Profile"
    >
</a>
   
    <img
        class="site-header__logo"
        src="images/logo.png"
        alt="APU GreenCommute - APIIT Education Group"
    >
</header>

