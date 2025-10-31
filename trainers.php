<?php
session_start();


require_once 'forms/dbconnection.php';

// Fetch user's profile image if logged in
$profile_img = 'assets/img/trainers/default-trainer.jpg'; // Default image
if (isset($_SESSION['user_id']) && isset($_SESSION['role'])) {
    if ($_SESSION['role'] === 'student') {
        $stmt = $conn->prepare("SELECT St_ProfileImage FROM students WHERE St_id = ?");
        $stmt->bind_param("i", $_SESSION['user_id']);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($user = $result->fetch_assoc()) {
            if (!empty($user['St_ProfileImage'])) {
                $profile_img = 'forms/' . $user['St_ProfileImage'];
            }
        }
        $stmt->close();
    }
}

$footer_query = "SELECT * FROM footer_settings WHERE id = 1";
$footer_result = $conn->query($footer_query);
$footer_data = $footer_result->fetch_assoc();

// Fetch instructors from database
$instructors_query = "SELECT In_id, In_FirstName, In_LastName, In_Specialization, In_Bio, In_Profile,In_Email, In_LinkedIn FROM instructors";
$instructors_result = $conn->query($instructors_query);

?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta content="width=device-width, initial-scale=1.0" name="viewport">
  <title>Trainers - STAY EDU</title>
  <meta name="description" content="">
  <meta name="keywords" content="">

  <!-- Favicons -->
  <link href="assets/img/education635.logowik.com.webp" rel="icon">
  <link href="assets/img/education635.logowik.com.webp" rel="apple-touch-icon">

  <!-- Fonts -->
  <link href="https://fonts.googleapis.com" rel="preconnect">
  <link href="https://fonts.gstatic.com" rel="preconnect" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Open+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800;1,300;1,400;1,500;1,600;1,700;1,800&family=Poppins:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,100;1,200;1,300;1,400;1,500;1,600;1,700;1,800;1,900&family=Raleway:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,100;1,200;1,300;1,400;1,500;1,600;1,700;1,800;1,900&display=swap" rel="stylesheet">

  <!-- Vendor CSS Files -->
  <link href="assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
  <link href="assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
  <link href="assets/vendor/aos/aos.css" rel="stylesheet">
  <link href="assets/vendor/glightbox/css/glightbox.min.css" rel="stylesheet">
  <link href="assets/vendor/swiper/swiper-bundle.min.css" rel="stylesheet">

  <!-- Main CSS File -->
  <link href="assets/css/main.css" rel="stylesheet">

  <style>
    .welcome-message {
      display: inline-block;
      padding: 8px 20px;
      background-color: var(--primary-color);
      color: white;
      text-decoration: none;
      border-radius: 5px;
      font-weight: 500;
      transition: all 0.3s;
    }
    .welcome-message:hover {
      background-color: var(--primary-color-dark);
      transform: translateY(-2px);
    }

    .profile-dropdown {
      position: relative;
      display: inline-block;
      margin-left: 20px;
      text-align: center;
    }

    .profile-img {
      width: 50px;
      height: 50px;
      border-radius: 50%;
      cursor: pointer;
      border: 2px solid var(--primary-color);
      padding: 2px;
      transition: transform 0.3s ease;
      object-fit: cover;
    }

    .profile-img:hover {
      transform: scale(1.05);
    }

    .profile-welcome {
      font-size: 1em;
      color: #800080;
      margin-top: 8px;
      font-weight: 600;
      text-transform: capitalize;
    }

    .dropdown-content {
      display: none;
      position: absolute;
      right: 50%;
      transform: translateX(50%);
      background-color: #fff;
      min-width: 220px;
      box-shadow: 0 8px 16px rgba(0,0,0,0.1);
      border-radius: 8px;
      z-index: 1000;
      margin-top: 10px;
      transition: all 0.3s ease;
    }

    .profile-dropdown:hover .dropdown-content,
    .dropdown-content:hover {
      display: block;
    }

    .dropdown-content::before {
      content: '';
      position: absolute;
      top: -10px;
      left: 0;
      right: 0;
      height: 10px;
      background: transparent;
    }

    .dropdown-content a {
      color: #333;
      padding: 12px 16px;
      text-decoration: none;
      display: flex;
      align-items: center;
      transition: background-color 0.3s;
    }

    .dropdown-content a i {
      margin-right: 10px;
      font-size: 1.1em;
      color: var(--primary-color);
    }

    .dropdown-content a:hover {
      background-color: #f8f9fa;
      color: var(--primary-color);
    }

    .dropdown-content .user-info {
      padding: 15px;
      border-bottom: 1px solid #eee;
      text-align: center;
    }

    .dropdown-content .user-info .username {
      font-weight: 600;
      color: var(--primary-color);
      margin: 5px 0;
    }

    .dropdown-content .user-info .role {
      font-size: 0.9em;
      color: #666;
    }

    /* Styles for consistent instructor image sizes */
    .member-img {
      width: 200px; /* Set fixed width to match height for perfect circle */
      height: 200px; /* Reduced height for smaller images */
      overflow: hidden;
      position: relative;
      /* margin: 0 auto; /* Removed - handled by parent flex container */
    }

    .member-img img {
      width: 100%;
      height: 100%;
      object-fit: cover; /* Ensures images cover the area without distortion */
      object-position: center; /* Centers the image within the frame */
      border-radius: 50%; /* Makes the image circular */
    }

    /* Styles for social icons within the image */
    .member-img .social {
      position: absolute;
      bottom: 0;
      left: 0;
      right: 0;
      padding: 10px;
      background: rgba(0, 0, 0, 0.5); /* Optional: semi-transparent background for readability */
      display: flex;
      justify-content: center; /* Center the icons horizontally */
      align-items: center; /* Center the icons vertically */
      opacity: 0; /* Hidden by default */
      transition: opacity 0.3s ease; /* Smooth transition */
    }

    .member-img:hover .social {
      opacity: 1; /* Show on hover */
    }

    .member-img .social a {
      color: white;
      margin: 0 5px;
      font-size: 1.2em;
    }

    /* Also ensure the member container itself has consistent height */
    .member {
      height: 100%; /* Ensures all member cards are the same height */
      display: flex;
      flex-direction: column;
      align-items: center; /* Center items horizontally within the column */
    }

    .member-info {
      flex-grow: 1; /* Allows the info section to take up available space */
      display: flex;
      flex-direction: column;
      justify-content: space-between; /* Distributes content evenly */
      text-align: center; /* Ensures text is centered */
      padding: 15px; /* Add some padding for spacing */
    }

    .member-info h4 {
      margin-bottom: 5px;
    }

    .member-info span {
      margin-bottom: 10px;
    }

    .member-info p {
      margin-bottom: 15px;
    }

    .member-info .social {
      margin-top: auto; /* Pushes social links to the bottom if content is shorter */
    }
    .sidebar-logo {
      font-size: 1.75rem;
      font-weight: bold;
      color: #8d5bbf;
      margin-top: 1.5rem;
      text-align: center;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 0.5rem;
      flex-shrink: 0;
    }
    .sidebar-logo i {
      font-size: 1.75rem;
    }
  </style>

</head>

<body class="trainers-page">

  <header id="header" class="header d-flex align-items-center sticky-top">
    <div class="container-fluid container-xl position-relative d-flex align-items-center">

      <a href="index.php" class="logo d-flex align-items-center me-auto">
        <div class="sidebar-logo">
          <i class="bi bi-mortarboard-fill me-2"></i>
          STAY EDU
        </div>
      </a>

      <nav id="navmenu" class="navmenu">
        <ul>
          <li><a href="index.php">Home<br></a></li>
          <li><a href="about.php">About</a></li>
          <li><a href="courses.php">Courses</a></li>
          <li><a href="trainers.php" class="active">Instructors</a></li>
          <li><a href="contact.php">Contact</a></li>
        </ul>
        <i class="mobile-nav-toggle d-xl-none bi bi-list"></i>
      </nav>

      <?php if (isset($_SESSION['user_id']) && isset($_SESSION['username']) && isset($_SESSION['role'])): ?>
        <div class="profile-dropdown">
          <img src="<?php echo htmlspecialchars($profile_img); ?>" alt="Profile" class="profile-img">
          
          <div class="dropdown-content">
            <div class="user-info">
              <div class="username"><?php echo htmlspecialchars($_SESSION['username']); ?></div>
              <div class="role"><?php echo ucfirst(htmlspecialchars($_SESSION['role'])); ?></div>
            </div>
            <a href="forms/dashboards/<?php echo $_SESSION['role']; ?>_dashboard.php"><i class="bi bi-speedometer2"></i>Dashboard</a>
            <a href="forms/profile.php"><i class="bi bi-person"></i>Profile</a>
            <a href="forms/logout.php"><i class="bi bi-box-arrow-right"></i>Logout</a>
          </div>
        </div>
      <?php else: ?>
        <a class="btn-getstarted" href="./forms/login.php">Login</a>
      <?php endif; ?>

    </div>
  </header>

  <main class="main">

    <!-- Page Title -->
    <div class="page-title" data-aos="fade">
      <div class="heading">
        <div class="container">
          <div class="row d-flex justify-content-center text-center">
            <div class="col-lg-8">
              <h1>Instructors</h1>
              <p class="mb-0">At STAY Edu, our trainers are the heart of our educational experience. Comprising industry experts, experienced educators, and passionate professionals, each trainer brings a wealth of knowledge and a commitment to empowering learners.</p>
            </div>
          </div>
        </div>
      </div>
      <nav class="breadcrumbs">
        <div class="container">
          <ol>
            <li><a href="index.php">Home</a></li>
            <li class="current">Instructors</li>
          </ol>
        </div>
      </nav>
    </div><!-- End Page Title -->

    <!-- Trainers Section -->
    <section id="trainers" class="section trainers">

      <div class="container">

        <div class="row gy-5">

          <?php while ($instructor = $instructors_result->fetch_assoc()): ?>
          <div class="col-lg-4 col-md-6 member" data-aos="fade-up" data-aos-delay="100">
            <div class="member-img">
              <img src="<?= !empty($instructor['In_Profile']) ? 'forms/' . htmlspecialchars($instructor['In_Profile']) : 'assets/img/trainers/default-trainer.jpg' ?>" class="img-fluid" alt="">
              <div class="social">
                 <a target="_blank" href="<?= htmlspecialchars($instructor['In_LinkedIn'] ?? '') ?>"><i class="bi bi-linkedin"></i></a>
                 <a target="_blank" href="<?= htmlspecialchars($instructor['In_Email'] ?? '') ?>"><i class="bi bi-envelope"></i></a>
              </div>
            </div>
            <div class="member-info text-center">
              <h4><?= htmlspecialchars($instructor['In_FirstName'] . ' ' . $instructor['In_LastName']) ?></h4>
              <span><?= htmlspecialchars($instructor['In_Specialization']) ?></span>
              <p><?= htmlspecialchars($instructor['In_Bio']) ?></p>
            </div>
          </div><!-- End Team Member -->
          <?php endwhile; ?>

        </div>

      </div>

    </section><!-- /Trainers Section -->

  </main>

  <footer id="footer" class="footer position-relative light-background">

    <div class="container footer-top">
      <div class="row gy-4">
        <div class="col-lg-4 col-md-6 footer-about">
          <a href="index.html" class="logo d-flex align-items-center">
            <span class="sitename">STAY</span>
          </a>
          <div class="footer-contact pt-3">
            <p><?php echo nl2br(htmlspecialchars($footer_data['address'] ?? 'Africa street\nEthiopia, Addis Ababa')); ?></p>
            <p class="mt-3"><strong>Phone:</strong> <span><?php echo htmlspecialchars($footer_data['phone'] ?? '+251 911 121 314'); ?></span></p>
            <p><strong>Email:</strong> <span><?php echo htmlspecialchars($footer_data['email'] ?? 'stayeducation@gmail.com'); ?></span></p>
          </div>
          <div class="social-links d-flex mt-4">
            <a target="_blank" href="<?php echo htmlspecialchars($footer_data['twitter'] ?? 'https://www.twitter.com'); ?>"><i class="bi bi-twitter-x"></i></a>
            <a target="_blank" href="<?php echo htmlspecialchars($footer_data['facebook'] ?? 'https://www.facebook.com'); ?>"><i class="bi bi-facebook"></i></a>
            <a target="_blank" href="<?php echo htmlspecialchars($footer_data['instagram'] ?? 'https://www.instagram.com'); ?>"><i class="bi bi-instagram"></i></a>
            <a target="_blank" href="<?php echo htmlspecialchars($footer_data['linkedin'] ?? 'https://www.linkedin.com'); ?>"><i class="bi bi-linkedin"></i></a>
          </div>
        </div>

        <div class="col-lg-2 col-md-3 footer-links">
          <h4>Useful Links</h4>
          <ul>
            <li><a href="index.php">Home</a></li>
            <li><a href="about.php">About us</a></li>
            <li><a href="#">Services</a></li>
            <li><a href="#">Terms of service</a></li>
            <li><a href="#">Privacy policy</a></li>
          </ul>
        </div>

        <div class="col-lg-2 col-md-3 footer-links">
          <h4>Our Services</h4>
          <ul>
            <li><a href="courses.php">Web Design</a></li>
            <li><a href="courses.php">Web Development</a></li>
            <li><a href="courses.php">Product Management</a></li>
            <li><a href="courses.php">Marketing</a></li>
            <li><a href="courses.php">Graphic Design</a></li>
          </ul>
        </div>

        <div class="col-lg-4 col-md-12 footer-newsletter">
          <h4>Our Newsletter</h4>
          <p>Subscribe to our newsletter and receive the latest news about our products and services!</p>
          <form action="forms/newsletter.php" method="post" class="php-email-form">
            <div class="newsletter-form"><input type="email" name="email"><input type="submit" value="Subscribe"></div>
            <div class="loading">Loading</div>
            <div class="error-message"></div>
            <div class="sent-message">Your subscription request has been sent. Thank you!</div>
          </form>
        </div>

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
  <script src="assets/vendor/swiper/swiper-bundle.min.js"></script>

  <!-- Main JS File -->
  <script src="assets/js/main.js"></script>

</body>

</html>