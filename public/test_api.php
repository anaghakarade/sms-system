<?php

$apiKey = "88527789-0014-11f1-a6b2-0200cd936042"; 
$mobile = "7031107235";

$url = "https://2factor.in/API/V1/$apiKey/SMS/$mobile/AUTOGEN/OTP1";

$response = file_get_contents($url);

if ($response === FALSE) {
    die("API Request Failed");
}

echo $response;

?>