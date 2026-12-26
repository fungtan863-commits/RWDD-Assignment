
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
    <style>
    </style>
    </head>
    <body>
        <h2>Filter role</h2>
        <form action="#" method="get">
            Country : <input type="text" name="role" >
            <input type="submit" value="Send Data" name="submitBtn">
            <input type="reset" value="Clear">
        </form>
            <?php
                include 'dbconn.php'; 
                if(isset($_GET['submitBtn'])){ 
                    $country = $_GET['role'];
                    $query = "SELECT * FROM user WHERE role ='$role'";       
                    $results = mysqli_query($conn, $query);
                    if(mysqli_num_rows($results) > 0){


                        // checks role is driver
                        if(mysqli_num_rows($role) == 'driver'){
                        echo "<br>" .mysqli_num_rows($results) . " records found <br><br>";
                        echo "<table border='1' cellpadding='5' cellspacing='3'>";
                        echo "<tr>";
                        echo "<th>User ID</th>";
                        echo "<th>First Name</th>";
                        echo "<th>Last Name</th>";
                        echo "<th>Email</th>";
                        echo "<th>Role</th>";
                        echo "<th>TP Number</th>";
                        echo "<th>Created at</th>";
                        echo "<th>Car Model</th>";
                        echo "<th>Plate Number</th>";
                        echo "<th colspan=2>Action</th>";
                        echo "</tr>";
                        while($row = mysqli_fetch_assoc($results)){
                            echo "<tr>";
                            echo "<td>" . $row['account_id'] . "</td>";
                            echo "<td>" . $row['first_name'] . "</td>";
                            echo "<td>" . $row['last_name']  . "</td>";
                            echo "<td>" . $row['email']     . "</td>";
                            echo "<td>" . $row['password']    . "</td>";
                            echo "<td>" . $row['role']   . "</td>";
                            echo "<td>" . $row['tp_number']   . "</td>";
                            echo "<td>" . $row['created_at']   . "</td>";
                            echo "<td>" . $row['car_model']   . "</td>";
                            echo "<td>" . $row['plate_number']   . "</td>";
                        }else{ 


                            // role is admin verifier or student
                            echo "<br>" .mysqli_num_rows($results) . " records found <br><br>";
                            echo "<table border='1' cellpadding='5' cellspacing='3'>";
                            echo "<tr>";
                            echo "<th>User ID</th>";
                            echo "<th>First Name</th>";
                            echo "<th>Last Name</th>";
                            echo "<th>Email</th>";
                            echo "<th>Role</th>";
                            echo "<th>TP Number</th>";
                            echo "<th>Green Points</th>"
                            echo "<th>Created at</th>";
                            echo "<th colspan=2>Action</th>";
                            echo "</tr>";
                            while($row = mysqli_fetch_assoc($results)){
                                echo "<tr>";
                                echo "<td>" . $row['user_id'] . "</td>";
                                echo "<td>" . $row['first_name'] . "</td>";
                                echo "<td>" . $row['last_name']  . "</td>";
                                echo "<td>" . $row['email']     . "</td>";
                                echo "<td>" . $row['password']    . "</td>";
                                echo "<td>" . $row['role']   . "</td>";
                                echo "<td>" . $row['tp_number']   . "</td>";
                                echo "<td>" . $row['green_points']   . "</td>";
                                echo "<td>" . $row['created_at']   . "</td>";
                            }
                        }
                        ?>
                            <td>
                                <form action="delete.php" method="post">
                                    <input type="hidden" name="txtID" 
                                            value="<?php echo $row['user_id'];  ?>">
                                    <input type="submit" value="Delete" name="deleteBtn">
                                </form>
                            </td>

                        <?php
                            echo "</tr>";
                        }
                        echo "</table>";
                    } else {
                        echo "<br>No records found";
                    }
                    mysqli_close($conn);
                }
            ?>
    
    </body>
    </html>