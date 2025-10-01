<?php
// Initialize the session
session_start();

// Check if the user is already logged in, if so redirect to the respective dashboard
if (isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true) {
    if ($_SESSION["role"] === 'admin') {
        // Correct path from client/ to admin/
        header("location: ../admin/index.php"); 
    } else {
        header("location: home.php");
    }
    exit;
}

require_once '../config/db.php'; 

$email = $password = "";
$email_err = $password_err = $login_err = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // 1. Check if email is empty
    if (empty(trim($_POST["email"]))) {
        $email_err = "Please enter email.";
    } else {
        $email = trim($_POST["email"]);
    }
    
    // 2. Check if password is empty
    if (empty(trim($_POST["password"]))) {
        $password_err = "Please enter your password.";
    } else {
        $password = trim($_POST["password"]);
    }

    // 3. Validate credentials
    if (empty($email_err) && empty($password_err)) {
        // Modified SQL: Only select the user ID and role, and use the user-supplied password directly in WHERE clause.
        // NOTE: This is less secure than using password_verify()
        $sql = "SELECT user_id, name, email, role FROM users WHERE email = ? AND password = ?"; 
        
        if ($stmt = $conn->prepare($sql)) {
            // Bind two parameters: email (s) and password (s)
            $stmt->bind_param("ss", $param_email, $param_password);
            $param_email = $email;
            $param_password = $password; // Pass the plain-text password for comparison
            
            if ($stmt->execute()) {
                $stmt->store_result();
                
                // Check if a user with that email AND password exists
                if ($stmt->num_rows == 1) {
                    
                    // Bind results (only 4 variables now, password is excluded from SELECT)
                    $stmt->bind_result($user_id, $name, $email, $role); 
                    
                    if ($stmt->fetch()) {
                        
                        // Authentication successful (SQL query already verified the plain-text password)
                        // Password is correct, start a new session
                        $_SESSION["loggedin"] = true;
                        $_SESSION["user_id"] = $user_id;
                        $_SESSION["name"] = $name;
                        $_SESSION["email"] = $email;
                        $_SESSION["role"] = $role; 
                        
                        // Redirect user based on their role
                        if ($role === 'admin') {
                            // Corrected Path: Go up one level (to Airstro/) then into admin/
                            header("location: ../admin/index.php"); 
                        } else {
                            // Passenger: Stays within the current directory (client/)
                            header("location: home.php"); 
                        }
                        exit; 
                    }
                } else {
                    // 0 rows means either email doesn't exist OR password was wrong
                    $login_err = "Invalid email or password.";
                }
            } else {
                echo "Oops! Something went wrong. Please try again later.";
            }

            $stmt->close();
        }
    }
    
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Airstro - Login</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <style>
        body{ font: 14px sans-serif; background-color: #f7f7f7; }
        .wrapper{ width: 350px; padding: 20px; margin: 100px auto; background-color: #fff; border-radius: 8px; box-shadow: 0 0 10px rgba(0,0,0,0.1); }
    </style>
</head>
<body>
    <div class="wrapper">
        <h2 class="text-center">Airstro Login</h2>
        <p class="text-center">Please fill in your credentials to login.</p>

        <?php 
        // Display login error or successful registration message
        if(!empty($login_err)){
            echo '<div class="alert alert-danger">'.$login_err.'</div>';
        }
        if(isset($_GET['success']) && $_GET['success'] == 'registered'){
            echo '<div class="alert alert-success">Registration successful. Please log in.</div>';
        }
        ?>

        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
            <div class="form-group">
                <label>Email Address</label>
                <input type="email" name="email" class="form-control <?php echo (!empty($email_err)) ? 'is-invalid' : ''; ?>" value="<?php echo $email; ?>">
                <span class="invalid-feedback"><?php echo $email_err; ?></span>
            </div>    
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" class="form-control <?php echo (!empty($password_err)) ? 'is-invalid' : ''; ?>">
                <span class="invalid-feedback"><?php echo $password_err; ?></span>
            </div>
            <div class="form-group">
                <input type="submit" class="btn btn-primary btn-block" value="Login">
            </div>
            <p>Don't have an account? <a href="register.php">Sign up now</a>.</p>
        </form>
    </div>
</body>
</html>