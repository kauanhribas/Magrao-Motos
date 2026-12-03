<?php

    $hostDB   = ""; //Define o local do servidor de BD
    $userDB   = "root"; //Define o usuário do BD (Padrão: root)
    $passwordDB  = ""; //Define a senha do BD (Padrão: "" [Em branco])
    $database = "magraoMotos"; //Define com qual base será realizada a conexão

    //Função do PHP para estabelecer a conexão com o BD
    $conn     = mysqli_connect($hostDB, $userDB, $passwordDB, $database);

    // Interrompe a página com uma mensagem clara caso as credenciais estejam incorretas.
    if (!$conn) {
        http_response_code(500);
        exit("<p>Não foi possível conectar ao banco de dados. Confira os dados em <strong>config/conectionDB.php</strong> e se o banco foi importado.</p>");
    }

    mysqli_set_charset($conn, "utf8mb4");

?>
