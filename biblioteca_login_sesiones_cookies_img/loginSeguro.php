<?php
session_start();
require_once 'conexion.php';

// Si el usuario ya está autenticado, lo mandamos directamente al index
if (isset($_SESSION['usuario'])) {
    header('Location: index.php');
    exit;
}

//Funcion para verificar la contraseña introducida
function verificarContrasena(string $contrasenaIntroducida, string $hashGuardado): bool {
    return password_verify($contrasenaIntroducida, $hashGuardado);
}

$error = null;
//comprobamos que se recibe por el método correcto
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    //Guardamos los datos recibidos por el formulario
    $nombreUsuario = $_POST['nombre_usuario'] ?? '';
    $contraseña = $_POST['contraseña'] ?? '';
    //Comprobamos que el usuario y la contraseña no estén vacios
    if (!empty($nombreUsuario) && !empty($contraseña)) {
        try {
            $conexion = conectar();

            // Apuntamos a la nueva tabla usuariosSeguros cuando sepa donde que hacer con las tablas de cliente y bibliotecario
            //De momento tabla usuarios para hacer las pruebas
            $consultaSQL = "SELECT Nombre_Usuario, Contrasena FROM usuarios WHERE Nombre_Usuario = :nombreUsuario";
            $statement = $conexion->prepare($consultaSQL);
            $statement->execute([":nombreUsuario" => $nombreUsuario]);
            $usuario = $statement->fetch(PDO::FETCH_ASSOC);

            // Comprobamos con la función verificarContrasena() en lugar de verificar la cadena directamente
            if ($usuario && verificarContrasena($contraseña, $usuario['Contrasena']) && str_contains($usuario['Nombre_Usuario'], "admin")) {
                $conexionAdmin = conectar('bibliotecario', 'bibliotecario');
                $_SESSION['usuario'] = $usuario['Nombre_Usuario'];
                header('Location: index_admin.php');
                exit;

            } else if ($usuario && verificarContrasena($contraseña, $usuario['Contrasena'])) {
                $conexionAdmin = conectar('cliente', 'cliente');
                $_SESSION['usuario'] = $usuario['Nombre_Usuario'];
                header('Location: index.php');
                exit;

            } else {
                $error = "Usuario o contraseña no válidos";
            }

        } catch (PDOException $e) {
            $error = "Error en la base de datos: " . $e->getMessage();
        }
    } else {
        $error = "Faltan datos";
    }
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Seguro</title>
    <link rel="stylesheet" href="style.css">
</head>

<body class="login">
    <div class="login-contenido">
        <h3>Cuenta de usuario (Seguro)</h3>
        <?php if ($error != null): ?>
            <p><?php echo htmlspecialchars($error) ?></p>
        <?php endif; ?>
        <form action="loginSeguro.php" method="post" class="formulario">
            <label for="">Introduce tu nombre de usuario:</label>
            <input type="text" name="nombre_usuario" placeholder="Nombre de usuario">
            <label for="">Introduce tu contraseña:</label>
            <input type="password" name="contraseña" placeholder="Contraseña">
            <button type="submit">Enviar</button>
        </form>
        <br>
        <a href="creacionUsuariosSeguro.php">Darse de alta</a>
    </div>
</body>
</html>