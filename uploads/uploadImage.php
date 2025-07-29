<?php
$response = ['status' => 'error'];

if (!empty($_FILES['uploadFile']['name'])) {
    $upload_dir = 'upload/';
    $filename = time() . '_' . basename($_FILES['uploadFile']['name']);
    $target_path = $upload_dir . $filename;

    if (move_uploaded_file($_FILES['uploadFile']['tmp_name'], $target_path)) {
        $response = [
            'status' => 'success',
            'file_url' => $target_path
        ];
    } else {
        $response['message'] = 'File move failed';
    }
}

header('Content-Type: application/json');
echo json_encode($response);
