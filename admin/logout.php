<?php
session_start();
session_unset();
session_destroy();

// Correct redirect from admin folder
header("Location: ../public/login.php");
exit;