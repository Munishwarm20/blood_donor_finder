<?php
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'Donate Blood, Save Lives';
require __DIR__ . '/includes/header.php';
?>
<section class="hero">
    <div class="container hero-grid">
        <div class="hero-copy">
            <span class="eyebrow"><i class="fa-solid fa-heart-pulse"></i> A little kindness goes a long way</span>
            <h1>Donate Blood,<br><span>Save Lives.</span></h1>
            <p>Every donation can make a difference. Join a caring community and help connect people with willing blood donors near them.</p>
            <div class="hero-actions"><a class="button" href="register.php">Become a donor <i class="fa-solid fa-arrow-right"></i></a><a class="button button-outline" href="search.php">Find blood donors</a></div>
            <div class="hero-note"><i class="fa-solid fa-shield-heart"></i> Your contact details stay private unless you choose to share them.</div>
        </div>
        <div class="hero-art" aria-label="Donate blood and help your community"><div class="hero-circle"><i class="fa-solid fa-droplet"></i></div><div class="floating-card"><span class="live-dot"></span> Your kindness matters</div><div class="hero-stats"><strong>One donation</strong><span>can bring hope to someone in need.</span></div></div>
    </div>
</section>
<section class="section" id="about"><div class="container split-section"><div><span class="eyebrow">About LifeDrop</span><h2>Making it easier to show up for one another.</h2></div><div><p class="lead">LifeDrop is a community-led directory that helps people discover registered, willing donors by blood group and city.</p><p>We make introductions easier while keeping donor contact details private. A donor decides whether to approve each contact request. Always follow qualified medical professionals for compatibility, eligibility and treatment decisions.</p></div></div></section>
<section class="section section-soft"><div class="container"><div class="section-heading"><span class="eyebrow">Simple, thoughtful, connected</span><h2>How it works</h2><p>Three clear steps to help your community connect.</p></div><div class="card-grid three">
    <article class="feature-card"><span class="step-number">01</span><div class="icon-box"><i class="fa-solid fa-user-plus"></i></div><h3>Join the community</h3><p>Register as a donor or create an account to submit a blood request.</p></article>
    <article class="feature-card"><span class="step-number">02</span><div class="icon-box"><i class="fa-solid fa-magnifying-glass"></i></div><h3>Find a match nearby</h3><p>Search available donors by blood group and city without exposing their private details.</p></article>
    <article class="feature-card"><span class="step-number">03</span><div class="icon-box"><i class="fa-solid fa-handshake-angle"></i></div><h3>Connect with consent</h3><p>Send a contact request. Donors choose whether to share their contact information.</p></article>
</div></div></section>
<section class="awareness"><div class="container awareness-inner"><div class="awareness-icon"><i class="fa-solid fa-heart"></i></div><div><span class="eyebrow eyebrow-light">A gentle reminder</span><h2>Every donor deserves a safe, informed choice.</h2><p>This directory does not verify blood compatibility or medical eligibility. Confirm all medical decisions with the treating healthcare team.</p></div><a class="button button-white" href="request.php">Submit a blood request</a></div></section>
<section class="section"><div class="container"><div class="section-heading"><span class="eyebrow">Designed with care</span><h2>Support that puts people first</h2></div><div class="card-grid four">
    <article class="mini-feature"><i class="fa-solid fa-lock"></i><h3>Privacy by design</h3><p>Donor phone and email stay hidden until a donor approves a request.</p></article>
    <article class="mini-feature"><i class="fa-solid fa-location-dot"></i><h3>Local connections</h3><p>Find community donors by city and blood group.</p></article>
    <article class="mini-feature"><i class="fa-solid fa-heart-circle-plus"></i><h3>Donor-led choice</h3><p>Manage your availability and decide which requests to accept.</p></article>
    <article class="mini-feature"><i class="fa-solid fa-mobile-screen-button"></i><h3>Works on any screen</h3><p>Use the responsive service on desktop, tablet or mobile.</p></article>
</div></div></section>
<section class="cta-strip"><div class="container cta-inner"><div><h2>Ready to make a difference?</h2><p>Sign up as a willing donor and let your community know you are here.</p></div><a class="button" href="register.php">Register as a donor <i class="fa-solid fa-arrow-right"></i></a></div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
