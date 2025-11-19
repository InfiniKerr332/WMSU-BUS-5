<?php
require_once '../includes/config.php';
require_once '../includes/database.php';
require_once '../includes/functions.php';
require_once '../includes/session.php';

if (!is_logged_in()) {
    redirect(SITE_URL . 'login.php');
}

if (is_admin()) {
    redirect(SITE_URL . 'admin/dashboard.php');
}

$user = get_logged_user();

$error_message = '';
if (isset($_GET['error']) && $_GET['error'] == 'only_teachers') {
    $error_message = 'Only teachers and employees are allowed to make bus reservations.';
}

$db = new Database();
$conn = $db->connect();

$stmt = $conn->prepare("SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
    SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved,
    SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected,
    SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled
    FROM reservations WHERE user_id = :user_id");
$stmt->bindParam(':user_id', $_SESSION['user_id']);
$stmt->execute();
$stats = $stmt->fetch();

$stmt = $conn->prepare("SELECT r.*, b.bus_name, b.plate_no, d.name as driver_name 
                        FROM reservations r 
                        LEFT JOIN buses b ON r.bus_id = b.id 
                        LEFT JOIN drivers d ON r.driver_id = d.id 
                        WHERE r.user_id = :user_id 
                        AND r.reservation_date >= CURDATE() 
                        AND r.status IN ('pending', 'approved')
                        ORDER BY r.reservation_date ASC, r.reservation_time ASC 
                        LIMIT 5");
$stmt->bindParam(':user_id', $_SESSION['user_id']);
$stmt->execute();
$upcoming = $stmt->fetchAll();

$is_new_user = ($stats['total'] == 0);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="../css/main.css">
    <link rel="stylesheet" href="../css/notifications.css">
    <style>
        .welcome-hero {
            background: linear-gradient(135deg, #800000 0%, #600000 100%);
            color: white;
            padding: 50px 40px;
            border-radius: 12px;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(128, 0, 0, 0.3);
            text-align: center;
        }
        
        .welcome-hero h1 {
            font-size: 36px;
            margin-bottom: 15px;
            font-weight: 700;
        }
        
        .welcome-hero p {
            font-size: 18px;
            opacity: 0.95;
            line-height: 1.6;
            max-width: 700px;
            margin: 0 auto;
        }
        
        .feature-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 25px;
            margin: 40px 0;
        }
        
        .feature-card {
            background: white;
            padding: 30px;
            border-radius: 12px;
            text-align: center;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            border-top: 4px solid #800000;
        }
        
        .feature-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 8px 25px rgba(128, 0, 0, 0.2);
        }
        
        .feature-icon {
            font-size: 56px;
            margin-bottom: 20px;
            display: block;
        }
        
        .feature-title {
            font-size: 20px;
            font-weight: 600;
            color: #800000;
            margin-bottom: 12px;
        }
        
        .feature-desc {
            color: #666;
            font-size: 14px;
            line-height: 1.6;
        }
        
        .getting-started {
            background: linear-gradient(to right, #f8f9fa, #ffffff);
            padding: 40px;
            border-radius: 12px;
            margin: 30px 0;
            border: 2px solid #e0e0e0;
        }
        
        .getting-started h2 {
            color: #800000;
            font-size: 28px;
            margin-bottom: 25px;
            text-align: center;
        }
        
        .steps-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 25px;
            margin-top: 30px;
        }
        
        .step-card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            border-left: 5px solid #800000;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
        }
        
        .step-card:hover {
            box-shadow: 0 4px 20px rgba(128, 0, 0, 0.15);
            transform: translateX(5px);
        }
        
        .step-number {
            background: #800000;
            color: white;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 20px;
            margin-bottom: 15px;
        }
        
        .step-title {
            font-size: 16px;
            font-weight: 600;
            color: #333;
            margin-bottom: 10px;
        }
        
        .step-desc {
            font-size: 14px;
            color: #666;
            line-height: 1.5;
        }
        
        .cta-button {
            display: inline-block;
            background: #800000;
            color: white;
            padding: 18px 45px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            font-size: 18px;
            margin-top: 30px;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(128, 0, 0, 0.3);
        }
        
        .cta-button:hover {
            background: #600000;
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(128, 0, 0, 0.4);
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            text-align: center;
            border-top: 4px solid var(--wmsu-maroon);
        }
        
        .stat-card h3 {
            font-size: 36px;
            color: var(--wmsu-maroon);
            margin-bottom: 10px;
        }
        
        .stat-card p {
            color: #666;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .quick-actions {
            display: flex;
            gap: 15px;
            margin-bottom: 30px;
            flex-wrap: wrap;
        }
        
        .action-btn {
            flex: 1;
            min-width: 200px;
        }
        
        .restricted-notice {
            background: #fff3cd;
            border-left: 4px solid #ffc107;
            padding: 20px;
            margin-bottom: 30px;
            border-radius: 5px;
        }
        
        .restricted-notice h3 {
            color: #856404;
            margin-bottom: 10px;
        }
        
        .restricted-notice p {
            color: #856404;
            margin: 5px 0;
        }
    </style>
</head>
<body>
    <header>
        <div class="header-content">
            <div class="logo-section">
                <img src="../images/wmsu.png" alt="WMSU Logo" onerror="this.style.display='none'">
                <h1><?php echo SITE_NAME; ?></h1>
            </div>
            <div class="user-info">
                <div class="notification-bell" id="notificationBell">
                    <span class="notification-bell-icon">🔔</span>
                    <span class="notification-count" id="notificationCount">0</span>
                </div>
                
                <span class="user-name">Welcome, <?php echo htmlspecialchars($user['name']); ?>!</span>
                <a href="../logout.php" class="logout-btn">Logout</a>
            </div>
        </div>
    </header>
    
    <div class="notification-dropdown" id="notificationDropdown">
        <div class="notification-header">Notifications</div>
        <div class="notification-empty">Loading...</div>
    </div>

    <nav class="nav">
        <ul>
            <li><a href="dashboard.php" class="active">Dashboard</a></li>
            <?php if ($user['role'] == 'teacher' || $user['role'] == 'employee'): ?>
                <li><a href="reserve.php">New Reservation</a></li>
            <?php endif; ?>
            <li><a href="my_reservations.php">My Reservations</a></li>
            <li><a href="profile.php">Profile</a></li>
        </ul>
    </nav>

    <div class="container">
        <?php if ($error_message): ?>
            <div class="alert alert-error">
                <?php echo $error_message; ?>
                <span class="alert-close">&times;</span>
            </div>
        <?php endif; ?>
        
        <?php if ($is_new_user): ?>
            <!-- NEW USER WELCOME SECTION -->
            <div class="welcome-hero">
                <h1>👋 Welcome to WMSU Bus Reserve System!</h1>
                <p>Hello <strong><?php echo htmlspecialchars($user['name']); ?></strong>, we're excited to have you here. This system makes booking transportation for official trips, field work, and academic activities simple and efficient.</p>
            </div>
            
            <?php if ($user['role'] == 'student'): ?>
            <!-- STUDENT RESTRICTION -->
            <div class="restricted-notice">
                <h3>⚠️ Reservation Access</h3>
                <p><strong>Only teachers and employees can make bus reservations.</strong></p>
                <p>Students cannot reserve buses directly. Please contact your teacher or department head for transportation assistance.</p>
            </div>
            <?php else: ?>
            <!-- FEATURES FOR TEACHERS/EMPLOYEES -->
            <div class="feature-grid">
                <div class="feature-card">
                    <span class="feature-icon">⚡</span>
                    <div class="feature-title">Quick & Easy Booking</div>
                    <div class="feature-desc">Reserve buses in minutes with our streamlined process</div>
                </div>
                
                <div class="feature-card">
                    <span class="feature-icon">📅</span>
                    <div class="feature-title">Real-Time Availability</div>
                    <div class="feature-desc">See which buses and drivers are available instantly</div>
                </div>
                
                <div class="feature-card">
                    <span class="feature-icon">🔔</span>
                    <div class="feature-title">Instant Notifications</div>
                    <div class="feature-desc">Get email updates on your reservation status</div>
                </div>
            </div>
            
            <!-- GETTING STARTED GUIDE -->
            <div class="getting-started">
                <h2>🚀 How to Make Your First Reservation</h2>
                
                <div class="steps-container">
                    <div class="step-card">
                        <div class="step-number">1</div>
                        <div class="step-title">Pick Your Dates</div>
                        <div class="step-desc">Choose departure and return dates. Must be at least 3 days (72 hours) in advance.</div>
                    </div>
                    
                    <div class="step-card">
                        <div class="step-number">2</div>
                        <div class="step-title">Select a Bus</div>
                        <div class="step-desc">Choose from available buses based on passenger count and schedule.</div>
                    </div>
                    
                    <div class="step-card">
                        <div class="step-number">3</div>
                        <div class="step-title">Provide Details</div>
                        <div class="step-desc">Fill in trip purpose, destination, and number of passengers.</div>
                    </div>
                    
                    <div class="step-card">
                        <div class="step-number">4</div>
                        <div class="step-title">Submit & Wait</div>
                        <div class="step-desc">Admin reviews, assigns driver, and approves your request.</div>
                    </div>
                </div>
                
                <div style="text-align: center;">
                    <a href="reserve.php" class="cta-button">📋 Make Your First Reservation</a>
                </div>
            </div>
            <?php endif; ?>
        <?php endif; ?>
        
        <!-- STATISTICS -->
        <h2 style="margin: 40px 0 20px 0; color: #800000; font-size: 24px;">Your Reservation Statistics</h2>
        <div class="stats-grid">
            <div class="stat-card">
                <h3><?php echo $stats['total']; ?></h3>
                <p>Total Reservations</p>
            </div>
            <div class="stat-card">
                <h3><?php echo $stats['pending']; ?></h3>
                <p>Pending Approval</p>
            </div>
            <div class="stat-card">
                <h3><?php echo $stats['approved']; ?></h3>
                <p>Approved Trips</p>
            </div>
            <div class="stat-card">
                <h3><?php echo $stats['rejected']; ?></h3>
                <p>Rejected</p>
            </div>
            <div class="stat-card">
                <h3><?php echo $stats['cancelled']; ?></h3>
                <p>Cancelled</p>
            </div>
        </div>
        
        <?php if (!$is_new_user): ?>
        <!-- QUICK ACTIONS -->
        <div class="quick-actions">
            <?php if ($user['role'] == 'teacher' || $user['role'] == 'employee'): ?>
                <a href="reserve.php" class="btn btn-primary action-btn">📅 New Reservation</a>
            <?php endif; ?>
            <a href="my_reservations.php" class="btn btn-secondary action-btn">📋 View All Reservations</a>
        </div>
        
        <!-- UPCOMING RESERVATIONS -->
        <div class="card">
            <div class="card-header">
                <h2>📅 Upcoming Reservations</h2>
            </div>
            
            <?php if (count($upcoming) > 0): ?>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Date & Time</th>
                            <th>Purpose</th>
                            <th>Destination</th>
                            <th>Bus</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($upcoming as $res): ?>
                        <tr>
                            <td>
                                <?php echo format_date($res['reservation_date']); ?><br>
                                <small><?php echo format_time($res['reservation_time']); ?></small>
                                <?php if ($res['return_date']): ?>
                                    <br><small style="color: #666;">Return: <?php echo format_date($res['return_date']); ?></small>
                                <?php endif; ?>
                            </td>
                            <td><?php echo htmlspecialchars(substr($res['purpose'], 0, 50)) . '...'; ?></td>
                            <td><?php echo htmlspecialchars($res['destination']); ?></td>
                            <td><?php echo $res['bus_name'] ? htmlspecialchars($res['bus_name']) : 'Not assigned'; ?></td>
                            <td><?php echo get_status_badge($res['status']); ?></td>
                            <td>
                                <a href="my_reservations.php?view=<?php echo $res['id']; ?>" class="btn btn-info" style="font-size: 12px; padding: 6px 12px;">View</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                
                <div style="text-align: center; margin-top: 20px;">
                    <a href="my_reservations.php" class="btn btn-secondary">View All Reservations</a>
                </div>
            <?php else: ?>
                <div style="text-align: center; padding: 40px; color: #666;">
                    <p style="font-size: 18px; margin-bottom: 20px;">No upcoming reservations</p>
                    <?php if ($user['role'] == 'teacher' || $user['role'] == 'employee'): ?>
                        <a href="reserve.php" class="btn btn-primary" style="font-size: 16px;">Make a Reservation</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>

    <footer>
        <p>&copy; <?php echo date('Y'); ?> Western Mindanao State University. All rights reserved.</p>
    </footer>

    <script src="../js/main.js"></script>
    <script src="../js/notifications.js"></script>
</body>
</html>