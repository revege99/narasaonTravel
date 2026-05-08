<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    echo "POST data received:\n";
    foreach ($_POST as $key => $value) {
        echo "$key: $value\n";
    }
} else {
    echo "No POST data\n";
}
?>