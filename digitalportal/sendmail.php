<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Get POST data
$Name = $_POST["name"];
$Email = $_POST["email"];
$Reasons = $_POST['reason'];
$CustomReason = isset($_POST['custom-reason']) ? $_POST['custom-reason'] : "";
$Document = $_FILES["uploaded_files"];

// Database connection
$db_host = "localhost";
$db_user = "root";
$db_password = "";
$db_name = "digitalportal";

$conn = mysqli_connect($db_host, $db_user, $db_password, $db_name);
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// Upload settings
$baseUploadDir = __DIR__ . '/uploads/';
$allowedExtensions = ['jpg', 'png', 'pdf'];
$maxFileSize = 2 * 1024 * 1024; // 2MB
$filePaths = [];

// Use 'name' as folder name
$folderName = preg_replace('/[^a-zA-Z0-9_-]/', '_', $Name); // sanitize folder name
$targetFolder = $baseUploadDir . $folderName . '/';

if (!is_dir($targetFolder)) {
    mkdir($targetFolder, 0777, true);
}

// Process uploaded files
if (is_array($Document['name'])) {
    foreach ($Document['name'] as $key => $relativePath) {
        if ($Document['error'][$key] === 0) {
            $tmpPath = $Document['tmp_name'][$key];
            $fileSize = $Document['size'][$key];
            $fileExtension = strtolower(pathinfo($relativePath, PATHINFO_EXTENSION));
            $baseFileName = basename($relativePath);

            if (in_array($fileExtension, $allowedExtensions) && $fileSize <= $maxFileSize) {
                $finalPath = $targetFolder . $baseFileName;

                if (move_uploaded_file($tmpPath, $finalPath)) {
                    $filePaths[] = 'uploads/' . $folderName . '/' . $baseFileName;
                } else {
                    echo "Error uploading: $baseFileName<br>";
                }
            } else {
                echo "Invalid file type or size: $baseFileName<br>";
            }
        }
    }
}

// Save to DB
if (!empty($filePaths)) {
    $filePathsString = implode(", ", $filePaths);

    $sql = "INSERT INTO uploaddocuments (name, email, reason, custom_reason, documents) VALUES (?, ?, ?, ?, ?)";
    $stmt = mysqli_prepare($conn, $sql);

    if ($stmt === false) {
        die("Error preparing statement: " . mysqli_error($conn));
    }

    mysqli_stmt_bind_param($stmt, 'sssss', $Name, $Email, $Reasons, $CustomReason, $filePathsString);
    if (mysqli_stmt_execute($stmt)) {
        echo "<script>alert('Documents uploaded successfully!'); window.location.href = 'upload.html';</script>";
    } else {
        echo "Database error: " . mysqli_error($conn);
    }

    mysqli_stmt_close($stmt);
}

mysqli_close($conn);
?>
