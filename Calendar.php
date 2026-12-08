<?php
// Render the yearly calendar or a month view with the signed-in user's due tasks.
date_default_timezone_set('Asia/Kuala_Lumpur');

session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

include 'TaskFlowDB.php';

$userId = (int) $_SESSION['user_id'];
$currentYear = (int) date('Y');
$year = filter_input(INPUT_GET, 'year', FILTER_VALIDATE_INT);
if ($year === false || $year === null || $year < 1970 || $year > 9999) {
    $year = $currentYear;
}

$view = isset($_GET['view']) && $_GET['view'] === 'month' ? 'month' : 'year';
$month = filter_input(INPUT_GET, 'month', FILTER_VALIDATE_INT);
if ($month === false || $month === null || $month < 1 || $month > 12) {
    $month = (int) date('n');
}

$monthNames = ["January", "February", "March", "April", "May", "June", "July", "August", "September", "October", "November", "December"];
$daysOfTheWeek = ["S", "M", "T", "W", "T", "F", "S"];

$tasksByDate = [];
if ($view === 'month') {
    $monthStart = new DateTimeImmutable(sprintf('%04d-%02d-01', $year, $month));
    $nextMonth = $monthStart->modify('+1 month');
    $startDate = $monthStart->format('Y-m-d');
    $endDate = $nextMonth->format('Y-m-d');

    $taskStatement = $conn->prepare(
        'SELECT task_name, due_date FROM tasks
         WHERE users_id = ? AND due_date >= ? AND due_date < ?
         ORDER BY due_date, task_name'
    );
    $taskStatement->bind_param('iss', $userId, $startDate, $endDate);
    $taskStatement->execute();
    $taskResult = $taskStatement->get_result();

    while ($task = $taskResult->fetch_assoc()) {
        $tasksByDate[$task['due_date']][] = $task['task_name'];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Calendar | TaskFlow</title>
    <link rel="stylesheet" href="calendar.css">
    <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body></body>
</head>
<body>

<!-- Sidebar -->
<div class="sidebar">
    <h2>TaskFlow</h2>
    <ul>
        <li><a href="dashboard.php">🏠 Home</a></li>
        <li><a href="tasks.php">📌 Tasks</a></li>
        <li><a href="calendar.php" class="active">📅 Calendar</a></li>
        <li><a href="settings.php">⚙️ Settings</a></li>
        <li><a href="logout.php">🚪 Logout</a></li>
    </ul>
</div>

<!-- Main Content -->
<div class="main-content">
    <section>
        <h1 id="year"><?php echo $view === 'month' ? htmlspecialchars($monthNames[$month - 1] . ' ' . $year, ENT_QUOTES, 'UTF-8') : $year; ?></h1>
        <div class="calendar-toolbar">
            <div class="view-switch" role="group" aria-label="Calendar view">
                <a href="?view=year&amp;year=<?php echo $year; ?>" class="<?php echo $view === 'year' ? 'active' : ''; ?>" <?php echo $view === 'year' ? 'aria-current="page"' : ''; ?>>Year</a>
                <a href="?view=month&amp;year=<?php echo $year; ?>&amp;month=<?php echo $month; ?>" class="<?php echo $view === 'month' ? 'active' : ''; ?>" <?php echo $view === 'month' ? 'aria-current="page"' : ''; ?>>Month</a>
            </div>
            <?php if ($view === 'month'): ?>
                <?php
                $previousMonth = $monthStart->modify('-1 month');
                $followingMonth = $monthStart->modify('+1 month');
                ?>
                <nav class="month-navigation" aria-label="Month navigation">
                    <a href="?view=month&amp;year=<?php echo $previousMonth->format('Y'); ?>&amp;month=<?php echo $previousMonth->format('n'); ?>" aria-label="Previous month">&lsaquo;</a>
                    <a href="?view=month&amp;year=<?php echo $followingMonth->format('Y'); ?>&amp;month=<?php echo $followingMonth->format('n'); ?>" aria-label="Next month">&rsaquo;</a>
                </nav>
            <?php endif; ?>
        </div>
        <?php if ($view === 'year'): ?>
        <div class="calendar">
            <?php
            for ($month = 1; $month <= 12; $month++) {
                $firstDayOfMonth = date('w', strtotime("$year-$month-01"));
                $totalDays = date('t', strtotime("$year-$month-01"));
                echo "<div class='month'>
                        <h4>{$monthNames[$month - 1]}</h4>
                        <div class='daysOfTheWeek'>";
                
                // Print days of the week
                foreach ($daysOfTheWeek as $day) {
                    echo "<div class='day week'>$day</div>";
                }
                echo "</div><div class='days'>";

                // Print empty spaces before the first day
                for ($i = 0; $i < $firstDayOfMonth; $i++) {
                    echo "<div class='day empty'></div>";
                }

                // Print days of the month
                for ($day = 1; $day <= $totalDays; $day++) {
                    $class = ($day == date('j') && $month == date('m') && $year == date('Y')) ? "day today" : "day";
                    echo "<div class='$class'>$day</div>";
                }

                echo "</div></div>"; // Close month div
            }
            ?>
        </div>
        <?php else: ?>
        <?php
        $firstDayOfMonth = (int) $monthStart->format('w');
        $totalDays = (int) $monthStart->format('t');
        ?>
        <div class="calendar monthly-calendar">
            <div class="month monthly-month">
                <div class="daysOfTheWeek">
                    <?php foreach ($daysOfTheWeek as $dayOfWeek): ?>
                        <div class="day week"><?php echo $dayOfWeek; ?></div>
                    <?php endforeach; ?>
                </div>
                <div class="days">
                    <?php for ($emptyDay = 0; $emptyDay < $firstDayOfMonth; $emptyDay++): ?>
                        <div class="day empty" aria-hidden="true"></div>
                    <?php endfor; ?>
                    <?php for ($day = 1; $day <= $totalDays; $day++): ?>
                        <?php
                        $dateKey = sprintf('%04d-%02d-%02d', $year, $month, $day);
                        $isToday = $dateKey === date('Y-m-d');
                        $dayTasks = isset($tasksByDate[$dateKey]) ? $tasksByDate[$dateKey] : [];
                        ?>
                        <div class="day monthly-day<?php echo $isToday ? ' today' : ''; ?>">
                            <span class="date-number"><?php echo $day; ?></span>
                            <div class="day-tasks">
                                <?php foreach ($dayTasks as $taskName): ?>
                                    <span class="calendar-task" title="<?php echo htmlspecialchars($taskName, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($taskName, ENT_QUOTES, 'UTF-8'); ?></span>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endfor; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </section>
</div>
<!-- Logout Button -->
<button class="logout-btn" onclick="window.location.href='logout.php'">
    <i class="fas fa-sign-out-alt"></i> 
</button>

<!-- Tasks Title & Line -->
<div class="tasks-container">
    <div class="tasks-title">Calendar</div>
    <div class="tasks-line"></div>
</div>

<!-- Sidebar -->
<div class="menu-container">
    <div class="logo">
        <img src="images/logo.png" alt="TaskFlow Logo" class="image">
    </div>

    <hr class="line">

    <!-- Sidebar Menu -->
    <div class="sidebar-menu">
        <a href="Dashboard.php" class="sidebar-menu-item">
            <i class="fas fa-home"></i> Home
        </a>
        <a href="Calendar.php" class="sidebar-menu-item selected">
            <i class="fas fa-calendar-alt"></i> Calendar
        </a>
        <a href="Tasks.php" class="sidebar-menu-item ">
            <i class="fas fa-tasks"></i> Tasks
        </a>
        <a href="ArchivedTasks.php" class="sidebar-menu-item">
            <i class="fas fa-box-archive"></i> Archived Tasks
        </a>
        <a href="Notifications.php" class="sidebar-menu-item">
            <i class="fas fa-bell"></i> Notification
        </a>
    <a href="Timer.php" class="sidebar-menu-item ">
        <i class="fas fa-clock"></i> Timer
    </a>
        <a href="Settings.php" class="sidebar-menu-item">
            <i class="fas fa-cog"></i> Settings
        </a>
    </div>

    <!-- Additional Line -->
    <hr class="line-bottom">

    <!-- Footer Text -->
    <div class="footer-text">
        TaskFlow © 2025. All rights reserved.<br>
        Made with ❤️ by Nouf.<br>
        Fictional University Project
    </div>
</div>

</body>
</html>
