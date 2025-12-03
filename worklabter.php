<!DOCTYPE html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Student Management - KHIS Admin</title>
    <link rel="stylesheet" href="./bootstrap/css/bootstrap.min.css"/>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet" />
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
      .card {
        border-radius: 12px;
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.08);
      }
      .student-id-card {
        border: 2px solid #0055a5;
        border-radius: 10px;
        padding: 20px;
        margin: 10px 0;
        background: white;
      }
      .password-badge {
        font-family: monospace;
        background: #f8f9fa;
        padding: 5px 10px;
        border-radius: 5px;
      }
    </style>
  </head>
  <body>
    <div class="container-fluid">
      <div class="row">
        <nav id="sidebar" class="col-md-2 d-md-block sidebar">
          <div class="text-center mb-4">
            <h3 class="mt-3">KHIS Admin</h3>
          </div>
          <ul class="nav flex-column px-2">
            <li class="nav-item">
              <a href="./dashboard.php" class="nav-link">
                <i class="fa-solid fa-chart-line"></i> <span>Dashboard</span>
              </a>
            </li>
            <li class="nav-item">
              <a href="./admissions.php" class="nav-link">
                <i class="fa-solid fa-user-graduate"></i>
                <span>Admissions</span>
              </a>
            </li>
            <li class="nav-item">
              <a href="./student_management.php" class="nav-link active">
                <i class="fa-solid fa-id-card"></i>
                <span>Student Management</span>
              </a>
            </li>
            <li class="nav-item">
              <a
                class="nav-link dropdown-toggle"
                data-bs-toggle="collapse"
                href="#studentsMenu"
              >
                <i class="fa-solid fa-users"></i> <span>Manage Students</span>
              </a>
              <div class="collapse" id="studentsMenu">
                <ul class="dropdown-menu show position-static w-100">
                  <li><a class="dropdown-item" href="./astudent.php">Active Students</a></li>
                  <li><a class="dropdown-item" href="./suspended.php">Suspended Students</a></li>
                  <li><a class="dropdown-item" href="./terminateds.php">Terminated Students</a></li>
                </ul>
              </div>
            </li>
            <li class="nav-item mt-3">
              <a href="./logout.php" class="nav-link text-danger">
                <i class="fa-solid fa-right-from-bracket"></i>
                <span>Logout</span>
              </a>
            </li>
          </ul>
        </nav>

        <main class="col-md-10 content">
          <div class="topbar p-4 d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center">
              <span class="toggle-btn" id="toggleSidebar">
                <i class="fa-solid fa-bars"></i>
              </span>
              <h4 class="mb-0 ms-3">
                <i class="fa-solid fa-id-card text-primary"></i>
                Student Management
              </h4>
            </div>
            <div class="d-flex align-items-center gap-3">
              <span class="me-3">Welcome, <strong>Admin</strong></span>
            </div>
          </div>

          <div class="container mt-4">
            <!-- Control Panel -->
            <div class="card p-4 mb-4">
              <h5 class="mb-3">
                <i class="fa-solid fa-gears text-primary"></i>
                Management Controls
              </h5>
              <div class="row g-3">
                <div class="col-md-4">
                  <button class="btn btn-primary w-100" onclick="generateAllIDs()">
                    <i class="fa-solid fa-id-card"></i> Generate All IDs
                  </button>
                </div>
                <div class="col-md-4">
                  <button class="btn btn-success w-100" onclick="generateAllPasswords()">
                    <i class="fa-solid fa-key"></i> Generate LMS Passwords
                  </button>
                </div>
                <div class="col-md-4">
                  <button class="btn btn-info w-100" onclick="printAllIDs()">
                    <i class="fa-solid fa-print"></i> Print All IDs
                  </button>
                </div>
              </div>
            </div>

            <!-- Filters -->
            <div class="card p-4 mb-4">
              <h5 class="mb-3">
                <i class="fa-solid fa-filter text-primary"></i>
                Filter Students
              </h5>
              <div class="row g-3">
                <div class="col-md-4">
                  <select class="form-select" id="classFilter">
                    <option value="">All Classes</option>
                    <!-- Classes will be loaded dynamically -->
                  </select>
                </div>
                <div class="col-md-4">
                  <input type="text" class="form-control" id="searchFilter" placeholder="Search students...">
                </div>
                <div class="col-md-4">
                  <button class="btn btn-outline-primary w-100" onclick="loadStudents()">
                    <i class="fa-solid fa-refresh"></i> Refresh
                  </button>
                </div>
              </div>
            </div>

            <!-- Students List -->
            <div class="card p-4">
              <h5 class="mb-3">
                <i class="fa-solid fa-list text-primary"></i>
                Students List
              </h5>
              <div id="loadingStudents" class="text-center p-4">
                <div class="spinner-border text-primary" role="status">
                  <span class="visually-hidden">Loading students...</span>
                </div>
                <p>Loading students...</p>
              </div>
              <div id="studentsTable" style="display: none;">
                <div class="table-responsive">
                  <table class="table table-striped">
                    <thead>
                      <tr>
                        <th>Student ID</th>
                        <th>Name</th>
                        <th>Class</th>
                        <th>LMS Password</th>
                        <th>Actions</th>
                      </tr>
                    </thead>
                    <tbody id="studentsTableBody">
                      <!-- Students will be loaded here -->
                    </tbody>
                  </table>
                </div>
              </div>
            </div>

            <!-- Generated IDs Preview -->
            <div id="idPreview" class="mt-4" style="display: none;">
              <!-- ID cards will be generated here -->
            </div>
          </div>
        </main>
      </div>
    </div>

    <!-- Modal for individual student management -->
    <div class="modal fade" id="studentModal" tabindex="-1">
      <div class="modal-dialog modal-lg">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title">Manage Student</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body" id="studentModalBody">
            <!-- Student details will be loaded here -->
          </div>
        </div>
      </div>
    </div>

    <script src="./bootstrap/js/bootstrap.bundle.min.js"></script>
    <script>
      // Sidebar toggle
      document.getElementById("toggleSidebar").addEventListener("click", function () {
        document.getElementById("sidebar").classList.toggle("collapsed");
      });

      // Load students and classes on page load
      document.addEventListener('DOMContentLoaded', function() {
        loadClasses();
        loadStudents();
      });

      // Load classes for filter
      function loadClasses() {
        fetch('get_classes.php')
          .then(response => response.json())
          .then(data => {
            const classFilter = document.getElementById('classFilter');
            if (data.success) {
              data.classes.forEach(cls => {
                const option = document.createElement('option');
                option.value = cls;
                option.textContent = cls;
                classFilter.appendChild(option);
              });
            }
          });
      }

      // Load students
      function loadStudents() {
        const loading = document.getElementById('loadingStudents');
        const table = document.getElementById('studentsTable');
        
        loading.style.display = 'block';
        table.style.display = 'none';

        fetch('get_students_for_management.php')
          .then(response => response.json())
          .then(data => {
            loading.style.display = 'none';
            table.style.display = 'block';

            const tbody = document.getElementById('studentsTableBody');
            tbody.innerHTML = '';

            if (data.success && data.students.length > 0) {
              data.students.forEach(student => {
                const row = `
                  <tr>
                    <td><strong>${student.student_id || 'Not Generated'}</strong></td>
                    <td>${student.full_name}</td>
                    <td>${student.class}</td>
                    <td>
                      <span class="password-badge">${student.lms_password || 'Not Set'}</span>
                      <button class="btn btn-sm btn-outline-success ms-2" onclick="generatePassword(${student.id})">
                        <i class="fa-solid fa-key"></i>
                      </button>
                    </td>
                    <td>
                      <button class="btn btn-sm btn-primary" onclick="manageStudent(${student.id})">
                        <i class="fa-solid fa-gear"></i> Manage
                      </button>
                      <button class="btn btn-sm btn-success" onclick="generateID(${student.id})">
                        <i class="fa-solid fa-id-card"></i> ID
                      </button>
                    </td>
                  </tr>
                `;
                tbody.innerHTML += row;
              });
            } else {
              tbody.innerHTML = '<tr><td colspan="5" class="text-center">No students found</td></tr>';
            }
          })
          .catch(error => {
            console.error('Error loading students:', error);
            loading.innerHTML = '<p>Error loading students</p>';
          });
      }

      // Generate student ID
      function generateID(studentId) {
        fetch('generate_student_id.php', {
          method: 'POST',
          headers: {'Content-Type': 'application/json'},
          body: JSON.stringify({student_id: studentId})
        })
        .then(response => response.json())
        .then(data => {
          if (data.success) {
            alert('Student ID generated successfully!');
            loadStudents();
          } else {
            alert('Error: ' + data.message);
          }
        });
      }

      // Generate LMS password
      function generatePassword(studentId) {
        fetch('generate_lms_password.php', {
          method: 'POST',
          headers: {'Content-Type': 'application/json'},
          body: JSON.stringify({student_id: studentId})
        })
        .then(response => response.json())
        .then(data => {
          if (data.success) {
            alert('LMS password generated successfully!');
            loadStudents();
          } else {
            alert('Error: ' + data.message);
          }
        });
      }

      // Generate IDs for all students
      function generateAllIDs() {
        if (confirm('Generate student IDs for all students?')) {
          fetch('generate_all_ids.php')
            .then(response => response.json())
            .then(data => {
              if (data.success) {
                alert('All student IDs generated successfully!');
                loadStudents();
              } else {
                alert('Error: ' + data.message);
              }
            });
        }
      }

      // Generate passwords for all students
      function generateAllPasswords() {
        if (confirm('Generate LMS passwords for all students?')) {
          fetch('generate_all_passwords.php')
            .then(response => response.json())
            .then(data => {
              if (data.success) {
                alert('All LMS passwords generated successfully!');
                loadStudents();
              } else {
                alert('Error: ' + data.message);
              }
            });
        }
      }

      // Print all IDs
      function printAllIDs() {
        window.open('print_student_ids.php', '_blank');
      }

      // Manage individual student
      function manageStudent(studentId) {
        // Implement individual student management
        alert('Managing student ID: ' + studentId);
      }
    </script>
  </body>
</html>