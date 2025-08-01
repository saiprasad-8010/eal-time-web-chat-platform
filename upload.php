<?php
// upload.php
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (!empty($_FILES)) {
    if (is_uploaded_file($_FILES['uploadFile']['tmp_name'])) {
        $ext = strtolower(pathinfo($_FILES['uploadFile']['name'], PATHINFO_EXTENSION));
        $allow_ext = array('jpg', 'png', 'pdf');

        if (in_array($ext, $allow_ext)) {
            $source_path = $_FILES['uploadFile']['tmp_name'];
            $target_path = 'upload/' . basename($_FILES['uploadFile']['name']);

            if (move_uploaded_file($source_path, $target_path)) {
                if ($ext === 'pdf') {
                    // Show a link or icon to open/download the PDF
                    // echo '<p><a href="' . $target_path . '" target="_blank">📄 View Uploaded PDFss</a></p><br />';
                    // echo '<p><a href="' . $target_path . '" target="_blank">📄 <span style="font-size:16px; font-family:Arial, sans-serif; font-weight:bold;">DOWNLOAD PDF</span></a></p><br />';
                    //  echo '<p contenteditable="false"><a href="' . $target_path . '" target="_blank" download style="text-decoration: none; font-size: 16px; font-family: Arial, sans-serif; font-weight: bold;">📄 123DOWNLOAD PDF</a></p><br />';
                    $filename = basename($_FILES['uploadFile']['name']);
echo '<p contenteditable="false"><a href="' . $target_path . '" target="_blank" download style="text-decoration: none; font-size: 16px; font-family: Arial, sans-serif; font-weight: bold;">📄 ' . htmlspecialchars($filename) . '</a></p>';

                    } else {
                    // Show the image as before
                    echo '<p><img src="' . $target_path . '" class="img-thumbnail" width="200" height="160" /></p><br />';
                }
            }
        } else {
            echo '<p>Invalid file type. Only JPG, PNG, and PDF allowed.</p>';
        }
    }
}
?>