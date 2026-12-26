<?php 
    $host = "localhost";
    $user = "root";
    $dbpassword ="";
    $database = "assignment";

    $conn = mysqli_connect($host, $user, $dbpassword, $database);

    if(!$conn){
        die("connection error" . mysqli_connect_error());
    }//else{
    //     echo "<script>alert('Database connected');</script>";
    // }
// ?> 