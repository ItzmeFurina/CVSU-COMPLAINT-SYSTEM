
<?php

session_start();
session_unset();   // Alisin lahat ng session data
session_destroy(); // Patayin session

header("Location: login.php"); // Balik sa login page
exit();


?>