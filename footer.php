<footer class="gc-footer">
    <hr>
    <div class="gc-footer-inner">
        <div class="gc-footer-brand">
            <strong>GreenCommute APU</strong>
            <p>Campus Sustainable Transport &amp; LRT Station Share Logger</p>
        </div>


       <nav class="gc-footer-links" aria-label="Footer navigation">
            <a href="dashboard.php">Home</a>
            <a href="verifier_dashboard.php">Verifier</a>
            <a href="contactus.php">Contact Us</a>
        </nav>

        <p class="gc-footer-copy">&copy; <?php echo date("Y"); ?> GreenCommute APU. All Rights Reserved.</p>

    </div>
</footer>

<style>
    .gc-footer{
        margin-top: 32px;
        font-family: Verdana, Geneva, Tahoma, sans-serif;
        color: #333;
        background-color: white;
    }
    .gc-footer hr{
        border: 0;
        border-top: 1px solid #ccc;
        margin: 0 0 16px 0;
    }
    .gc-footer-inner{
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        padding: 0 4px 16px 4px;
    }
    .gc-footer-brand p,
    .gc-footer-copy{
        margin: 4px 0 0 0;
        font-size: 0.9rem;
    }
    .gc-footer-links{
        display: flex;
        flex-wrap: wrap;
        gap: 14px;
    }
    .gc-footer-links a{
        color: #1b5e20;
        text-decoration: none;
    }
    .gc-footer-links a:hover{
        text-decoration: underline;
    }
</style>
