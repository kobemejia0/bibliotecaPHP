<?php
// Incluimos la conexión
require_once 'conexion.php';

// Variable para mostrar avisos de éxito o error en el HTML
$mensaje = "";

//Funcion que encripta la contraseña
function encriptarContrasena(string $contrasena): string
{
    return password_hash($contrasena, PASSWORD_DEFAULT);
}
//Función para validar el rol
function validarAdmin(string $usuario, string $administrador): void
{
    // Si ha elegido Administrador ("1") pero el usuario no contiene "admin"
    if ($administrador === "1" && !str_contains(strtolower($usuario), "admin")) {
        throw new Exception("El nombre de usuario de un administrador debe contener la palabra 'admin' (ej. admin_laura).");
    }

    // Para evitar que un cliente ("2") use "admin" en su nombre para que no entre como admin en el login
    if ($administrador === "2" && str_contains(strtolower($usuario), "admin")) {
        throw new Exception("Un cliente no puede tener 'admin' en su nombre de usuario.");
    }
}


if ($_SERVER["REQUEST_METHOD"] === "POST") {

    //Recogida de datos del formulario
    $nombre = $_POST["nombre"] ?? "";
    $apellidos = $_POST["apellidos"] ?? "";
    $usuario = $_POST["usuario"] ?? "";
    $password = $_POST["password"] ?? "";

    // Campo Moroso siempre a false = 0 para la base de datos
    $moroso = 0;

    // Archivo de foto
    $foto = $_FILES["foto"] ?? null;
    $rutaParaBD = null;
    $fotoBase64 = null;
    $tamanoMaximo = 1024 * 1024; // 1 MB

    // Identificador del caso seleccionado
    $caso = $_POST["caso"] ?? "1";

    // Guardamos si es administrador (por defecto es cliente)
    $administrador = $_POST["administrador"] ?? "2";

    // Número de la seguridad social aleatorio para los administradores
    $numSeguridadSocial = "ES" . random_int(100000000000, 999999999999);

    try {
        // TODO: Iniciar conexión PDO y configurar ERRMODE_EXCEPTION
        // $dsn = "mysql:host=$host;port=$puerto;dbname=$dbname;charset=utf8mb4";
        // $conexion = new PDO($dsn, $db_user, $db_pass);
        // $conexion->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        // Conexión
        $conexion = conectar("bibliotecario", "bibliotecario");
        $conexion->beginTransaction();

        //Antes de entrar en las opciones validamos que se ha elegido 
        //Menos para el caso 3 que lo validamos directamente en el case
        if ($caso !== "3") {
            validarAdmin($usuario, $administrador);
        }

        switch ($caso) {
            case "1":
                // -------------------------------------------------------------
                // CASO 1: Crear un usuario SIN foto
                // -------------------------------------------------------------
                // TODO:
                // - Preparar sentencia INSERT (la columna foto quedará NULL o vacía).
                // - Recuerda encriptar la contraseña con password_hash() si aplica.
                // - Ejecutar con execute([...]).
                $contrasenaEncriptada = encriptarContrasena($password);

                $consultaCaso1 = "INSERT INTO usuarios (Nombre, Apellidos, Nombre_Usuario, Contrasena, Foto, Moroso) VALUES (?,?,?,?,?,?)";
                $statementCaso1 = $conexion->prepare($consultaCaso1);
                $statementCaso1->execute([
                    $nombre,
                    $apellidos,
                    $usuario,
                    $contrasenaEncriptada,
                    null,
                    $moroso
                ]);

                $idUsuario = $conexion->lastInsertId();
                if ($administrador == "1") {
                    $consultaBibliotecario = "INSERT INTO bibliotecarios (Id_Usuario, Num_Seguridad_Social) VALUES (?, ?)";
                    $statementBibliotecario = $conexion->prepare($consultaBibliotecario);
                    $statementBibliotecario->execute([
                        $idUsuario,
                        $numSeguridadSocial
                    ]);
                } else if ($administrador == "2") {
                    $consultaCliente = "INSERT INTO clientes (Id_Usuario) VALUES (?)";
                    $statementCliente = $conexion->prepare($consultaCliente);
                    $statementCliente->execute([
                        $idUsuario
                    ]);
                }

                $conexion->commit();
                $mensaje = "Usuario seguro insertado correctamente";
                break;

            case "2":
                // -------------------------------------------------------------
                // CASO 2: Crear un usuario subiendo la foto como ARCHIVO al servidor
                // -------------------------------------------------------------
                // TODO:
                // - Comprobar que $_FILES["foto"]["error"] === UPLOAD_ERR_OK.
                // - Validar tipo/tamaño y generar una ruta destino (ej. "uploads/" . $nombreArchivo).
                // - Mover el archivo temporal con move_uploaded_file().
                // - Guardar únicamente la RUTA (string) en la base de datos.

                //Comprobamos que la ruta tenga un valor y que ha llegado sin errores
                if ($foto !== null && $foto['error'] === UPLOAD_ERR_OK) {
                    $rutaTemporal = $foto['tmp_name'];
                    $nombreFoto = $foto['name'];

                    if ($foto['size'] > $tamanoMaximo) {
                        throw new Exception("La imagen es demasiado pesada. El máximo permitido es 1 MB.");
                    }

                    //Como validación extra conviene asegurarnos de que la extensión es la correcta
                    $extension = strtolower(pathinfo($nombreFoto, PATHINFO_EXTENSION));
                    $extensionesPermitidas = ["jpg", "jpeg", "png"];

                    //Comprobamos que la extensión recibida se encuentre dentro de las permitidas
                    if (!in_array($extension, $extensionesPermitidas)) {
                        throw new Exception("Formato no válido, solo se permiten .jpg, .jpeg, .png");
                    }

                    //como recomendacion para evitar problemas cuando se suban dos archivos con el mismmo nombre
                    //usamos uniqid() que genera un identificador unico 
                    $nombreUnico = uniqid() . "." . $extension;
                    $rutaDestino = "img/usuarios/";
                    $rutaFinal = $rutaDestino . $nombreUnico;

                    //movemos el archivo a la carpeta de destino
                    if (move_uploaded_file($rutaTemporal, $rutaFinal)) {
                        $rutaParaBD = $rutaFinal;
                    } else {
                        throw new Exception("No se ha podido guardar el archivo en el servidor");
                    }
                }

                $contrasenaEncriptada = encriptarContrasena($password);

                $consultaCaso2 = "INSERT INTO usuarios (Nombre, Apellidos, Nombre_Usuario, Contrasena, Foto, Moroso) VALUES (?,?,?,?,?,?)";
                $statementCaso2 = $conexion->prepare($consultaCaso2);
                $statementCaso2->execute([
                    $nombre,
                    $apellidos,
                    $usuario,
                    $contrasenaEncriptada,
                    $rutaParaBD,
                    $moroso
                ]);

                //obtenemos el id añadido a ese usuario para poder añadirlo a la tabla correcta
                $idUsuario = $conexion->lastInsertId();
                if ($administrador == "1") {
                    $consultaBibliotecario = "INSERT INTO bibliotecarios (Id_Usuario, Num_Seguridad_Social) VALUES (?, ?)";
                    $statementBibliotecario = $conexion->prepare($consultaBibliotecario);
                    $statementBibliotecario->execute([
                        $idUsuario,
                        $numSeguridadSocial
                    ]);
                } else if ($administrador == "2") {
                    $consultaCliente = "INSERT INTO clientes (Id_Usuario) VALUES (?)";
                    $statementCliente = $conexion->prepare($consultaCliente);
                    $statementCliente->execute([
                        $idUsuario
                    ]);
                }

                $conexion->commit();
                $mensaje = "Usuario seguro insertado correctamente";
                break;

            case "3":
                // -------------------------------------------------------------
                // CASO 3: Crear VARIOS usuarios simultáneamente
                // -------------------------------------------------------------
                // TODO:
                // - Definir un array con varios usuarios (o recoger inputs en formato array: nombre[]).
                // - Opcional: Iniciar transacción ($conexion->beginTransaction()).
                // - Preparar el INSERT una sola vez fuera del bucle.
                // - Enlazar parámetros con bindParam() y recorrer el array ejecutando execute().
                // - Confirmar con commit() (y hacer rollBack() en el catch si falla alguno).

                /*
                Para no romper el flujo del ejercicio y cambiar los input a que recojan un array, usaré de base
                un array con los valores de los usuarios por defecto que se enviarán a la base de datos
                */
                //Definimos el array asociativo con los valores a introducir en el formulario
                $usuarios = [
                    [
                        'Nombre' => "Daniel",
                        'Apellidos' => "Kamel",
                        'Nombre_Usuario' => "daniel_k",
                        'Contrasena' => "1234",
                        'Foto' => null,
                        'Moroso' => 0,
                        'administrador' => "2"
                    ],
                    [
                        'Nombre' => "Lucia",
                        'Apellidos' => "Medrano",
                        'Nombre_Usuario' => "admin_lucia",
                        'Contrasena' => "1234",
                        'Foto' => null,
                        'Moroso' => 0,
                        'administrador' => "1"
                    ],
                    [
                        'Nombre' => "Andrea",
                        'Apellidos' => "Sanchez",
                        'Nombre_Usuario' => "andrea_s",
                        'Contrasena' => "1234",
                        'Foto' => null,
                        'Moroso' => 0,
                        'administrador' => "2"
                    ]
                ];

                $consultaCaso3 = "INSERT INTO usuarios (Nombre, Apellidos, Nombre_Usuario, Contrasena, Foto, Moroso) VALUES (:nombre, :apellidos, :nombre_usuario, :contrasena, :foto, :moroso)";
                $statementCaso3 = $conexion->prepare($consultaCaso3);
                //Enlazamos las variables por referencia para dejarlas enlazadas con bindParam
                $statementCaso3->bindParam(":nombre", $nombre);
                $statementCaso3->bindParam(":apellidos", $apellidos);
                $statementCaso3->bindParam(":nombre_usuario", $nombreUsuario);
                $statementCaso3->bindParam(":contrasena", $contrasena);
                $statementCaso3->bindParam(":foto", $foto);
                $statementCaso3->bindParam(":moroso", $moroso);

                foreach ($usuarios as $usuario) {
                    $nombre = $usuario['Nombre'];
                    $apellidos = $usuario['Apellidos'];
                    $nombreUsuario = $usuario['Nombre_Usuario'];
                    // Llamamos a la función para encriptar cada contraseña del array
                    $contrasena = encriptarContrasena($usuario['Contrasena']);
                    $foto = $usuario['Foto'];
                    $moroso = $usuario['Moroso'];
                    $administrador = $usuario['administrador'];

                    // Validamos cada usuario del lote
                    validarAdmin($nombreUsuario, $administrador);

                    $statementCaso3->execute();
                    $idUsuario = $conexion->lastInsertId();

                    if ($administrador == "1") {
                        $consultaBibliotecario = "INSERT INTO bibliotecarios (Id_Usuario, Num_Seguridad_Social) VALUES (?, ?)";
                        $statementBibliotecario = $conexion->prepare($consultaBibliotecario);
                        $statementBibliotecario->execute([
                            $idUsuario,
                            $numSeguridadSocial
                        ]);
                    } else if ($administrador == "2") {
                        $consultaCliente = "INSERT INTO clientes (Id_Usuario) VALUES (?)";
                        $statementCliente = $conexion->prepare($consultaCliente);
                        $statementCliente->execute([
                            $idUsuario
                        ]);
                    }
                }

                $conexion->commit();
                $mensaje = "Usuarios seguros insertados correctamente";
                break;

            case "4":
                // -------------------------------------------------------------
                // CASO 4: Subir la foto como TEXTO directamente a la base de datos
                // -------------------------------------------------------------
                // TODO:
                // - Comprobar que se ha subido la imagen sin errores.
                // - Leer el contenido binario del archivo temporal con file_get_contents($_FILES["foto"]["tmp_name"]).
                // - Convertir el contenido a texto con base64_encode().
                // - Guardar esa cadena de texto en la BD (la columna debe ser LONGTEXT).

                //El primer cambio que haremos será en la base de datos en la tabla usuarios, la columna foto tiene que pasar a ser de longText
                if ($foto !== null && $foto['error'] === UPLOAD_ERR_OK) {
                    //extraemos la información temporal que nos da php
                    //Extraemos la ruta temporal donde se ha guardado el archivo
                    $rutaTemporal = $foto['tmp_name'];
                    //Extraemos el nombre con el que ha subido el archivo
                    $nombreFoto = $foto['name'];

                    if ($foto['size'] > $tamanoMaximo) {
                        throw new Exception("La imagen es demasiado pesada. El máximo permitido es 1 MB.");
                    }

                    $extension = strtolower(pathinfo($nombreFoto, PATHINFO_EXTENSION));
                    $extensionesPermitidas = ["jpg", "jpeg", "png"];

                    if (!in_array($extension, $extensionesPermitidas)) {
                        throw new Exception("Formato no válido, solo se permiten .jpg, .jpeg, .png");
                    }

                    $contenidoBinario = file_get_contents($rutaTemporal);
                    $cadenaBase64 = base64_encode($contenidoBinario);
                    $tipoMime = $foto['type'];
                    $fotoBase64 = "data:" . $tipoMime . ";base64," . $cadenaBase64;
                }

                $contrasenaEncriptada = encriptarContrasena($password);

                $consultaCaso4 = "INSERT INTO usuarios (Nombre, Apellidos, Nombre_Usuario, Contrasena, Foto, Moroso) VALUES (?,?,?,?,?,?)";
                $statementCaso4 = $conexion->prepare($consultaCaso4);
                $statementCaso4->execute([
                    $nombre,
                    $apellidos,
                    $usuario,
                    $contrasenaEncriptada,
                    $fotoBase64,
                    $moroso
                ]);

                $idUsuario = $conexion->lastInsertId();
                if ($administrador == "1") {
                    $consultaBibliotecario = "INSERT INTO bibliotecarios (Id_Usuario, Num_Seguridad_Social) VALUES (?, ?)";
                    $statementBibliotecario = $conexion->prepare($consultaBibliotecario);
                    $statementBibliotecario->execute([
                        $idUsuario,
                        $numSeguridadSocial
                    ]);
                } else if ($administrador == "2") {
                    $consultaCliente = "INSERT INTO clientes (Id_Usuario) VALUES (?)";
                    $statementCliente = $conexion->prepare($consultaCliente);
                    $statementCliente->execute([
                        $idUsuario
                    ]);
                }

                $conexion->commit();
                $mensaje = "Usuario seguro insertado correctamente";
                break;
        }
    } catch (PDOException $e) {
        // Captura errores de base de datos (conexión, SQL, claves duplicadas)
        if (isset($conexion) && $conexion->inTransaction()) {
            $conexion->rollBack();
        }
        $mensaje = "Error de base de datos (SQL): " . $e->getMessage();

    } catch (Exception $e) {
        //captura tus validaciones manuales (throw new Exception en peso/formato de foto, validarAdmin)
        if (isset($conexion) && $conexion->inTransaction()) {
            $conexion->rollBack();
        }
        $mensaje = "Error de validación: " . $e->getMessage();
    }

    $conexion = null;
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro de Usuarios Seguros - Biblioteca</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 500px;
            margin: 40px auto;
            padding: 0 20px;
        }

        form {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        label {
            font-weight: bold;
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        input,
        select,
        button {
            padding: 8px;
            font-size: 14px;
        }

        button {
            background-color: #0056b3;
            color: white;
            border: none;
            cursor: pointer;
        }

        button:hover {
            background-color: #004494;
        }

        .mensaje {
            padding: 10px;
            background-color: #eef;
            border-left: 4px solid #0056b3;
            margin-bottom: 15px;
        }
    </style>
</head>

<body>

    <h1>Alta de Usuarios Seguros</h1>

    <?php if (!empty($mensaje)): ?>
        <div class="mensaje"><?= htmlspecialchars($mensaje) ?></div>
    <?php endif; ?>

    <form action="<?= htmlspecialchars($_SERVER["PHP_SELF"]) ?>" method="POST" enctype="multipart/form-data">

        <label>
            Caso a ejecutar:
            <select name="caso">
                <option value="1">Caso 1: Usuario sin foto</option>
                <option value="2">Caso 2: Foto como archivo en el servidor</option>
                <option value="3">Caso 3: Varios usuarios simultáneamente</option>
                <option value="4">Caso 4: Foto como texto (Base64) en la BD</option>
            </select>
        </label>

        <label>
            Nombre:
            <input type="text" name="nombre" placeholder="Ej. Laura">
        </label>

        <label>
            Apellidos:
            <input type="text" name="apellidos" placeholder="Ej. Martínez Gómez">
        </label>

        <label>
            Nombre de usuario:
            <input type="text" name="usuario" placeholder="Ej. lmartinez">
        </label>

        <label>
            Contraseña:
            <input type="password" name="password">
        </label>

        <label>
            Administrador:
            <select name="administrador">
                <option value="1">Administrador</option>
                <option value="2">Cliente</option>
            </select>
        </label>

        <label>
            Foto de perfil:
            <input type="file" name="foto" accept="image/*">
        </label>

        <input type="hidden" name="moroso" value="0">

        <button type="submit">Guardar usuario(s)</button>
    </form>
    <a href="loginSeguro.php">Volver al login seguro</a>

</body>

</html>