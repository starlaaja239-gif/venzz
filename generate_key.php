<?php
header("Content-Type: text/plain");

$key = "KZ-" . strtoupper(bin2hex(random_bytes(16)));

echo $key;