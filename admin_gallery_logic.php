<?php
include 'config/config.php';

// 1. HANDLE IMAGE DELETION
if (isset($_GET['delete_id'])) {
    $id = intval($_GET['delete_id']);
    
    // Fetch the file path to remove it from the folder physically
    $res = $conn->query("SELECT image_path FROM gallery WHERE id = $id");
    if ($res && $row = $res->fetch_assoc()) {
        // Only attempt to delete if the file actually exists on the server
        if (!empty($row['image_path']) && file_exists($row['image_path'])) { 
            unlink($row['image_path']); 
        }
        $conn->query("DELETE FROM gallery WHERE id = $id");
    }
    header("Location: admin_gallery.php?msg=deleted");
    exit();
}

// 2. HANDLE ADD AND EDIT (Save Image)
if (isset($_POST['save_image'])) {
    $title = mysqli_real_escape_string($conn, $_POST['title']);
    $category = mysqli_real_escape_string($conn, $_POST['category']);
    $edit_id = !empty($_POST['edit_id']) ? intval($_POST['edit_id']) : null;
    $sql = "";

    // Handle File Upload logic
    if (!empty($_FILES['image']['name'])) {
        // Ensure the directory exists
        $upload_dir = "assets/images/gallery/";
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }

        $filename = time() . "_" . preg_replace("/[^a-zA-Z0-9.]/", "_", basename($_FILES['image']['name']));
        $target_path = $upload_dir . $filename;

        if (move_uploaded_file($_FILES['image']['tmp_name'], $target_path)) {
            if ($edit_id) {
                // UPDATE: Remove old physical file before saving the new path
                $old_res = $conn->query("SELECT image_path FROM gallery WHERE id = $edit_id");
                if ($old = $old_res->fetch_assoc()) {
                    if (!empty($old['image_path']) && file_exists($old['image_path'])) {
                        unlink($old['image_path']); 
                    }
                }
                $sql = "UPDATE gallery SET image_path='$target_path', title='$title', category='$category' WHERE id=$edit_id";
            } else {
                // INSERT new record for the BCA project database
                $sql = "INSERT INTO gallery (image_path, title, category) VALUES ('$target_path', '$title', '$category')";
            }
        } else {
            die("Error: Failed to upload file. Check folder permissions.");
        }
    } else if ($edit_id) {
        // UPDATE text fields only if no new image was selected
        $sql = "UPDATE gallery SET title='$title', category='$category' WHERE id=$edit_id";
    }

    if (!empty($sql) && $conn->query($sql)) {
        header("Location: admin_gallery.php?success=1");
        exit();
    } else {
        echo "Database Error: " . $conn->error;
    }
}
?>