<?php
session_start();
require_once("../_db.php");

// ✅ Ensure only logged-in teachers can access
if (!isset($_SESSION['staff_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: ../stafflogin.php");
    exit();
}

$staff_id = $_SESSION['staff_id'];
$class_id = $_GET['class_id'] ?? null;

// Get teacher details
$stmt = $conn->prepare("SELECT NAME, email, current_position, class_assigned FROM staff WHERE staff_id = ?");
$stmt->bind_param("i", $staff_id);
$stmt->execute();
$teacherResult = $stmt->get_result();
$teacher = $teacherResult->fetch_assoc();

if (!$teacher) {
    die("Teacher not found in database.");
}

// Get class details
$class_details = null;
$performance_data = [];
$term_analytics = [];
$student_count = 0;
$overall_average = 0;
$subjects = [];

if ($class_id) {
    // Get class details
    $stmt = $conn->prepare("
        SELECT c.id, c.class_name, c.level_id, d.level as level_name 
        FROM classes c 
        LEFT JOIN dlevels d ON c.level_id = d.id 
        WHERE c.id = ?
    ");
    $stmt->bind_param("i", $class_id);
    $stmt->execute();
    $class_details = $stmt->get_result()->fetch_assoc();

    if ($class_details) {
        // Get student count
        $stmt = $conn->prepare("SELECT COUNT(*) as total FROM students WHERE class_id = ? AND status = 'active'");
        $stmt->bind_param("i", $class_id);
        $stmt->execute();
        $student_count = $stmt->get_result()->fetch_assoc()['total'];

        // Get subjects for this class level
        $stmt = $conn->prepare("
            SELECT s.id, s.subject_name 
            FROM subjects s 
            WHERE s.level_id = ? AND s.status = 'active'
            ORDER BY s.subject_name
        ");
        $stmt->bind_param("i", $class_details['level_id']);
        $stmt->execute();
        $subjects_result = $stmt->get_result();
        $subjects = $subjects_result->fetch_all(MYSQLI_ASSOC);

        // Get current active session and term
        $current_session_stmt = $conn->prepare("SELECT id, session_name FROM sessions WHERE status = 'active' LIMIT 1");
        $current_session_stmt->execute();
        $current_session = $current_session_stmt->get_result()->fetch_assoc();

        $current_term_stmt = $conn->prepare("SELECT id, term_name FROM terms WHERE status = 'active' LIMIT 1");
        $current_term_stmt->execute();
        $current_term = $current_term_stmt->get_result()->fetch_assoc();

        // Get performance data for each subject
        foreach ($subjects as $subject) {
            $stmt = $conn->prepare("
                SELECT 
                    AVG(g.score) as average_score,
                    MAX(g.score) as top_score,
                    MIN(g.score) as lowest_score,
                    COUNT(g.id) as total_grades,
                    SUM(CASE WHEN g.score >= 40 THEN 1 ELSE 0 END) as passed_count
                FROM resu g
                INNER JOIN students s ON g.student_id = s.id
                WHERE g.subject_id = ? 
                AND s.class_id = ?
                AND g.term_id = ?
                AND g.session_id = ?
            ");
            $stmt->bind_param("iiii", $subject['id'], $class_id, $current_term['id'], $current_session['id']);
            $stmt->execute();
            $subject_performance = $stmt->get_result()->fetch_assoc();

            if ($subject_performance && $subject_performance['total_grades'] > 0) {
                $average = round($subject_performance['average_score'], 1);
                $pass_rate = round(($subject_performance['passed_count'] / $subject_performance['total_grades']) * 100, 1);
                
                $performance_data[] = [
                    'subject' => $subject['subject_name'],
                    'subject_id' => $subject['id'],
                    'average' => $average,
                    'top_score' => $subject_performance['top_score'],
                    'lowest_score' => $subject_performance['lowest_score'],
                    'pass_rate' => $pass_rate,
                    'total_students' => $subject_performance['total_grades']
                ];
            } else {
                // No grades recorded yet
                $performance_data[] = [
                    'subject' => $subject['subject_name'],
                    'subject_id' => $subject['id'],
                    'average' => 0,
                    'top_score' => 0,
                    'lowest_score' => 0,
                    'pass_rate' => 0,
                    'total_students' => 0
                ];
            }
        }

        // Calculate overall class average
        if (!empty($performance_data)) {
            $total_average = 0;
            $subjects_with_grades = 0;
            
            foreach ($performance_data as $subject) {
                if ($subject['average'] > 0) {
                    $total_average += $subject['average'];
                    $subjects_with_grades++;
                }
            }
            
            $overall_average = $subjects_with_grades > 0 ? round($total_average / $subjects_with_grades, 1) : 0;
        }

        // Get term analytics (compare with previous term if available)
        $term_analytics = get_term_comparison($conn, $class_id, $current_term['id'], $current_session['id']);

        // Get attendance data
        $attendance_data = get_attendance_stats($conn, $class_id, $current_term['id'], $current_session['id']);
    }
}

// Function to get term comparison data
function get_term_comparison($conn, $class_id, $current_term_id, $session_id) {
    $analytics = [];
    
    // Get current term performance
    $stmt = $conn->prepare("
        SELECT 
            t.term_name,
            AVG(g.score) as average_score
        FROM grades g
        INNER JOIN students s ON g.student_id = s.id
        INNER JOIN terms t ON g.term_id = t.id
        WHERE s.class_id = ? 
        AND g.session_id = ?
        AND g.term_id = ?
        GROUP BY t.term_name
    ");
    $stmt->bind_param("iii", $class_id, $session_id, $current_term_id);
    $stmt->execute();
    $current_term = $stmt->get_result()->fetch_assoc();
    
    $analytics['current_term'] = [
        'name' => $current_term['term_name'] ?? 'Current Term',
        'average' => round($current_term['average_score'] ?? 0, 1)
    ];

    // Get previous term performance
    $previous_term_id = $current_term_id - 1;
    if ($previous_term_id > 0) {
        $stmt = $conn->prepare("
            SELECT 
                t.term_name,
                AVG(g.score) as average_score
            FROM grades g
            INNER JOIN students s ON g.student_id = s.id
            INNER JOIN terms t ON g.term_id = t.id
            WHERE s.class_id = ? 
            AND g.session_id = ?
            AND g.term_id = ?
            GROUP BY t.term_name
        ");
        $stmt->bind_param("iii", $class_id, $session_id, $previous_term_id);
        $stmt->execute();
        $previous_term = $stmt->get_result()->fetch_assoc();
        
        if ($previous_term) {
            $analytics['previous_term'] = [
                'name' => $previous_term['term_name'],
                'average' => round($previous_term['average_score'], 1)
            ];
            
            // Calculate improvement
            $improvement = $analytics['current_term']['average'] - $analytics['previous_term']['average'];
            $analytics['improvement'] = [
                'value' => $improvement,
                'percentage' => $analytics['previous_term']['average'] > 0 ? 
                    round(($improvement / $analytics['previous_term']['average']) * 100, 1) : 0,
                'trend' => $improvement >= 0 ? 'positive' : 'negative'
            ];
        }
    }
    
    return $analytics;
}

// Function to get attendance statistics
function get_attendance_stats($conn, $class_id, $term_id, $session_id) {
    $stats = ['present' => 0, 'absent' => 0, 'late' => 0, 'total' => 0];
    
    $stmt = $conn->prepare("
        SELECT 
            a.status,
            COUNT(a.id) as count
        FROM attendance a
        INNER JOIN students s ON a.student_id = s.id
        WHERE s.class_id = ?
        AND a.term_id = ?
        AND a.session_id = ?
        GROUP BY a.status
    ");
    $stmt->bind_param("iii", $class_id, $term_id, $session_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $stats[$row['status']] = $row['count'];
        $stats['total'] += $row['count'];
    }
    
    // Calculate percentages
    if ($stats['total'] > 0) {
        $stats['present_percentage'] = round(($stats['present'] / $stats['total']) * 100, 1);
        $stats['absent_percentage'] = round(($stats['absent'] / $stats['total']) * 100, 1);
        $stats['late_percentage'] = round(($stats['late'] / $stats['total']) * 100, 1);
    } else {
        $stats['present_percentage'] = $stats['absent_percentage'] = $stats['late_percentage'] = 0;
    }
    
    return $stats;
}

// Get top performing students
$top_students = [];
if ($class_id && $current_session && $current_term) {
    $stmt = $conn->prepare("
        SELECT 
            s.full_name,
            s.reg_id,
            AVG(g.score) as average_score
        FROM grades g
        INNER JOIN students s ON g.student_id = s.id
        WHERE s.class_id = ?
        AND g.term_id = ?
        AND g.session_id = ?
        GROUP BY s.id, s.full_name, s.reg_id
        HAVING COUNT(g.id) >= 3  -- Only include students with grades in at least 3 subjects
        ORDER BY average_score DESC
        LIMIT 5
    ");
    $stmt->bind_param("iii", $class_id, $current_term['id'], $current_session['id']);
    $stmt->execute();
    $top_students = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

// Get students needing improvement
$improvement_students = [];
if ($class_id && $current_session && $current_term) {
    $stmt = $conn->prepare("
        SELECT 
            s.full_name,
            s.reg_id,
            AVG(g.score) as average_score
        FROM grades g
        INNER JOIN students s ON g.student_id = s.id
        WHERE s.class_id = ?
        AND g.term_id = ?
        AND g.session_id = ?
        GROUP BY s.id, s.full_name, s.reg_id
        HAVING COUNT(g.id) >= 3 AND AVG(g.score) < 50
        ORDER BY average_score ASC
        LIMIT 5
    ");
    $stmt->bind_param("iii", $class_id, $current_term['id'], $current_session['id']);
    $stmt->execute();
    $improvement_students = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>KHIS Teacher - Class Performance</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
    <link rel="stylesheet" href="./bootstrap/css/bootstrap.min.css"/>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
    :root {
        --primary-color: #0d6efd;
        --success-color: #198754;
        --danger-color: #dc3545;
        --warning-color: #ffc107;
    }
    
    body {
        background: linear-gradient(135deg, #0056b3, #ffffff);
        min-height: 100vh;
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }

    .sidebar {
        background-color: #102336;
        min-height: 100vh;
        color: white;
        padding-top: 1rem;
    }

    .sidebar .nav-link {
        color: #cfd8dc;
        margin: 6px 0;
        padding: 10px 15px;
        border-radius: 6px;
        display: flex;
        align-items: center;
    }

    .sidebar .nav-link:hover,
    .sidebar .nav-link.active {
        background: #0055a5;
        color: #fff;
    }

    .sidebar .nav-link i {
        margin-right: 10px;
    }

    .topbar {
        background: #f8f9fa;
        border-bottom: 1px solid #ddd;
    }

    .card {
        border-radius: 16px;
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
        border: none;
        margin-bottom: 25px;
    }

    .stats-card {
        text-align: center;
        padding: 25px 15px;
        border-radius: 16px;
        color: white;
    }

    .stats-total { background: linear-gradient(135deg, #6c757d, #495057); }
    .stats-average { background: linear-gradient(135deg, var(--primary-color), #0a58ca); }
    .stats-improvement { background: linear-gradient(135deg, var(--success-color), #20c997); }
    .stats-attendance { background: linear-gradient(135deg, var(--warning-color), #fd7e14); }

    .performance-chart {
        height: 300px;
        margin: 20px 0;
    }

    .subject-row:hover {
        background-color: #f8f9fa;
        transform: translateX(5px);
        transition: all 0.3s ease;
    }

    .improvement-positive { color: var(--success-color); }
    .improvement-negative { color: var(--danger-color); }

    .student-avatar {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        background: linear-gradient(135deg, #6c757d, #495057);
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-weight: bold;
        font-size: 0.9rem;
    }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <nav class="col-md-2 d-md-block sidebar">
                <div class="text-center mb-4">
                    <h3 class="mt-3">KHIS Teacher</h3>
                </div>
                <ul class="nav flex-column px-2">
                    <li class="nav-item"><a href="./index.php" class="nav-link"><i class="fa-solid fa-chart-line"></i> <span>Dashboard</span></a></li>
                    <li class="nav-item"><a href="./course.php" class="nav-link"><i class="fa-solid fa-book"></i> <span>My Courses</span></a></li>
                    <li class="nav-item"><a href="./attendance.php" class="nav-link"><i class="fa-solid fa-user-check"></i> <span>Attendance</span></a></li>
                    <li class="nav-item"><a href="./grades.php" class="nav-link"><i class="fa-solid fa-file-alt"></i> <span>Grades</span></a></li>
                    <li class="nav-item"><a href="./class.php" class="nav-link"><i class="fa-solid fa-users"></i> <span>My Class</span></a></li>
                    <li class="nav-item"><a href="./class_performance.php?class_id=<?= $class_id ?>" class="nav-link active"><i class="fa-solid fa-chart-bar"></i> <span>Performance</span></a></li>
                    <li class="nav-item"><a href="./events.php" class="nav-link"><i class="fa-solid fa-calendar-day"></i> <span>Events</span></a></li>
                    <li class="nav-item"><a href="./profile.php" class="nav-link"><i class="fa-solid fa-user"></i> <span>Profile</span></a></li>
                    <li class="nav-item mt-3"><a href="./logout.php" class="nav-link text-danger"><i class="fa-solid fa-right-from-bracket"></i> <span>Logout</span></a></li>
                </ul>
            </nav>

            <!-- Main Content -->
            <main class="col-md-10 content">
                <!-- Topbar -->
                <div class="topbar p-4 d-flex justify-content-between align-items-center">
                    <div class="d-flex align-items-center">
                        <h4 class="mb-0"><i class="fa-solid fa-chart-bar me-2"></i>Class Performance Analytics</h4>
                    </div>
                    <div class="d-flex align-items-center gap-3">
                        <span>Welcome, <strong><?= htmlspecialchars($teacher['NAME']) ?></strong></span>
                        <?php if ($class_details): ?>
                            <span class="badge bg-primary"><?= htmlspecialchars($class_details['class_name']) ?></span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="container mt-4">
                    <?php if (!$class_details): ?>
                        <div class="card p-5 text-center">
                            <i class="fa-solid fa-exclamation-triangle fa-4x text-warning mb-3"></i>
                            <h4 class="text-muted">Class Not Found</h4>
                            <p class="text-muted">The requested class could not be found.</p>
                            <a href="./class.php" class="btn btn-primary">Back to My Class</a>
                        </div>
                    <?php else: ?>
                        <!-- Class Header -->
                        <div class="card p-4 mb-4">
                            <div class="row align-items-center">
                                <div class="col-md-8">
                                    <h2 class="mb-2"><?= htmlspecialchars($class_details['class_name']) ?> Performance</h2>
                                    <p class="mb-1 text-muted">
                                        <span class="badge bg-secondary me-2"><?= htmlspecialchars($class_details['level_name']) ?> Level</span>
                                        Class Teacher: <strong><?= htmlspecialchars($teacher['NAME']) ?></strong>
                                    </p>
                                    <p class="mb-0 text-muted">
                                        <i class="fa-solid fa-calendar me-1"></i>
                                        <?= $current_session['session_name'] ?? 'Current Session' ?> • 
                                        <?= $current_term['term_name'] ?? 'Current Term' ?>
                                    </p>
                                </div>
                                <div class="col-md-4 text-end">
                                    <div class="btn-group">
                                        <button class="btn btn-outline-primary" onclick="window.print()">
                                            <i class="fa-solid fa-print me-1"></i> Print Report
                                        </button>
                                        <a href="./class.php" class="btn btn-outline-secondary">
                                            <i class="fa-solid fa-arrow-left me-1"></i> Back to Class
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Quick Stats -->
                        <div class="row g-4 mb-4">
                            <div class="col-md-3">
                                <div class="stats-card stats-total">
                                    <i class="fa-solid fa-users"></i>
                                    <h6>Total Students</h6>
                                    <p><?= $student_count ?></p>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="stats-card stats-average">
                                    <i class="fa-solid fa-chart-line"></i>
                                    <h6>Class Average</h6>
                                    <p><?= $overall_average ?>%</p>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="stats-card stats-improvement">
                                    <i class="fa-solid fa-arrow-up"></i>
                                    <h6>Improvement</h6>
                                    <p>
                                        <?php if (isset($term_analytics['improvement'])): ?>
                                            <?= $term_analytics['improvement']['trend'] == 'positive' ? '+' : '' ?><?= $term_analytics['improvement']['value'] ?>%
                                        <?php else: ?>
                                            N/A
                                        <?php endif; ?>
                                    </p>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="stats-card stats-attendance">
                                    <i class="fa-solid fa-user-check"></i>
                                    <h6>Attendance</h6>
                                    <p><?= $attendance_data['present_percentage'] ?>%</p>
                                </div>
                            </div>
                        </div>

                        <!-- Performance Charts -->
                        <div class="row">
                            <div class="col-md-8">
                                <div class="card p-4">
                                    <h5 class="mb-4"><i class="fa-solid fa-chart-bar me-2"></i>Subject Performance</h5>
                                    <div class="performance-chart">
                                        <canvas id="subjectChart"></canvas>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="card p-4">
                                    <h5 class="mb-4"><i class="fa-solid fa-chart-pie me-2"></i>Attendance Distribution</h5>
                                    <div class="performance-chart">
                                        <canvas id="attendanceChart"></canvas>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Student Rankings -->
                        <div class="row mt-4">
                            <div class="col-md-6">
                                <div class="card p-4">
                                    <h5 class="mb-4"><i class="fa-solid fa-trophy me-2"></i>Top Performers</h5>
                                    <?php if (!empty($top_students)): ?>
                                        <?php foreach ($top_students as $index => $student): ?>
                                            <div class="d-flex align-items-center mb-3 p-2 border rounded">
                                                <div class="student-avatar me-3">
                                                    <?= strtoupper(substr($student['full_name'], 0, 2)) ?>
                                                </div>
                                                <div class="flex-grow-1">
                                                    <h6 class="mb-1"><?= htmlspecialchars($student['full_name']) ?></h6>
                                                    <small class="text-muted"><?= htmlspecialchars($student['reg_id']) ?></small>
                                                </div>
                                                <div class="text-end">
                                                    <span class="badge bg-success"><?= round($student['average_score'], 1) ?>%</span>
                                                    <div class="text-muted small">Rank <?= $index + 1 ?></div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <p class="text-muted text-center">No grade data available yet.</p>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="card p-4">
                                    <h5 class="mb-4"><i class="fa-solid fa-hand-holding-heart me-2"></i>Need Improvement</h5>
                                    <?php if (!empty($improvement_students)): ?>
                                        <?php foreach ($improvement_students as $student): ?>
                                            <div class="d-flex align-items-center mb-3 p-2 border rounded">
                                                <div class="student-avatar me-3">
                                                    <?= strtoupper(substr($student['full_name'], 0, 2)) ?>
                                                </div>
                                                <div class="flex-grow-1">
                                                    <h6 class="mb-1"><?= htmlspecialchars($student['full_name']) ?></h6>
                                                    <small class="text-muted"><?= htmlspecialchars($student['reg_id']) ?></small>
                                                </div>
                                                <div class="text-end">
                                                    <span class="badge bg-warning"><?= round($student['average_score'], 1) ?>%</span>
                                                    <div class="text-muted small">Needs support</div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <p class="text-muted text-center">All students are performing well!</p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <!-- Detailed Subject Performance -->
                        <div class="card p-4 mt-4">
                            <h5 class="mb-4"><i class="fa-solid fa-list me-2"></i>Detailed Subject Analysis</h5>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Subject</th>
                                            <th>Average Score</th>
                                            <th>Top Score</th>
                                            <th>Lowest Score</th>
                                            <th>Pass Rate</th>
                                            <th>Students Graded</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($performance_data as $subject): ?>
                                            <tr class="subject-row">
                                                <td><strong><?= $subject['subject'] ?></strong></td>
                                                <td>
                                                    <span class="badge bg-primary"><?= $subject['average'] ?>%</span>
                                                </td>
                                                <td>
                                                    <span class="badge bg-success"><?= $subject['top_score'] ?>%</span>
                                                </td>
                                                <td>
                                                    <span class="badge bg-warning"><?= $subject['lowest_score'] ?>%</span>
                                                </td>
                                                <td>
                                                    <span class="badge bg-info"><?= $subject['pass_rate'] ?>%</span>
                                                </td>
                                                <td>
                                                    <span class="badge bg-secondary"><?= $subject['total_students'] ?>/<?= $student_count ?></span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Term Comparison -->
                        <?php if (isset($term_analytics['previous_term'])): ?>
                        <div class="card p-4 mt-4">
                            <h5 class="mb-4"><i class="fa-solid fa-chart-line me-2"></i>Term Comparison</h5>
                            <div class="row text-center">
                                <div class="col-md-4">
                                    <div class="border rounded p-4">
                                        <h6 class="text-primary"><?= $term_analytics['previous_term']['name'] ?></h6>
                                        <h2><?= $term_analytics['previous_term']['average'] ?>%</h2>
                                        <small class="text-muted">Previous Term Average</small>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="border rounded p-4">
                                        <h6 class="text-success"><?= $term_analytics['current_term']['name'] ?></h6>
                                        <h2><?= $term_analytics['current_term']['average'] ?>%</h2>
                                        <small class="text-muted">Current Term Average</small>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="border rounded p-4">
                                        <h6 class="text-<?= $term_analytics['improvement']['trend'] == 'positive' ? 'success' : 'danger' ?>">Improvement</h6>
                                        <h2 class="text-<?= $term_analytics['improvement']['trend'] == 'positive' ? 'success' : 'danger' ?>">
                                            <?= $term_analytics['improvement']['trend'] == 'positive' ? '+' : '' ?><?= $term_analytics['improvement']['value'] ?>%
                                        </h2>
                                        <small class="text-muted">(<?= $term_analytics['improvement']['trend'] == 'positive' ? '+' : '' ?><?= $term_analytics['improvement']['percentage'] ?>%)</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>

                        <!-- Recommendations -->
                        <div class="card p-4 mt-4">
                            <h5 class="mb-4"><i class="fa-solid fa-lightbulb me-2"></i>Performance Recommendations</h5>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="alert alert-success">
                                        <h6><i class="fa-solid fa-check me-2"></i>Strengths</h6>
                                        <ul class="mb-0">
                                            <?php if ($attendance_data['present_percentage'] >= 90): ?>
                                                <li>Excellent attendance rate (<?= $attendance_data['present_percentage'] ?>%)</li>
                                            <?php endif; ?>
                                            <?php if ($overall_average >= 75): ?>
                                                <li>Strong overall academic performance</li>
                                            <?php endif; ?>
                                            <?php 
                                            $strong_subjects = array_filter($performance_data, function($subject) {
                                                return $subject['average'] >= 80;
                                            });
                                            if (count($strong_subjects) > 0): ?>
                                                <li>Excellent performance in <?= count($strong_subjects) ?> subject(s)</li>
                                            <?php endif; ?>
                                        </ul>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="alert alert-warning">
                                        <h6><i class="fa-solid fa-exclamation me-2"></i>Areas for Improvement</h6>
                                        <ul class="mb-0">
                                            <?php 
                                            $weak_subjects = array_filter($performance_data, function($subject) {
                                                return $subject['average'] < 50 && $subject['average'] > 0;
                                            });
                                            if (count($weak_subjects) > 0): ?>
                                                <li>Focus on improving <?= count($weak_subjects) ?> subject(s) below 50%</li>
                                            <?php endif; ?>
                                            <?php if (!empty($improvement_students)): ?>
                                                <li>Provide extra support for <?= count($improvement_students) ?> struggling student(s)</li>
                                            <?php endif; ?>
                                            <?php if ($attendance_data['absent_percentage'] > 10): ?>
                                                <li>Address attendance issues (<?= $attendance_data['absent_percentage'] ?>% absence rate)</li>
                                            <?php endif; ?>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </main>
        </div>
    </div>

    <script>
    // Subject Performance Chart
    const subjectCtx = document.getElementById('subjectChart').getContext('2d');
    const subjectChart = new Chart(subjectCtx, {
        type: 'bar',
        data: {
            labels: <?= json_encode(array_column($performance_data, 'subject')) ?>,
            datasets: [{
                label: 'Average Score %',
                data: <?= json_encode(array_column($performance_data, 'average')) ?>,
                backgroundColor: 'rgba(54, 162, 235, 0.8)',
                borderColor: 'rgba(54, 162, 235, 1)',
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    max: 100,
                    title: {
                        display: true,
                        text: 'Percentage Score'
                    }
                }
            }
        }
    });

    // Attendance Distribution Chart
    const attendanceCtx = document.getElementById('attendanceChart').getContext('2d');
    const attendanceChart = new Chart(attendanceCtx, {
        type: 'doughnut',
        data: {
            labels: ['Present', 'Absent', 'Late'],
            datasets: [{
                data: [
                    <?= $attendance_data['present_percentage'] ?>,
                    <?= $attendance_data['absent_percentage'] ?>,
                    <?= $attendance_data['late_percentage'] ?>
                ],
                backgroundColor: [
                    'rgba(40, 167, 69, 0.8)',
                    'rgba(220, 53, 69, 0.8)',
                    'rgba(255, 193, 7, 0.8)'
                ],
                borderColor: [
                    'rgba(40, 167, 69, 1)',
                    'rgba(220, 53, 69, 1)',
                    'rgba(255, 193, 7, 1)'
                ],
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });
    </script>
</body>
</html>