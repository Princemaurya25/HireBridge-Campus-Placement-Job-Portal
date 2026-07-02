<?php
$pageTitle = "My Profile";
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/helpers.php';

requireRole('student');

$userId = $_SESSION['user_id'];
$error = '';
$success = '';

try {
    // Fetch current student profile
    $stmt = $pdo->prepare("SELECT * FROM students WHERE user_id = ?");
    $stmt->execute([$userId]);
    $student = $stmt->fetch();
    
    if (!$student) {
        throw new Exception("Student profile not found.");
    }
} catch (Exception $e) {
    die("Error loading profile: " . $e->getMessage());
}

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $firstName = trim($_POST['first_name'] ?? '');
    $lastName = trim($_POST['last_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $bio = trim($_POST['bio'] ?? '');
    $skills = trim($_POST['skills'] ?? '');
    $education = trim($_POST['education'] ?? '');
    $experience = trim($_POST['experience'] ?? '');
    $gradYear = filter_var($_POST['graduation_year'] ?? '', FILTER_VALIDATE_INT);
    $token = $_POST['csrf_token'] ?? '';
    
    // Validate inputs
    if (!validateCsrfToken($token)) {
        $error = "Security validation failed. Please submit again.";
    } elseif (empty($firstName) || empty($lastName)) {
        $error = "First name and last name are required.";
    } elseif ($gradYear === false || $gradYear < 2000 || $gradYear > 2100) {
        $error = "Please enter a valid graduation year.";
    } else {
        $resumePath = $student['resume_path'];
        
        // Handle Resume Upload
        if (isset($_FILES['resume']) && $_FILES['resume']['error'] !== UPLOAD_ERR_NO_FILE) {
            $file = $_FILES['resume'];
            $fileName = $file['name'];
            $fileTmpName = $file['tmp_name'];
            $fileSize = $file['size'];
            $fileError = $file['error'];
            
            // Validate extension
            $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
            $allowedExts = ['pdf', 'docx'];
            
            if (!in_array($fileExt, $allowedExts)) {
                $error = "Only PDF and DOCX files are allowed for resumes.";
            } elseif ($fileSize > 5242880) { // 5MB limit
                $error = "Resume size must be less than 5MB.";
            } elseif ($fileError !== UPLOAD_ERR_OK) {
                $error = "An error occurred during file upload. Error code: " . $fileError;
            } else {
                // Ensure unique name
                $newFileName = "resume_" . $student['id'] . "_" . time() . "." . $fileExt;
                $uploadDir = __DIR__ . '/../uploads/resumes/';
                
                if (!file_exists($uploadDir)) {
                    mkdir($uploadDir, 0777, true);
                }
                
                $destination = $uploadDir . $newFileName;
                
                if (move_uploaded_file($fileTmpName, $destination)) {
                    // Delete old resume file if exists
                    if (!empty($student['resume_path']) && file_exists(__DIR__ . '/../' . $student['resume_path'])) {
                        unlink(__DIR__ . '/../' . $student['resume_path']);
                    }
                    $resumePath = 'uploads/resumes/' . $newFileName;
                } else {
                    $error = "Failed to save the uploaded file. Please check folder permissions.";
                }
            }
        }
        
        // Save updates to DB if no error
        if (empty($error)) {
            try {
                $stmtUpdate = $pdo->prepare("
                    UPDATE students 
                    SET first_name = ?, last_name = ?, phone = ?, bio = ?, skills = ?, education = ?, experience = ?, graduation_year = ?, resume_path = ?
                    WHERE user_id = ?
                ");
                $stmtUpdate->execute([
                    $firstName, $lastName, $phone, $bio, $skills, $education, $experience, $gradYear, $resumePath, $userId
                ]);
                
                $success = "Profile updated successfully!";
                
                // Fetch fresh record
                $stmt->execute([$userId]);
                $student = $stmt->fetch();
            } catch (PDOException $e) {
                $error = "Database error updating profile: " . $e->getMessage();
            }
        }
    }
}
?>

<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <!-- Header Page info -->
    <div class="mb-8">
        <h1 class="text-2xl font-bold font-outfit text-slate-900">Manage Placement Profile</h1>
        <p class="text-sm text-slate-500 font-light mt-0.5">Keep your academic qualifications, skills, and resume updated for corporate hiring managers.</p>
    </div>
    
    <div class="bg-white rounded-3xl shadow-sm border border-slate-200/50 p-8">
        <!-- Error / Success Alert -->
        <?php if (!empty($error)): ?>
            <div class="p-4 mb-6 text-sm text-rose-800 bg-rose-50 border border-rose-100 rounded-xl flex items-center space-x-2">
                <i class="fa-solid fa-triangle-exclamation text-rose-500"></i>
                <span><?php echo sanitize($error); ?></span>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($success)): ?>
            <div class="p-4 mb-6 text-sm text-emerald-800 bg-emerald-50 border border-emerald-100 rounded-xl flex items-center space-x-2">
                <i class="fa-solid fa-circle-check text-emerald-500"></i>
                <span><?php echo sanitize($success); ?></span>
            </div>
        <?php endif; ?>
        
        <form action="/student/profile.php" method="POST" enctype="multipart/form-data" class="space-y-6" id="profileForm">
            <?php csrfInput(); ?>
            
            <h3 class="text-base font-bold text-slate-800 border-b border-slate-100 pb-2">1. Personal Information</h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="first_name" class="block text-xs font-bold text-slate-600 uppercase mb-1">First Name *</label>
                    <input type="text" name="first_name" id="first_name" required value="<?php echo sanitize($student['first_name']); ?>"
                        class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm focus:border-indigo-500 focus:outline-none transition-all">
                </div>
                <div>
                    <label for="last_name" class="block text-xs font-bold text-slate-600 uppercase mb-1">Last Name *</label>
                    <input type="text" name="last_name" id="last_name" required value="<?php echo sanitize($student['last_name']); ?>"
                        class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm focus:border-indigo-500 focus:outline-none transition-all">
                </div>
            </div>
            
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="phone" class="block text-xs font-bold text-slate-600 uppercase mb-1">Contact Phone</label>
                    <input type="text" name="phone" id="phone" value="<?php echo sanitize($student['phone']); ?>"
                        class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm focus:border-indigo-500 focus:outline-none transition-all" placeholder="555-0100">
                </div>
                <div>
                    <label for="graduation_year" class="block text-xs font-bold text-slate-600 uppercase mb-1">Graduation Year *</label>
                    <input type="number" name="graduation_year" id="graduation_year" required min="2000" max="2100" value="<?php echo sanitize($student['graduation_year'] ?? date('Y')); ?>"
                        class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm focus:border-indigo-500 focus:outline-none transition-all">
                </div>
            </div>
            
            <div>
                <label for="bio" class="block text-xs font-bold text-slate-600 uppercase mb-1">Professional Bio</label>
                <textarea name="bio" id="bio" rows="3" class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm focus:border-indigo-500 focus:outline-none transition-all"
                    placeholder="Brief description about yourself, career aspirations..."><?php echo sanitize($student['bio']); ?></textarea>
            </div>
            
            <h3 class="text-base font-bold text-slate-800 border-b border-slate-100 pb-2 mt-8">2. Academic & Skills Profile</h3>
            <div>
                <label for="education" class="block text-xs font-bold text-slate-600 uppercase mb-1">Education Details</label>
                <input type="text" name="education" id="education" value="<?php echo sanitize($student['education']); ?>"
                    class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm focus:border-indigo-500 focus:outline-none transition-all" 
                    placeholder="B.Tech Computer Science, GPA: 3.8 / University of Technology">
            </div>
            
            <div>
                <label for="experience" class="block text-xs font-bold text-slate-600 uppercase mb-1">Internship/Work Experience</label>
                <textarea name="experience" id="experience" rows="3" class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm focus:border-indigo-500 focus:outline-none transition-all"
                    placeholder="Describe internships, student jobs, project roles..."><?php echo sanitize($student['experience']); ?></textarea>
            </div>
            
            <div>
                <label for="skills" class="block text-xs font-bold text-slate-600 uppercase mb-1">Technical Skills (Comma-separated)</label>
                <input type="text" name="skills" id="skills" value="<?php echo sanitize($student['skills']); ?>"
                    class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm focus:border-indigo-500 focus:outline-none transition-all" 
                    placeholder="PHP, Java, JavaScript, MySQL, Git, Tailwind CSS">
                <small class="text-slate-400 block mt-1">Separate skills with commas (e.g. HTML5, CSS3, JavaScript)</small>
            </div>
            
            <h3 class="text-base font-bold text-slate-800 border-b border-slate-100 pb-2 mt-8">3. Placement Resume</h3>
            <div class="bg-slate-50 p-5 rounded-2xl border border-slate-200/60">
                <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center space-y-4 sm:space-y-0">
                    <div>
                        <span class="block text-xs font-bold text-slate-700">Upload Professional Resume (PDF or DOCX)</span>
                        <span class="text-[11px] text-slate-400 font-light mt-0.5 block">File must be less than 5MB. Adding a resume is mandatory to apply for jobs.</span>
                    </div>
                    <div>
                        <input type="file" name="resume" id="resume" accept=".pdf,.docx" class="hidden">
                        <button type="button" onclick="document.getElementById('resume').click();" 
                            class="px-4 py-2 bg-indigo-50 border border-indigo-200 hover:bg-indigo-100 text-indigo-700 text-xs font-bold rounded-xl transition-all flex items-center space-x-1.5 shadow-sm">
                            <i class="fa-solid fa-cloud-arrow-up"></i>
                            <span id="upload-btn-text">Choose Resume File</span>
                        </button>
                    </div>
                </div>
                
                <!-- Display active resume status -->
                <?php if (!empty($student['resume_path'])): ?>
                    <div class="mt-4 p-3 bg-white rounded-xl border border-slate-100 flex justify-between items-center text-xs">
                        <div class="flex items-center space-x-2">
                            <i class="fa-solid fa-file-pdf text-rose-500 text-lg"></i>
                            <div>
                                <span class="font-bold text-slate-700 block">Current Resume</span>
                                <span class="text-[10px] text-slate-400 font-light">Saved at `/<?php echo sanitize($student['resume_path']); ?>`</span>
                            </div>
                        </div>
                        <a href="/<?php echo sanitize($student['resume_path']); ?>" target="_blank" class="px-3 py-1 bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold rounded-lg">
                            Download / View File
                        </a>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Action Buttons -->
            <div class="flex justify-end pt-4 border-t border-slate-100 space-x-3">
                <a href="/student/dashboard.php" class="px-5 py-2.5 bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 text-sm font-semibold rounded-xl transition-all">Cancel</a>
                <button type="submit" class="px-6 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold rounded-xl shadow-md hover:shadow-indigo-500/20 transition-all">
                    Save Changes
                </button>
            </div>
        </form>
    </div>
</div>

<script>
$(document).ready(function() {
    // Show selected filename
    $('#resume').on('change', function() {
        const file = this.files[0];
        if (file) {
            $('#upload-btn-text').text(file.name);
        }
    });

    // Form size and format check client-side
    $('#profileForm').on('submit', function(e) {
        const fileInput = $('#resume')[0];
        if (fileInput.files.length > 0) {
            const file = fileInput.files[0];
            const ext = file.name.split('.').pop().toLowerCase();
            if (ext !== 'pdf' && ext !== 'docx') {
                alert('Only PDF and DOCX resume uploads are allowed.');
                e.preventDefault();
                return false;
            }
            if (file.size > 5242880) { // 5MB
                alert('The file size must be less than 5MB.');
                e.preventDefault();
                return false;
            }
        }
    });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
