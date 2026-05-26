<?php
$pdo = new PDO('mysql:host=localhost;dbname=techshop;charset=utf8mb4','root','', [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$hash = password_hash('Admin@123', PASSWORD_BCRYPT);
$exists = $pdo->prepare("SELECT id FROM users WHERE email='admin@techshop.com'");
$exists->execute();
if ($exists->fetch()) {
    $pdo->prepare("UPDATE users SET password_hash=?, role='admin' WHERE email='admin@techshop.com'")->execute([$hash]);
    echo "<h2 style='color:green'>✅ Senha do admin actualizada!</h2>";
} else {
    $pdo->prepare("INSERT INTO users (name,email,password_hash,role) VALUES ('Administrador','admin@techshop.com',?,'admin')")->execute([$hash]);
    echo "<h2 style='color:green'>✅ Admin criado!</h2>";
}
echo "<p>Email: <b>admin@techshop.com</b><br>Senha: <b>Admin@123</b></p>";
echo "<p><a href='/techshop/frontend/pages/login.html'>→ Ir para o login</a></p>";
echo "<p style='color:red'>⚠️ Apaga este ficheiro depois!</p>";
