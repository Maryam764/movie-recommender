<?php
session_start();
require 'db_connect.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php"); exit;
}

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name    = trim($_POST['name'] ?? '');
    $email   = trim($_POST['email'] ?? '');
    $message = trim($_POST['message'] ?? '');

    if (empty($name) || empty($email) || empty($message)) {
        $error = "All fields are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email address.";
    } else {
        try {
            $stmt = $pdo->prepare(
                "INSERT INTO contact_messages (name, email, message) VALUES (?, ?, ?)"
            );
            $stmt->execute([$name, $email, $message]);
            $success = "✓ Your message has been sent successfully! Our team will respond within 24 hours.";
        } catch (Exception $e) {
            error_log('Contact form error: ' . $e->getMessage());
            $error = "An error occurred while sending your message. Please try again.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us | CineVerse</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .contact-hero {
            position: relative;
            padding: 80px 5%;
            background: linear-gradient(135deg, rgba(201,168,76,0.1), rgba(46,196,182,0.05));
            border-bottom: 1px solid var(--border);
            margin-top: 72px;
        }
        .contact-hero h1 {
            font-family: 'Playfair Display', serif;
            font-size: 48px;
            font-weight: 900;
            margin-bottom: 12px;
        }
        .contact-hero h1 em {
            color: var(--gold2);
            font-style: italic;
        }
        .contact-hero p {
            color: var(--text2);
            font-size: 18px;
            max-width: 500px;
        }

        .contact-wrapper {
            max-width: 700px;
            margin: 0 auto;
            padding: 60px 5%;
        }

        .success-card {
            background: linear-gradient(135deg, rgba(46,196,182,0.1), rgba(46,196,182,0.05));
            border: 1px solid rgba(46,196,182,0.3);
            border-radius: var(--radius-lg);
            padding: 40px;
            text-align: center;
            margin-bottom: 40px;
        }

        .success-icon {
            font-size: 64px;
            margin-bottom: 20px;
            animation: float 3s ease-in-out infinite;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-10px); }
        }

        .success-card h2 {
            font-size: 32px;
            color: var(--text);
            margin-bottom: 12px;
        }

        .success-card p {
            color: var(--text2);
            font-size: 16px;
            line-height: 1.6;
            margin-bottom: 24px;
        }

        .contact-form-card {
            background: var(--card);
            border: 1px solid var(--border2);
            border-radius: var(--radius-lg);
            padding: 36px;
        }

        .contact-form-card h3 {
            font-family: 'Playfair Display', serif;
            font-size: 24px;
            margin-bottom: 24px;
        }

        .form-group {
            margin-bottom: 18px;
        }

        .form-group label {
            display: block;
            font-size: 12px;
            font-weight: 600;
            color: var(--text3);
            text-transform: uppercase;
            letter-spacing: 0.08em;
            margin-bottom: 6px;
        }

        input, textarea {
            width: 100%;
            padding: 12px 16px;
            background: rgba(255,255,255,0.04);
            border: 1px solid var(--border2);
            border-radius: var(--radius-sm);
            color: var(--text);
            font-family: 'DM Sans', sans-serif;
            font-size: 14px;
            transition: var(--transition);
        }

        input:focus, textarea:focus {
            border-color: var(--gold);
            background: rgba(255,255,255,0.08);
        }

        textarea {
            resize: vertical;
        }

        .btn-primary {
            width: 100%;
            padding: 14px 24px;
            background: linear-gradient(135deg, var(--gold), #A8762E);
            color: #1a1200;
            border: none;
            border-radius: var(--radius-sm);
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            margin-top: 12px;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 24px rgba(201,168,76,0.5);
        }

        .alert {
            padding: 16px 20px;
            border-radius: var(--radius-sm);
            margin-bottom: 20px;
            font-size: 14px;
        }

        .alert.success {
            background: rgba(46,196,182,0.1);
            border: 1px solid rgba(46,196,182,0.3);
            color: var(--teal);
        }

        .alert.error {
            background: rgba(229,52,58,0.1);
            border: 1px solid rgba(229,52,58,0.3);
            color: var(--red2);
        }

        .contact-info {
            background: var(--card2);
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            padding: 24px;
            margin-top: 24px;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
        }

        .info-item {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .info-label {
            font-size: 12px;
            text-transform: uppercase;
            color: var(--text3);
            font-weight: 600;
        }

        .info-value {
            font-size: 16px;
            color: var(--gold2);
            font-weight: 600;
        }

        .back-button {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 11px 24px;
            background: transparent;
            color: var(--text2);
            border: 1px solid var(--border2);
            border-radius: var(--radius-sm);
            text-decoration: none;
            transition: var(--transition);
            margin-top: 24px;
        }

        .back-button:hover {
            border-color: var(--gold);
            color: var(--gold2);
        }
    </style>
</head>
<body>

<div class="page-wrapper">
  <?php include 'navbar.php'; ?>

  <!-- Contact Hero -->
  <div class="contact-hero">
    <div style="max-width: 800px;">
      <div style="display: inline-flex; align-items: center; gap: 6px; background: var(--gold-dim); color: var(--gold2); padding: 6px 12px; border-radius: 50px; margin-bottom: 20px; font-size: 12px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.08em;">
        <span class="dot" style="width: 6px; height: 6px; background: var(--gold2); border-radius: 50%;"></span>
        Support Center
      </div>
      <h1>Get in <em>Touch</em></h1>
      <p>Have a question or feedback? We'd love to hear from you. Our support team typically responds within 24 hours.</p>
    </div>
  </div>

  <div class="contact-wrapper">
    
    <?php if ($success): ?>
      <!-- Success Message -->
      <div class="success-card">
        <div class="success-icon">✅</div>
        <h2>Message Sent!</h2>
        <p><?= htmlspecialchars($success) ?></p>
        <p style="color: var(--text3); font-size: 14px;">
          We've received your inquiry with ID: <strong style="color: var(--gold2);">#<?= rand(100000, 999999) ?></strong>
        </p>
        <a href="dashboard.php" class="back-button" style="margin-top: 20px; width: auto;">← Return to Dashboard</a>
      </div>
    <?php else: ?>
      <!-- Contact Form -->
      <div class="contact-form-card">
        <h3>Submit Support Request</h3>
        
        <?php if ($error): ?>
          <div class="alert error">⚠ <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST">
          <div class="form-group">
            <label for="name">Full Name *</label>
            <input type="text" id="name" name="name" placeholder="John Doe" required>
          </div>

          <div class="form-group">
            <label for="email">Email Address *</label>
            <input type="email" id="email" name="email" placeholder="you@example.com" required>
          </div>

          <div class="form-group">
            <label for="message">Message *</label>
            <textarea id="message" name="message" placeholder="Describe your issue, question, or suggestion..." rows="6" required></textarea>
          </div>

          <button type="submit" class="btn-primary">Send Message</button>
        </form>

        <p style="font-size: 12px; color: var(--text3); margin-top: 16px; text-align: center;">
          We'll get back to you as soon as possible. Thank you for contacting CineVerse!
        </p>
      </div>

      <!-- Contact Info -->
      <div class="contact-info">
        <div class="info-item">
          <span class="info-label">📧 Email</span>
          <span class="info-value">support@cineverse.local</span>
        </div>
        <div class="info-item">
          <span class="info-label">🕒 Response Time</span>
          <span class="info-value">Within 24 hours</span>
        </div>
        <div class="info-item">
          <span class="info-label">🌍 Availability</span>
          <span class="info-value">Mon-Fri, 9-18 UTC</span>
        </div>
      </div>
    <?php endif; ?>
  </div>

  <?php include 'footer.php'; ?>
</div>

</body>
</html>