</main>
<footer class="site-footer">
    <div class="container footer-grid">
        <div><a class="brand brand-light" href="<?= e(app_url('index.php')) ?>"><span class="brand-mark"><i class="fa-solid fa-droplet"></i></span><span>Life<span class="brand-accent">Drop</span></span></a><p>Bringing willing donors and people in need closer together.</p></div>
        <div><h3>Explore</h3><a href="<?= e(app_url('search.php')) ?>">Find a donor</a><a href="<?= e(app_url('register.php')) ?>">Become a donor</a><a href="<?= e(app_url('request.php')) ?>">Request blood</a></div>
        <div><h3>Contact</h3><p><i class="fa-regular fa-envelope"></i> support@lifedrop.local</p><p><i class="fa-solid fa-location-dot"></i> Community support network</p></div>
    </div>
    <div class="container footer-bottom"><span>&copy; <?= date('Y') ?> LifeDrop. Built to support blood donation.</span><a href="<?= e(app_url('admin/login.php')) ?>">Administrator</a></div>
</footer>
<script src="<?= e(app_url('js/script.js')) ?>" defer></script>
</body>
</html>
