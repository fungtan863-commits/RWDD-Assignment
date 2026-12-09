<?php 
    session_start();
    include 'dbconn.php'; 
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
</head>
<body>
    <h2>Login Page</h2>
    <form action="#" method="post">
        Email : <input type="email" name="txtEmail" > <br>
        Password : <input type="password" name="txtPassword" > <br>
        <input type="submit" value="Login" name="loginBtn">
    </form>

    <?php
        if(isset($_POST['loginBtn'])){
            $email = $_POST['txtEmail'];
            $_password = $_POST['txtPassword'];

            $query = "SELECT * FROM assignment WHERE email=$email AND password='$password'";
            $results = mysqli_query($conn,$query);

            if(mysqli_num_rows($results) > 0 ){
                echo "Login successful";
                $row = mysqli_fetch_assoc($results);
                $_SESSION['email'] = $row['email'];
                $_SESSION['userid'] = $row['user_id'];
                $_SESSION['name'] = $row['first_name'] . " " . $row['last_name'];
                $_SESSION['role'] = $row['role']

                header("Location: index.php");
            }else{
                echo "Invalid Email or Password!";
            }


        }
        mysqli_close($_conn);
    ?>

</body>
</html>