<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Login - USTHB</title>
    <link rel="stylesheet" href="login.css?v=1.0">
</head>
<body class="login-page">

    <div class="login-card">
        <img src="../img/usthb.PNG" alt="Logo USTHB" class="login-logo">
        <h2>Student Space</h2>
        <p>Please enter your credentials</p>

        <form action="process_etu.php" method="POST">
            <div class="input-group">
                <label for="matricule">Matricule Number</label>
                <input type="number" id="matricule" name="matricule" placeholder="Ex: 18183100..." required>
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