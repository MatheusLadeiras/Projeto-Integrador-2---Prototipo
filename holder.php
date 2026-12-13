/* Anúncios 
if(isset($_GET['id'])) {
    $id_usuario = $_GET['id'];

    mysqli_query($conn, "DELETE FROM usuarios WHERE id_usuario=$id");
    header("Location: index.php");
    exit;
}
    */


/* Categorias */
if(isset($_POST['addCategoria'])) {
    $slug_categoria = $_POST['nome'];
    $nome = $_POST['nome'];
    $descricao = $_POST['descricao'];

    mysqli_query($conn, "INSERT INTO categorias (slug_categoria, nome, descricao) VALUES ('$nome', '$nome', '$descricao')");
    header("Location: addAnuncio.php");
    exit;
}

if(isset($_POST['updateCategoria'])) {
    $slug_categoria = $_GET['slug_categoria'];
    $nome = $_POST['nome'];
    $descricao = $_POST['descricao'];

    mysqli_query($conn, "UPDATE categorias 
    SET nome='$nome', descricao='$descricao'
    WHERE slug_categoria=$slug_categoria");
    header("Location: addCategoria.php");
    exit;
}

if(isset($_GET['slug_categoria'])) {
    $slug_categoria = $_GET['slug_categoria'];

    mysqli_query($conn, "DELETE FROM categorias WHERE slug_categoria=$slug_categoria");
    header("Location: addCategoria.php");
    exit;
}

/* Modelos hardware */