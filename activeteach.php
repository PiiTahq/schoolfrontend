<?php
require_once("../_db.php");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Manage Active Teachers - KHIS</title>
    <link rel="stylesheet" href="./bootstrap/css/bootstrap.min.css" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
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
        margin: 6px 0;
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
        border-radius: 5px;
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
        transition: background 0.2s;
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

    .nav-tabs .nav-link {
        color: #0056b3;
        background: #f8f9fa;
        border: 1px solid #dee2e6;
        border-bottom: none;
    }

    .nav-tabs .nav-link.active {
        color: #fff;
        background: #0056b3;
        border-color: #0056b3 #0056b3 #fff;
    }

    .badge-class {
        background-color: #0d6efd;
        color: white;
        padding: 4px 8px;
        border-radius: 4px;
        font-size: 0.8rem;
    }
    </style>
</head>
<body data-bs-spy="scroll" data-bs-target="#DashboardNav" data-bs-offset="100" tabindex="0">
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <nav id="sidebar" class="col-md-2 d-md-block sidebar">
                <div class="text-center mb-4">
                    <h3 class="mt-3">KHIS Admin</h3>
                </div>
                <ul class="nav flex-column px-2">
                    <li class="nav-item"><a href="./dashboard.php" class="nav-link"><i
                                class="fa-solid fa-chart-line"></i> <span>Dashboard</span></a></li>
                    <li class="nav-item"><a href="./admissions.php" class="nav-link"><i
                                class="fa-solid fa-user-graduate"></i><span>Admissions</span></a></li>
                    <li class="nav-item"><a class="nav-link dropdown-toggle" data-bs-toggle="collapse"
                            href="#studentsMenu"><i class="fa-solid fa-users"></i> <span>Manage Students</span></a>
                        <div class="collapse" id="studentsMenu">
                            <ul class="dropdown-menu show position-static w-100">
                                <li><a class="dropdown-item" href="./manage_students.php">Student Management</a></li>
                                <li><a class="dropdown-item" href="./astudent.php">Active Students</a></li>
                                <li><a class="dropdown-item" href="./suspended.php">Suspended Students</a></li>
                                <li><a class="dropdown-item" href="./terminateds.php">Terminated Students</a></li>
                            </ul>
                        </div>
                    </li>
                    <li class="nav-item"><a class="nav-link dropdown-toggle" data-bs-toggle="collapse"
                            href="#teachersMenu"><i class="fa-solid fa-chalkboard-user"></i> <span>Manage
                                Teachers</span></a>
                        <div class="collapse" id="teachersMenu">
                            <ul class="dropdown-menu show position-static w-100">
                                <li><a class="dropdown-item" href="./pteach.php">Pending Teachers</a></li>
                                <li><a class="dropdown-item" href="./activeteach.php">Active Teachers</a></li>
                                <li><a class="dropdown-item" href="./susteach.php">On Leave</a></li>
                                <li><a class="dropdown-item" href="./terminated.php">Terminated</a></li>
                            </ul>
                        </div>
                    </li>
                    <li class="nav-item"><a class="nav-link dropdown-toggle" data-bs-toggle="collapse"
                            href="#academicMenu"><i class="fa-solid fa-book-open"></i> <span>Academic Setup</span></a>
                        <div class="collapse" id="academicMenu">
                            <ul class="dropdown-menu show position-static w-100">
                                <li><a class="dropdown-item" href="./sessions.php">Academic Sessions</a></li>
                                <li><a class="dropdown-item" href="./terms.php">Terms</a></li>
                                <li><a class="dropdown-item" href="./classes.php">Classes</a></li>
                                <li><a class="dropdown-item" href="./subjects.php">Subjects</a></li>
                            </ul>
                        </div>
                    </li>
                    <li class="nav-item"><a href="./events.php" class="nav-link"><i
                                class="fa-solid fa-calendar-plus"></i> <span>Add Events</span></a></li>
                    <li class="nav-item"><a href="./grades.php" class="nav-link"><i class="fa-solid fa-file-alt"></i>
                            <span>Grades</span></a></li>
                    <li class="nav-item mt-3"><a href="./logout.php" class="nav-link text-danger"><i
                                class="fa-solid fa-right-from-bracket"></i> <span>Logout</span></a></li>
                </ul>
            </nav>

            <!-- Main Content -->
            <main class="col-md-10 content">
                <!-- Topbar -->
                <div class="topbar p-4 d-flex justify-content-between align-items-center">
                    <div class="d-flex align-items-center">
                        <span class="toggle-btn" id="toggleSidebar"><i class="fa-solid fa-bars"></i></span>
                    </div>
                    <div class="d-flex align-items-center gap-3">
                        <span class="me-3">Welcome, <strong>Admin</strong></span>
                    </div>
                </div>

                <div class="container mt-4">
                    <h3>
                        <i class="fa-solid fa-users text-primary"></i> Manage Teachers
                    </h3>
                    <div class="container mt-4">
        <div class="card shadow-sm">
          <div class="card-body">
            <table class="table table-striped table-bordered align-middle">
              <thead class="table-primary">
                <tr>
                  <th>Name</th>
                  <th>Email</th>
                  <th>Phone</th>
                  <th>Homeroom Class</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php
                // FIXED: Get actual class name by joining with classes table
                $sql = "SELECT s.staff_id, s.NAME, s.email, s.phone, s.class_assigned, 
                               c.class_name, c.level, c.arm 
                        FROM staff s 
                        LEFT JOIN classes c ON s.class_assigned = c.id 
                        WHERE s.role='teacher' AND s.status='active' 
                        ORDER BY s.NAME ASC";
                $res = $conn->query($sql);
                if ($res->num_rows > 0):
                  while ($row = $res->fetch_assoc()):
                    // Format class display name
                    $class_display = '';
                    if (!empty($row['class_name'])) {
                        $class_display = trim("{$row['level']} {$row['class_name']}{$row['arm']}");
                    }
                ?>
                <tr>
                  <td><?= htmlspecialchars($row['NAME']) ?></td>
                  <td><?= htmlspecialchars($row['email']) ?></td>
                  <td><?= htmlspecialchars($row['phone']) ?></td>
                  <td>
                    <?php if (!empty($class_display)): ?>
                      <span class="badge-class"><?= htmlspecialchars($class_display) ?></span>
                    <?php else: ?>
                      <span class="text-muted">None</span>
                    <?php endif; ?>
                  </td>
                  <td>
                    <div class="d-flex flex-wrap gap-2">
                      <button class="btn btn-sm btn-primary btn-action assign-btn" 
                              data-id="<?= $row['staff_id'] ?>" 
                              data-name="<?= htmlspecialchars($row['NAME']) ?>">
                        <i class="fa fa-tasks"></i> Assign
                      </button>
                      <button class="btn btn-sm btn-warning btn-action leave-btn" 
                              data-id="<?= $row['staff_id'] ?>">
                        <i class="fa fa-user-clock"></i> Leave
                      </button>
                      <button class="btn btn-sm btn-danger btn-action terminate-btn" 
                              data-id="<?= $row['staff_id'] ?>">
                        <i class="fa fa-user-slash"></i> Terminate
                      </button>
                      <button class="btn btn-sm btn-secondary btn-action password-btn" 
                              data-id="<?= $row['staff_id'] ?>" 
                              data-name="<?= htmlspecialchars($row['NAME']) ?>">
                        <i class="fa fa-key"></i> Password
                      </button>
                    </div>
                  </td>
                </tr>
                <?php endwhile; else: ?>
                <tr><td colspan="5" class="text-center text-muted">No active teachers found.</td></tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- Assign Modal -->
      <div class="modal fade" id="assignModal" tabindex="-1">
        <div class="modal-dialog">
          <div class="modal-content">
            <form method="POST" action="teacher_assign.php">
              <div class="modal-header">
                <h5 class="modal-title">Assign Homeroom Class</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
              </div>
              <div class="modal-body">
                <input type="hidden" name="staff_id" id="staff_id">
                <div class="mb-3">
                  <label class="form-label">Teacher:</label>
                  <input type="text" id="teacher_name" class="form-control" readonly>
                </div>
                <div class="mb-3">
                  <label class="form-label">Select Class</label>
                  <select name="class_assigned" class="form-select" required>
                    <option value="">-- Select Class --</option>
                    <?php
                    // FIXED: Store class ID instead of class name
                    $classes = $conn->query("SELECT id, level, class_name, arm FROM classes WHERE status='active' ORDER BY level, class_name, arm");
                    while ($c = $classes->fetch_assoc()) {
                        $classFull = trim("{$c['level']} {$c['class_name']}{$c['arm']}");
                        echo "<option value='{$c['id']}'>{$classFull}</option>";
                    }
                    ?>
                  </select>
                </div>
              </div>
              <div class="modal-footer">
                <button type="submit" class="btn btn-success">Save Assignment</button>
              </div>
            </form>
          </div>
        </div>
      </div>

      <!-- Change Password Modal -->
      <div class="modal fade" id="passwordModal" tabindex="-1">
        <div class="modal-dialog">
          <div class="modal-content">
            <form method="POST" action="update_teacher_password.php">
              <div class="modal-header">
                <h5 class="modal-title">Change Teacher Password</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
              </div>
              <div class="modal-body">
                <input type="hidden" name="staff_id" id="password_staff_id">
                <div class="mb-3">
                  <label class="form-label">Teacher:</label>
                  <input type="text" id="password_teacher_name" class="form-control" readonly>
                </div>
                <div class="mb-3">
                  <label class="form-label">New Password:</label>
                  <input type="password" name="new_password" class="form-control" required minlength="6">
                </div>
              </div>
              <div class="modal-footer">
                <button type="submit" class="btn btn-success">Update Password</button>
              </div>
            </form>
          </div>
        </div>
      </div>


    </main>
  </div>
</div>

<script src="./bootstrap/js/bootstrap.bundle.min.js"></script>
<script>
// Assign button
document.querySelectorAll('.assign-btn').forEach(btn => {
  btn.addEventListener('click', () => {
    document.getElementById('staff_id').value = btn.dataset.id;
    document.getElementById('teacher_name').value = btn.dataset.name;
    new bootstrap.Modal(document.getElementById('assignModal')).show();
  });
});

// Change Password Button
document.querySelectorAll('.password-btn').forEach(btn => {
  btn.addEventListener('click', () => {
    document.getElementById('password_staff_id').value = btn.dataset.id;
    document.getElementById('password_teacher_name').value = btn.dataset.name;
    new bootstrap.Modal(document.getElementById('passwordModal')).show();
  });
});

// Change status: On Leave
document.querySelectorAll('.leave-btn').forEach(btn => {
  btn.addEventListener('click', () => {
    if(confirm("Mark this teacher as On Leave?")) {
      fetch('update_teacher_status.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `staff_id=${btn.dataset.id}&status=on_leave`
      }).then(() => location.reload());
    }
  });
});

// Terminate
document.querySelectorAll('.terminate-btn').forEach(btn => {
  btn.addEventListener('click', () => {
    if(confirm("Terminate this teacher?")) {
      fetch('update_teacher_status.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `staff_id=${btn.dataset.id}&status=terminated`
      }).then(() => location.reload());
    }
  });
});
</script>
</body>
</html>