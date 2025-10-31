<?php
session_start();
require_once 'forms/dbconnection.php';

// CSRF token generation
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Handle contact form submission
$contact_message = '';
$form_values = [
    'name' => '',
    'email' => '',
    'subject' => '',
    'message' => ''
];

$is_ajax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

if ($is_ajax && $_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['name'])) {
    header('Content-Type: application/json');
    // CSRF check
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid CSRF token. Please refresh and try again.']);
        exit;
    }
    $form_values['name'] = trim($_POST['name']);
    $form_values['email'] = trim($_POST['email']);
    $form_values['subject'] = trim($_POST['subject']);
    $form_values['message'] = trim($_POST['message']);

    $stmt = $conn->prepare("INSERT INTO contact_messages (name, email, subject, message, submitted_at) VALUES (?, ?, ?, ?, NOW())");
    if ($stmt) {
        $stmt->bind_param("ssss", $form_values['name'], $form_values['email'], $form_values['subject'], $form_values['message']);
        if ($stmt->execute()) {
            echo json_encode(['status' => 'success', 'message' => 'Your message has been sent successfully. Thank you!']);
            // Clear form values on success
            $form_values = ['name' => '', 'email' => '', 'subject' => '', 'message' => ''];
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Error: ' . htmlspecialchars($stmt->error)]);
        }
        $stmt->close();
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Error: ' . htmlspecialchars($conn->error)]);
    }
    exit;
}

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
                // If path already starts with 'forms/', don't prepend
                $profile_img = (strpos($user['St_ProfileImage'], 'forms/') === 0) ? $user['St_ProfileImage'] : 'forms/' . $user['St_ProfileImage'];
            }
        }
        $stmt->close();
    }
}

$footer_query = "SELECT * FROM footer_settings WHERE id = 1";
$footer_result = $conn->query($footer_query);
$footer_data = ($footer_result && $footer_result->num_rows > 0) ? $footer_result->fetch_assoc() : [
    'address' => "Africa street\nEthiopia, Addis Ababa",
    'phone' => "+251 911 121 314",
    'email' => "stayedu@gmail.com",
    'twitter' => "https://www.twitter.com",
    'facebook' => "https://www.facebook.com",
    'instagram' => "https://www.instagram.com",
    'linkedin' => "https://www.linkedin.com"
];
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta content="width=device-width, initial-scale=1.0" name="viewport">
  <title>Contact - STAY EDU</title>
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

    #contact-message-area {
      margin-bottom: 20px;
      padding: 12px 20px;
      border-radius: 6px;
      font-size: 1.05em;
      font-weight: 500;
      display: none;
      transition: all 0.3s;
    }
    #contact-message-area.success {
      background: #f3e6ff;
      color: #800080;
      border: 1px solid #d1aaff;
    }
    #contact-message-area.error {
      background: #fff0f0;
      color: #b30000;
      border: 1px solid #ffb3b3;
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

<body class="contact-page">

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
          <li><a href="trainers.php">Instructors</a></li>
          <li><a href="contact.php" class="active">Contact</a></li>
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
              <h1>Contact</h1>
              <p class="mb-0">We'd love to hear from you! Whether you have questions, feedback, or need assistance, our team is here to help.</p>
            </div>
          </div>
        </div>
      </div>
      <nav class="breadcrumbs">
        <div class="container">
          <ol>
            <li><a href="index.php">Home</a></li>
            <li class="current">Contact</li>
          </ol>
        </div>
      </nav>
    </div><!-- End Page Title -->

    <?php if (!empty($contact_message)): ?>
        <div class="container mt-3">
            <?php echo $contact_message; ?>
        </div>
    <?php endif; ?>

    <!-- Contact Section -->
    <section id="contact" class="contact section">

      <div class="mb-5" data-aos="fade-up" data-aos-delay="200">
        <iframe style="border:0; width: 100%; height: 300px;" src="https://www.google.com/maps/embed?pb=!1m10!1m8!1m3!1d1100.303263899902!2d38.78891185325837!3d8.99264573768891!3m2!1i1024!2i768!4f13.1!5e0!3m2!1sen!2set!4v1747750617724!5m2!1sen!2set" width="600" height="450" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
      </div><!-- End Google Maps -->

      <div class="container" data-aos="fade-up" data-aos-delay="100">

        <div class="row gy-4">

        <div class="footer-contact pt-3">
           
          </div>
          <div class="col-lg-4">
            <div class="info-item d-flex" data-aos="fade-up" data-aos-delay="300">
              <i class="bi bi-geo-alt flex-shrink-0"></i>
              <div>
                <p><?php echo nl2br(htmlspecialchars($footer_data['address'] ?? 'Africa street\nEthiopia, Addis Ababa')); ?></p>
            
              </div>
            </div><!-- End Info Item -->

            <div class="info-item d-flex" data-aos="fade-up" data-aos-delay="400">
              <i class="bi bi-telephone flex-shrink-0"></i>
              <div>
                <h3>Call Us</h3>
                <p><?php echo htmlspecialchars($footer_data['phone'] ?? '+251 911 121 314'); ?></p>
              </div>
            </div><!-- End Info Item -->

            <div class="info-item d-flex" data-aos="fade-up" data-aos-delay="500">
              <i class="bi bi-envelope flex-shrink-0"></i>
              <div>
                <h3>Email Us</h3>
                <p><?php echo htmlspecialchars($footer_data['email'] ?? 'stayedu@gmail.com'); ?></p>
              </div>
            </div><!-- End Info Item -->

          </div>

          <div class="col-lg-8">
            <div id="contact-message-area" style="display:none;"></div>
            <form action="contact.php" method="post" class="php-email-form" data-aos="fade-up" data-aos-delay="200">
              <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
              <div class="row gy-4">

                <div class="col-md-6">
                  <input type="text" name="name" class="form-control" placeholder="Your Name" required="" value="<?php echo htmlspecialchars($form_values['name']); ?>">
                </div>

                <div class="col-md-6 ">
                  <input type="email" class="form-control" name="email" placeholder="Your Email" required="" value="<?php echo htmlspecialchars($form_values['email']); ?>">
                </div>

                <div class="col-md-12">
                  <input type="text" class="form-control" name="subject" placeholder="Subject" required="" value="<?php echo htmlspecialchars($form_values['subject']); ?>">
                </div>

                <div class="col-md-12">
                  <textarea class="form-control" name="message" rows="6" placeholder="Message" required=""><?php echo htmlspecialchars($form_values['message']); ?></textarea>
                </div>

                <div class="col-md-12 text-center">
                  <div class="loading" style="display:none;">Loading</div>
                  <div class="error-message" style="display:none;"></div>
                  <button type="submit">Send Message</button>
                </div>

              </div>
            </form>
          </div><!-- End Contact Form -->

        </div>

      </div>

    </section><!-- /Contact Section -->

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
        <p><strong>Email:</strong> <span><?php echo htmlspecialchars($footer_data['email'] ?? 'stayedu@gmail.com'); ?></span></p>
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
  <script src="assets/vendor/aos/aos.js"></script>
  <script src="assets/vendor/glightbox/js/glightbox.min.js"></script>
  <script src="assets/vendor/purecounter/purecounter_vanilla.js"></script>
  <script src="assets/vendor/swiper/swiper-bundle.min.js"></script>

  <!-- Main JS File -->
  <script src="assets/js/main.js"></script>

  <script>
  document.addEventListener('DOMContentLoaded', function() {
    const form = document.querySelector('form[action="contact.php"]');
    if (!form) return;
    form.addEventListener('submit', function(e) {
      e.preventDefault();
      const formData = new FormData(form);
      const loading = form.querySelector('.loading');
      const errorMsg = form.querySelector('.error-message');
      if (loading) loading.style.display = 'block';
      if (errorMsg) errorMsg.style.display = 'none';
      fetch('contact.php', {
        method: 'POST',
        body: formData,
        headers: {'X-Requested-With': 'XMLHttpRequest'}
      })
      .then(res => res.json())
      .then(data => {
        if (loading) loading.style.display = 'none';
        const msgArea = document.getElementById('contact-message-area');
        if (msgArea) {
          msgArea.textContent = data.message;
          msgArea.className = data.status === 'success' ? 'success' : 'error';
          msgArea.style.display = 'block';
          if (data.status === 'success') {
            form.reset();
            setTimeout(() => { msgArea.style.display = 'none'; }, 4000);
          }
        } else {
          alert(data.message);
        }
      })
      .catch(() => {
        if (loading) loading.style.display = 'none';
        if (errorMsg) {
          errorMsg.textContent = 'An error occurred. Please try again.';
          errorMsg.style.display = 'block';
        } else {
          alert('An error occurred. Please try again.');
        }
      });
    });
  });
  </script>

</body>

</html>