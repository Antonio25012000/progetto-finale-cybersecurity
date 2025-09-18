<?php
    $data = $_GET;
    file_put_contents("log.txt", date("Y-m-d H:i:s") . " - " . json_encode($data) . "\n", FILE_APPEND);
?>