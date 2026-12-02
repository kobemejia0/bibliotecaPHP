<?php
//Incluimos la conexión
require_once 'conexion.php';

// Variable para mostrar avisos de éxito o error en el HTML
$mensaje = ""; 

// =========================================================================
// PROCESAMIENTO DEL FORMULARIO
// =========================================================================
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // 1. Recogida de datos comunes del formulario
    $nombre = $_POST["nombre"] ?? "";
    $apellidos = $_POST["apellidos"] ?? "";
    $usuario = $_POST["usuario"] ?? "";
    $password = $_POST["password"] ?? "";
    
    // Campo Moroso siempre a false (0 en MySQL / TINYINT(1))
    $moroso = 0; // O $_POST["moroso"] ?? 0;

    // Archivo de foto (disponible en $_FILES["foto"] si se ha seleccionado alguno)
    $foto = $_FILES["foto"] ?? null;
    //inicializamos a null la ruta que irá a la base de datos
    $rutaParaBD = null;
    //inicializamos la foto de base 64 a null
    $fotoBase64 = null;
    //Tamaño máximo permitido para la subida de un archivo
    //1kb equivale a 1024
    //definimos el tamaño máximo en 1mb
    $tamanoMaximo = 1024 * 1024; //fi fuese 2mb simplemente se multiplica *2 (2 * 1024 * 1024)

    // Identificador del caso seleccionado (opcional, para probar los 4 en el mismo archivo)
    $caso = $_POST["caso"] ?? "1";

    //Guardamos si es administrador (por defecto es cliente)
    $administrador = $_POST["administrador"] ?? "2";

    //Número de la seguridad social aleatorio para los administradores que tiene como prefijo un ES seguido de 12 números aleatorios
    $numSeguridadSocial = "ES" . random_int(100000000000, 999999999999);

    try {
        // TODO: Iniciar conexión PDO y configurar ERRMODE_EXCEPTION
        // $dsn = "mysql:host=$host;port=$puerto;dbname=$dbname;charset=utf8mb4";
        // $conexion = new PDO($dsn, $db_user, $db_pass);
        // $conexion->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        //conexion
        $conexion = conectar("bibliotecario", "bibliotecario");
        $conexion->beginTransaction();

        switch ($caso) {
            case "1":
                // -------------------------------------------------------------
                // CASO 1: Crear un usuario SIN foto
                // -------------------------------------------------------------
                // TODO:
                // - Preparar sentencia INSERT (la columna foto quedará NULL o vacía).
                // - Recuerda encriptar la contraseña con password_hash() si aplica.
                // - Ejecutar con execute([...]).

                //Preparamos la consulta para el primer caso
                $consultaCaso1 = "INSERT INTO usuarios (Nombre, Apellidos, Nombre_Usuario, Contrasena, Foto, Moroso) VALUES (?,?,?,?,?,?)";
                $statementCaso1 = $conexion->prepare($consultaCaso1);
                $statementCaso1->execute([
                    $nombre, 
                    $apellidos,
                    $usuario,
                    $password, //la contraseña no la encripto porque las otras no lo están y así puedo comprobar que funcione correctamente segun esos datos
                    null, //dejamos este valor en null porque no hay foto
                    $moroso
                ]);
                //obtenemos el id añadido a ese usuario para poder añadirlo a la tabla correcta
                $idUsuario = $conexion->lastInsertId();
                if($administrador == "1"){
                    //preparamos la consulta para el bibliotecario
                    $consultaBibliotecario = "INSERT INTO bibliotecarios (Id_Usuario, Num_Seguridad_Social) VALUES (?, ?)";
                    $statementBibliotecario = $conexion->prepare($consultaBibliotecario);
                    $statementBibliotecario->execute([
                        $idUsuario,
                        $numSeguridadSocial //añadimos un número aleatorio
                    ]);
                }else if($administrador == "2"){
                    $consultaCliente = "INSERT INTO clientes (Id_Usuario) VALUES (?)";
                    $statementCliente = $conexion->prepare($consultaCliente);
                    $statementCliente->execute([
                        $idUsuario
                    ]);
                }
                
                //Confirmamos los cambios en la base de datos
                $conexion->commit();
                //mostramos un mensaje
                $mensaje = "Usuario insertado correctamente";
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
                if($foto !== null && $foto['error'] === UPLOAD_ERR_OK){
                    //extraemos la información temporal que nos da php
                    //Extraemos la ruta temporal donde se ha guardado el archivo
                    $rutaTemporal = $foto['tmp_name'];
                    //Extraemos el nombre con el que ha subido el archivo
                    $nombreFoto = $foto['name'];

                    //Comprobamos si el peso del archivo supera el límite
                    if ($foto['size'] > $tamanoMaximo) {
                        throw new Exception("La imagen es demasiado pesada. El máximo permitido es 1 MB.");
                    }

                    //Como validación extra conviene asegurarnos de que la extensión es la correcta
                    $extension = strtolower(pathinfo($nombreFoto, PATHINFO_EXTENSION));
                    $extensionesPermitidas = ["jpg", "jpeg", "png"];
                    //Comprobamos que la extensión recibida se encuentre dentro de las permitidas
                    if(!in_array($extension, $extensionesPermitidas)){
                        throw new Exception("Formato no válido, solo se permiten .jpg, .jpeg, .png");
                    }

                    //como recomendacion para evitar problemas cuando se suban dos archivos con el mismmo nombre
                    //usamos uniqid() que genera un identificador unico 
                    $nombreUnico = uniqid() . "." . $extension;
                    //definimos la ruta final donde se guardará el archivo
                    $rutaDestino = "img/usuarios/";
                    $rutaFinal = $rutaDestino . $nombreUnico;

                    //movemos el archivo a la carpeta de destino
                    if(move_uploaded_file($rutaTemporal,$rutaFinal)){
                        $rutaParaBD = $rutaFinal;
                    }else{
                        throw new Exception("No se ha podido guardar el archivo en el servidor");
                    }
                    
                }

                //Preparamos la consulta para el primer caso
                $consultaCaso1 = "INSERT INTO usuarios (Nombre, Apellidos, Nombre_Usuario, Contrasena, Foto, Moroso) VALUES (?,?,?,?,?,?)";
                $statementCaso1 = $conexion->prepare($consultaCaso1);
                $statementCaso1->execute([
                    $nombre, 
                    $apellidos,
                    $usuario,
                    $password, 
                    $rutaParaBD, 
                    $moroso
                ]);

                //obtenemos el id añadido a ese usuario para poder añadirlo a la tabla correcta
                $idUsuario = $conexion->lastInsertId();
                if($administrador == "1"){
                    //preparamos la consulta para el bibliotecario
                    $consultaBibliotecario = "INSERT INTO bibliotecarios (Id_Usuario, Num_Seguridad_Social) VALUES (?, ?)";
                    $statementBibliotecario = $conexion->prepare($consultaBibliotecario);
                    $statementBibliotecario->execute([
                        $idUsuario,
                        $numSeguridadSocial //añadimos un número aleatorio
                    ]);
                }else if($administrador == "2"){
                    $consultaCliente = "INSERT INTO clientes (Id_Usuario) VALUES (?)";
                    $statementCliente = $conexion->prepare($consultaCliente);
                    $statementCliente->execute([
                        $idUsuario
                    ]);
                }
                
                //Confirmamos los cambios en la base de datos
                $conexion->commit();
                //mostramos un mensaje
                $mensaje = "Usuario insertado correctamente";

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
                        'Contrasena' => 1234, 
                        'Foto' => null, 
                        'Moroso' => 0,
                        'administrador' => "2"
                    ],
                    [
                        'Nombre' => "Lucia", 
                        'Apellidos' => "Medrano", 
                        'Nombre_Usuario' => "admin_lucia", 
                        'Contrasena' => 1234, 
                        'Foto' => null, 
                        'Moroso' => 0,
                        'administrador' => "1"
                    ],
                    [
                        'Nombre' => "Andrea", 
                        'Apellidos' => "Sanchez", 
                        'Nombre_Usuario' => "andrea_s", 
                        'Contrasena' => 1234, 
                        'Foto' => null, 
                        'Moroso' => 0,
                        'administrador' => "2"
                    ]
                ];
                //Preparamos la consulta para el caso 3 
                $consultaCaso3 = "INSERT INTO usuarios (Nombre, Apellidos, Nombre_Usuario, Contrasena, Foto, Moroso) VALUES (:nombre, :apellidos, :nombre_usuario, :contrasena, :foto, :moroso)";
                $statementCaso3 = $conexion->prepare($consultaCaso3);
                //Enlazamos las variables por referencia para dejarlas enlazadas con bindParam
                $statementCaso3->bindParam(":nombre", $nombre);
                $statementCaso3->bindParam(":apellidos", $apellidos);
                $statementCaso3->bindParam(":nombre_usuario", $nombreUsuario);
                $statementCaso3->bindParam(":contrasena", $contrasena);
                $statementCaso3->bindParam(":foto", $foto);
                $statementCaso3->bindParam(":moroso", $moroso);

                //Recorremos los valores guardados en usuario y los asignamos a la variable correcta
                foreach ($usuarios as $usuario) {
                    $nombre = $usuario['Nombre'];
                    $apellidos = $usuario['Apellidos'];
                    $nombreUsuario = $usuario['Nombre_Usuario'];
                    $contrasena = $usuario['Contrasena'];
                    $foto = $usuario['Foto'];
                    $moroso = $usuario['Moroso'];
                    $administrador = $usuario['administrador'];

                    //Al usar bindParam no es necesario pasar ningun parametro
                    $statementCaso3->execute();
                    //obtenemos el id añadido a ese usuario para poder añadirlo a la tabla correcta
                    $idUsuario = $conexion->lastInsertId();

                    if($administrador == "1"){
                        //preparamos la consulta para el bibliotecario
                        $consultaBibliotecario = "INSERT INTO bibliotecarios (Id_Usuario, Num_Seguridad_Social) VALUES (?, ?)";
                        $statementBibliotecario = $conexion->prepare($consultaBibliotecario);
                        $statementBibliotecario->execute([
                            $idUsuario,
                            $numSeguridadSocial //añadimos un número aleatorio
                        ]);
                    }else if($administrador == "2"){
                        $consultaCliente = "INSERT INTO clientes (Id_Usuario) VALUES (?)";
                        $statementCliente = $conexion->prepare($consultaCliente);
                        $statementCliente->execute([
                            $idUsuario
                        ]);
                    }
                }
                //Confirmamos los cambios en la base de datos
                $conexion->commit();
                //mostramos un mensaje
                $mensaje = "Usuario insertado correctamente";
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

                //Comprobamos que la ruta tenga un valor y que ha llegado sin errores
                if($foto !== null && $foto['error'] === UPLOAD_ERR_OK){
                    //extraemos la información temporal que nos da php
                    //Extraemos la ruta temporal donde se ha guardado el archivo
                    $rutaTemporal = $foto['tmp_name'];
                    //Extraemos el nombre con el que ha subido el archivo
                    $nombreFoto = $foto['name'];

                    //Comprobamos si el peso del archivo supera el límite (lo dejo igual que para las otras fotos)
                    if ($foto['size'] > $tamanoMaximo) {
                        throw new Exception("La imagen es demasiado pesada. El máximo permitido es 1 MB.");
                    }

                    //Como validación extra conviene asegurarnos de que la extensión es la correcta
                    $extension = strtolower(pathinfo($nombreFoto, PATHINFO_EXTENSION));
                    $extensionesPermitidas = ["jpg", "jpeg", "png"];

                    //Comprobamos que la extensión recibida se encuentre dentro de las permitidas
                    if(!in_array($extension, $extensionesPermitidas)){
                        throw new Exception("Formato no válido, solo se permiten .jpg, .jpeg, .png");
                    }

                    //leemos los bytes desde la memoria temporal
                    $contenidoBinario = file_get_contents($rutaTemporal);

                    // Convertimos esos bytes en una cadena de texto Base64
                    $cadenaBase64 = base64_encode($contenidoBinario);

                    $tipoMime   = $foto['type']; //jpg por ejemplo
                    $fotoBase64 = "data:" . $tipoMime . ";base64," . $cadenaBase64;
                    
                }

                //Preparamos la consulta para el primer caso
                $consultaCaso1 = "INSERT INTO usuarios (Nombre, Apellidos, Nombre_Usuario, Contrasena, Foto, Moroso) VALUES (?,?,?,?,?,?)";
                $statementCaso1 = $conexion->prepare($consultaCaso1);
                $statementCaso1->execute([
                    $nombre, 
                    $apellidos,
                    $usuario,
                    $password, 
                    $fotoBase64, 
                    $moroso
                ]);

                //obtenemos el id añadido a ese usuario para poder añadirlo a la tabla correcta
                $idUsuario = $conexion->lastInsertId();
                if($administrador == "1"){
                    //preparamos la consulta para el bibliotecario
                    $consultaBibliotecario = "INSERT INTO bibliotecarios (Id_Usuario, Num_Seguridad_Social) VALUES (?, ?)";
                    $statementBibliotecario = $conexion->prepare($consultaBibliotecario);
                    $statementBibliotecario->execute([
                        $idUsuario,
                        $numSeguridadSocial //añadimos un número aleatorio
                    ]);
                }else if($administrador == "2"){
                    $consultaCliente = "INSERT INTO clientes (Id_Usuario) VALUES (?)";
                    $statementCliente = $conexion->prepare($consultaCliente);
                    $statementCliente->execute([
                        $idUsuario
                    ]);
                }
                
                //Confirmamos los cambios en la base de datos
                $conexion->commit();
                //mostramos un mensaje
                $mensaje = "Usuario insertado correctamente";
                break;
        }
        //Cambio el tipo de exception a una más general para poder evaluar el resto de excepciones
    } catch (Exception $e) {
        // TODO: Si hay una transacción abierta ($conexion->inTransaction()), hacer rollBack().
        $mensaje = "Error de base de datos: " . $e->getMessage();
        //comprobamos que exista la conexión antes de deshacer la consulta
        //Si se ha hecho un begintransaction (lo que quiere decir que tenemos la consulta abierta)
        if(isset($conexion) && $conexion->inTransaction()){
            //revertimos los cambios de la consulta 
            $conexion->rollBack();
            $mensaje = "Error de base de datos: " . $e->getMessage();
        }
    }

    $conexion = null;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro de Usuarios - Biblioteca</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 500px; margin: 40px auto; padding: 0 20px; }
        form { display: flex; flex-direction: column; gap: 12px; }
        label { font-weight: bold; display: flex; flex-direction: column; gap: 4px; }
        input, select, button { padding: 8px; font-size: 14px; }
        button { background-color: #0056b3; color: white; border: none; cursor: pointer; }
        button:hover { background-color: #004494; }
        .mensaje { padding: 10px; background-color: #eef; border-left: 4px solid #0056b3; margin-bottom: 15px; }
    </style>
</head>
<body>

    <h1>Alta de Usuarios</h1>

    <?php if (!empty($mensaje)): ?>
        <div class="mensaje"><?= htmlspecialchars($mensaje) ?></div>
    <?php endif; ?>

    <!-- IMPORTANTE: enctype="multipart/form-data" es obligatorio para poder enviar archivos ($_FILES) -->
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

        <!-- Campo Moroso inicializado a false (0) -->
        <input type="hidden" name="moroso" value="0">

        <button type="submit">Guardar usuario(s)</button>
    </form>
    <a href="login.php">Volver al login</a>

</body>
</html>