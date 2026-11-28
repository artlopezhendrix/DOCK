<?php
declare(strict_types=1);

$host = 'sql211.infinityfree.com';
$dbname = 'if0_43197712_weblab';
$username = 'if0_43197712';
$password = '5BVSknzPq9f';

try {
    $pdo = new PDO(
        "mysql:host={$host};port=3306;dbname={$dbname};charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $e) {
    http_response_code(500);
    exit('Não foi possível conectar ao banco DOCK. Confira se o MySQL está ativo e se as configurações de app/config/database.php estão corretas.');
}
