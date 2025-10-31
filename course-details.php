<?php
session_start();
require_once './forms/dbconnection.php';

$footer_query = "SELECT * FROM footer_settings WHERE id = 1";
$footer_result = $conn->query($footer_query);
$footer_data = $footer_result->fetch_assoc();

$course_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($course_id === 0) {
    // Redirect to courses page or show an error if no ID is provided
    header('Location: courses.php'); // Or a more specific error page
    exit();
}



$profile_img = 'assets/img/trainers/default-trainer.jpg'; // Default image
if (isset($_SESSION['user_id']) && isset($_SESSION['role'])) {
    if ($_SESSION['role'] === 'student') {
        $stmt = $conn->prepare("SELECT St_ProfileImage FROM students WHERE St_id = ?");
        $stmt->bind_param("i", $_SESSION['user_id']);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($user = $result->fetch_assoc()) {
            if (!empty($user['St_ProfileImage'])) {
                // If path already starts with 'forms/', don't prepend
                $profile_img = (strpos($user['St_ProfileImage'], 'forms/') === 0) ? $user['St_ProfileImage'] : 'forms/' . $user['St_ProfileImage'];
            }
        }
        $stmt->close();
    }
}


// Fetch course details
$course_query = "SELECT c.*, i.In_FirstName, i.In_LastName, i.In_Specialization, i.In_Bio, i.In_Profile, i.In_Email 
                 FROM courses c
                 LEFT JOIN instructors i ON c.In_id = i.In_id
                 WHERE c.Co_id = ?";
$stmt = $conn->prepare($course_query);
$stmt->bind_param("i", $course_id);
$stmt->execute();
$course_result = $stmt->get_result();
$course_data = $course_result->fetch_assoc();

if (!$course_data) {
    // Course not found, redirect or show error
    header('Location: courses.php'); // Or a 404 page
    exit();
}

// Check if the current user is a student and enrolled in this course
$is_enrolled = false;
if (isset($_SESSION['user_id']) && $_SESSION['role'] === 'student') {
    $student_id = $_SESSION['user_id'];
    $enrollment_query = "SELECT COUNT(*) FROM enrollments WHERE St_id = ? AND Co_id = ?";
    $enrollment_stmt = $conn->prepare($enrollment_query);
    $enrollment_stmt->bind_param("ii", $student_id, $course_id);
    $enrollment_stmt->execute();
    $enrollment_stmt->bind_result($count);
    $enrollment_stmt->fetch();
    $enrollment_stmt->close();
    if ($count > 0) {
        $is_enrolled = true;
    }
}

// Fetch course materials (for curriculum)
$materials_query = "SELECT * FROM course_materials WHERE Co_id = ? ORDER BY Mat_id ASC";
$materials_stmt = $conn->prepare($materials_query);
$materials_stmt->bind_param("i", $course_id);
$materials_stmt->execute();
$materials_result = $materials_stmt->get_result();
$course_materials = [];
while ($row = $materials_result->fetch_assoc()) {
    $course_materials[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta content="width=device-width, initial-scale=1.0" name="viewport">
  <title>Course Details - STAY EDU</title>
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
    /* New styles for course details */
    
    .ti{
      color: #fff;
    }

    .course-content {
      background: white;
      border-radius: 10px;
      box-shadow: 0 2px 15px rgba(0, 0, 0, 0.1);
      transition: transform 0.3s ease;
    }

    .course-content:hover {
      transform: translateY(-5px);
    }

    .nav-tabs .nav-link {
      color: #666;
      border: none;
      padding: 12px 20px;
      font-weight: 500;
      transition: all 0.3s ease;
    }

    .nav-tabs .nav-link:hover {
      color: #a861da;
      background: transparent;
    }

    .nav-tabs .nav-link.active {
      color: #a861da;
      border-bottom: 2px solid #a861da;
      background: transparent;
    }

    .module-item {
      border-left: 3px solid #eee;
      padding: 15px;
      margin: 10px 0;
      transition: all 0.3s ease;
    }

    .module-item:hover {
      border-left-color: #a861da;
      background: #f8f9fa;
    }

    .course-features {
      background: white;
      border-radius: 10px;
      box-shadow: 0 2px 15px rgba(0, 0, 0, 0.1);
      padding: 25px;
    }

    .course-features li {
      padding: 10px 0;
      border-bottom: 1px solid #eee;
    }

    .course-features li:last-child {
      border-bottom: none;
    }

    .btn-enroll {
      background: #a861da;
      color: white;
      padding: 12px 25px;
      border-radius: 5px;
      transition: all 0.3s ease;
      text-decoration: none;
      display: inline-block;
      width: 100%;
      text-align: center;
    }

    .btn-enroll:hover {
      background: #8e4cb3;
      color: white;
      transform: translateY(-2px);
    }

    .instructor-card {
      background: #f8f9fa;
      border-radius: 10px;
      padding: 20px;
      margin-top: 20px;
    }

    .instructor-img {
      border: 3px solid #a861da;
      padding: 3px;
    }
  </style>



 
</head>

<body class="course-details-page">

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
          <li><a href="trainers.php">Instructor</a></li>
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
    <!-- Course Header -->
    <div class="page-title heading " data-aos="fade">
        <div class="heading ">
          <div class="row d-flex justify-content-center text-center">
            <div class="col-lg-8">
            <h1 class="ti display-4 mb-3"><?php echo htmlspecialchars($course_data['Co_ClassName']); ?></h1>
            <p class="lead mb-0"><?php echo htmlspecialchars($course_data['Co_Description']); ?></p>
          </div>
        </div>
      </div>
      <nav class="breadcrumbs">
        <div class="container">
          <ol>
            <li><a href="index.php">Home</a></li>
            <li><a href="courses.php">Courses</a></li>
            <li class="current"><?php echo htmlspecialchars($course_data['Co_ClassName']); ?></li>
          </ol>
        </div>
      </nav>
        </div>

  <div class="container py-5">
  <div class="row">
    <!-- Main Content -->
    <div class="col-lg-8">
          <div class="course-content p-4">
      <!-- Meta Info -->
            <div class="d-flex align-items-center mb-4">
        <div class="me-4 d-flex align-items-center">
                <img src="<?php echo htmlspecialchars($course_data['In_Profile'] ? $course_data['In_Profile'] : 'assets/img/trainers/trainer-1.jpg'); ?>" 
                     alt="Instructor" 
                     class="rounded-circle instructor-img" 
                     style="width:50px;height:50px;object-fit:cover;">
                <div class="ms-2">
                  <span>Instructor <?php echo htmlspecialchars($course_data['In_FirstName'] . ' ' . $course_data['In_LastName']); ?></span>
                  <a href="mailto:<?php echo htmlspecialchars($course_data['In_Email']); ?>" class="d-block text-muted small">
                    <i class="bi bi-envelope me-1"></i><?php echo htmlspecialchars($course_data['In_Email']); ?>
                  </a>
                </div>
        </div>
        <div class="me-4">
                <span class="text-muted">Category:</span> 
                <span class="badge bg-primary"><?php echo htmlspecialchars($course_data['Co_Category']); ?></span>
        </div>
      </div>

      <!-- Tabs -->
            <ul class="nav nav-tabs mb-4" id="courseTab" role="tablist">
        <li class="nav-item" role="presentation">
                <button class="nav-link active" id="overview-tab" data-bs-toggle="tab" data-bs-target="#overview" type="button" role="tab">Overview</button>
        </li>
        <li class="nav-item" role="presentation">
                <button class="nav-link" id="curriculum-tab" data-bs-toggle="tab" data-bs-target="#curriculum" type="button" role="tab">Curriculum</button>
        </li>
        <li class="nav-item" role="presentation">
                <button class="nav-link" id="instructor-tab" data-bs-toggle="tab" data-bs-target="#instructor" type="button" role="tab">Instructor</button>
        </li>
      </ul>
      
      <div class="tab-content bg-white p-4 rounded shadow-sm" id="courseTabContent">
        <!-- Overview Tab -->
        <div class="tab-pane fade show active" id="overview" role="tabpanel">
          <h5 class="fw-bold">Course Description</h5>
          <p>
                  <?php echo nl2br(htmlspecialchars($course_data['Co_Description'])); ?>
          </p>
                <?php if (!empty($course_data['Co_Audience'])): ?>
          <h6 class="fw-bold">Audience</h6>
          <p>
                  <?php echo nl2br(htmlspecialchars($course_data['Co_Audience'])); ?>
          </p>
                <?php endif; ?>
                <?php if (!empty($course_data['Co_Prerequisite'])): ?>
          <h6 class="fw-bold">Prerequisite</h6>
          <p>
                  <?php echo nl2br(htmlspecialchars($course_data['Co_Prerequisite'])); ?>
          </p>
                <?php endif; ?>
                <?php if (!empty($course_data['Co_LearningOutcome'])): ?>
          <h6 class="fw-bold">Learning Outcome</h6>
                <p>
                  <?php echo nl2br(htmlspecialchars($course_data['Co_LearningOutcome'])); ?>
                </p>
                <?php endif; ?>
        </div>
        <!-- Curriculum Tab -->
        <div class="tab-pane fade" id="curriculum" role="tabpanel">
          <h5 class="fw-bold">Curriculum</h5>
          <ul class="ps-0" style="list-style:none;">
    <?php if (!empty($course_materials)): ?>
        <?php foreach ($course_materials as $idx => $material): ?>
            <li>
                <a class="fw-bold d-flex align-items-center" data-bs-toggle="collapse" href="#moduleCollapse<?php echo $material['Mat_id']; ?>" role="button" aria-expanded="false" aria-controls="moduleCollapse<?php echo $material['Mat_id']; ?>">
                    <?php echo htmlspecialchars($material['Mat_Module']); ?> <span class="dropdown-arrow" id="arrow-module-<?php echo $material['Mat_id']; ?>" style="color:#28a745;">&#9654;</span>
                </a>
                <ul class="collapse ps-3" id="moduleCollapse<?php echo $material['Mat_id']; ?>" style="list-style:none;">
                    <?php if (!empty($material['Mat_Content'])): ?>
                        <li>
                            <?php echo nl2br(htmlspecialchars($material['Mat_Content'])); ?>
                        </li>
                    <?php endif; ?>
                    <?php if (!empty($material['Mat_VideoURL'])): ?>
                        <li>
                            <strong>Video:</strong>
                            <?php if ($is_enrolled): ?>
                                <a href="<?php echo htmlspecialchars($material['Mat_VideoURL']); ?>" target="_blank">Watch Video</a>
                            <?php else: ?>
                                <span class="text-muted">(Enroll to access)</span>
                            <?php endif; ?>
                        </li>
                    <?php endif; ?>
                    <?php if (!empty($material['Mat_pdf'])): ?>
                        <li>
                            <strong>PDF:</strong>
                            <?php if ($is_enrolled): ?>
                                <a href="<?php echo htmlspecialchars($material['Mat_pdf']); ?>" target="_blank">Download PDF</a>
                            <?php else: ?>
                                <span class="text-muted">(Enroll to access)</span>
                            <?php endif; ?>
                        </li>
                    <?php endif; ?>
                    <?php if (!empty($material['Mat_Assignment'])): ?>
                        <li>
                            <strong>Assignment:</strong>
                            <?php if ($is_enrolled): ?>
                                <a href="<?php echo htmlspecialchars($material['Mat_Assignment']); ?>" target="_blank">Download Assignment</a>
                            <?php else: ?>
                                <span class="text-muted">(Enroll to access)</span>
                            <?php endif; ?>
                        </li>
                    <?php endif; ?>
                    <?php if ($is_enrolled): ?>
                        <li style="margin-top:10px;">
                            <a href="forms/course_materials_view.php?course_id=<?php echo $course_id; ?>&module=<?php echo $idx; ?>" class="btn btn-primary btn-sm" style="background:#a861da;border:none;">Go to Module</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </li>
        <?php endforeach; ?>
    <?php else: ?>
        <li>No curriculum materials available for this course.</li>
    <?php endif; ?>
</ul>
        </div>
        <!-- Instructor Tab -->
        <div class="tab-pane fade" id="instructor" role="tabpanel">
          <h5 class="fw-bold">Instructor</h5>
          <div class="d-flex align-items-center mb-3">
                  <img src="<?php echo htmlspecialchars($course_data['In_Profile'] ? $course_data['In_Profile'] : 'assets/img/trainers/trainer-1.jpg'); ?>" 
                       alt="Instructor" 
                       class="rounded-circle instructor-img me-3" 
                       style="width:60px;height:60px;">
            <div>
                    <strong><?php echo htmlspecialchars($course_data['In_FirstName'] . ' ' . $course_data['In_LastName']); ?></strong><br>
                    <span><?php echo htmlspecialchars($course_data['In_Specialization']); ?></span><br>
                    <a href="mailto:<?php echo htmlspecialchars($course_data['In_Email']); ?>" class="text-decoration-none">
                      <i class="bi bi-envelope me-1"></i><?php echo htmlspecialchars($course_data['In_Email']); ?>
                    </a>
            </div>
          </div>
          <p>
                  <?php echo nl2br(htmlspecialchars($course_data['In_Bio'])); ?>
          </p>
              </div>
        </div>
      </div>
    </div>
    <!-- Sidebar -->
    <div class="col-lg-4 mt-4 mt-lg-0">
          <div class="course-features">
            <h5 class="fw-bold mb-4">Course Features</h5>
        <ul class="list-unstyled mb-4">
              <li>
                <i class="bi bi-clock me-2"></i>
                <strong>Duration:</strong> <?php echo htmlspecialchars($course_data['Co_Duration']); ?>
              </li>
              <li>
                <i class="bi bi-tag me-2"></i>
                <strong>Category:</strong> <?php echo htmlspecialchars($course_data['Co_Category']); ?>
              </li>
              <li>
                <i class="bi bi-calendar me-2"></i>
                <strong>Created:</strong> <?php echo htmlspecialchars(date('M d, Y', strtotime($course_data['Co_CreatedDate']))); ?>
              </li>
        </ul>
            <?php if ($is_enrolled): ?>
                <a href="forms/course_materials_view.php?course_id=<?php echo $course_id; ?>" class="btn-enroll" style="background:#28a745;pointer-events:auto;">Go to Course</a>
            <?php else: ?>
                <a href="forms/enroll_course.php?id=<?php echo htmlspecialchars($course_data['Co_id']); ?>" class="btn-enroll">
                  <i class="bi bi-book me-2"></i>Enroll Now
                </a>
            <?php endif; ?>
      </div>
    </div>
  </div>
</div>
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