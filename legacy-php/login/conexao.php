<?php
try {
    $senhaBanco = getenv('TRACKSCORE_DB_PASSWORD');
    if ($senhaBanco === false || $senhaBanco === '') {
        throw new RuntimeException('Configure TRACKSCORE_DB_PASSWORD antes de iniciar o TrackScore.');
    }
    $conexao = new PDO(
        "pgsql:host=aws-0-us-east-2.pooler.supabase.com;port=5432;dbname=postgres;sslmode=require",
        "postgres.vkqvvbusksfbyocnvbvn",
        $senhaBanco,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_OBJ
        ]
    );
} catch (Throwable $erro) {
    error_log($erro->getMessage());
    header("Location: erro.php");
    exit;
}
?>
