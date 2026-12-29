<?php

if (!defined('NGCMS')) die('Galaxy in danger');

function boxers_photo_path($type)
{
    global $config;

    $value = pluginGetVariable('boxers', 'photos.' . $type);
    if ($value === null || $value === '') {
        $value = rtrim($config['images_' . $type], '/\\') . '/photos';
    }

    return rtrim($value, '/\\') . '/';
}

function boxers_prepare_photo_directory($directory)
{
    if (!is_dir($directory) && !@mkdir($directory, 0755, true) && !is_dir($directory)) {
        return false;
    }
    return is_writable($directory);
}

function boxers_uploaded_photo()
{
    global $lang;

    $file = $_FILES['photofile'] ?? null;
    if (!$file || (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE && empty($file['name']))) {
        return $_POST['photo'] ?? '';
    }
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        msgSticker($lang['boxers:photo_upload_failed'], 'error');
        return false;
    }

    $image = @getimagesize($file['tmp_name']);
    $types = array(IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_GIF => 'gif', IMAGETYPE_WEBP => 'webp');
    if (!$image || !isset($types[$image[2]])) {
        msgSticker($lang['boxers:photo_invalid'], 'error');
        return false;
    }

    $directory = boxers_photo_path('dir');
    if (!boxers_prepare_photo_directory($directory)) {
        msgSticker($lang['boxers:photo_directory_failed'], 'error');
        return false;
    }

    $name = 'boxer-' . bin2hex(random_bytes(16)) . '.' . $types[$image[2]];
    if (!move_uploaded_file($file['tmp_name'], $directory . $name)) {
        msgSticker($lang['boxers:photo_upload_failed'], 'error');
        return false;
    }
    return $name;
}
