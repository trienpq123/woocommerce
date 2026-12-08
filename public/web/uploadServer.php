<?php

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PATCH, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: *');
function uploadImage($file, $folder)
{
    [$type, $data] = explode(';', $file);
    [, $data] = explode(',', $data);
    $file_data = base64_decode($data);

    $finfo = finfo_open();
    $file_mime_type = finfo_buffer($finfo, $file_data, FILEINFO_MIME_TYPE);

    if ($file_mime_type == 'image/jpeg' || $file_mime_type == 'image/jpg') {
        $file_type = 'jpg';
    } elseif ($file_mime_type == 'image/png') {
        $file_type = 'png';
    } elseif ($file_mime_type == 'image/gif') {
        $file_type = 'gif';
    } else {
        $file_type = 'other';
    }

    if (in_array($file_type, ['jpg', 'png', 'gif'])) {
        $file_name = uniqid().'.'.$file_type;
        $directoryName = __DIR__.'/'.$folder.'/';
        $thumbName = __DIR__.'/'.$folder.'/thumb/';
        $file_name_upload = $directoryName.$file_name;
        if (! is_dir($directoryName)) {
            mkdir($directoryName, 0755);
        }
        if (! is_dir($thumbName)) {
            mkdir($thumbName, 0755);
        }
        // var_dump($file_name_upload);
        file_put_contents($file_name_upload, $file_data);
        // compressImage($file_name_upload, $file_name_upload);
        make_thumb($file_name_upload, $thumbName.$file_name, 160, 160);

        return $file_name;
    } else {
        return false;
    }
}

function getExtension($str)
{
    $i = strrpos($str, '.');
    if (! $i) {
        return '';
    }
    $l = strlen($str) - $i;
    $ext = substr($str, $i + 1, $l);

    return $ext;
}

function make_thumb($img_name, $filename, $new_w, $new_h)
{
    $ext = getExtension($img_name);
    $ext = strtolower($ext);
    if (! strcmp('jpg', $ext) || ! strcmp('JPG', $ext) || ! strcmp('JPEG', $ext) || ! strcmp('jpeg', $ext)) {
        $src_img = imagecreatefromjpeg($img_name);
    }

    if (! strcmp('png', $ext) || ! strcmp('PNG', $ext)) {
        $src_img = imagecreatefrompng($img_name);
    }

    $old_x = imagesx($src_img);
    $old_y = imagesy($src_img);

    $ratio1 = $old_x / $new_w;
    $ratio2 = $old_y / $new_h;
    if ($ratio1 > $ratio2) {
        $thumb_w = $new_w;
        $thumb_h = $old_y / $ratio1;
    } else {
        $thumb_h = $new_h;
        $thumb_w = $old_x / $ratio2;
    }
    $dst_img = imagecreatetruecolor($thumb_w, $thumb_h);
    // imagealphablending( $dst_img, false );
    // imagesavealpha( $dst_img, true );
    imagecopyresampled($dst_img, $src_img, 0, 0, 0, 0, $thumb_w, $thumb_h, $old_x, $old_y);

    if (! strcmp('png', $ext)) {
        imagepng($dst_img, $filename);
    } else {
        imagejpeg($dst_img, $filename);
    }

    imagedestroy($dst_img);
    imagedestroy($src_img);
}

$type = $_POST['type'];
$result = [];
$result['status'] = false;
$result['content'] = '';
if (! empty($type)) {
    $folder = $_POST['folder'];
    $file = $_POST['file'];
    switch ($type) {
        case 'image':
            $image = uploadImage($file, $folder);
            if ($image) {
                $result['status'] = true;
                $result['content'] = $image;
            }
            break;

    }
}
header('Content-Type: application/json');
echo json_encode($result);
exit();
