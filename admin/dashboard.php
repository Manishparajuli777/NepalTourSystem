<?php
session_start();
include('../includes/config.php');

if(empty($_SESSION['alogin']))
{
    header('location:index.php');
}
else
{
?>
<!DOCTYPE HTML>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Dashboard - Yatra Admin</title>
<link href="css/style.css" rel="stylesheet" type="text/css" />
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
<div class="container">
    <div class="dashboard-header">
        <h1><i class="fas fa-globe-americas"></i> <?php echo SITE_NAME; ?> Admin</h1>
        <p>Manage your travel platform and bookings</p>
    </div>
    
    <div class="navbar">
        <a href="manage-packages.php"><i class="fas fa-box"></i> Packages</a>
        <a href="manage-users.php"><i class="fas fa-users"></i> Users</a>
        <a href="manage-bookings.php"><i class="fas fa-calendar-check"></i> Bookings</a>
        <a href="manage-enquiries.php"><i class="fas fa-envelope"></i> Enquiries</a>
        <a href="manage-issues.php"><i class="fas fa-exclamation-triangle"></i> Issues</a>
        <a href="change-password.php"><i class="fas fa-key"></i> Password</a>
        <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </div>
    
    <div class="stats-container">
        <div class="stat-card">
            <i class="fas fa-users"></i>
            <h3>
                <?php 
                $sql = "SELECT COUNT(*) as cnt FROM tblusers";
                $query = $dbh->prepare($sql);
                $query->execute();
                $result = $query->fetch(PDO::FETCH_OBJ);
                echo htmlentities($result->cnt);
                ?>
            </h3>
            <p>Total Users</p>
        </div>
        
        <div class="stat-card">
            <i class="fas fa-calendar-check"></i>
            <h3>
                <?php 
                $sql = "SELECT COUNT(*) as cnt FROM tblbooking";
                $query = $dbh->prepare($sql);
                $query->execute();
                $result = $query->fetch(PDO::FETCH_OBJ);
                echo htmlentities($result->cnt);
                ?>
            </h3>
            <p>Total Bookings</p>
        </div>
        
        <div class="stat-card">
            <i class="fas fa-envelope"></i>
            <h3>
                <?php 
                $sql = "SELECT COUNT(*) as cnt FROM tblenquiry";
                $query = $dbh->prepare($sql);
                $query->execute();
                $result = $query->fetch(PDO::FETCH_OBJ);
                echo htmlentities($result->cnt);
                ?>
            </h3>
            <p>Enquiries</p>
        </div>
        
        <div class="stat-card">
            <i class="fas fa-box"></i>
            <h3>
                <?php 
                $sql = "SELECT COUNT(*) as cnt FROM tbltourpackages";
                $query = $dbh->prepare($sql);
                $query->execute();
                $result = $query->fetch(PDO::FETCH_OBJ);
                echo htmlentities($result->cnt);
                ?>
            </h3>
            <p>Total Packages</p>
        </div>
    </div>
    
    <div style="background: linear-gradient(135deg, #ffffff 0%, #f8fbff 100%); padding: 48px; border-radius: 20px; text-align: center; box-shadow: var(--shadow-lg); border: 1px solid var(--border); animation: scaleIn 1s ease-out 0.8s both;">
        <i class="fas fa-user-shield" style="font-size: 64px; background: linear-gradient(135deg, var(--primary), var(--secondary)); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text; margin-bottom: 20px; display: block; animation: float 3s ease-in-out infinite;"></i>
        <h2 style="margin-bottom: 16px; font-family: 'Poppins', sans-serif; font-size: 32px; background: linear-gradient(135deg, var(--primary), var(--secondary)); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">Welcome to Yatra Admin!</h2>
        <p style="font-size: 16px; color: var(--text-secondary); max-width: 600px; margin: 0 auto;">Manage your travel platform efficiently. Use the navigation above to handle packages, users, bookings, and customer enquiries.<br><strong style="color: var(--primary);">Your dashboard is ready!</strong></p>
    </div>

    <?php
    // Admin analytics: top packages and bookings by month (last 6 months)
    try {
        // Top packages by booking count
        $sqlTop = "SELECT tp.PackageId, tp.PackageName, tp.PackageImage, COUNT(b.BookingId) AS bookings FROM tbltourpackages tp LEFT JOIN tblbooking b ON tp.PackageId = b.PackageId GROUP BY tp.PackageId ORDER BY bookings DESC LIMIT 5";
        $qTop = $dbh->prepare($sqlTop);
        $qTop->execute();
        $topPackages = $qTop->fetchAll(PDO::FETCH_OBJ);

        // Bookings per month (last 6 months)
        $sqlMonths = "SELECT DATE_FORMAT(RegDate, '%Y-%m') AS ym, DATE_FORMAT(RegDate, '%b %Y') AS label, COUNT(*) AS cnt FROM tblbooking WHERE RegDate >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH) GROUP BY ym ORDER BY ym ASC";
        $qMonths = $dbh->prepare($sqlMonths);
        $qMonths->execute();
        $bookingsPerMonth = $qMonths->fetchAll(PDO::FETCH_OBJ);

        // Users by signup month (last 6 months)
        $sqlUsersMonths = "SELECT DATE_FORMAT(RegDate, '%Y-%m') AS ym, DATE_FORMAT(RegDate, '%b %Y') AS label, COUNT(*) AS cnt FROM tblusers WHERE RegDate >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH) GROUP BY ym ORDER BY ym ASC";
        $qUsersMonths = $dbh->prepare($sqlUsersMonths);
        $qUsersMonths->execute();
        $usersPerMonth = $qUsersMonths->fetchAll(PDO::FETCH_OBJ);

        // Top packages for bar chart
        $sqlTopPackages = "SELECT tp.PackageName, COUNT(b.BookingId) AS bookings FROM tbltourpackages tp LEFT JOIN tblbooking b ON tp.PackageId = b.PackageId GROUP BY tp.PackageId ORDER BY bookings DESC LIMIT 8";
        $qTopPackages = $dbh->prepare($sqlTopPackages);
        $qTopPackages->execute();
        $topPackagesChart = $qTopPackages->fetchAll(PDO::FETCH_OBJ);

        $maxMonthCount = 0;
        foreach ($bookingsPerMonth as $m) { if ($m->cnt > $maxMonthCount) $maxMonthCount = $m->cnt; }
    } catch (Exception $e) {
        $topPackages = [];
        $bookingsPerMonth = [];
        $usersPerMonth = [];
        $topPackagesChart = [];
        $maxMonthCount = 0;
    }

    // Prepare chart data JSON
    $bookingLabels = json_encode(array_map(function($b) { return $b->label; }, $bookingsPerMonth));
    $bookingData = json_encode(array_map(function($b) { return (int)$b->cnt; }, $bookingsPerMonth));
    $userLabels = json_encode(array_map(function($u) { return $u->label; }, $usersPerMonth));
    $userData = json_encode(array_map(function($u) { return (int)$u->cnt; }, $usersPerMonth));
    $packageLabels = json_encode(array_map(function($p) { return substr($p->PackageName, 0, 15) . (strlen($p->PackageName) > 15 ? '...' : ''); }, $topPackagesChart));
    $packageData = json_encode(array_map(function($p) { return (int)$p->bookings; }, $topPackagesChart));
    ?>

    <!-- Charts Section -->
    <div class="container" style="margin-top:32px;">
        <h2 style="margin-bottom:24px; color: var(--text-primary);">Analytics & Reports</h2>
        <div style="display:grid; grid-template-columns: 1fr 1fr; gap:24px; margin-bottom:24px;">
            <!-- Bookings Chart -->
            <div style="background:var(--bg-primary); padding:24px; border-radius:12px; box-shadow:var(--shadow-sm); border:1px solid var(--border);">
                <h3 style="margin:0 0 20px; color: var(--text-primary);">Bookings Over 6 Months</h3>
                <canvas id="bookingChart" style="max-height:300px;"></canvas>
            </div>

            <!-- Package Performance Chart -->
            <div style="background:var(--bg-primary); padding:24px; border-radius:12px; box-shadow:var(--shadow-sm); border:1px solid var(--border);">
                <h3 style="margin:0 0 20px; color: var(--text-primary);">Top Packages by Bookings</h3>
                <canvas id="packageChart" style="max-height:300px;"></canvas>
            </div>
        </div>

        <!-- Secondary Row Charts -->
        <div style="display:grid; grid-template-columns: 1fr 1fr; gap:24px; margin-bottom:24px;">
            <!-- User Signups Chart -->
            <div style="background:var(--bg-primary); padding:24px; border-radius:12px; box-shadow:var(--shadow-sm); border:1px solid var(--border);">
                <h3 style="margin:0 0 20px; color: var(--text-primary);">New User Signups</h3>
                <canvas id="userChart" style="max-height:300px;"></canvas>
            </div>

            <!-- Quick Stats -->
            <div style="background:var(--bg-primary); padding:24px; border-radius:12px; box-shadow:var(--shadow-sm); border:1px solid var(--border);">
                <h3 style="margin:0 0 20px; color: var(--text-primary);">Key Metrics</h3>
                <div style="display:flex; flex-direction:column; gap:16px;">
                    <div style="display:flex; justify-content:space-between; padding:12px; background:var(--bg-secondary); border-radius:8px;">
                        <span style="color:var(--text-secondary);">Avg Monthly Bookings</span>
                        <strong style="color:var(--primary);">
                            <?php echo $bookingsPerMonth ? round(array_sum(array_map(fn($b) => $b->cnt, $bookingsPerMonth)) / count($bookingsPerMonth)) : 0; ?>
                        </strong>
                    </div>
                    <div style="display:flex; justify-content:space-between; padding:12px; background:var(--bg-secondary); border-radius:8px;">
                        <span style="color:var(--text-secondary);">Avg Monthly Signups</span>
                        <strong style="color:var(--primary);">
                            <?php echo $usersPerMonth ? round(array_sum(array_map(fn($u) => $u->cnt, $usersPerMonth)) / count($usersPerMonth)) : 0; ?>
                        </strong>
                    </div>
                    <div style="display:flex; justify-content:space-between; padding:12px; background:var(--bg-secondary); border-radius:8px;">
                        <span style="color:var(--text-secondary);">Peak Month Bookings</span>
                        <strong style="color:var(--secondary);">
                            <?php echo $bookingsPerMonth ? max(array_map(fn($b) => $b->cnt, $bookingsPerMonth)) : 0; ?>
                        </strong>
                    </div>
                    <div style="display:flex; justify-content:space-between; padding:12px; background:var(--bg-secondary); border-radius:8px;">
                        <span style="color:var(--text-secondary);">Total Revenue (Est.)</span>
                        <strong style="color:var(--primary);">
                            <?php 
                            $sqlRevenue = "SELECT SUM(TotalCost) as total FROM tblbooking WHERE RegDate >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)";
                            $qRevenue = $dbh->prepare($sqlRevenue);
                            $qRevenue->execute();
                            $rRevenue = $qRevenue->fetch(PDO::FETCH_OBJ);
                            echo 'Rs. ' . number_format($rRevenue->total ?? 0, 2);
                            ?>
                        </strong>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js" integrity="sha384-" crossorigin="anonymous"></script>
<script>
// Chart.js Data
const bookingLabels = <?php echo $bookingLabels; ?>;
const bookingData = <?php echo $bookingData; ?>;
const userLabels = <?php echo $userLabels; ?>;
const userData = <?php echo $userData; ?>;
const packageLabels = <?php echo $packageLabels; ?>;
const packageData = <?php echo $packageData; ?>;

// Bookings Chart
const ctx1 = document.getElementById('bookingChart')?.getContext('2d');
if (ctx1 && bookingLabels.length > 0) {
    new Chart(ctx1, {
        type: 'bar',
        data: {
            labels: bookingLabels,
            datasets: [{
                label: 'Bookings',
                data: bookingData,
                backgroundColor: [
                    'rgba(15, 118, 110, 0.7)',
                    'rgba(84, 180, 131, 0.7)',
                    'rgba(45, 203, 112, 0.7)',
                    'rgba(15, 118, 110, 0.7)',
                    'rgba(84, 180, 131, 0.7)',
                    'rgba(45, 203, 112, 0.7)'
                ],
                borderColor: [
                    'rgba(15, 118, 110, 1)',
                    'rgba(84, 180, 131, 1)',
                    'rgba(45, 203, 112, 1)',
                    'rgba(15, 118, 110, 1)',
                    'rgba(84, 180, 131, 1)',
                    'rgba(45, 203, 112, 1)'
                ],
                borderWidth: 2,
                borderRadius: 8,
                hoverBackgroundColor: 'rgba(15, 118, 110, 0.9)',
                tension: 0.4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: {
                legend: {
                    display: true,
                    labels: {
                        color: '#636E72',
                        font: { size: 12, weight: 'bold' }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { color: '#636E72' },
                    grid: { color: 'rgba(99, 110, 114, 0.1)' }
                },
                x: {
                    ticks: { color: '#636E72' },
                    grid: { color: 'rgba(99, 110, 114, 0.1)' }
                }
            }
        }
    });
}

// Package Chart
const ctx2 = document.getElementById('packageChart')?.getContext('2d');
if (ctx2 && packageLabels.length > 0) {
    new Chart(ctx2, {
        type: 'bar',
        data: {
            labels: packageLabels,
            datasets: [{
                label: 'Bookings by Package',
                data: packageData,
                backgroundColor: 'rgba(84, 180, 131, 0.7)',
                borderColor: 'rgba(84, 180, 131, 1)',
                borderWidth: 2,
                borderRadius: 8,
                hoverBackgroundColor: 'rgba(84, 180, 131, 0.9)'
            }]
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: true,
            plugins: {
                legend: {
                    display: true,
                    labels: {
                        color: '#636E72',
                        font: { size: 12, weight: 'bold' }
                    }
                }
            },
            scales: {
                x: {
                    beginAtZero: true,
                    ticks: { color: '#636E72' },
                    grid: { color: 'rgba(99, 110, 114, 0.1)' }
                },
                y: {
                    ticks: { color: '#636E72' },
                    grid: { color: 'rgba(99, 110, 114, 0.1)' }
                }
            }
        }
    });
}

// User Signups Chart
const ctx3 = document.getElementById('userChart')?.getContext('2d');
if (ctx3 && userLabels.length > 0) {
    new Chart(ctx3, {
        type: 'line',
        data: {
            labels: userLabels,
            datasets: [{
                label: 'New Signups',
                data: userData,
                borderColor: 'rgba(45, 203, 112, 1)',
                backgroundColor: 'rgba(45, 203, 112, 0.1)',
                borderWidth: 3,
                fill: true,
                tension: 0.4,
                pointRadius: 6,
                pointBackgroundColor: 'rgba(45, 203, 112, 1)',
                pointBorderColor: '#fff',
                pointBorderWidth: 2,
                hoverPointRadius: 8
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: {
                legend: {
                    display: true,
                    labels: {
                        color: '#636E72',
                        font: { size: 12, weight: 'bold' }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { color: '#636E72' },
                    grid: { color: 'rgba(99, 110, 114, 0.1)' }
                },
                x: {
                    ticks: { color: '#636E72' },
                    grid: { color: 'rgba(99, 110, 114, 0.1)' }
                }
            }
        }
    });
}

// Animate stats on load
window.addEventListener('load', function() {
    const statNumbers = document.querySelectorAll('.stat-card h3');
    statNumbers.forEach(stat => {
        const finalNumber = parseInt(stat.textContent);
        let currentNumber = 0;
        const increment = Math.ceil(finalNumber / 50);
        const timer = setInterval(() => {
            currentNumber += increment;
            if (currentNumber >= finalNumber) {
                stat.textContent = finalNumber;
                clearInterval(timer);
            } else {
                stat.textContent = currentNumber;
            }
        }, 30);
    });
});

// Add hover glow effect to stat cards
document.querySelectorAll('.stat-card').forEach(card => {
    card.addEventListener('mouseenter', function() {
        this.style.boxShadow = '0 25px 50px rgba(15, 118, 110, 0.28)';
    });
    card.addEventListener('mouseleave', function() {
        this.style.boxShadow = '';
    });
});

// Navbar link animation
document.querySelectorAll('.navbar a').forEach(link => {
    link.addEventListener('click', function(e) {
        this.style.animation = 'pulse 0.5s ease';
        setTimeout(() => {
            this.style.animation = '';
        }, 500);
    });
});

// Add ripple effect to buttons
document.querySelectorAll('.btn').forEach(button => {
    button.addEventListener('click', function(e) {
        const ripple = document.createElement('span');
        const rect = this.getBoundingClientRect();
        const size = Math.max(rect.width, rect.height);
        const x = e.clientX - rect.left - size / 2;
        const y = e.clientY - rect.top - size / 2;
        
        ripple.style.width = ripple.style.height = size + 'px';
        ripple.style.left = x + 'px';
        ripple.style.top = y + 'px';
        ripple.classList.add('ripple-effect');
        
        this.appendChild(ripple);
        
        setTimeout(() => ripple.remove(), 600);
    });
});

// Page load animation
document.body.style.opacity = '0';
setTimeout(() => {
    document.body.style.transition = 'opacity 0.5s ease';
    document.body.style.opacity = '1';
}, 100);

// Add floating animation to icons
setInterval(() => {
    document.querySelectorAll('.stat-card i').forEach(icon => {
        icon.style.animation = 'float 3s ease-in-out infinite';
    });
}, 3000);
</script>

<style>
.ripple-effect {
    position: absolute;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.6);
    transform: scale(0);
    animation: ripple 0.6s ease-out;
    pointer-events: none;
}

@keyframes ripple {
    to {
        transform: scale(4);
        opacity: 0;
    }
}
</style>

</body>
</html>
<?php 
}
?>
