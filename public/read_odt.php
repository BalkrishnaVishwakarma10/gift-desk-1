<?php
// Script to read ODT and DOCX files by unzipping them and reading XML files.
header('Content-Type: text/plain; charset=utf-8');

function readZipFile($filePath, $xmlName) {
    if (!file_exists($filePath)) {
        return "File not found: $filePath\n";
    }
    
    $zip = new ZipArchive;
    if ($zip->open($filePath) === TRUE) {
        $xmlContent = $zip->getFromName($xmlName);
        $zip->close();
        if ($xmlContent === false) {
            return "Could not read $xmlName from $filePath\n";
        }
        return $xmlContent;
    } else {
        return "Failed to open zip: $filePath\n";
    }
}

function cleanXmlText($xmlContent) {
    // Basic XML tag stripping with formatting preservation
    $xml = new SimpleXMLElement($xmlContent);
    // Register namespaces if necessary, but strip_tags is simpler for quick view
    $text = strip_tags($xmlContent, '<w:p><w:t><w:tab><w:br><office:text><text:p><text:span><table:table><table:table-row><table:table-cell>');
    
    // Let's do some regex cleanups
    // Convert table cells to tabs and rows to newlines
    $text = preg_replace('/<table:table-cell[^>]*>/', "\t", $text);
    $text = preg_replace('/<\/table:table-cell>/', "", $text);
    $text = preg_replace('/<table:table-row[^>]*>/', "", $text);
    $text = preg_replace('/<\/table:table-row>/', "\n", $text);
    
    // Word table cells
    $text = preg_replace('/<w:tc[^>]*>/', "\t", $text);
    $text = preg_replace('/<\/w:tc>/', "", $text);
    $text = preg_replace('/<w:tr[^>]*>/', "", $text);
    $text = preg_replace('/<\/w:tr>/', "\n", $text);
    
    $text = strip_tags($text);
    $text = preg_replace("/[ \t\t]+/", " ", $text); // merge multiple spaces/tabs
    $text = preg_replace("/\n\s*\n+/", "\n", $text); // merge empty lines
    return $text;
}

echo "=== READING ODT ===\n";
$odtPath = "C:\\Users\\Dell Inspiron\\Downloads\\Blue Dart\\Bluedart Rate.odt";
$odtXml = readZipFile($odtPath, 'content.xml');
if (strlen($odtXml) > 100) {
    echo "Successfully read content.xml (" . strlen($odtXml) . " bytes)\n";
    echo "--- CLEANED TEXT ---\n";
    echo cleanXmlText($odtXml);
} else {
    echo "ODT Read Error: " . $odtXml . "\n";
}

echo "\n\n=== READING DOCX ===\n";
$docxPath = "C:\\Users\\Dell Inspiron\\Downloads\\Blue Dart\\BlueDart_APIGEE_V1.8 (1).docx";
$docxXml = readZipFile($docxPath, 'word/document.xml');
if (strlen($docxXml) > 100) {
    echo "Successfully read word/document.xml (" . strlen($docxXml) . " bytes)\n";
    echo "--- CLEANED TEXT (Preview first 2000 chars) ---\n";
    $cleanedDocx = cleanXmlText($docxXml);
    echo substr($cleanedDocx, 0, 2000) . "\n...";
} else {
    echo "DOCX Read Error: " . $docxXml . "\n";
}
