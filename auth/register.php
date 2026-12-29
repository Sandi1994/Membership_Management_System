<?php

session_start();
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/workspace.php';
require_once __DIR__ . '/../includes/membership.php';
require_once __DIR__ . '/../includes/email_service.php';

form_token();
$error = '';
$f_name = field($_POST, 'f_name');
$l_name = field($_POST, 'l_name');
$email = field($_POST, 'email');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        check_form_token();
        $password = $_POST['password'] ?? '';
        if (!is_string($password) || $password !== ($_POST['confirm_password'] ?? '')) {
            throw new DomainException('Passwords do not match.');
        }
        validate_account_details($f_name, $l_name, $email, $password);
        $user = create_account($conn, $f_name, $l_name, $email, $password, NON_MEMBER);
        try {
            $notificationKey = 'registered:' . $user['user_id'];
            notify_member($conn, $user + ['f_name' => $f_name, 'l_name' => $l_name], $notificationKey,
                'Membership account created', 'Your account is ready. Sign in to apply for membership.',
                event: 'Member Registration');
            $emailStatus = send_notification_now($conn, (int)$user['user_id'], $notificationKey, $mailFrom);
            if ($emailStatus === 'Failed') {
                error_log('Registration email delivery failed for user ID ' . (int)$user['user_id'] . '.');
            }
        } catch (Throwable $mailError) {
            error_log('Registration message: ' . $mailError->getMessage());
        }
        sign_in($user);
        $_SESSION['registration_user_no'] = $user['user_no'];
        header('Location: register.php', true, 303);
        exit;
    } catch (mysqli_sql_exception $failure) {
        $error = $failure->getCode() === 1062 ? 'This email address is already registered.' : request_error($failure);
    } catch (Throwable $failure) {
        $error = request_error($failure);
    }
}
$registrationUserNo = $_SESSION['registration_user_no'] ?? '';
$registrationSuccess = $registrationUserNo !== '';
unset($_SESSION['registration_user_no']);
if (!empty($_SESSION['user_id']) && !$registrationSuccess && $_SERVER['REQUEST_METHOD'] === 'GET') {
    header('Location: ../dashboard.php');
    exit;
}
form_token();
$account = $registrationSuccess ? current_account($conn) : null;
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Create Account | MemberConnect</title>

    <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/css/icons.css">

    <!-- Custom CSS -->
    <link rel="stylesheet"
          href="../assets/css/style.css">
    <script src="../assets/js/forms.js?v=20261213-no-required-note" defer></script>

    <style>

        .register-content {
            max-width: 440px;
        }

        .register-content .login-heading {
            margin-bottom: 25px;
        }

        .register-content .mb-3 {
            margin-bottom: 17px !important;
        }

        .register-content .login-btn {
            margin-top: 8px;
        }

        /* Registration success modal */

        .success-modal {
            border: none;
            border-radius: 20px;
            overflow: hidden;
        }

        .success-modal .modal-body {
            padding: 35px;
        }

        .success-icon {
            width: 75px;
            height: 75px;
            border-radius: 50%;
            background: #e8edf6;
            color: #53689f;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 38px;
            margin: 0 auto 20px;
        }

        .application-message {
            background: #edf7f5;
            border-radius: 12px;
            padding: 18px;
            margin: 22px 0;
            color: #465d59;
            font-size: 14px;
        }

        .membership-options {
            display: flex;
            gap: 15px;
            text-align: left;
            margin-top: 22px;
        }

        .membership-option {
            flex: 1;
            min-width: 0;
            padding: 20px;
            border: 1px solid #dee2e6;
            border-radius: 14px;
            background: #fff;
        }

        .membership-option.apply-option {
            border: 2px solid #91a1c8;
            background: #f5f6fb;
        }

        .membership-option h6 {
            font-weight: 700;
            margin-bottom: 8px;
        }

        .membership-option p {
            color: #6c757d;
            font-size: 13px;
            min-height: 40px;
        }

        .apply-btn,
        .continue-btn {
            display: block;
            width: 100%;
            border-radius: 9px;
            padding: 11px 12px;
            font-weight: 600;
            text-decoration: none;
            text-align: center;
        }

        .apply-btn {
            background: #344b78;
            color: #fff;
            border: 1px solid #344b78;
        }

        .apply-btn:hover {
            background: #293b63;
            border-color: #293b63;
            color: #fff;
        }

        .continue-btn {
            background: #fff;
            color: #2871b8;
            border: 1px solid #2871b8;
        }

        .continue-btn:hover {
            background: #2871b8;
            color: #fff;
        }

        @media (max-width: 575.98px) {

            .success-modal .modal-body {
                padding: 25px 18px;
            }

            .membership-options {
                flex-direction: column;
            }

            .membership-option p {
                min-height: 0;
            }
        }

    </style>

</head>


<body>
<div class="login-wrapper">
    <section class="login-section">
        <div class="back-link"><a href="login.php"><i class="bi bi-arrow-left"></i> Back to sign in</a></div>
        <div class="login-content register-content">

            <div class="login-heading">

                <h1>Create an account</h1>

                <p>
                    Register to apply for membership and track your applications.
                </p>

            </div>


            <!-- Error message -->

            <?php if ($error !== ''): ?>

                <div class="alert alert-danger" role="alert">

                    <?= htmlspecialchars(
                        $error,
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>

                </div>

            <?php endif; ?>


            <form method="POST" action="">

                <input type="hidden"
                       name="csrf_token"
                       value="<?= htmlspecialchars(
                           $_SESSION['csrf_token'],
                           ENT_QUOTES,
                           'UTF-8'
                       ) ?>">


                <!-- FIRST NAME -->

                <div class="mb-3">

                    <label for="f_name" class="form-label">

                        First Name<span class="text-danger">*</span>

                    </label>

                    <input type="text"
                           class="form-control"
                           id="f_name"
                           name="f_name"
                           placeholder="Enter your first name"
                           value="<?= htmlspecialchars(
                               $f_name,
                               ENT_QUOTES,
                               'UTF-8'
                           ) ?>"
                           maxlength="255"
                           autocomplete="given-name"
                           required>

                </div>


                <!-- LAST NAME -->

                <div class="mb-3">

                    <label for="l_name" class="form-label">

                        Last Name<span class="text-danger">*</span>

                    </label>

                    <input type="text"
                           class="form-control"
                           id="l_name"
                           name="l_name"
                           placeholder="Enter your last name"
                           value="<?= htmlspecialchars(
                               $l_name,
                               ENT_QUOTES,
                               'UTF-8'
                           ) ?>"
                           maxlength="255"
                           autocomplete="family-name"
                           required>

                </div>


                <!-- EMAIL -->

                <div class="mb-3">

                    <label for="email" class="form-label">

                        Email Address<span class="text-danger">*</span>

                    </label>

                    <input type="email"
                           class="form-control"
                           id="email"
                           name="email"
                           placeholder="Enter your email"
                           value="<?= htmlspecialchars(
                               $email,
                               ENT_QUOTES,
                               'UTF-8'
                           ) ?>"
                           maxlength="255"
                           autocomplete="email"
                           required>

                </div>


                <!-- NEW PASSWORD -->

                <div class="mb-3">

                    <label for="password" class="form-label">

                        Choose a New Password<span class="text-danger">*</span>

                    </label>

                    <input type="password"
                           class="form-control"
                           id="password"
                           name="password"
                           placeholder="Choose a new password"
                           minlength="8"
                           autocomplete="new-password"
                           aria-describedby="passwordRequirements"
                           required>


                    <div class="form-text mt-2"
                         id="passwordRequirements">

                        Your password must include:

                    </div>


                    <ul class="list-unstyled small mt-2 mb-0"
                        id="passwordRules">

                        <li class="password-rule text-muted"
                            data-rule="length">

                            <i class="bi bi-circle me-1"></i>
                            At least 8 characters

                        </li>

                        <li class="password-rule text-muted"
                            data-rule="uppercase">

                            <i class="bi bi-circle me-1"></i>
                            At least one uppercase letter (A–Z)

                        </li>

                        <li class="password-rule text-muted"
                            data-rule="lowercase">

                            <i class="bi bi-circle me-1"></i>
                            At least one lowercase letter (a–z)

                        </li>

                        <li class="password-rule text-muted"
                            data-rule="number">

                            <i class="bi bi-circle me-1"></i>
                            At least one number (0–9)

                        </li>

                        <li class="password-rule text-muted"
                            data-rule="special">

                            <i class="bi bi-circle me-1"></i>
                            At least one special character (e.g. !@#$%)

                        </li>

                    </ul>

                </div>


                <!-- CONFIRM NEW PASSWORD -->

                <div class="mb-3">

                    <label for="confirm_password" class="form-label">

                        Confirm New Password<span class="text-danger">*</span>

                    </label>

                    <input type="password"
                           class="form-control"
                           id="confirm_password"
                           name="confirm_password"
                           placeholder="Enter your new password again"
                           minlength="8"
                           autocomplete="new-password"
                           aria-describedby="passwordMatchMessage"
                           required>

                    <div class="small mt-2"
                         id="passwordMatchMessage"
                         aria-live="polite"></div>

                </div>


                <!-- REGISTER BUTTON -->

                <button type="submit"
                        class="btn btn-register-submit w-100 mt-2">

                    Create Account

                    <i class="bi bi-arrow-right ms-2"></i>

                </button>

            </form>



            <div class="register-link"><p>Already have an account? <a href="login.php">Sign In</a></p></div>
            <div class="secure-note"><i class="bi bi-shield-check" aria-hidden="true"></i> Secure MemberConnect Portal</div>
        </div>
        <footer class="login-footer">© <?= date('Y') ?> MemberConnect. All rights reserved.</footer>
    </section>
    <section class="welcome-section" aria-label="Membership portal welcome">
        <div class="welcome-decoration decoration-one"></div><div class="welcome-decoration decoration-two"></div>
        <div class="welcome-content">
            <div class="brand-logo"><div class="brand-icon"><i class="bi bi-mortarboard-fill" aria-hidden="true"></i></div><span>Member<span class="brand-highlight">Connect</span></span></div>
            <div class="welcome-message">
                <span class="welcome-tag">BECOME A PART OF OUR COMMUNITY</span>
                <h1>Your journey<br><span>begins here.</span></h1>
                <p>Create your account to explore membership opportunities, submit applications and manage your professional membership.</p>
                <div class="welcome-features">
                    <div><i class="bi bi-check-circle-fill"></i> Simple account registration</div>
                    <div><i class="bi bi-check-circle-fill"></i> Apply for membership online</div>
                    <div><i class="bi bi-check-circle-fill"></i> Manage your membership journey</div>
                    <div><i class="bi bi-check-circle-fill"></i> Access your account anytime</div>
                </div>
            </div>
            <div class="welcome-bottom"><span>MEMBERSHIP</span><span class="bottom-dot"></span><span>DEVELOPMENT</span><span class="bottom-dot"></span><span>EXCELLENCE</span></div>
        </div>
    </section>
</div>

<!-- REGISTRATION SUCCESS MODAL -->

<div class="modal fade"
     id="registrationSuccessModal"
     tabindex="-1"
     aria-labelledby="registrationSuccessTitle"
     aria-hidden="true">

    <div class="modal-dialog modal-dialog-centered modal-lg">

        <div class="modal-content success-modal">

            <div class="modal-body text-center">


                <div class="success-icon">

                    <i class="bi bi-check-lg"></i>

                </div>


                <h4 class="fw-bold mb-2"
                    id="registrationSuccessTitle">

                    Registration Successful!

                </h4>


                <p class="text-muted">

                    Your account has been created successfully.

                </p>


                <div class="application-message">

                    <div class="small text-muted mb-1">

                        Your User Number

                    </div>


                    <div class="fs-3 fw-bold text-success">

                        <?= htmlspecialchars(
                            $registrationUserNo,
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>

                    </div>


                    <p class="small mb-0 mt-2">

                        Keep this number safe. You can use it or
                        your email address to sign in.

                    </p>

                </div>


                <div class="application-message">

                    <h5 class="fw-bold mb-2">

                        Would you like to apply for membership now?

                    </h5>


                    <p class="mb-0">

                        You can submit a membership application now or
                        continue using the system as a non-member.

                    </p>

                </div>


                <div class="membership-options">


                    <!-- APPLY FOR MEMBERSHIP -->

                    <div class="membership-option apply-option">

                        <div class="mb-3">

                            <i class="bi bi-person-vcard fs-2 text-success"></i>

                        </div>


                        <h6>Apply for Membership</h6>


                        <p>

                            Proceed to the membership application form
                            and explore the available membership categories.

                        </p>


                        <a href="../membership_application/application.php"
                           class="apply-btn">

                            Apply Now

                            <i class="bi bi-arrow-right ms-2"></i>

                        </a>

                    </div>



                    <!-- CONTINUE AS NON-MEMBER -->

                    <div class="membership-option">

                        <div class="mb-3">

                            <i class="bi bi-people fs-2 text-primary"></i>

                        </div>


                        <h6>Continue as Non-Member</h6>


                        <p>

                            Continue to the system and use your account
                            as a non-member. You can apply for membership
                            later whenever you're ready.

                        </p>


                        <a href="../dashboard.php"
                           class="continue-btn">

                            Continue

                            <i class="bi bi-arrow-right ms-2"></i>

                        </a>

                    </div>

                </div>

            </div>

        </div>

    </div>

</div>


<!-- LIVE PASSWORD VALIDATION -->

<script>

document.addEventListener('DOMContentLoaded', function () {

    const passwordInput =
        document.getElementById('password');

    const confirmInput =
        document.getElementById('confirm_password');

    const matchMessage =
        document.getElementById('passwordMatchMessage');


    if (!passwordInput || !confirmInput) {
        return;
    }


    const rules = {

        length: value => value.length >= 8,

        uppercase: value => /[A-Z]/.test(value),

        lowercase: value => /[a-z]/.test(value),

        number: value => /[0-9]/.test(value),

        special: value => /[^A-Za-z0-9]/.test(value)

    };


    function validatePassword() {

        const value = passwordInput.value;


        Object.entries(rules).forEach(function ([ruleName, check]) {

            const ruleElement = document.querySelector(
                '.password-rule[data-rule="' + ruleName + '"]'
            );

            if (!ruleElement) {
                return;
            }


            const icon = ruleElement.querySelector('i');

            const isValid = check(value);


            ruleElement.classList.toggle(
                'text-success',
                value.length > 0 && isValid
            );

            ruleElement.classList.toggle(
                'text-muted',
                value.length === 0 || !isValid
            );


            if (icon) {

                icon.className =
                    value.length > 0 && isValid
                        ? 'bi bi-check-circle-fill me-1'
                        : 'bi bi-circle me-1';

            }

        });


        passwordInput.setCustomValidity(

            Object.values(rules).every(check => check(value))
                ? ''
                : 'Please meet all password requirements.'

        );


        validatePasswordMatch();

    }



    function validatePasswordMatch() {

        const password = passwordInput.value;

        const confirmation = confirmInput.value;


        if (confirmation.length === 0) {

            matchMessage.textContent = '';

            matchMessage.className = 'small mt-2';

            confirmInput.setCustomValidity('');

            return;

        }


        if (password === confirmation) {

            matchMessage.textContent = 'Passwords match.';

            matchMessage.className = 'small mt-2 text-success';

            confirmInput.setCustomValidity('');

        } else {

            matchMessage.textContent = 'Passwords do not match.';

            matchMessage.className = 'small mt-2 text-danger';

            confirmInput.setCustomValidity(
                'Passwords do not match.'
            );

        }

    }


    passwordInput.addEventListener(
        'input',
        validatePassword
    );

    confirmInput.addEventListener(
        'input',
        validatePasswordMatch
    );

});

</script>


<script src="../assets/js/bootstrap.bundle.min.js" defer></script>
<!-- BOOTSTRAP JAVASCRIPT -->




<?php
$showSuccessModal = $registrationSuccess;
?>


<?php if ($showSuccessModal): ?>

<script>

document.addEventListener('DOMContentLoaded', function () {

    const modalElement = document.getElementById(
        'registrationSuccessModal'
    );

    if (modalElement) {

        const successModal = new bootstrap.Modal(
            modalElement,
            {
                backdrop: 'static',
                keyboard: false
            }
        );

        successModal.show();

    }

});

</script>

<?php endif; ?>


</body>
</html>

