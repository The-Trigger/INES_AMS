<?php
class SecureFileUpload {
    private $allowedTypes = [];
    private $maxFileSize = 5242880;
    private $uploadDir = '';
    private $errors = [];

    public function __construct($uploadDir = '../uploads/', $maxFileSize = 5242880) {
        $this->uploadDir = rtrim($uploadDir, '/') . '/';
        $this->maxFileSize = $maxFileSize;
        if (!is_dir($this->uploadDir)) mkdir($this->uploadDir, 0755, true);
    }

    public function setAllowedTypes($types) { $this->allowedTypes = $types; return $this; }
    public function setMaxFileSize($size) { $this->maxFileSize = $size; return $this; }

    public function uploadFile($file, $subDir = '') {
        $this->errors = [];
        if (!isset($file['tmp_name']) || $file['error'] !== UPLOAD_ERR_OK) {
            $this->errors[] = 'No file uploaded or upload error';
            return false;
        }
        if (!$this->validateFile($file)) return false;
        $filename = $this->generateSecureFilename($file['name']);
        if ($subDir && !is_dir($this->uploadDir . $subDir)) mkdir($this->uploadDir . $subDir, 0755, true);
        $dest = $this->uploadDir . $subDir . $filename;
        if (move_uploaded_file($file['tmp_name'], $dest)) {
            chmod($dest, 0644);
            return ['success' => true, 'filename' => $filename, 'filepath' => $subDir . $filename, 'size' => $file['size'], 'type' => $file['type']];
        }
        $this->errors[] = 'Failed to move uploaded file';
        return false;
    }

    public function uploadMultipleFiles($files, $subDir = '') {
        $results = [];
        if (!isset($files['tmp_name']) || !is_array($files['tmp_name'])) return $results;
        foreach ($files['tmp_name'] as $i => $tmp) {
            if ($files['error'][$i] === UPLOAD_ERR_OK) {
                $single = ['name'=>$files['name'][$i],'type'=>$files['type'][$i],'tmp_name'=>$tmp,'error'=>$files['error'][$i],'size'=>$files['size'][$i]];
                $results[] = $this->uploadFile($single, $subDir);
            }
        }
        return $results;
    }

    private function validateFile($file) {
        if ($file['size'] > $this->maxFileSize) { $this->errors[] = 'File too large'; return false; }
        if (!empty($this->allowedTypes)) {
            $mime = $this->getFileType($file['tmp_name']);
            if (!in_array($mime, $this->allowedTypes)) { $this->errors[] = 'Type not allowed'; return false; }
        }
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $danger = ['php','phtml','php3','php4','php5','phar','pl','py','jsp','asp','sh','cgi'];
        if (in_array($ext, $danger)) { $this->errors[] = 'Dangerous extension'; return false; }
        $content = @file_get_contents($file['tmp_name']);
        if ($content !== false && preg_match('/<\?php|<script|javascript:|vbscript:/i', $content)) { $this->errors[]='Malicious content'; return false; }
        return true;
    }

    private function generateSecureFilename($original) {
        $ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));
        $base = preg_replace('/[^a-zA-Z0-9_-]/', '', pathinfo($original, PATHINFO_FILENAME));
        $base = substr($base, 0, 50);
        return uniqid() . '_' . $base . '.' . $ext;
    }

    private function getFileType($path) {
        if (function_exists('finfo_open')) { $fi = finfo_open(FILEINFO_MIME_TYPE); $mt = finfo_file($fi, $path); finfo_close($fi); return $mt; }
        return mime_content_type($path);
    }

    public function getErrors() { return $this->errors; }
}

function secureUpload($file, $type = 'general', $subDir = '') {
    $u = new SecureFileUpload();
    switch ($type) {
        case 'image': $u->setAllowedTypes(['image/jpeg','image/png','image/gif','image/webp'])->setMaxFileSize(5*1024*1024); break;
        case 'document': $u->setAllowedTypes(['application/pdf','application/msword','application/vnd.openxmlformats-officedocument.wordprocessingml.document'])->setMaxFileSize(10*1024*1024); break;
        case 'video': $u->setAllowedTypes(['video/mp4','video/avi','video/quicktime'])->setMaxFileSize(50*1024*1024); break;
        default: $u->setAllowedTypes(['image/jpeg','image/png','image/gif','application/pdf'])->setMaxFileSize(5*1024*1024);
    }
    return $u->uploadFile($file, $subDir);
}

function secureUploadMultiple($files, $type = 'general', $subDir = '') {
    $u = new SecureFileUpload();
    switch ($type) {
        case 'image': $u->setAllowedTypes(['image/jpeg','image/png','image/gif','image/webp'])->setMaxFileSize(5*1024*1024); break;
        case 'document': $u->setAllowedTypes(['application/pdf','application/msword','application/vnd.openxmlformats-officedocument.wordprocessingml.document'])->setMaxFileSize(10*1024*1024); break;
        case 'video': $u->setAllowedTypes(['video/mp4','video/avi','video/quicktime'])->setMaxFileSize(50*1024*1024); break;
        default: $u->setAllowedTypes(['image/jpeg','image/png','image/gif','application/pdf'])->setMaxFileSize(5*1024*1024);
    }
    return $u->uploadMultipleFiles($files, $subDir);
}

function handleFileUpload($fieldName, $subDir = '', $type = 'document') {
    if (!isset($_FILES[$fieldName])) {
        return ['success' => false, 'error' => 'No file uploaded'];
    }

    $file = $_FILES[$fieldName];
    $u = new SecureFileUpload();

    switch ($type) {
        case 'image':
            $u->setAllowedTypes(['image/jpeg','image/png','image/gif','image/webp'])->setMaxFileSize(5*1024*1024);
            break;
        case 'document':
            $u->setAllowedTypes(['application/pdf','application/msword','application/vnd.openxmlformats-officedocument.wordprocessingml.document','application/vnd.ms-excel','application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'])->setMaxFileSize(10*1024*1024);
            break;
        case 'video':
            $u->setAllowedTypes(['video/mp4','video/avi','video/quicktime'])->setMaxFileSize(50*1024*1024);
            break;
        default:
            $u->setAllowedTypes(['image/jpeg','image/png','image/gif','application/pdf'])->setMaxFileSize(5*1024*1024);
    }

    $result = $u->uploadFile($file, $subDir);
    if ($result === false) {
        return ['success' => false, 'error' => implode(', ', $u->getErrors())];
    }

    return ['success' => true, 'path' => 'uploads/' . $result['filepath']];
}
?>


