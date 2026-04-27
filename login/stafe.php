<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Staff Login - USTHB</title>
    <link rel="stylesheet" href="login.css?v=1.0">
</head>
<body class="login-page">
    <div class="login-card">
        <img src="../img/usthb.PNG" alt="Logo" class="login-logo">
        <h2>Personal Space</h2>
        <p>Teachers & Administrators</p>
        
        <form action="process_staff.php" method="POST">
            <div class="input-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" placeholder="usthb@usthb.dz" required>
            </div>

            <div class="input-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" placeholder="••••••••" required>
            </div>

            <button type="submit" class="btn btn-student login-btn">Log in</button>
        </form>

        <div class="login-footer">
            <a href="../home.php">Back to home</a>
        </div>
    </div>
</body>
</html>