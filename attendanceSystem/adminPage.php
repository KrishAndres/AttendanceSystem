<?php
session_start();
require_once 'Admin.php';
require_once 'Student.php';
require_once 'Database.php';

// Check if user is logged in and is an admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$admin = new Admin();
$student = new Student();

$message = '';
$allCourses = $admin->getAllCourses();
$allStudents = $student->getAllStudents();
$attendanceRecords = [];

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_course'])) {
        $course_name = $_POST['course_name'];
        $year_level = $_POST['year_level'];
        if ($admin->addCourse($course_name, $year_level)) {
            $message = " Course added successfully.";
            $allCourses = $admin->getAllCourses(); 
        } else {
            $message = " Failed to add course. It may already exist.";
        }
    } elseif (isset($_POST['check_attendance'])) {
        $selected_course_id = $_POST['course_id'];
        $selected_year_level = $_POST['year_level'];
        $attendanceRecords = $admin->getAttendanceByCourseAndYear($selected_course_id, $selected_year_level);
        if (empty($attendanceRecords)) {
            $message = "ℹ No attendance records found for the selected criteria.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Dashboard</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gradient-to-r from-blue-500 via-purple-500 to-pink-500 min-h-screen">

  <!-- Navbar -->
  <nav class="bg-white shadow-md px-6 py-4 flex justify-between items-center">
    <h1 class="text-xl font-bold text-gray-800">
      <i class="fa-solid fa-user-gear text-blue-600 mr-2"></i> Admin Panel
    </h1>
    <div class="flex items-center space-x-4">
      <span class="text-gray-600">Welcome, <b><?php echo htmlspecialchars($_SESSION['user_name']); ?></b></span>
      <a href="logout.php" class="bg-red-500 hover:bg-red-600 text-white px-4 py-2 rounded-lg shadow">
        <i class="fa-solid fa-right-from-bracket"></i> Logout
      </a>
    </div>
  </nav>

  <div class="container mx-auto px-4 py-8">

    <!-- Message -->
    <?php if ($message): ?>
      <div class="bg-yellow-100 border border-yellow-400 text-yellow-700 px-4 py-3 rounded mb-6" role="alert">
        <span class="block sm:inline"><?php echo $message; ?></span>
      </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">

      <!-- Add Course Section -->
      <div class="bg-white rounded-2xl shadow-xl p-6">
        <h2 class="text-2xl font-bold text-gray-800 mb-4 flex items-center">
          <i class="fa-solid fa-book-open text-blue-500 mr-2"></i> Add New Course
        </h2>
        <form action="adminPage.php" method="POST" class="space-y-5">
          <div>
            <label for="course_name" class="block text-gray-700 font-semibold mb-2">Course Name</label>
            <input type="text" id="course_name" name="course_name" 
              class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-blue-400 focus:outline-none" required>
          </div>
          <div>
            <label for="year_level" class="block text-gray-700 font-semibold mb-2">Year Level</label>
            <input type="number" id="year_level" name="year_level" 
              class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-blue-400 focus:outline-none" required>
          </div>
          <button type="submit" name="add_course" 
            class="w-full bg-blue-500 hover:bg-blue-600 text-white font-bold py-2 px-4 rounded-lg shadow">
            <i class="fa-solid fa-plus mr-2"></i> Add Course
          </button>
        </form>
      </div>

      <!-- Check Attendance Section -->
      <div class="bg-white rounded-2xl shadow-xl p-6">
        <h2 class="text-2xl font-bold text-gray-800 mb-4 flex items-center">
          <i class="fa-solid fa-clipboard-list text-purple-500 mr-2"></i> Check Attendance
        </h2>
        <form action="adminPage.php" method="POST" class="space-y-5">
          <div>
            <label for="course_id" class="block text-gray-700 font-semibold mb-2">Select Course</label>
            <select id="course_id" name="course_id" 
              class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-blue-400 focus:outline-none" required>
              <option value="">-- Select Course --</option>
              <?php foreach ($allCourses as $course): ?>
                <option value="<?php echo htmlspecialchars($course['id']); ?>">
                  <?php echo htmlspecialchars($course['name']); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label for="year_level" class="block text-gray-700 font-semibold mb-2">Select Year Level</label>
            <input type="number" id="year_level" name="year_level" 
              class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-blue-400 focus:outline-none" required>
          </div>
          <button type="submit" name="check_attendance" 
            class="w-full bg-purple-500 hover:bg-purple-600 text-white font-bold py-2 px-4 rounded-lg shadow">
            <i class="fa-solid fa-search mr-2"></i> View Attendance
          </button>
        </form>
      </div>

    </div>

    <!-- Attendance Records Table -->
    <?php if (!empty($attendanceRecords)): ?>
    <div class="bg-white rounded-2xl shadow-xl p-6 mt-8">
      <h2 class="text-2xl font-bold text-gray-800 mb-4 flex items-center">
        <i class="fa-solid fa-table-list text-green-500 mr-2"></i> Attendance Records
      </h2>
      <div class="overflow-x-auto">
        <table class="min-w-full border border-gray-200 rounded-lg overflow-hidden text-sm">
          <thead class="bg-gray-100 text-gray-600">
            <tr>
              <th class="py-2 px-4 text-left">Student Name</th>
              <th class="py-2 px-4 text-left">Student ID</th>
              <th class="py-2 px-4 text-left">Date</th>
              <th class="py-2 px-4 text-left">Time</th>
              <th class="py-2 px-4 text-left">Status</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($attendanceRecords as $record): ?>
              <tr class="hover:bg-gray-50">
                <td class="py-2 px-4 border-t"><?php echo htmlspecialchars($record['name']); ?></td>
                <td class="py-2 px-4 border-t"><?php echo htmlspecialchars($record['student_id']); ?></td>
                <td class="py-2 px-4 border-t"><?php echo htmlspecialchars($record['date']); ?></td>
                <td class="py-2 px-4 border-t"><?php echo htmlspecialchars($record['time']); ?></td>
                <td class="py-2 px-4 border-t font-bold <?php echo $record['is_late'] ? 'text-red-500' : 'text-green-500'; ?>">
                  <?php echo $record['is_late'] ? 'Late' : 'Present'; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
    <?php endif; ?>

  </div>

</body>
</html>
