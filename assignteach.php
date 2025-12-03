<?php
require_once("../_db.php");

// Function to clean input data
function clean($data) {
    return htmlspecialchars(trim($data));
}

// Assign teacher
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['assign_teacher'])) {
    $subject_id = (int) $_POST['subject_id'];
    $teacher_id = (int) $_POST['teacher_id'];
    
    if (isset($_POST['class_ids']) && is_array($_POST['class_ids'])) {
        $success_count = 0;
        foreach ($_POST['class_ids'] as $class_id) {
            $class_id = (int) $class_id;
            // Check if assignment already exists
            $check_stmt = $conn->prepare("SELECT id FROM subject_teachers WHERE subject_id = ? AND class_id = ? AND teacher_id = ?");
            $check_stmt->bind_param("iii", $subject_id, $class_id, $teacher_id);
            $check_stmt->execute();
            
            if ($check_stmt->get_result()->num_rows === 0) {
                $stmt = $conn->prepare("INSERT INTO subject_teachers (subject_id, class_id, teacher_id) VALUES (?, ?, ?)");
                $stmt->bind_param("iii", $subject_id, $class_id, $teacher_id);
                if ($stmt->execute()) {
                    $success_count++;
                }
            }
        }
        if ($success_count > 0) {
            $_SESSION['success'] = "Teacher assigned to $success_count class(es)!";
        } else {
            $_SESSION['error'] = "No new assignments were made (possibly already assigned).";
        }
    } else {
        $_SESSION['error'] = "Please select at least one class.";
    }
    header("Location: assign_teachers.php");
    exit;
}

// Remove assignment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['remove_assignment'])) {
    $assignment_id = (int) $_POST['assignment_id'];
    $stmt = $conn->prepare("DELETE FROM subject_teachers WHERE id = ?");
    $stmt->bind_param("i", $assignment_id);
    if ($stmt->execute()) {
        $_SESSION['success'] = "Assignment removed successfully!";
    }
    header("Location: assign_teachers.php");
    exit;
}

// Fetch all subjects with their assignments in a compact way
$subjects_result = $conn->query("
    SELECT 
        s.id as subject_id,
        s.subject_name,
        s.level,
        s.subject_type,
        st.id as assignment_id,
        c.class_name,
        c.arm,
        t.name as teacher_name,
        t.staff_id as teacher_id
    FROM subjects s
    LEFT JOIN subject_teachers st ON s.id = st.subject_id
    LEFT JOIN classes c ON st.class_id = c.id
    LEFT JOIN staff t ON st.teacher_id = t.staff_id
    WHERE s.status = 'active'
    ORDER BY s.level, s.subject_name, c.class_name
");

$subjects_data = [];
while ($row = $subjects_result->fetch_assoc()) {
    $subject_id = $row['subject_id'];
    if (!isset($subjects_data[$subject_id])) {
        $subjects_data[$subject_id] = [
            'subject_name' => $row['subject_name'],
            'level' => $row['level'],
            'subject_type' => $row['subject_type'],
            'assignments' => []
        ];
    }
    
    if ($row['assignment_id']) {
        $subjects_data[$subject_id]['assignments'][] = [
            'assignment_id' => $row['assignment_id'],
            'class_name' => $row['class_name'],
            'arm' => $row['arm'],
            'teacher_name' => $row['teacher_name'],
            'teacher_id' => $row['teacher_id']
        ];
    }
}

// Group assignments by teacher for compact display
foreach ($subjects_data as &$subject) {
    $teacher_assignments = [];
    foreach ($subject['assignments'] as $assignment) {
        $teacher_name = $assignment['teacher_name'];
        if (!isset($teacher_assignments[$teacher_name])) {
            $teacher_assignments[$teacher_name] = [
                'teacher_id' => $assignment['teacher_id'],
                'classes' => []
            ];
        }
        $class_display = $assignment['class_name'];
        if (!empty($assignment['arm'])) {
            $class_display .= " (" . $assignment['arm'] . ")";
        }
        $teacher_assignments[$teacher_name]['classes'][] = $class_display;
    }
    $subject['teacher_assignments'] = $teacher_assignments;
}

// Fetch all subjects for modal dropdown
$all_subjects = $conn->query("SELECT id, subject_name, level FROM subjects WHERE status='active' ORDER BY level, subject_name");
$subjects_by_level = [];
while ($row = $all_subjects->fetch_assoc()) {
    $subjects_by_level[$row['level']][] = $row;
}

// Check for messages
$success_message = $_SESSION['success'] ?? '';
$error_message = $_SESSION['error'] ?? '';
unset($_SESSION['success'], $_SESSION['error']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>KHIS Admin - Assign Teachers</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
    <link rel="stylesheet" href="./bootstrap/css/bootstrap.min.css" />
    <style>
    body {
      background: linear-gradient(135deg, #0056b3, #ffffff);
      min-height: 100vh;
      overflow-x: hidden;
    }
    .sidebar {
      background-color: #102336;
      min-height: 100vh;
      color: white;
      padding-top: 1rem;
      transition: width 0.3s ease-in-out;
    }
    .sidebar h3 {
      font-weight: 600;
      color: #fff;
      transition: opacity 0.3s ease;
    }
    .sidebar .nav-link {
      color: #cfd8dc;
      margin: 5px 0;
      font-size: 0.95rem;
      transition: 0.3s;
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
      min-width: 20px;
      text-align: center;
    }
    .sidebar .dropdown-menu {
      background-color: #0c1a27;
      border: none;
      padding-left: 15px;
      margin-top: 5px;
      border-radius: 5px;
    }
    .sidebar .dropdown-menu .dropdown-item {
      color: #cfd8dc;
      font-size: 0.9rem;
      padding: 8px 15px;
    }
    .sidebar .dropdown-menu .dropdown-item:hover {
      background-color: #0055a5;
      color: #fff;
    }
    .sidebar.collapsed {
      width: 70px;
    }
    .sidebar.collapsed h3,
    .sidebar.collapsed .nav-link span {
      display: none;
    }
    .sidebar.collapsed .nav-link {
      justify-content: center;
    }
    .sidebar.collapsed .nav-link i {
      margin: 0;
    }
    .toggle-btn {
      cursor: pointer;
      font-size: 1.2rem;
      margin-right: 15px;
    }
    .topbar {
      background: #f8f9fa;
      border-bottom: 1px solid #ddd;
    }
    .multiselect-container {
        max-height: 300px;
        overflow-y: auto;
        border: 1px solid #dee2e6;
        border-radius: 0.375rem;
        padding: 8px;
        font-size: 0.85rem;
    }
    .arms-group {
        border-left: 2px solid #0d6efd;
        padding-left: 8px;
        margin-bottom: 8px;
    }
    .arms-group strong {
        font-size: 0.8rem;
    }
    .compact-table {
        font-size: 0.85rem;
    }
    .compact-table th {
        padding: 8px 12px;
        font-weight: 600;
    }
    .compact-table td {
        padding: 6px 12px;
        vertical-align: middle;
    }
    .subject-badge {
        font-size: 0.75rem;
        padding: 3px 8px;
    }
    .assignment-chip {
        background: #e9ecef;
        border-radius: 16px;
        padding: 4px 12px;
        margin: 2px 4px 2px 0;
        display: inline-block;
        font-size: 0.75rem;
        border: 1px solid #dee2e6;
    }
    .teacher-name {
        font-weight: 600;
        color: #495057;
        margin-right: 4px;
    }
    .level-badge {
        background: #6c757d;
        color: white;
        padding: 2px 6px;
        border-radius: 4px;
        font-size: 0.7rem;
        margin-left: 8px;
    }
    .empty-state {
        color: #6c757d;
        font-style: italic;
        font-size: 0.8rem;
    }
    .table-hover tbody tr:hover {
        background-color: #f8f9fa;
    }
    .btn-xs {
        padding: 0.2rem 0.4rem;
        font-size: 0.75rem;
    }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <nav id="sidebar" class="col-md-2 d-md-block sidebar">
        <div class="text-center mb-4"><h3 class="mt-3">KHIS Admin</h3></div>
        <ul class="nav flex-column px-2">
          <li class="nav-item"><a href="./dashboard.php" class="nav-link"><i class="fa-solid fa-chart-line"></i>   <span>Dashboard</span></a></li>
          <li class="nav-item"><a href="./admissions.php" class="nav-link"><i class="fa-solid fa-user-graduate"></i><span>Admissions</span></a></li>
          <li class="nav-item"><a class="nav-link dropdown-toggle" data-bs-toggle="collapse" href="#studentsMenu"><i class="fa-solid fa-users"></i> <span>Manage Students</span></a>
            <div class="collapse" id="studentsMenu">
              <ul class="dropdown-menu show position-static w-100">
                <li><a class="dropdown-item" href="./manage_students.php">Student Management</a></li>
                <li><a class="dropdown-item" href="./astudent.php">Active Students</a></li>
                <li><a class="dropdown-item" href="./suspended.php">Suspended Students</a></li>
                <li><a class="dropdown-item" href="./terminateds.php">Terminated Students</a></li>
              </ul>
            </div>
          </li>
          <li class="nav-item"><a class="nav-link dropdown-toggle" data-bs-toggle="collapse" href="#teachersMenu"><i class="fa-solid fa-chalkboard-user"></i> <span>Manage Teachers</span></a>
            <div class="collapse" id="teachersMenu">
              <ul class="dropdown-menu show position-static w-100">
                <li><a class="dropdown-item" href="./pteach.php">Pending Teachers</a></li>
                <li><a class="dropdown-item" href="./activeteach.php">Active Teachers</a></li>
                <li><a class="dropdown-item" href="./assignteach.php">Assign Subjects</a></li>
                <li><a class="dropdown-item" href="./susteach.php">On Leave</a></li>
                <li><a class="dropdown-item" href="./terminated.php">Terminated</a></li>
              </ul>
            </div>
          </li>
          <li class="nav-item"><a class="nav-link dropdown-toggle" data-bs-toggle="collapse" href="#academicMenu"><i class="fa-solid fa-book-open"></i> <span>Academic Setup</span></a>
            <div class="collapse" id="academicMenu">
              <ul class="dropdown-menu show position-static w-100">
                <li><a class="dropdown-item" href="./sessions.php">Academic Sessions</a></li>
                <li><a class="dropdown-item" href="./terms.php">Terms</a></li>
                <li><a class="dropdown-item" href="./classes.php">Classes</a></li>
                <li><a class="dropdown-item" href="./subjects.php">Subjects</a></li>
              </ul>
            </div>
          </li>
          <li class="nav-item"><a href="./events.php" class="nav-link"><i class="fa-solid fa-calendar-plus"></i> <span>Add Events</span></a></li>
          <li class="nav-item"><a href="./grades.php" class="nav-link"><i class="fa-solid fa-file-alt"></i> <span>Grades</span></a></li>
          <li class="nav-item mt-3"><a href="./logout.php" class="nav-link text-danger"><i class="fa-solid fa-right-from-bracket"></i> <span>Logout</span></a></li>
        </ul>
      </nav>

            <main class="col-md-10 content">
                <div class="topbar p-4 d-flex justify-content-between align-items-center">
                    <span class="toggle-btn" id="toggleSidebar"><i class="fa-solid fa-bars"></i></span>
                    <div class="d-flex align-items-center gap-3">
                        <h5 class="mb-0 ms-2"><i class="fa-solid fa-chalkboard-user text-success me-2"></i>Teacher Assignments</h5>
                    </div>
                    <div>
                        <button class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#assignTeacherModal">
                            <i class="fa-solid fa-plus me-1"></i> New Assignment
                        </button>
                    </div>
                </div>

                <?php if ($success_message): ?>
                <div class="container mt-2">
                    <div class="alert alert-success alert-dismissible fade show py-2" role="alert">
                        <i class="fa-solid fa-circle-check me-2"></i><?= $success_message ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                </div>
                <?php endif; ?>

                <?php if ($error_message): ?>
                <div class="container mt-2">
                    <div class="alert alert-danger alert-dismissible fade show py-2" role="alert">
                        <i class="fa-solid fa-circle-exclamation me-2"></i><?= $error_message ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                </div>
                <?php endif; ?>

                <div class="container mt-3">
                    <div class="card">
                        <div class="card-header bg-primary text-white py-2">
                            <h6 class="mb-0"><i class="fa-solid fa-list me-2"></i>Current Assignments (<?= count($subjects_data) ?> Subjects)</h6>
                        </div>
                        <div class="card-body p-0">
                            <?php if (!empty($subjects_data)): ?>
                                <div class="table-responsive">
                                    <table class="table table-hover compact-table mb-0">
                                        <thead>
                                            <tr>
                                                <th width="25%">Subject</th>
                                                <th width="60%">Teacher Assignments</th>
                                                <th width="15%" class="text-center">Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($subjects_data as $subject_id => $subject): ?>
                                            <tr>
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <strong class="text-truncate"><?= htmlspecialchars($subject['subject_name']) ?></strong>
                                                        <span class="level-badge"><?= $subject['level'] ?></span>
                                                    </div>
                                                    <small class="text-muted"><?= ucfirst($subject['subject_type']) ?></small>
                                                </td>
                                                <td>
                                                    <?php if (!empty($subject['teacher_assignments'])): ?>
                                                        <?php foreach ($subject['teacher_assignments'] as $teacher_name => $teacher_data): ?>
                                                        <div class="assignment-chip">
                                                            <span class="teacher-name"><?= htmlspecialchars($teacher_name) ?></span>
                                                            <span class="text-muted"><?= implode(', ', $teacher_data['classes']) ?></span>
                                                        </div>
                                                        <?php endforeach; ?>
                                                    <?php else: ?>
                                                        <span class="empty-state">No teachers assigned</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="text-center">
                                                    <button class="btn btn-outline-primary btn-xs" data-bs-toggle="modal" data-bs-target="#assignTeacherModal" 
                                                            onclick="setSelectedSubject(<?= $subject_id ?>)">
                                                        <i class="fa-solid fa-plus"></i>
                                                    </button>
                                                    <?php if (!empty($subject['assignments'])): ?>
                                                    <button class="btn btn-outline-danger btn-xs" data-bs-toggle="modal" data-bs-target="#removeAssignmentModal" 
                                                            onclick="setRemoveSubject(<?= $subject_id ?>, '<?= htmlspecialchars($subject['subject_name']) ?>')">
                                                        <i class="fa-solid fa-times"></i>
                                                    </button>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php else: ?>
                                <div class="text-center py-4">
                                    <i class="fa-solid fa-book-open fa-2x text-muted mb-2"></i>
                                    <h6 class="text-muted">No Subjects Found</h6>
                                    <p class="text-muted mb-2">Create some subjects first to assign teachers.</p>
                                    <a href="subjects.php" class="btn btn-primary btn-sm">Go to Subjects</a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Assign Teacher Modal -->
    <div class="modal fade" id="assignTeacherModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header py-2">
                    <h6 class="modal-title">Assign Teacher to Subject</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="post">
                    <div class="modal-body">
                        <input type="hidden" name="assign_teacher" value="1">

                        <div class="mb-3">
                            <label class="form-label">Subject</label>
                            <select name="subject_id" class="form-select form-select-sm" id="assignSubject" required>
                                <option value="">Select a Subject</option>
                                <?php foreach ($subjects_by_level as $level => $subjects_list): ?>
                                <optgroup label="<?= ucfirst($level) ?>">
                                    <?php foreach ($subjects_list as $subject): ?>
                                    <option value="<?= $subject['id'] ?>"><?= htmlspecialchars($subject['subject_name']) ?></option>
                                    <?php endforeach; ?>
                                </optgroup>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Classes & Arms</label>
                            <div class="multiselect-container" id="classesContainer">
                                <?php
                                $resClass = $conn->query("
                                    SELECT c.id, c.class_name, c.level, c.arm 
                                    FROM classes c 
                                    ORDER BY 
                                        CASE c.level 
                                            WHEN 'Nursery' THEN 1
                                            WHEN 'Primary' THEN 2  
                                            WHEN 'JSS' THEN 3
                                            WHEN 'SSS' THEN 4
                                            ELSE 5
                                        END,
                                        c.class_name,
                                        c.arm
                                ");
                                $classesByLevel = [];
                                while ($c = $resClass->fetch_assoc()) {
                                    $classesByLevel[$c['level']][] = $c;
                                }
                                
                                foreach ($classesByLevel as $level => $classList): 
                                    $levelClasses = [];
                                    foreach ($classList as $class) {
                                        $baseName = preg_replace('/\s+[A-Z]$/', '', $class['class_name']);
                                        $levelClasses[$baseName][] = $class;
                                    }
                                ?>
                                <h6 class="mt-2 mb-1 border-bottom pb-1"><?= ucfirst($level) ?> Level</h6>
                                <?php foreach ($levelClasses as $baseName => $arms): ?>
                                <div class="arms-group mb-1">
                                    <strong class="text-primary"><?= htmlspecialchars($baseName) ?></strong>
                                    <div class="ms-2">
                                        <?php foreach ($arms as $class): ?>
                                        <div class="form-check">
                                            <input class="form-check-input class-checkbox" type="checkbox" name="class_ids[]" 
                                                   value="<?= $class['id'] ?>" id="class_<?= $class['id'] ?>"
                                                   data-level="<?= $class['level'] ?>">
                                            <label class="form-check-label" for="class_<?= $class['id'] ?>">
                                                <?= htmlspecialchars($class['class_name']) ?>
                                                <?php if (!empty($class['arm'])): ?>
                                                <small class="text-muted">(<?= htmlspecialchars($class['arm']) ?>)</small>
                                                <?php endif; ?>
                                            </label>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                                <?php endforeach; ?>
                            </div>
                            <small class="text-muted">Select one or more classes</small>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Teacher</label>
                            <select name="teacher_id" class="form-select form-select-sm" required>
                                <option value="">Select a Teacher</option>
                                <?php
                                $resTeach = $conn->query("SELECT staff_id, name FROM staff WHERE role='teacher' ORDER BY name");
                                while ($t = $resTeach->fetch_assoc()):
                                ?>
                                <option value="<?= $t['staff_id'] ?>"><?= htmlspecialchars($t['name']) ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer py-2">
                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success btn-sm">Assign Teacher</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="./bootstrap/js/bootstrap.bundle.min.js"></script>
    <script>
    document.getElementById("toggleSidebar").addEventListener("click", function() {
        document.getElementById("sidebar").classList.toggle("collapsed");
    });

    function setSelectedSubject(subjectId) {
        document.getElementById('assignSubject').value = subjectId;
        const event = new Event('change');
        document.getElementById('assignSubject').dispatchEvent(event);
    }

    document.getElementById('assignSubject').addEventListener('change', function() {
        const selectedOption = this.options[this.selectedIndex];
        const optgroup = selectedOption.parentElement;
        const subjectLevel = optgroup.label.toLowerCase();

        const classCheckboxes = document.querySelectorAll('.class-checkbox');
        const armsGroups = document.querySelectorAll('.arms-group');

        classCheckboxes.forEach(checkbox => {
            checkbox.disabled = false;
            checkbox.checked = false;
        });
        armsGroups.forEach(group => {
            group.style.display = 'block';
        });

        classCheckboxes.forEach(checkbox => {
            if (checkbox.getAttribute('data-level').toLowerCase() !== subjectLevel) {
                checkbox.disabled = true;
                const armsGroup = checkbox.closest('.arms-group');
                const allDisabled = Array.from(armsGroup.querySelectorAll('.class-checkbox'))
                    .every(cb => cb.disabled);
                if (allDisabled) {
                    armsGroup.style.display = 'none';
                }
            }
        });
    });

    // Auto-close alerts after 5 seconds
    document.addEventListener('DOMContentLoaded', function() {
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(alert => {
            setTimeout(() => {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            }, 5000);
        });
    });
    </script>
</body>
</html>