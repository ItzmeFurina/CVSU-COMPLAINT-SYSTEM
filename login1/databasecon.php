<?php
$host="localhost";
$user="root";
$password="";
$database="complaint_system";


$conn=mysqli_connect($host,$user,$password,$database);

if($conn){
    echo " ";
}
else{
  echo "failed to connect".mysqli_connect_error();
}


?>
