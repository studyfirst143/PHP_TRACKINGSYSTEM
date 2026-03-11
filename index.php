<?php
session_start();
include 'database/dbcon.php';

if($_SERVER["REQUEST_METHOD"] == "POST"){

    if(isset($_POST['register_submit'])){

        $firstname = filter_input(INPUT_POST, "firstname", FILTER_SANITIZE_SPECIAL_CHARS);
        $lastname = filter_input(INPUT_POST, "lastname", FILTER_SANITIZE_SPECIAL_CHARS);
        $mi = filter_input(INPUT_POST, "mi", FILTER_SANITIZE_SPECIAL_CHARS);
        $address = filter_input(INPUT_POST, "address", FILTER_SANITIZE_SPECIAL_CHARS);
        $contact = filter_input(INPUT_POST, "contact", FILTER_SANITIZE_SPECIAL_CHARS);
        $email = filter_input(INPUT_POST, "email", FILTER_SANITIZE_EMAIL);
      
        $password = filter_input(INPUT_POST, "password", FILTER_SANITIZE_SPECIAL_CHARS);
        $conpass = filter_input(INPUT_POST, "conpass", FILTER_SANITIZE_SPECIAL_CHARS);

        // Validate firstname and lastname - no numbers allowed
        if(preg_match('/[0-9]/', $firstname)) {
            $_SESSION["register_error"] = "First name should not contain numbers!";
            $_SESSION["form_data"] = $_POST;
            header("Location: index.php#registration");
            exit();
        }

        if(preg_match('/[0-9]/', $lastname)) {
            $_SESSION["register_error"] = "Last name should not contain numbers!";
            $_SESSION["form_data"] = $_POST;
            header("Location: index.php#registration");
            exit();
        }

        // Check if email already exists
        $check_email = "SELECT * FROM user_accounts WHERE email='$email'";
        $email_result = mysqli_query($conn, $check_email);
        
        if(mysqli_num_rows($email_result) > 0){
            $_SESSION["register_error"] = "Email already exists!";
            $_SESSION["form_data"] = $_POST;
            header("Location: index.php#registration");
            exit();
        }

        if($password != $conpass){
            $_SESSION["register_error"] = "Password does not match";
            $_SESSION["form_data"] = $_POST;
            header("Location: index.php#registration");
            exit();
        }else{

            // Password strength validation
            if(strlen($password) < 8){
                $_SESSION["register_error"] = "Password must be at least 8 characters long";
                $_SESSION["form_data"] = $_POST;
                header("Location: index.php#registration");
                exit();
            }

            if(!preg_match('/[A-Z]/', $password) || !preg_match('/[a-z]/', $password) || !preg_match('/[0-9]/', $password)){
                $_SESSION["register_error"] = "Password must contain at least one uppercase letter, one lowercase letter, and one number";
                $_SESSION["form_data"] = $_POST;
                header("Location: index.php#registration");
                exit();
            }

            $hashed = password_hash($password, PASSWORD_DEFAULT);

            $query = "INSERT INTO user_accounts (firstname, lastname, mi, address, contact, email, password) 
                     VALUES ('$firstname', '$lastname', '$mi', '$address', '$contact', '$email', '$hashed')";

            $result = mysqli_query($conn, $query);
            
            if($result){
                $_SESSION["register_success"] = "Registration successful";
                // Clear form data after successful registration
                unset($_SESSION["form_data"]);
                header("Location: index.php#registration");
                exit();
            }else{
                $_SESSION["register_error"] = "Registration failed. Please try again.";
                $_SESSION["form_data"] = $_POST;
                header("Location: index.php#registration");
                exit();
            }
        }
    }

    if(isset($_POST['login_submit'])){

        $email = filter_input(INPUT_POST, "email", FILTER_SANITIZE_EMAIL);
        $password = filter_input(INPUT_POST, "password", FILTER_SANITIZE_SPECIAL_CHARS);

        $query = "SELECT * FROM user_accounts WHERE email='$email'";
        $result = mysqli_query($conn, $query);

        if(mysqli_num_rows($result) > 0){
            $row = mysqli_fetch_assoc($result);
            if(password_verify($password, $row['password'])){
                $_SESSION["client_id"] = $row['client_id'];
                header("Location: index.php#hero");
                exit();
            }else{
                $_SESSION["login_error"] = "Invalid email or password";
                header("Location: index.php#login");
                exit();
            }
        }else{
            $_SESSION["login_error"] = "Invalid email or password";
            header("Location: index.php#login");
            exit();
        }
    }
}

// AJAX endpoint for email checking
if(isset($_GET['check_email'])) {
    $email = mysqli_real_escape_string($conn, $_GET['email']);
    $check_email = "SELECT * FROM user_accounts WHERE email='$email'";
    $result = mysqli_query($conn, $check_email);
    
    if(mysqli_num_rows($result) > 0) {
        echo 'exists';
    } else {
        echo 'available';
    }
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta content="width=device-width, initial-scale=1.0" name="viewport">
  <title>Tracking System - Municipal Engineering Office</title>
  <meta name="description" content="">
  <meta name="keywords" content="">

  <!-- Favicons -->
  <link href="assets/img/favicon.png" rel="icon">
  <link href="assets/img/apple-touch-icon.png" rel="apple-touch-icon">

  <!-- Fonts -->
  <link href="https://fonts.googleapis.com" rel="preconnect">
  <link href="https://fonts.gstatic.com" rel="preconnect" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Roboto:ital,wght@0,100;0,300;0,400;0,500;0,700;0,900;1,100;1,300;1,400;1,500;1,700;1,900&family=Poppins:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,100;1,200;1,300;1,400;1,500;1,600;1,700;1,800;1,900&family=Raleway:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,100;1,200;1,300;1,400;1,500;1,600;1,700;1,800;1,900&display=swap" rel="stylesheet">

  <!-- Vendor CSS Files -->
  <link href="assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
  <link href="assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
  <link href="assets/vendor/aos/aos.css" rel="stylesheet">
  <link href="assets/vendor/glightbox/css/glightbox.min.css" rel="stylesheet">
  <link href="assets/vendor/swiper/swiper-bundle.min.css" rel="stylesheet">

  <!-- Main CSS File -->
  <link href="assets/css/main.css" rel="stylesheet">

  <style>
    .is-invalid {
        border-color: #dc3545 !important;
        background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 12 12' width='12' height='12' fill='none' stroke='%23dc3545'%3e%3ccircle cx='6' cy='6' r='4.5'/%3e%3cpath d='m5.8 3.6.4.4.4-.4'/%3e%3c/svg%3e");
        background-repeat: no-repeat;
        background-position: right calc(0.375em + 0.1875rem) center;
        background-size: calc(0.75em + 0.375rem) calc(0.75em + 0.375rem);
    }

    .invalid-feedback {
        color: #dc3545;
        font-size: 0.875em;
        margin-top: 0.25rem;
        display: block;
    }

    .alert {
        transition: opacity 0.5s ease-in-out;
    }

    .registration-card, .login-card {
        background: white;
        border-radius: 10px;
        padding: 2rem;
    }

    .password-requirements {
        font-size: 0.8rem;
        color: #6c757d;
        margin-top: 0.25rem;
    }

    .password-match {
        color: #198754;
        font-weight: 500;
        font-size: 0.875rem;
        margin-top: 0.25rem;
        display: block;
        opacity: 0;
        transform: translateY(-10px);
        transition: all 0.3s ease-in-out;
    }

    .password-match.show {
        opacity: 1;
        transform: translateY(0);
    }

    .password-match.animate {
        animation: pulse-green 0.5s ease-in-out;
    }

    .password-mismatch {
        color: #dc3545;
        font-weight: 500;
        font-size: 0.875rem;
        margin-top: 0.25rem;
        display: block;
        opacity: 0;
        transform: translateY(-10px);
        transition: all 0.3s ease-in-out;
    }

    .password-mismatch.show {
        opacity: 1;
        transform: translateY(0);
    }

    .email-status {
        font-size: 0.875rem;
        margin-top: 0.25rem;
        display: block;
        opacity: 0;
        transform: translateY(-10px);
        transition: all 0.3s ease-in-out;
    }

    .email-status.available {
        color: #198754;
        opacity: 1;
    }

    .email-status.exists {
        color: #dc3545;
        opacity: 1;
    }

    .email-status.animate {
        animation: pulse-green 0.5s ease-in-out;
    }

    @keyframes pulse-green {
        0% { transform: scale(1); }
        50% { transform: scale(1.05); }
        100% { transform: scale(1); }
    }

    .form-grid {
        display: grid;
        grid-template-columns: 1fr 1fr 0.5fr;
        gap: 10px;
        align-items: end;
    }

    .mi-optional {
        font-weight: normal;
        color: #6c757d;
        font-size: 0.8em;
    }

    @media (max-width: 768px) {
        .form-grid {
            grid-template-columns: 1fr;
        }
    }
  </style>
</head>

<body class="index-page">

  <header id="header" class="header sticky-top">

    <div class="topbar d-flex align-items-center">
      <div class="container d-flex justify-content-center justify-content-md-between">
        <div class="contact-info d-flex align-items-center">
          <i class="bi bi-envelope d-flex align-items-center"><a href="mailto:contact@example.com">contact@example.com</a></i>
          <i class="bi bi-phone d-flex align-items-center ms-4"><span>+1 5589 55488 55</span></i>
        </div>
        <div class="social-links d-none d-md-flex align-items-center">
          <a href="#" class="twitter"><i class="bi bi-twitter-x"></i></a>
          <a href="#" class="facebook"><i class="bi bi-facebook"></i></a>
          <a href="#" class="instagram"><i class="bi bi-instagram"></i></a>
          <a href="#" class="linkedin"><i class="bi bi-linkedin"></i></a>
        </div>
      </div>
    </div><!-- End Top Bar -->

    <div class="branding d-flex align-items-cente">

      <div class="container position-relative d-flex align-items-center justify-content-between">
        <a href="index.html" class="logo d-flex align-items-center">
          <!-- Uncomment the line below if you also wish to use an image logo -->
          <!-- <img src="assets/img/logo.png" alt=""> -->
          <h4 class="sitename" ><b>Tracking System</b></h4>
        </a>

        <nav id="navmenu" class="navmenu">
          <ul>
            <li><a href="#hero" class="active">Home</a></li>
            <li><a href="#footer">About</a></li>
           
              <?php if(!isset($_SESSION["client_id"])): ?>
            <li><a href="#login">Login</a></li>
            <?php endif; ?>

            <?php if(isset($_SESSION["client_id"])): ?>
            <li><a href="des_tracking/client/transaction.php">Permits</a></li>
            <?php endif; ?>
              <?php if(!isset($_SESSION["client_id"])): ?>
              <li><a href="#registration">Register</a></li>
              <?php endif; ?>
          
            <?php if(isset($_SESSION["client_id"])): ?>
             <li><a href="logout.php">Logout</a></li>
            <?php endif; ?>
          </ul>
          <i class="mobile-nav-toggle d-xl-none bi bi-list"></i>
        </nav>

      </div>

    </div>

  </header>

  <main class="main">

    <!-- Hero Section -->
    <section id="hero" class="hero section dark-background">

      <div id="hero-carousel" class="carousel slide carousel-fade" data-bs-ride="carousel" data-bs-interval="9000">

        <div class="carousel-item active">
          <img src="assets/img/background.jpg" alt="">
          <div class="carousel-container">
            <h2>A WARM WELCOME TO<br></h2>
              <h3>WEB-BASED INFORMATION AND BUILDING TRACKING SYSTEM FOR THE MUNICIPAL ENGINEERING OFFICE OF DOLORES EASTERN SAMAR</h3>
            <a href="des_tracking/client/transaction.php" class="btn-get-started">Get Started</a>
          </div>
        </div><!-- End Carousel Item -->

        <ol class="carousel-indicators"></ol>

      </div>

    </section><!-- /Hero Section -->

    <!-- About Section 
    <section id="about" class="about section">

      <div class="container section-title" data-aos="fade-up">
        <h2>About</h2>
        <p>Necessitatibus eius consequatur ex aliquid fuga eum quidem sint consectetur velit</p>
      </div> End Section Title 


      <div class="container">

        <div class="row gy-4">
          <div class="col-lg-6" data-aos="fade-up" data-aos-delay="100">
            <h3>Voluptatem dignissimos provident laboris nisi ut aliquip ex ea commodo</h3>
            <img src="assets/img/about.jpg" class="img-fluid rounded-4 mb-4" alt="">
            <p>Ut fugiat ut sunt quia veniam. Voluptate perferendis ea.</p>
            <p>Temporibus nihil enim sed ut omnis beatae neque deleniti repellendus.</p>
          </div>
          <div class="col-lg-6" data-aos="fade-up" data-aos-delay="250">
            <div class="content ps-0 ps-lg-5">
              <p class="fst-italic">
                Lorem ipsum dolor sit 
              </p>
              <ul>
                <li><i class="bi bi-check-circle-fill"></i> <span>Ullamco laboris nisi ut aliquip ex ea commodo consequat.</span></li>
                <li><i class="bi bi-check-circle-fill"></i> <span>Duis aute irure dolor in reprehenderit in voluptate velit.</span></li>
                <li><i class="bi bi-check-circle-fill"></i> <span>Ullamco laboris pariatur.</span></li>
              </ul>
              <p>
                Ullamco laboris nisi ut 
              </p>

              <div class="position-relative mt-4">
                <img src="assets/img/about-2.jpg" class="img-fluid rounded-4" alt="">
                <a href="https://www.youtube.com/watch?v=Y7f98aduVJ8" class="glightbox pulsating-play-btn"></a>
              </div>
            </div>
          </div>
        </div>

      </div>

    </section>/About Section -->

    <!-- Why Us Section
    <section id="why-us" class="why-us section">

      <div class="container">

        <div class="row gy-4">

          <div class="col-lg-4" data-aos="fade-up" data-aos-delay="100">
            <div class="card-item">
              <span>01</span>
              <h4><a href="" class="stretched-link">Lorem Ipsum</a></h4>
              <p>Ulamco laboris nisi ut aliquip ex ea commodo consequat. Et consectetur ducimus vero placeat</p>
            </div>
          </div>

          <div class="col-lg-4" data-aos="fade-up" data-aos-delay="200">
            <div class="card-item">
              <span>02</span>
              <h4><a href="" class="stretched-link">Repellat Nihil</a></h4>
              <p>Dolorem est fugiat occaecati voluptate velit esse. Dicta veritatis dolor quod et vel dire leno para dest</p>
            </div>
          </div>

          <div class="col-lg-4" data-aos="fade-up" data-aos-delay="300">
            <div class="card-item">
              <span>03</span>
              <h4><a href="" class="stretched-link">Ad ad velit qui</a></h4>
              <p>Molestiae officiis omnis illo asperiores. Aut doloribus vitae sunt debitis quo vel nam quis</p>
            </div>
          </div>

        </div>

      </div>

    </section> Section -->

    <!-- Login Section -->
    <?php if(!isset($_SESSION["client_id"])): ?>
    <section id="login" class="py-5">
      <div class="container">
        <div class="row justify-content-center">
          <div class="col-md-8 col-lg-6">
            <div class="login-card shadow-lg p-4 rounded bg-white">
              <h3 class="mb-4 text-center fw-bold text-info">Sign In</h3>
              <?php
              if(isset($_SESSION["login_error"])){
                echo '<div class="alert alert-danger text-center">'.$_SESSION["login_error"].'</div>
                <script>
                setTimeout(function() {
                  document.querySelector(".alert").style.opacity = "0";
                  setTimeout(function() {
                    document.querySelector(".alert").style.display = "none";
                  }, 500);
                }, 5000);
                </script>';
                unset($_SESSION["login_error"]);
              }
              ?>
              <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
                <div class="mb-3">
                  <label for="login_email" class="form-label">Email</label>
                  <input type="email" class="form-control" name="email" id="login_email" placeholder="Enter your email" required>
                </div>
                <div class="mb-3">
                  <label for="login_password" class="form-label">Password</label>
                  <input type="password" name="password" class="form-control" id="login_password" placeholder="Enter password" required>
                </div>

                <div class="d-grid">
                  <button type="submit" name="login_submit" class="btn btn-primary btn-lg">Login</button>
                </div>
              </form>

              <!-- REGISTER LINK -->
              <div class="text-center mt-4">
                <small class="text-muted">
                  Don't have an account?
                  <a href="#registration" class="text-decoration-none fw-semibold text-primary">Register here</a>
                </small>
              </div>

            </div>
          </div>
        </div>
      </div>
    </section>
    <?php endif; ?>

    <!-- Team Section
    <section id="team" class="team section">

      <div class="container section-title" data-aos="fade-up">
        <h2>Team</h2>
        <p>Necessitatibus eius consequatur ex aliquid fuga eum quidem sint consectetur velit</p>
      </div>

      <div class="container" data-aos="fade-up" data-aos-delay="100">

        <div class="row gy-5">

          <div class="col-xl-4 col-md-6 d-flex" data-aos="zoom-in" data-aos-delay="200">
            <div class="team-member">
              <div class="member-img">
                <img src="assets/img/team/team-1.jpg" class="img-fluid" alt="">
              </div>
              <div class="member-info">
                <div class="social">
                  <a href=""><i class="bi bi-twitter-x"></i></a>
                  <a href=""><i class="bi bi-facebook"></i></a>
                  <a href=""><i class="bi bi-instagram"></i></a>
                  <a href=""><i class="bi bi-linkedin"></i></a>
                </div>
                <h4>Walter White</h4>
                <span>Chief Executive Officer</span>
              </div>
            </div>
          </div>

          <div class="col-xl-4 col-md-6 d-flex" data-aos="zoom-in" data-aos-delay="400">
            <div class="team-member">
              <div class="member-img">
                <img src="assets/img/team/team-2.jpg" class="img-fluid" alt="">
              </div>
              <div class="member-info">
                <div class="social">
                  <a href=""><i class="bi bi-twitter-x"></i></a>
                  <a href=""><i class="bi bi-facebook"></i></a>
                  <a href=""><i class="bi bi-instagram"></i></a>
                  <a href=""><i class="bi bi-linkedin"></i></a>
                </div>
                <h4>Sarah Jhonson</h4>
                <span>Product Manager</span>
              </div>
            </div>
          </div>

          <div class="col-xl-4 col-md-6 d-flex" data-aos="zoom-in" data-aos-delay="600">
            <div class="team-member">
              <div class="member-img">
                <img src="assets/img/team/team-3.jpg" class="img-fluid" alt="">
              </div>
              <div class="member-info">
                <div class="social">
                  <a href=""><i class="bi bi-twitter-x"></i></a>
                  <a href=""><i class="bi bi-facebook"></i></a>
                  <a href=""><i class="bi bi-instagram"></i></a>
                  <a href=""><i class="bi bi-linkedin"></i></a>
                </div>
                <h4>William Anderson</h4>
                <span>CTO</span>
              </div>
            </div>
          </div>

        </div>

      </div>

    </section> Team Section -->

    <!-- Registration Section -->
    <?php if(!isset($_SESSION["client_id"])): ?>
    <section id="registration" class="py-5">
      <div class="container">
        <div class="row justify-content-center">
          <div class="col-md-8 col-lg-6">
            <div class="registration-card shadow-lg p-4 rounded bg-white">
              <h3 class="mb-4 text-center fw-bold text-success">Register Account</h3>

              <?php
              if(isset($_SESSION["register_success"])){
                echo '<div class="alert alert-success text-center">'.$_SESSION["register_success"].'</div> 
                <script>
                setTimeout(function() {
                  document.querySelector(".alert").style.opacity = "0";
                  setTimeout(function() {
                    document.querySelector(".alert").style.display = "none";
                  }, 500);
                }, 5000);
                </script>';
                unset($_SESSION["register_success"]);
              }

              if(isset($_SESSION["register_error"])){
                echo '<div class="alert alert-danger text-center">'.$_SESSION["register_error"].'</div>
                <script>
                setTimeout(function() {
                  document.querySelector(".alert").style.opacity = "0";
                  setTimeout(function() {
                    document.querySelector(".alert").style.display = "none";
                  }, 500);
                }, 5000);
                </script>';
                unset($_SESSION["register_error"]);
              }
              ?>

              <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post" id="registerForm">
                <div class="mb-3">
                  <label class="form-label">Name</label>
                  <div class="form-grid">
                    <div>
                      <input type="text" name="firstname" class="form-control" placeholder="First Name" required 
                             value="<?php echo isset($_SESSION['form_data']['firstname']) ? htmlspecialchars($_SESSION['form_data']['firstname']) : ''; ?>">
                    </div>
                    <div>
                      <input type="text" name="lastname" class="form-control" placeholder="Last Name" required
                             value="<?php echo isset($_SESSION['form_data']['lastname']) ? htmlspecialchars($_SESSION['form_data']['lastname']) : ''; ?>">
                    </div>
                    <div>
                      <input type="text" name="mi" class="form-control" placeholder="M.I." maxlength="1"
                             value="<?php echo isset($_SESSION['form_data']['mi']) ? htmlspecialchars($_SESSION['form_data']['mi']) : ''; ?>">
                    </div>
                  </div>
                </div>
                <div class="mb-3">
                  <label for="address" class="form-label">Address</label>
                  <input type="text" class="form-control" name="address" id="address" placeholder="Enter your complete Address" required
                         value="<?php echo isset($_SESSION['form_data']['address']) ? htmlspecialchars($_SESSION['form_data']['address']) : ''; ?>">
                </div>
                <div class="mb-3">
                  <label for="contact" class="form-label">Contact Number</label>
                  <input type="tel" class="form-control" name="contact" id="contact" placeholder="Enter 11-digit Contact Number" required maxlength="11"
                         value="<?php echo isset($_SESSION['form_data']['contact']) ? htmlspecialchars($_SESSION['form_data']['contact']) : ''; ?>">
                </div>
                <div class="mb-3">
                  <label for="email" class="form-label">Email Address</label>
                  <input type="email" class="form-control" name="email" id="email" placeholder="example@email.com" required
                         value="<?php echo isset($_SESSION['form_data']['email']) ? htmlspecialchars($_SESSION['form_data']['email']) : ''; ?>">
                  <span class="email-status" id="emailStatusMessage"></span>
                </div>
                
                <div class="mb-3">
                  <label for="password" class="form-label">Password</label>
                  <input type="password" name="password" class="form-control" id="password" placeholder="Enter password" required>
                  <div class="password-requirements">
                    Must be at least 8 characters with uppercase, lowercase, and number
                  </div>
                </div>
                <div class="mb-4">
                  <label for="confirm" class="form-label">Confirm Password</label>
                  <input type="password" name="conpass" class="form-control" id="confirm" placeholder="Re-enter password" required>
                  <span class="password-match" id="passwordMatchMessage">
                    <i class="bi bi-check-circle-fill"></i> Passwords match
                  </span>
                  <span class="password-mismatch" id="passwordMismatchMessage">
                    <i class="bi bi-x-circle-fill"></i> Passwords do not match
                  </span>
                </div>
                <div class="d-grid">
                  <button type="submit" name="register_submit" class="btn btn-success btn-lg" id="submitButton">Create Account</button>
                </div>
              </form>
            </div>
          </div>
        </div>
      </div>
    </section>
    <?php endif; ?>

    <!-- Contact Section 
    <section id="contact" class="contact section">

      <div class="container section-title" data-aos="fade-up">
        <h2>Contact</h2>
        <p>Necessitatibus eius consequatur ex aliquid fuga eum quidem sint consectetur velit</p>
      </div>

      <div class="container" data-aos="fade-up" data-aos-delay="100">

        <div class="row gy-4">

          <div class="col-lg-6">
            <div class="info-item d-flex flex-column justify-content-center align-items-center" data-aos="fade-up" data-aos-delay="200">
              <i class="bi bi-geo-alt"></i>
              <h3>Address</h3>
              <p>A108 Adam Street, New York, NY 535022</p>
            </div>
          </div>

          <div class="col-lg-3 col-md-6">
            <div class="info-item d-flex flex-column justify-content-center align-items-center" data-aos="fade-up" data-aos-delay="300">
              <i class="bi bi-telephone"></i>
              <h3>Call Us</h3>
              <p>+1 5589 55488 55</p>
            </div>
          </div>

          <div class="col-lg-3 col-md-6">
            <div class="info-item d-flex flex-column justify-content-center align-items-center" data-aos="fade-up" data-aos-delay="400">
              <i class="bi bi-envelope"></i>
              <h3>Email Us</h3>
              <p>info@example.com</p>
            </div>
          </div>

        </div>

        <form action="forms/contact.php" method="post" class="php-email-form" data-aos="fade-up" data-aos-delay="400">
          <div class="row gy-4">

            <div class="col-md-6">
              <input type="text" name="name" class="form-control" placeholder="Your Name" required="">
            </div>

            <div class="col-md-6 ">
              <input type="email" class="form-control" name="email" placeholder="Your Email" required="">
            </div>

            <div class="col-md-12">
              <input type="text" class="form-control" name="subject" placeholder="Subject" required="">
            </div>

            <div class="col-md-12">
              <textarea class="form-control" name="message" rows="6" placeholder="Message" required=""></textarea>
            </div>

            <div class="col-md-12 text-center">
              <div class="loading">Loading</div>
              <div class="error-message"></div>
              <div class="sent-message">Your message has been sent. Thank you!</div>

              <button type="submit">Send Message</button>
            </div>

          </div>
        </form>

      </div>

    </section> Contact Section -->

  </main>

  <footer id="footer" class="footer light-background">

    <div class="container footer-top">
      <div class="row gy-4">
        <div class="col-lg-4 col-md-6 footer-about">
          <a href="index.html" class="logo d-flex align-items-center">
            <span class="sitename">Tracking System</span>
          </a>
          <div class="footer-contact pt-3">
            <p>Barangay 10</p>
            <p>Dolores Eastern Samar</p>
            <p class="mt-3"><strong>Phone:</strong> <span>+1 5589 55488 55</span></p>
            <p><strong>Email:</strong> <span>info@example.com</span></p>
          </div>
          <div class="social-links d-flex mt-4">
            <a href=""><i class="bi bi-twitter-x"></i></a>
            <a href=""><i class="bi bi-facebook"></i></a>
            <a href=""><i class="bi bi-instagram"></i></a>
            <a href=""><i class="bi bi-linkedin"></i></a>
          </div>
        </div>

        <div class="col-lg-2 col-md-3 footer-links">
          <h4>Useful Links</h4>
          <ul>
            <li><a href="#hero">Home</a></li>
            <li><a href="#about">About us</a></li>
            <li><a href="#services">Services</a></li>
            <li><a href="#contact">Contact</a></li>
            <li><a href="#privacy">Privacy policy</a></li>
          </ul>
        </div>

        <div class="col-lg-2 col-md-3 footer-links">
          <h4>Our Services</h4>
          <ul>
            <li><a href="#">Building Permits</a></li>
            <li><a href="#">Tracking System</a></li>
            <li><a href="#">Document Processing</a></li>
            <li><a href="#">Engineering Services</a></li>
            <li><a href="#">Municipal Services</a></li>
          </ul>
        </div>

        <div class="col-lg-2 col-md-3 footer-links">
          <h4>Quick Links</h4>
          <ul>
            <li><a href="#login">Login</a></li>
            <li><a href="#registration">Register</a></li>
            <li><a href="#team">Our Team</a></li>
            <li><a href="#contact">Support</a></li>
            <li><a href="#faq">FAQ</a></li>
          </ul>
        </div>

        <div class="col-lg-2 col-md-3 footer-links">
          <h4>Departments</h4>
          <ul>
            <li><a href="#">Engineering</a></li>
            <li><a href="#">Planning</a></li>
            <li><a href="#">Zoning</a></li>
            <li><a href="#">Inspection</a></li>
            <li><a href="#">Permits</a></li>
          </ul>
        </div>

      </div>
    </div>

    <div class="container copyright text-center mt-4">
      <p>© <span>Copyright</span> <strong class="px-1 sitename">Municipal Engineering Office</strong> <span>All Rights Reserved</span></p>
      <div class="credits">
        Designed by <a href="https://bootstrapmade.com/">ESSUC</a>
      </div>
    </div>

  </footer>

  <!-- Scroll Top -->
  <a href="#" id="scroll-top" class="scroll-top d-flex align-items-center justify-content-center"><i class="bi bi-arrow-up-short"></i></a>

  <!-- Preloader -->
  <div id="preloader"></div>

  <!-- Vendor JS Files -->
  <script src="assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
  <script src="assets/vendor/php-email-form/validate.js"></script>
  <script src="assets/vendor/aos/aos.js"></script>
  <script src="assets/vendor/glightbox/js/glightbox.min.js"></script>
  <script src="assets/vendor/purecounter/purecounter_vanilla.js"></script>
  <script src="assets/vendor/imagesloaded/imagesloaded.pkgd.min.js"></script>
  <script src="assets/vendor/isotope-layout/isotope.pkgd.min.js"></script>
  <script src="assets/vendor/swiper/swiper-bundle.min.js"></script>

  <!-- Main JS File -->
  <script src="assets/js/main.js"></script>

  <!-- Validation JavaScript -->
  <script>
  document.addEventListener('DOMContentLoaded', function() {
      let emailCheckTimeout;
      let isEmailAvailable = true;

      // Registration Form Validation
      const registerForm = document.getElementById('registerForm');
      if(registerForm) {
          setupRegistrationValidation(registerForm);
      }

      // Login Form Validation
      const loginForm = document.querySelector('form[action*="login"]');
      if(loginForm) {
          setupLoginValidation(loginForm);
      }

      function setupRegistrationValidation(form) {
          const fields = {
              firstname: { 
                  required: true, 
                  minLength: 2,
                  pattern: /^[A-Za-z\s]+$/,
                  message: "First name should only contain letters and no numbers"
              },
              lastname: { 
                  required: true, 
                  minLength: 2,
                  pattern: /^[A-Za-z\s]+$/,
                  message: "Last name should only contain letters and no numbers"
              },
              mi: { 
                  required: false,
                  maxLength: 1,
                  pattern: /^[A-Za-z]*$/,
                  message: "Middle initial should be 1 letter only"
              },
              address: { 
                  required: true, 
                  minLength: 5,
                  message: "Address must be at least 5 characters"
              },
              contact: { 
                  required: true, 
                  pattern: /^[0-9]{11}$/, 
                  message: "Contact number must be exactly 11 digits"
              },
              email: { 
                  required: true, 
                  pattern: /^[^\s@]+@[^\s@]+\.[^\s@]+$/, 
                  message: "Please enter a valid email address"
              },
              password: { 
                  required: true, 
                  pattern: /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{8,}$/,
                  message: "Password must be at least 8 characters with uppercase, lowercase, and number"
              },
              conpass: { 
                  required: true,
                  message: "Please confirm your password"
              }
          };

          Object.keys(fields).forEach(fieldName => {
              const field = form.querySelector(`[name="${fieldName}"]`);
              if(field) {
                  // Real-time validation on input
                  field.addEventListener('input', function() {
                      validateField(this, fields[fieldName]);
                      
                      // Special validation for confirm password
                      if(fieldName === 'conpass') {
                          checkPasswordMatch();
                      }
                      
                      // Special validation for email (check duplication)
                      if(fieldName === 'email') {
                          checkEmailAvailability(this.value);
                      }

                      // Special validation for firstname and lastname - no numbers
                      if(fieldName === 'firstname' || fieldName === 'lastname') {
                          this.value = this.value.replace(/[0-9]/g, '');
                      }
                  });
                  
                  // Validation on blur
                  field.addEventListener('blur', function() {
                      validateField(this, fields[fieldName]);
                  });
              }
          });

          // Real-time password confirmation check
          const passwordField = form.querySelector('[name="password"]');
          const conpassField = form.querySelector('[name="conpass"]');
          const passwordMatchMessage = document.getElementById('passwordMatchMessage');
          const passwordMismatchMessage = document.getElementById('passwordMismatchMessage');
          
          if(passwordField && conpassField) {
              passwordField.addEventListener('input', function() {
                  checkPasswordMatch();
              });

              conpassField.addEventListener('input', function() {
                  checkPasswordMatch();
              });
          }

          function checkPasswordMatch() {
              const password = passwordField.value;
              const confirmPassword = conpassField.value;
              
              if(confirmPassword.length > 0) {
                  if(password === confirmPassword && password.length > 0) {
                      // Show green match message
                      passwordMatchMessage.classList.add('show', 'animate');
                      passwordMismatchMessage.classList.remove('show');
                      clearError(conpassField);
                      
                      setTimeout(() => {
                          passwordMatchMessage.classList.remove('animate');
                      }, 500);
                  } else {
                      // Show red mismatch message
                      passwordMatchMessage.classList.remove('show', 'animate');
                      if(confirmPassword.length >= password.length && password.length > 0) {
                          passwordMismatchMessage.classList.add('show');
                          showError(conpassField, "Passwords do not match");
                      } else {
                          passwordMismatchMessage.classList.remove('show');
                      }
                  }
              } else {
                  passwordMatchMessage.classList.remove('show', 'animate');
                  passwordMismatchMessage.classList.remove('show');
              }
          }

          function checkEmailAvailability(email) {
              const emailStatusMessage = document.getElementById('emailStatusMessage');
              const submitButton = document.getElementById('submitButton');
              
              // Clear previous timeout
              if(emailCheckTimeout) {
                  clearTimeout(emailCheckTimeout);
              }
              
              // Validate email format first
              const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
              if (!emailPattern.test(email)) {
                  emailStatusMessage.textContent = '';
                  emailStatusMessage.className = 'email-status';
                  isEmailAvailable = true;
                  updateSubmitButton();
                  return;
              }
              
              // Set timeout to avoid too many requests
              emailCheckTimeout = setTimeout(() => {
                  fetch(`?check_email=true&email=${encodeURIComponent(email)}`)
                      .then(response => response.text())
                      .then(result => {
                          if(result === 'exists') {
                              emailStatusMessage.textContent = '✗ Email already in use';
                              emailStatusMessage.className = 'email-status exists';
                              isEmailAvailable = false;
                          } else {
                              emailStatusMessage.textContent = '✓ Email available';
                              emailStatusMessage.className = 'email-status available animate';
                              setTimeout(() => {
                                  emailStatusMessage.classList.remove('animate');
                              }, 500);
                              isEmailAvailable = true;
                          }
                          updateSubmitButton();
                      })
                      .catch(error => {
                          console.error('Error checking email:', error);
                          isEmailAvailable = true;
                          updateSubmitButton();
                      });
              }, 500);
          }

          function updateSubmitButton() {
              const submitButton = document.getElementById('submitButton');
              if(!isEmailAvailable) {
                  submitButton.disabled = true;
                  submitButton.title = "Please use a different email address";
              } else {
                  submitButton.disabled = false;
                  submitButton.title = "";
              }
          }

          // Contact number - only allow numbers
          const contactField = form.querySelector('[name="contact"]');
          if(contactField) {
              contactField.addEventListener('input', function() {
                  this.value = this.value.replace(/[^0-9]/g, '');
                  if(this.value.length > 11) {
                      this.value = this.value.slice(0, 11);
                  }
              });
          }

          // Middle initial - only allow letters and capitalize
          const miField = form.querySelector('[name="mi"]');
          if(miField) {
              miField.addEventListener('input', function() {
                  this.value = this.value.replace(/[^a-zA-Z]/g, '').toUpperCase();
                  if(this.value.length > 1) {
                      this.value = this.value.slice(0, 1);
                  }
              });
          }

          // Firstname and Lastname - only allow letters and spaces
          const firstnameField = form.querySelector('[name="firstname"]');
          const lastnameField = form.querySelector('[name="lastname"]');
          
          if(firstnameField) {
              firstnameField.addEventListener('input', function() {
                  this.value = this.value.replace(/[0-9]/g, '');
              });
          }
          
          if(lastnameField) {
              lastnameField.addEventListener('input', function() {
                  this.value = this.value.replace(/[0-9]/g, '');
              });
          }
      }

      function setupLoginValidation(form) {
          const fields = {
              email: { 
                  required: true, 
                  pattern: /^[^\s@]+@[^\s@]+\.[^\s@]+$/, 
                  message: "Please enter a valid email address" 
              },
              password: { 
                  required: true, 
                  message: "Password is required" 
              }
          };

          Object.keys(fields).forEach(fieldName => {
              const field = form.querySelector(`[name="${fieldName}"]`);
              if(field) {
                  field.addEventListener('input', function() {
                      validateField(this, fields[fieldName]);
                  });
                  
                  field.addEventListener('blur', function() {
                      validateField(this, fields[fieldName]);
                  });
              }
          });
      }

      function validateField(field, rules) {
          const value = field.value.trim();
          
          // Clear previous error
          clearError(field);
          
          // Check required
          if(rules.required && !value) {
              showError(field, "This field is required");
              return false;
          }
          
          // Check min length
          if(rules.minLength && value.length < rules.minLength) {
              showError(field, rules.message || `Must be at least ${rules.minLength} characters`);
              return false;
          }
          
          // Check max length
          if(rules.maxLength && value.length > rules.maxLength) {
              showError(field, rules.message || `Must be at most ${rules.maxLength} characters`);
              return false;
          }
          
          // Check pattern
          if(rules.pattern && !rules.pattern.test(value)) {
              showError(field, rules.message || "Invalid format");
              return false;
          }
          
          return true;
      }

      function showError(field, message) {
          // Remove existing error
          clearError(field);
          
          // Add error class to field
          field.classList.add('is-invalid');
          
          // Create error message element
          const errorDiv = document.createElement('div');
          errorDiv.className = 'invalid-feedback';
          errorDiv.textContent = message;
          
          // Insert after the field
          field.parentNode.appendChild(errorDiv);
      }

      function clearError(field) {
          field.classList.remove('is-invalid');
          const existingError = field.parentNode.querySelector('.invalid-feedback');
          if(existingError) {
              existingError.remove();
          }
      }

      // Form submission validation
      const forms = document.querySelectorAll('form');
      forms.forEach(form => {
          form.addEventListener('submit', function(e) {
              let isValid = true;
              const fields = form.querySelectorAll('input[required]');
              
              fields.forEach(field => {
                  if(!field.value.trim()) {
                      if(!field.parentNode.querySelector('.invalid-feedback')) {
                          showError(field, "This field is required");
                      }
                      isValid = false;
                  }
              });
              
              // Check email availability before submission
              if(form.id === 'registerForm' && !isEmailAvailable) {
                  e.preventDefault();
                  alert('Please use a different email address. This email is already registered.');
                  return;
              }
              
              if(!isValid) {
                  e.preventDefault();
                  // Scroll to first error
                  const firstError = form.querySelector('.is-invalid');
                  if(firstError) {
                      firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
                  }
              }
          });
      });

      // Store form data in localStorage on input
      if(registerForm) {
          const formInputs = registerForm.querySelectorAll('input');
          formInputs.forEach(input => {
              input.addEventListener('input', function() {
                  const formData = {};
                  formInputs.forEach(field => {
                      if(field.name) {
                          formData[field.name] = field.value;
                      }
                  });
                  localStorage.setItem('registrationFormData', JSON.stringify(formData));
              });
          });

          // Load form data from localStorage on page load
          const savedFormData = localStorage.getItem('registrationFormData');
          if(savedFormData) {
              const formData = JSON.parse(savedFormData);
              formInputs.forEach(field => {
                  if(field.name && formData[field.name]) {
                      field.value = formData[field.name];
                  }
              });
          }

          // Clear localStorage on successful form submission
          registerForm.addEventListener('submit', function() {
              localStorage.removeItem('registrationFormData');
          });
      }
  });
  </script>

</body>
</html>