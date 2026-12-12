<?php
session_start();

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/workspace.php';
require_once __DIR__ . '/includes/membership.php';

$accountUser = current_account($conn);
$isLoggedIn = $accountUser !== null;
if ($accountUser) {
    $profile = member_record($conn, (int)$accountUser['user_id']);
    $accountUser['membership_no'] = $profile['membership_no'] ?? null;
}
$tiers = active_tiers($conn);
$showSetup = !$isLoggedIn && in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1', '::ffff:127.0.0.1'], true)
    && !$conn->query('SELECT user_id FROM users WHERE role_id = 3 LIMIT 1')->fetch_row();
$canApply = $isLoggedIn && in_array((int)$accountUser['role_id'], [NON_MEMBER, MEMBER], true);

?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Membership Management System</title>
    <?php workspace_assets(''); ?>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="workspace-body">
<?php workspace_header($accountUser, 'index.php', '', publicPage: true); ?>
<main id="workspace-main" tabindex="-1">
<!-- Hero Section -->
<section class="hero-section" id="home">
    <div class="container">
        <div class="row align-items-center g-5">

            <div class="col-lg-6">

                <span class="hero-label">
                    <i class="bi bi-stars me-2"></i>
                    Membership & Subscription Management
                </span>

                <h1 class="hero-title mt-4">
                    Build Your Future.
                    <span>Grow Together.</span>
                </h1>

                <p class="hero-description mt-3">
                    Join a professional community dedicated to knowledge,
                    development and excellence in the finance industry.
                    Manage your membership journey with ease.
                </p>

                <div class="d-flex flex-wrap gap-3 mt-4">

                    <a href="<?= $isLoggedIn ? 'dashboard.php' : 'auth/register.php' ?>"
                       class="btn btn-home-primary btn-lg">
                        Get Started
                        <i class="bi bi-arrow-right ms-2"></i>
                    </a>

                    <a href="#categories"
                       class="btn btn-home-outline btn-lg">
                        Explore Membership
                    </a>

                </div>

                <div class="hero-note mt-4">
                    <i class="bi bi-check-circle-fill me-2"></i>
                    Your professional journey starts here.
                </div>

            </div>

            <div class="col-lg-6">

                <div class="hero-visual">

                    <div class="hero-icon">
                        <i class="bi bi-mortarboard-fill"></i>
                    </div>

                    <div class="hero-floating-card floating-card-one">
                        <i class="bi bi-person-check-fill"></i>
                        Professional Growth
                    </div>

                    <div class="hero-floating-card floating-card-two">
                        <i class="bi bi-award-fill"></i>
                        Recognise Your Potential
                    </div>

                    <div class="hero-visual-text">
                        <h3>Connect. Learn. Achieve.</h3>
                        <p>Be part of a growing professional community.</p>
                    </div>

                </div>

            </div>

        </div>
    </div>
</section>


<!-- About Section -->
<section class="about-section py-5" id="about">
    <div class="container">

        <div class="section-heading text-center mb-5">
            <span class="section-label">ABOUT US</span>

            <h2>Supporting Your Professional Journey</h2>

            <p>
                A platform designed to simplify membership
                and subscription management.
            </p>
        </div>

        <div class="row align-items-center g-4">

            <div class="col-lg-6">
                <div class="about-illustration">
                    <i class="bi bi-people-fill"></i>
                </div>
            </div>

            <div class="col-lg-6">

                <h3>A Community for Professional Excellence</h3>

                <p>
                    The Membership and Subscription Management System
                    provides a convenient way to register, apply for
                    membership, manage subscriptions and track payments.
                </p>

                <p>
                    Whether you are starting your professional journey
                    or looking to advance your career, explore the
                    membership opportunities available.
                </p>

                <a href="#categories" class="text-link">
                    Explore membership categories
                    <i class="bi bi-arrow-right ms-2"></i>
                </a>

            </div>

        </div>
    </div>
</section>


<!-- Membership Categories -->
<section class="categories-section py-5" id="categories">
    <div class="container">

        <div class="section-heading text-center mb-5">
            <span class="section-label">MEMBERSHIP</span>

            <h2>Find Your Membership Category</h2>
            <a class="d-inline-block mt-2" href="membership_tier/category_list.php">Browse categories and fees</a>

            <p>
                Explore the available membership categories
                and find the right path for your career.
            </p>
        </div>

        <div class="row g-4">
            <?php foreach ($tiers as $tier): ?>
                <div class="col-md-6 col-lg-4">
                    <article class="membership-card h-100">
                        <div class="membership-icon green-icon" aria-hidden="true"><i class="bi bi-award-fill"></i></div>
                        <h3 class="h4"><?= h($tier['name']) ?></h3>
                        <p><?= h($tier['eligibility_notes']) ?></p>
                        <p class="fw-semibold"><?= h(money($tier['new_membership_fee'])) ?> per year</p>
                        <?php if ($canApply): ?>
                            <a href="membership_application/application.php?tier_id=<?= h($tier['category_id']) ?>">View application options</a>
                        <?php endif; ?>
                    </article>
                </div>
            <?php endforeach; ?>
            <?php if (!$tiers): ?><p class="text-secondary">No tiers are currently open for applications.</p><?php endif; ?>
        </div>

    </div>
</section>


<!-- Benefits Section -->
<section class="benefits-section py-5" id="benefits">
    <div class="container">

        <div class="section-heading text-center mb-5">
            <span class="section-label">WHY JOIN US?</span>

            <h2>Make Your Membership Journey Easier</h2>
        </div>

        <div class="row g-4">

            <div class="col-md-4">
                <div class="benefit-card">
                    <i class="bi bi-laptop"></i>

                    <h4>Easy Online Access</h4>

                    <p>
                        Access your membership information
                        through one convenient platform.
                    </p>
                </div>
            </div>

            <div class="col-md-4">
                <div class="benefit-card">
                    <i class="bi bi-file-earmark-check"></i>

                    <h4>Simple Applications</h4>

                    <p>
                        Submit membership applications and
                        keep track of their progress.
                    </p>
                </div>
            </div>

            <div class="col-md-4">
                <div class="benefit-card">
                    <i class="bi bi-credit-card"></i>

                    <h4>Payment Management</h4>

                    <p>
                        Manage subscription payments and
                        access your payment information.
                    </p>
                </div>
            </div>

        </div>

    </div>
</section>


<!-- Call To Action -->
<section class="cta-section py-5">
    <div class="container">

        <div class="cta-content text-center">

            <span class="section-label">GET STARTED</span>

            <h2>Ready to Begin Your Professional Journey?</h2>

            <p>
                Create your account today and explore
                the membership opportunities available.
            </p>

            <a href="<?= $isLoggedIn ? 'dashboard.php' : 'auth/register.php' ?>"
               class="btn btn-home-primary btn-lg mt-3">
                Create Your Account
                <i class="bi bi-arrow-right ms-2"></i>
            </a>

            <p class="cta-note mt-3">
                Already have an account?
                <a href="auth/login.php">Sign in here</a>
            </p>

        </div>

    </div>
</section>


<!-- Footer -->
</main>
<footer class="home-footer" id="contact">
    <div class="container">

        <div class="row g-4">

            <div class="col-md-6">
                <h5>
                    <i class="bi bi-mortarboard-fill me-2"></i>
                    Membership System
                </h5>

                <p>
                    Simplifying membership and subscription
                    management for finance professionals.
                </p>
            </div>

            <div class="col-md-3">
                <h6>Quick Links</h6>

                <ul class="footer-links">
                    <li><a href="#home">Home</a></li>
                    <li><a href="#about">About</a></li>
                    <li><a href="#categories">Membership</a></li>
                    <li><a href="#benefits">Benefits</a></li>
                </ul>
            </div>

            <div class="col-md-3">
                <h6>Account</h6>

                <ul class="footer-links">
                    <li><a href="auth/login.php">Sign In</a></li>
                    <li><a href="auth/register.php">Register</a></li>
                    <?php if ($showSetup): ?><li><a href="admin/setup.php">Set up the first manager</a></li><?php endif; ?>
                </ul>
            </div>

        </div>

        <hr>

        <div class="text-center footer-bottom">
            <p>
                &copy; <?php echo date('Y'); ?>
                Membership and Subscription Management System.
                All rights reserved.
            </p>
        </div>

    </div>
</footer>




</body>
</html>
