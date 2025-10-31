<?php
// Create vendor directory if it doesn't exist
$vendorDir = __DIR__ . '/forms/vendor/tecnickcom/tcpdf';
if (!file_exists($vendorDir)) {
    mkdir($vendorDir, 0777, true);
}

// Download TCPDF
$zipUrl = 'https://github.com/tecnickcom/TCPDF/archive/refs/heads/main.zip';
$zipFile = __DIR__ . '/tcpdf.zip';

// Download the file
file_put_contents($zipFile, file_get_contents($zipUrl));

// Extract the ZIP file
$zip = new ZipArchive;
if ($zip->open($zipFile) === TRUE) {
    $zip->extractTo(__DIR__);
    $zip->close();
    
    // Move files to the correct location
    $sourceDir = __DIR__ . '/TCPDF-main';
    $files = scandir($sourceDir);
    foreach ($files as $file) {
        if ($file != '.' && $file != '..') {
            rename($sourceDir . '/' . $file, $vendorDir . '/' . $file);
        }
    }
    
    // Clean up
    rmdir($sourceDir);
    unlink($zipFile);
    
    echo "TCPDF has been successfully installed!";
} else {
    echo "Failed to extract TCPDF";
} 