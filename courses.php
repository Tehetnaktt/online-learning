<?php
session_start();
require_once './forms/dbconnection.php';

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

// Get the category from URL parameter
$category = isset($_GET['category']) ? $_GET['category'] : null;
$searchTerm = isset($_GET['search']) ? trim($_GET['search']) : '';

// Prepare the query based on whether a category or search term is selected
if ($category) {
    $query = "SELECT c.*, i.In_FirstName, i.In_LastName, COUNT(e.En_id) as student_count
              FROM courses c
              LEFT JOIN instructors i ON c.In_id = i.In_id
              LEFT JOIN enrollments e ON c.Co_id = e.Co_id
              WHERE c.Co_Category = ? AND c.Co_Status = 'Published'
              GROUP BY c.Co_id
              ORDER BY c.Co_CreatedDate DESC";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("s", $category);
    $stmt->execute();
    $result = $stmt->get_result();
} elseif ($searchTerm !== '') {
    $query = "SELECT c.*, i.In_FirstName, i.In_LastName, COUNT(e.En_id) as student_count
              FROM courses c
              LEFT JOIN instructors i ON c.In_id = i.In_id
              LEFT JOIN enrollments e ON c.Co_id = e.Co_id
              WHERE c.Co_ClassName LIKE ? AND c.Co_Status = 'Published'
              GROUP BY c.Co_id
              ORDER BY c.Co_CreatedDate DESC";
    $stmt = $conn->prepare($query);
    $likeTerm = "%$searchTerm%";
    $stmt->bind_param("s", $likeTerm);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $query = "SELECT c.*, i.In_FirstName, i.In_LastName, COUNT(e.En_id) as student_count
              FROM courses c
              LEFT JOIN instructors i ON c.In_id = i.In_id
              LEFT JOIN enrollments e ON c.Co_id = e.Co_id
              WHERE c.Co_Status = 'Published'
              GROUP BY c.Co_id
              ORDER BY c.Co_CreatedDate DESC";
    $result = $conn->query($query);
}


$footer_query = "SELECT * FROM footer_settings WHERE id = 1";
$footer_result = $conn->query($footer_query);
$footer_data = $footer_result->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta content="width=device-width, initial-scale=1.0" name="viewport">
  <title>Course-STAY EDU</title>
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

    /* Add search button style */
    .btn-primary {
      background-color: #a861da;
      border-color: #a861da;
    }
    .btn-primary:hover {
      background-color: #8f4db8;
      border-color: #8f4db8;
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

<body class="courses-page">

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
          <li><a href="courses.php" class="active">Courses</a></li>
          <li><a href="trainers.php">Instructors</a></li>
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
              <h1>Courses</h1>
              <p class="mb-0">At STAY Edu, we believe in empowering learners through high-quality online education. Our diverse range of courses is designed to meet the needs of individuals from all backgrounds, whether you're looking to develop new skills, advance your career, or pursue a personal interest.</p>
            </div>
          </div>
        </div>
      </div>
      <nav class="breadcrumbs">
        <div class="container">
          <ol>
            <li><a href="index.php">Home</a></li>
            <li class="current">Courses</li>
          </ol>
        </div>
      </nav>
    </div><!-- End Page Title -->

    <section id="courses" class="courses section">
      <div class="container section-title" data-aos="fade-up">
        <h2>Courses</h2>
        <p><?= $category ? htmlspecialchars($category) . ' Courses' : 'All Courses' ?></p>
      </div>

      <!-- Search Bar -->
      <div class="container mb-4">
        <div class="row">
          <div class="col-md-8 offset-md-2">
            <form method="GET" action="courses.php" class="d-flex">
              <?php if ($category): ?>
                <input type="hidden" name="category" value="<?= htmlspecialchars($category) ?>">
              <?php endif; ?>
              <input type="text" name="search" class="form-control" placeholder="Search courses..." value="<?= htmlspecialchars($searchTerm) ?>">
              <button class="btn btn-primary ms-2" type="submit">Search</button>
            </form>
          </div>
        </div>
      </div>

      <div class="container">
        <div class="row">
          <?php if ($result && $result->num_rows > 0): ?>
            <?php while ($row = $result->fetch_assoc()): ?>
              <div class="col-lg-4 col-md-6 d-flex align-items-stretch" data-aos="zoom-in" data-aos-delay="100">
                <div class="course-item">
                  <img src="<?= htmlspecialchars($row['Co_Image']) ?>" class="img-fluid" alt="...">
                  <div class="course-content">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                      <p class="category"><?= htmlspecialchars($row['Co_Category']) ?></p>
                    </div>

                    <h3><a href="course-details.php?id=<?= $row['Co_id'] ?>"><?= htmlspecialchars($row['Co_ClassName']) ?></a></h3>
                    <p class="description"><?= htmlspecialchars($row['Co_Description']) ?></p>
                    <div class="trainer d-flex justify-content-between align-items-center">
                      <div class="trainer-profile d-flex align-items-center">
                        <img src="assets/img/trainers/default-trainer.jpg" class="img-fluid" alt="">
                        <a href="#" class="trainer-link"><?= htmlspecialchars($row['In_FirstName'] . ' ' . $row['In_LastName']) ?></a>
                      </div>
                      <div class="trainer-rank d-flex align-items-center">
                        <i class="bi bi-person user-icon"></i>&nbsp;<?= htmlspecialchars($row['student_count']) ?>
                        &nbsp;&nbsp;
                        
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            <?php endwhile; ?>
          <?php else: ?>
            <div class="col-12 text-center" data-aos="fade-up">
              <div class="no-courses-found">
                <i class="bi bi-book-x" style="font-size: 4rem; color: #ccc; margin-bottom: 1rem;"></i>
                <h3>No Courses Found</h3>
                <p class="mb-4">
                  <?php if ($category): ?>
                    There are no courses available in the <?= htmlspecialchars($category) ?> category at the moment.
                  <?php elseif ($searchTerm): ?>
                    No courses found matching "<?= htmlspecialchars($searchTerm) ?>".
                  <?php else: ?>
                    No courses are available at the moment.
                  <?php endif; ?>
                </p>
                <?php if ($category || $searchTerm): ?>
                  <a href="courses.php" class="btn btn-primary">View All Courses</a>
                <?php endif; ?>
              </div>
            </div>
          <?php endif; ?>
        </div>
      </div>

    </section><!-- /Courses Section -->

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