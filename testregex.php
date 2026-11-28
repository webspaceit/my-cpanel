<?php
$line = "::1 - - [12/Sep/2026:13:22:32 +0600] \"GET /oop-rms/receipt.php?id=28&lang=en HTTP/1.1\" 200 14399";

// Test the full pattern
$full = "/^[\S:]+ - - \[([^]]+)\] \"([A-Z]+) (\S+)\" ([0-9]{3})/";
echo "Full pattern: $full\n";
$result = preg_match($full, $line, $m);
echo "Result: $result\n";
if ($result) {
    echo "Matches: ";
    print_r($m);
} else {
    echo "No match\n";
}

// Try with exact spacing
$full2 = "/^[\S:]+ - - \[([^]]+)\] \"([A-Z]+) (\S+)\" ([0-9]{3})/";
echo "\nFull pattern 2: $full2\n";
$result2 = preg_match($full2, $line, $m);
echo "Result: $result2\n";
if ($result2) {
    echo "Matches: ";
    print_r($m);
} else {
    echo "No match\n";
}