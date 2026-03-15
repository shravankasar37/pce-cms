<?php
include 'db_connect.php';
session_start();

if (!isset($_SESSION['user_role']) || strtolower($_SESSION['user_role']) !== 'faculty') {
    die("UNAUTHORIZED_ACCESS");
}

$action = $_GET['action'] ?? '';

// --- 1. LOAD STUDENT LIST (FOR ATTENDANCE/MARKS) ---
if ($action == 'load_list') {
    $assign_id = intval($_POST['assign_id']);
    
    // Get assignment details (Class and Batch)
    $stmt = $conn->prepare("SELECT * FROM subject_assignments WHERE id = ?");
    $stmt->bind_param("i", $assign_id);
    $stmt->execute();
    $task = $stmt->get_result()->fetch_assoc();

    $class_div = $task['division']; // e.g., 'IT-A'
    $batch = $task['batch_id'];     // e.g., 'B1'

    // Fetch students enrolled in this specific Division and Batch
    // We link classes table to get the ID from the name 'IT-A'
    $query = "
        SELECT u.id, u.full_name, u.roll_no 
        FROM users u
        JOIN enrollments e ON u.id = e.student_id
        JOIN classes c ON e.class_id = c.id
        WHERE c.class_name = ? AND (e.batch_name = ? OR ? = 'ALL')
        ORDER BY u.roll_no ASC
    ";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("sss", $class_div, $batch, $batch);
    $stmt->execute();
    $students = $stmt->get_result();

    echo "<h1>/ REGISTER: {$task['subject_name']} ({$class_div} - {$batch})</h1>";
    echo "<form action='process_faculty.php?action=save_attendance' method='POST' class='admin-card'>";
    echo "<input type='hidden' name='assign_id' value='$assign_id'>";
    echo "<table class='neo-table'><tr><th>ROLL</th><th>NAME</th><th>PRESENT</th></tr>";
    
    while($s = $students->fetch_assoc()) {
        echo "<tr>
                <td>{$s['roll_no']}</td>
                <td>{$s['full_name']}</td>
                <td><input type='checkbox' name='attendance[{$s['id']}]' value='1' checked style='width:30px; height:30px;'></td>
              </tr>";
    }
    echo "</table>";
    echo "<button type='submit' class='neo-btn' style='background:var(--neo-green); width:100%; margin-top:20px;'>SUBMIT_ATTENDANCE_LOCKED</button>";
    echo "</form>";
}

// --- 2. SAVE ATTENDANCE ---
if ($action == 'save_attendance') {
    $assign_id = $_POST['assign_id'];
    $attendance_data = $_POST['attendance'] ?? []; // Array of student_ids who are present

    // Logic: In a real system, you'd insert into an 'attendance_logs' table here.
    // For now, we update the percentage in the main attendance table.
    foreach($attendance_data as $student_id => $val) {
        $conn->query("UPDATE attendance SET percentage = GREATEST(100, percentage + 1) WHERE student_id = $student_id");
    }

    header("Location: faculty_dashboard.php?status=attendance_saved");
    exit();
}

// --- 3. UPLOAD RESOURCE (E-LIBRARY) ---
if ($action == 'upload_resource') {
    $title = $_POST['doc_name'];
    $target_div = $_POST['target_div'];
    $filename = $_FILES['resource_file']['name'];
    $tempname = $_FILES['resource_file']['tmp_name'];
    $folder = "uploads/" . $filename;

    if (move_uploaded_file($tempname, $folder)) {
        $stmt = $conn->prepare("INSERT INTO resources (display_name, file_name, target_division) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $title, $filename, $target_div);
        $stmt->execute();
        header("Location: faculty_dashboard.php?status=upload_success");
    }
    exit();
}

// --- 4. LOAD MARKS LIST (THE GRADER VIEW) ---
if ($action == 'load_marks_list') {
    $assign_id = intval($_POST['assign_id']);
    
    // Get assignment details
    $task = $conn->query("SELECT * FROM subject_assignments WHERE id = $assign_id")->fetch_assoc();
    $class_div = $task['division'];
    $batch = $task['batch_id'];
    $sub_name = $task['subject_name'];

    // Fetch students in this batch
    $query = "
        SELECT u.id, u.full_name, u.roll_no, m.ut_marks, m.assign_marks 
        FROM users u
        JOIN enrollments e ON u.id = e.student_id
        JOIN classes c ON e.class_id = c.id
        LEFT JOIN marks m ON u.id = m.student_id AND m.subject_name = '$sub_name'
        WHERE c.class_name = ? AND (e.batch_name = ? OR ? = 'ALL')
        ORDER BY u.roll_no ASC
    ";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("sss", $class_div, $batch, $batch);
    $stmt->execute();
    $students = $stmt->get_result();

    echo "<h1>/ GRADER: $sub_name ($class_div)</h1>";
    echo "<form action='process_faculty.php?action=save_marks' method='POST' class='admin-card'>";
    echo "<input type='hidden' name='sub_name' value='$sub_name'>";
    echo "<table class='neo-table'><tr><th>ROLL</th><th>NAME</th><th>UT (20)</th><th>ASSN (10)</th></tr>";
    
    while($s = $students->fetch_assoc()) {
        echo "<tr>
                <td>{$s['roll_no']}</td>
                <td>{$s['full_name']}</td>
                <td><input type='number' name='ut[{$s['id']}]' value='{$s['ut_marks']}' class='neo-input' style='margin:0; width:80px;'></td>
                <td><input type='number' name='assign[{$s['id']}]' value='{$s['assign_marks']}' class='neo-input' style='margin:0; width:80px;'></td>
              </tr>";
    }
    echo "</table>";
    echo "<button type='submit' class='neo-btn' style='background:var(--neo-blue); color:white; width:100%; margin-top:20px;'>COMMIT_GRADES_TO_LEDGER</button>";
    echo "</form>";
}

// --- 5. SAVE MARKS ---
if ($action == 'save_marks') {
    $sub = $_POST['sub_name'];
    $ut_data = $_POST['ut'];
    $assign_data = $_POST['assign'];
    $faculty_id = $_SESSION['user_id'];

    foreach($ut_data as $student_id => $ut_val) {
        $assign_val = $assign_data[$student_id];
        
        // This query checks if record exists; if yes, updates. If no, inserts.
        $sql = "INSERT INTO marks (student_id, subject_name, ut_marks, assign_marks, faculty_id) 
                VALUES ($student_id, '$sub', $ut_val, $assign_val, $faculty_id)
                ON DUPLICATE KEY UPDATE ut_marks = $ut_val, assign_marks = $assign_val";
        $conn->query($sql);
    }

    header("Location: faculty_dashboard.php?status=marks_updated");
    exit();
}

// --- POST NEW ASSIGNMENT ---
if ($action == 'post_assignment') {
    $faculty_id = $_SESSION['user_id'];
    $assign_mapping_id = intval($_POST['assign_id']);
    $title = mysqli_real_escape_string($conn, $_POST['title']);
    $desc = mysqli_real_escape_string($conn, $_POST['desc']);

    // Get context (Div/Batch) from the mapping
    $mapping = $conn->query("SELECT * FROM subject_assignments WHERE id = $assign_mapping_id")->fetch_assoc();
    $sub_name = $mapping['subject_name'];
    $div = $mapping['division'];
    $batch = $mapping['batch_id'];

    $stmt = $conn->prepare("INSERT INTO assignments (faculty_id, subject_name, division, batch_id, title, description) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("isssss", $faculty_id, $sub_name, $div, $batch, $title, $desc);
    
    if ($stmt->execute()) {
        header("Location: faculty_dashboard.php?status=post_success");
    }
    exit();
}

// --- VIEW SUBMISSIONS (AJAX CALL) ---
if ($action == 'view_submissions') {
    $assign_id = intval($_GET['as_id']);
    
    $query = "SELECT s.*, u.full_name, u.admission_no 
              FROM assignment_submissions s 
              JOIN users u ON s.student_id = u.id 
              WHERE s.assignment_id = ?";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $assign_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        echo "<table class='neo-table'>
                <tr><th>STUDENT</th><th>ADM_NO</th><th>FILE</th><th>ACTION</th></tr>";
        while ($row = $result->fetch_assoc()) {
            echo "<tr>
                    <td>{$row['full_name']}</td>
                    <td>{$row['admission_no']}</td>
                    <td><a href='uploads/submissions/{$row['submission_file']}' target='_blank' style='color:var(--neo-blue); font-weight:bold;'>OPEN_DOC</a></td>
                    <td>
                        <a href='process_faculty.php?action=grade_sub&id={$row['id']}&status=Correct' class='neo-btn' style='background:var(--neo-green); font-size:0.6rem; padding:5px;'>CORRECT</a>
                        <a href='process_faculty.php?action=grade_sub&id={$row['id']}&status=Wrong' class='neo-btn' style='background:var(--neo-pink); font-size:0.6rem; padding:5px;'>WRONG</a>
                    </td>
                  </tr>";
        }
        echo "</table>";
    } else {
        echo "<p style='padding:20px;'>No submissions found for this assignment.</p>";
    }
    exit();
}

// --- GRADE SUBMISSION ---
if ($action == 'grade_sub') {
    $sub_id = intval($_GET['id']);
    $status = $_GET['status']; // 'Correct' or 'Wrong'

    $stmt = $conn->prepare("UPDATE assignment_submissions SET status = ? WHERE id = ?");
    $stmt->bind_param("si", $status, $sub_id);
    $stmt->execute();

    header("Location: faculty_dashboard.php?status=submission_graded");
    exit();
}