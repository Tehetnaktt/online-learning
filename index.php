<?php
session_start();
require_once './forms/dbconnection.php';

// Fetch popular courses from the database
$query = "SELECT c.*, i.In_FirstName, i.In_LastName, 
          COUNT(e.St_id) as enrolled_students
          FROM courses c 
          LEFT JOIN instructors i ON c.In_id = i.In_id 
          LEFT JOIN enrollments e ON c.Co_id = e.Co_id
          WHERE c.Co_Status = 'Published'
          GROUP BY c.Co_id, c.Co_ClassName, c.Co_Description, c.Co_Category, c.In_id, c.Co_CreatedDate, c.Co_Image, c.Co_Curriculum, i.In_FirstName, i.In_LastName
          ORDER BY enrolled_students DESC, c.Co_CreatedDate DESC LIMIT 3";
$courses_result = $conn->query($query);

// Fetch counts from database
$studentCount = $conn->query("SELECT COUNT(*) as count FROM students")->fetch_assoc()['count'];
$courseCount = $conn->query("SELECT COUNT(*) as count FROM courses")->fetch_assoc()['count'];
$instructorCount = $conn->query("SELECT COUNT(*) as count FROM instructors")->fetch_assoc()['count'];

// Fetch featured instructors
$instructors_query = "SELECT i.In_id, i.In_FirstName, i.In_LastName, i.In_Specialization, i.In_Bio, i.In_Profile, i.In_LinkedIn, i.In_Email,
                      COUNT(c.Co_id) as course_count
                      FROM instructors i
                      LEFT JOIN courses c ON i.In_id = c.In_id
                      GROUP BY i.In_id
                      ORDER BY course_count DESC
                      LIMIT 3";
$instructors_result = $conn->query($instructors_query);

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
    } elseif ($_SESSION['role'] === 'instructor') {
        $stmt = $conn->prepare("SELECT In_Profile FROM instructors WHERE In_id = ?");
        $stmt->bind_param("i", $_SESSION['user_id']);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($user = $result->fetch_assoc()) {
            if (!empty($user['In_Profile'])) {
                $profile_img = 'forms/' . $user['In_Profile'];
            }
        }
        $stmt->close();
    } elseif ($_SESSION['role'] === 'admin') {
        $stmt = $conn->prepare("SELECT profile_image FROM admins WHERE Ad_id = ?");
        $stmt->bind_param("i", $_SESSION['user_id']);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($user = $result->fetch_assoc()) {
            if (!empty($user['profile_image'])) {
                $profile_img = 'forms/' . $user['profile_image'];
            }
        }
        $stmt->close();
    }
}

// Add this at the top of the file with other database queries
$footer_query = "SELECT * FROM footer_settings WHERE id = 1";
$footer_result = $conn->query($footer_query);
$footer_data = $footer_result->fetch_assoc();

// Add this at the top of the file with other database queries
$home_query = "SELECT * FROM home_settings WHERE id = 1";
$home_result = $conn->query($home_query);
$home_data = $home_result->fetch_assoc();
if (!empty($home_data['about_points'])) {
    $home_data['about_points'] = json_decode($home_data['about_points'], true);
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta content="width=device-width, initial-scale=1.0" name="viewport">
  <title>   STAY EDU    
  </title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <meta name="description" content="">
  <meta name="keywords" content="">

 
  <link href="5.1.png" rel="icon">
  <link href="5.1.png" rel="apple-touch-icon">


  <link href="https://fonts.googleapis.com" rel="preconnect">
  <link href="https://fonts.gstatic.com" rel="preconnect" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Open+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800;1,300;1,400;1,500;1,600;1,700;1,800&family=Poppins:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,100;1,200;1,300;1,400;1,500;1,600;1,700;1,800;1,900&family=Raleway:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,100;1,200;1,300;1,400;1,500;1,600;1,700;1,800;1,900&display=swap" rel="stylesheet">


  <link href="assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
  <link href="assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
  <link href="assets/vendor/aos/aos.css" rel="stylesheet">
  <link href="assets/vendor/glightbox/css/glightbox.min.css" rel="stylesheet">
  <link href="assets/vendor/swiper/swiper-bundle.min.css" rel="stylesheet">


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
      width: 50px; /* Increased size further */
      height: 50px; /* Increased size further */
      border-radius: 50%;
      cursor: pointer;
      border: 2px solid var(--primary-color);
      padding: 2px;
      transition: transform 0.3s ease;
      object-fit: cover; /* Ensure image maintains aspect ratio */
    }

    .profile-img:hover {
      transform: scale(1.05);
    }

    .profile-welcome {
      font-size: 1em; /* Increased size */
      color: #800080; /* Purple color */
      margin-top: 8px; /* Increased spacing */
      font-weight: 600; /* Made slightly bolder */
      text-transform: capitalize; /* Capitalize first letter */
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

    /* Show dropdown on hover and keep it visible when hovering over the dropdown content */
    .profile-dropdown:hover .dropdown-content,
    .dropdown-content:hover {
      display: block;
    }

    /* Add a pseudo-element to cover the gap between profile image and dropdown */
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

    .member {
      background: #fff;
      border-radius: 8px;
      box-shadow: 0 0 30px rgba(0, 0, 0, 0.08);
      overflow: hidden;
      display: flex;
      flex-direction: column;
      width: 100%;
      margin: 0 auto;
    }

    .member-img {
      position: relative;
      overflow: hidden;
      height: 300px;
      width: 100%;
    }

    .member-img img {
      width: 100%;
      height: 100%;
      object-fit: cover;
    }

    .member-content {
      padding: 25px;
      flex-grow: 1;
      display: flex;
      flex-direction: column;
      width: 100%;
    }

    .member-content h4 {
      font-weight: 700;
      margin-bottom: 5px;
      font-size: 18px;
      color: #2c3e50;
    }

    .member-content span {
      display: block;
      font-size: 13px;
      font-weight: 400;
      color: #6c757d;
      margin-bottom: 15px;
    }

    .member-content p {
      font-style: italic;
      font-size: 14px;
      line-height: 26px;
      color: #6c757d;
      margin-bottom: 20px;
      flex-grow: 1;
    }

    .member-content .social {
      margin-top: auto;
    }

    .member-content .social a {
      color: #6c757d;
      margin-right: 10px;
      font-size: 18px;
      transition: 0.3s;
    }

    .member-content .social a:hover {
      color: #6C5CE7;
    }

    .row.justify-content-center {
      margin: 0 -15px;
    }

    .col-lg-4 {
      padding: 0 15px;
    }

    .admin-login {
      padding: 20px 0;
      background: #f8f9fa;
    }

    .admin-link {
      color: var(--primary-color);
      text-decoration: none;
      font-weight: 500;
      font-size: 16px;
      transition: all 0.3s;
    }

    .admin-link:hover {
      color: var(--primary-color-dark);
      text-decoration: underline;
    }
    .custom-heroo {
      background:rgb(247, 247, 247);
      padding: 60px 0 40px 0;
      border-bottom-left-radius: 80px 30px;
      border-bottom-right-radius: 80px 30px;
      position: relative;
      overflow: hidden;
    }

    .heroo-container {
      display: flex;
      align-items: center;
      justify-content: space-between;
      flex-wrap: nowrap;
      gap: 40px;
      min-height: 460px;
      max-width: 1200px;
      margin: 0 auto;
      padding: 0 24px;
    }

    .heroo-content {
      flex: 1 1 350px;
      max-width: 520px;
      z-index: 2;
      padding-left: 24px;
    }

    .heroo-content h1 {
      font-size: 2.5rem;
      font-weight: 700;
      color: #3d2c53;
      margin-bottom: 18px;
      line-height: 1.2;
    }

    .heroo-subtext {
      color: #7a6e85;
      font-size: 1.1rem;
      margin-bottom: 28px;
      max-width: 90%;
    }

    .heroo-btn {
      display: inline-block;
      background: #8d5bbf;
      color: #fff;
      padding: 12px 32px;
      border-radius: 24px;
      font-weight: 600;
      font-size: 1rem;
      text-decoration: none;
      box-shadow: 0 2px 12px rgba(180,138,214,0.12);
      transition: background 0.2s, transform 0.2s;
    }

    .heroo-btn:hover {
      background: #8d5bbf;
      transform: translateY(-2px);
    }

    /* Image wrapper */
    .heroo-image-wrapper {
      position: relative;
      flex: 0 1 400px;
      display: flex;
      align-items: center;
      justify-content: center;
      min-width: 320px;
      max-width: 420px;
      height: 380px;
      margin-right: 24px;
    }

    .heroo-image-top {
      position: absolute;
      top: 30px;
      right: -60px;
      width: 160px;
      height: 180px;
      object-fit: cover;
      border-radius: 24px;
      box-shadow: 0 8px 32px rgba(61,44,83,0.10);
      z-index: 2;
      background: #fff;
    }

    .heroo-image-bottom {
      position: absolute;
      bottom: 40px;
      right: -100px;
      width: 140px;
      height: 160px;
      object-fit: cover;
      border-radius: 24px;
      box-shadow: 0 8px 32px rgba(61,44,83,0.10);
      z-index: 1;
      background: #fff;
    }

    @media (max-width: 991px) {
      .heroo-container {
        flex-direction: column-reverse;
        align-items: flex-start;
        gap: 32px;
        min-height: unset;
      }

      .heroo-image-wrapper {
        margin-right: 0;
        align-self: center;
        min-width: 220px;
        max-width: 320px;
        height: 260px;
      }

      .heroo-image-top,
      .heroo-image-bottom {
        width: 80px;
        height: 100px;
        right: 0;
      }
    }

    @media (max-width: 600px) {
      .heroo-content h1 {
        font-size: 1.5rem;
      }

      .heroo-image-wrapper {
        min-width: 140px;
        max-width: 180px;
        height: 120px;
      }

      .heroo-image-top,
      .heroo-image-bottom {
        width: 60px;
        height: 80px;
        right: 0;
      }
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

<body class="index-page">

  <header id="header" class="header d-flex align-items-center sticky-top">
    <div class="container-fluid container-xl position-relative d-flex align-items-center">

      <a href="index.html" class="logo d-flex align-items-center me-auto">
      <div class="sidebar-logo">
            <i class="bi bi-mortarboard-fill me-2"></i>
            STAY EDU
        </div>
      </a>

      <nav id="navmenu" class="navmenu">
        <ul>
          <li><a href="index.php" class="active">Home<br></a></li>
          <li><a href="about.php">About</a></li>
          <li><a href="courses.php">Courses</a></li>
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

  <section id="heroo" class="heroo section custom-heroo">
    <div class="heroo-container">
      <div class="heroo-content">
      <h1 data-aos="fade-up" data-aos-delay="100"><?php echo htmlspecialchars($home_data['hero_title'] ?? 'Join us and Discover a World of Knowledge'); ?></h1>
       <p class="heroo-subtext" data-aos="fade-up" data-aos-delay="200"><?php echo htmlspecialchars($home_data['hero_text'] ?? ''); ?></p>
        <a href="courses.php" class="heroo-btn" data-aos="fade-up" data-aos-delay="300">Get Started</a>
      </div>

      <div class="heroo-image-wrapper">
      <img src="<?php echo !empty($home_data['hero_image']) ? htmlspecialchars($home_data['hero_image']) : 'assets/img/istockphoto-1401178943-612x612.jpg'; ?>"alt="Top Personality" class="heroo-image hero-image-top"data-aos="fade-in">
         
      </div>
    </div>
  </section>

  
    
    <section id="courses" class="courses section">

      <div class="container section-title" data-aos="fade-up">
        <h2>Courses</h2>
        <p>Popular Courses</p>
      </div>

      <div class="container">
        <div class="row">
          <?php while ($row = $courses_result->fetch_assoc()): ?>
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
                      <a href="#" class="trainer-link"><?= htmlspecialchars($row['In_FirstName']) ?> <?= htmlspecialchars($row['In_LastName']) ?></a>
                    </div>
                    <div class="trainer-rank d-flex align-items-center">
                      <i class="bi bi-person user-icon"></i>&nbsp;<?= $row['enrolled_students'] ?>
                      &nbsp;&nbsp;
                      <i class="bi bi-heart heart-icon"></i>&nbsp;0
                    </div>
                  </div>
                </div>
              </div>
            </div>
          <?php endwhile; ?>
        </div>
      </div>

    </section><!-- /Courses Section -->


     <!-- Features Section -->
    <section id="features" class="features section">
      <div class="container">
        <div class="row gy-4">
          <?php 
          if (!empty($home_data['categories'])) {
              $categories = json_decode($home_data['categories'], true);
              if (is_array($categories)) {
                  foreach ($categories as $category) {
                      echo '<div class="col-lg-3 col-md-4" data-aos="fade-up" data-aos-delay="100">
                          <div class="features-item">
                              <i class="bi ' . htmlspecialchars($category['icon']) . '" style="color: ' . htmlspecialchars($category['color']) . ';"></i>
                              <h3><a href="courses.php?category=' . urlencode($category['name']) . '" class="stretched-link">' . htmlspecialchars($category['name']) . '</a></h3>
                          </div>
                      </div>';
                  }
              }
          }
          ?>
        </div>
      </div>
    </section>


    <!-- About Section -->
    <section id="about" class="about section">
      <div class="container">
        <div class="row gy-4">
          <div class="col-lg-6 order-1 order-lg-2" data-aos="fade-up" data-aos-delay="100">
            <img src="<?php echo !empty($home_data['about_image']) ? htmlspecialchars($home_data['about_image']) : 'assets/img/beyond-the-lms-building-community-and-connection-in-higher-ed-blog-thumbnail.jpg'; ?>" class="img-fluid" alt="">
          </div>

          <div class="col-lg-6 order-2 order-lg-1 content" data-aos="fade-up" data-aos-delay="200">
            <h3><?php echo htmlspecialchars($home_data['about_title'] ?? 'Welcome to STAY EDU'); ?></h3>
            <p class="fst-italic">
              <?php echo htmlspecialchars($home_data['about_text'] ?? ''); ?>
            </p>
            <h4><?php echo htmlspecialchars($home_data['about_subtitle'] ?? 'At STAY EDU'); ?></h4>
            <ul>
              <?php 
              if (!empty($home_data['about_points'])) {
                  foreach ($home_data['about_points'] as $point) {
                      echo '<li><i class="bi bi-check-circle"></i> <span>' . htmlspecialchars($point) . '</span></li>';
                  }
              }
              ?>
            </ul>
            <a href="about.php" class="read-more"><span>Read More</span><i class="bi bi-arrow-right"></i></a>
          </div>
        </div>
      </div>
    </section><!-- /About Section -->

    <!-- Counts Section -->
    <section id="counts" class="section counts light-background">

      <div class="container" data-aos="fade-up" data-aos-delay="100">

        <div class="row gy-4">

          <div class="col-lg-4 col-md-6">
            <div class="stats-item text-center w-100 h-100">
              <span data-purecounter-start="0" data-purecounter-end="<?= $studentCount ?>" data-purecounter-duration="1" class="purecounter"></span>
              <p>Students</p>
            </div>
          </div><!-- End Stats Item -->

          <div class="col-lg-4 col-md-6">
            <div class="stats-item text-center w-100 h-100">
              <span data-purecounter-start="0" data-purecounter-end="<?= $courseCount ?>" data-purecounter-duration="1" class="purecounter"></span>
              <p>Courses</p>
            </div>
          </div><!-- End Stats Item -->

          <div class="col-lg-4 col-md-6">
            <div class="stats-item text-center w-100 h-100">
              <span data-purecounter-start="0" data-purecounter-end="<?= $instructorCount ?>" data-purecounter-duration="1" class="purecounter"></span>
              <p>Instructors</p>
            </div>
          </div><!-- End Stats Item -->

        </div>

      </div>

    </section><!-- /Counts Section -->

    <!-- Why Us Section -->
    <section id="why-us" class="section why-us">
      <div class="container">
        <div class="row gy-4">
          <div class="col-lg-18 d-flex align-items-stretch">
            <div class="row gy-8" data-aos="fade-up" data-aos-delay="200">
              <?php 
              if (!empty($home_data['why_us'])) {
                  $why_us_items = json_decode($home_data['why_us'], true);
                  if (is_array($why_us_items)) {
                      foreach ($why_us_items as $item) {
                          echo '<div class="col-xl-3">
                              <div class="icon-box d-flex flex-column justify-content-center align-items-center">
                                  <i class="bi ' . htmlspecialchars($item['icon']) . '"></i>
                                  <h4>' . htmlspecialchars($item['title']) . '</h4>
                                  <p>' . htmlspecialchars($item['description']) . '</p>
                              </div>
                          </div>';
                      }
                  }
              }
              ?>
            </div>
          </div>
        </div>
      </div>
    </section>

   
    

    <!-- Trainers Index Section -->
    <section id="trainers-index" class="section trainers-index">
      <div class="container">
        <div class="row justify-content-center">
          <?php while ($instructor = $instructors_result->fetch_assoc()): ?>
            <div class="col-lg-4 col-md-6 mb-4" data-aos="fade-up" data-aos-delay="100">
              <div class="member h-100">
                <div class="member-img">
                  <img src="<?= !empty($instructor['In_Profile']) ? 'forms/' . htmlspecialchars($instructor['In_Profile']) : 'assets/img/trainers/default-trainer.jpg' ?>" class="img-fluid" alt="">
                </div>
                <div class="member-content">
                  <h4><?= htmlspecialchars($instructor['In_FirstName'] . ' ' . $instructor['In_LastName']) ?></h4>
                  <span><?= htmlspecialchars($instructor['In_Specialization']) ?></span>
                  <p><?= htmlspecialchars($instructor['In_Bio']) ?></p>
                  <div class="social">
                    <a href="<?= htmlspecialchars($instructor['In_LinkedIn']) ?>"><i class="bi bi-linkedin"></i></a>
                    <a target="_blank" href="<?= htmlspecialchars($instructor['In_Email'] ?? '') ?>"><i class="bi bi-envelope"></i></a>
                    <span class="course-count"><i class="bi bi-book"></i> <?= $instructor['course_count'] ?> Courses</span>
                  </div>
                </div>
              </div>
            </div>
          <?php endwhile; ?>
        </div>
      </div>
    </section><!-- /Trainers Index Section -->

    <!-- Admin Login Section -->
    <section id="admin-login" class="section admin-login">
      <div class="container text-center" data-aos="fade-up">
        <a href="forms/admin_login.php" class="admin-link">Admin Login</a>
      </div>
    </section>

  </main>

  <footer id="footer" class="footer position-relative light-background">

    <div class="container footer-top">
      <div class="row gy-4">
        <div class="col-lg-4 col-md-6 footer-about">
          <a href="index.html" class="logo d-flex align-items-center">
            <span class="sitename">STAY EDU</span>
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