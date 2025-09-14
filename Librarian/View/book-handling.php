<?php
session_start();

if(!isset($_SESSION['username'])){
    header("Location: login.php");
    exit();
}

$servername = "localhost";
$dbusername = "root";
$dbpassword = "";
$dbname = "library_system";

$conn = new mysqli($servername, $dbusername, $dbpassword, $dbname);
if($conn->connect_error) die("Connection failed: ".$conn->connect_error);

// -------------------- Handle Add/Edit/Delete --------------------
if($_SERVER["REQUEST_METHOD"] == "POST"){
    $action = $_POST['action'] ?? '';
    $id = intval($_POST['id'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $author = trim($_POST['author'] ?? '');
    $copies = intval($_POST['quantity'] ?? 0);

    if($action === "add" && $title && $author && $copies>0){
        $stmt = $conn->prepare("INSERT INTO books(title, author, copies) VALUES(?,?,?)");
        $stmt->bind_param("ssi",$title,$author,$copies);
        $stmt->execute();
    }
    elseif($action === "edit" && $id>0){
        $stmt = $conn->prepare("UPDATE books SET title=?, author=?, copies=? WHERE book_id=?");
        $stmt->bind_param("ssii",$title,$author,$copies,$id);
        $stmt->execute();
    }
    elseif($action === "delete" && $id>0){
        $stmt = $conn->prepare("DELETE FROM books WHERE book_id=?");
        $stmt->bind_param("i",$id);
        $stmt->execute();
    }

    header("Location: book-handling.php"); // Refresh page to show latest data
    exit();
}

// -------------------- Fetch all books --------------------
$books = [];
$result = $conn->query("SELECT * FROM books ORDER BY book_id DESC");
if($result && $result->num_rows>0){
    $books = $result->fetch_all(MYSQLI_ASSOC);
}
?>
<!DOCTYPE html>
<html>
<head>
<title>Book Handling</title>
<link rel="stylesheet" type="text/css" href="../CSS/book-handling.css">
<script>
function fillEditForm(id,title,author,quantity){
    document.getElementById("bookId").value = id;
    document.getElementById("title").value = title;
    document.getElementById("author").value = author;
    document.getElementById("quantity").value = quantity;
}
</script>
</head>
<body>
<div class="sidebar">
<h2>Librarian: <?php echo htmlspecialchars($_SESSION['username']); ?></h2>
<a href="dashboard.php">📊 Dashboard</a>
<a href="book-handling.php">📚 Book Handling</a>
<a href="book-availability.php">📖 Book Availability</a>
<a href="logout.php">🚪 Logout</a>
</div>

<div class="main">
<h1>📚 Book Handling</h1>

<div class="form-section">
<h2>➕ Add / ✏️ Update Book</h2>
<form method="post">
<input type="hidden" name="id" id="bookId">
<label>Book Title</label>
<input type="text" name="title" id="title" required>
<label>Author</label>
<input type="text" name="author" id="author" required>
<label>Quantity</label>
<input type="number" name="quantity" id="quantity" min="1" required>
<button type="submit" name="action" value="add" class="primary-btn">➕ Add Book</button>
<button type="submit" name="action" value="edit" class="primary-btn">✏️ Update Book</button>
</form>
</div>

<!-- -------------------- Existing Book List -------------------- -->
<div class="list-section">
  <h2>📖 Existing Books</h2>
  <table>
    <thead>
      <tr>
        <th>Title</th><th>Author</th><th>Quantity</th><th>Edit</th><th>Delete</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach($books as $b): ?>
      <tr>
        <td><?php echo htmlspecialchars($b['title']); ?></td>
        <td><?php echo htmlspecialchars($b['author']); ?></td>
        <td><?php echo htmlspecialchars($b['copies']); ?></td>
        <td>
          <button class="select-btn" onclick="fillEditForm(<?php echo $b['book_id'];?>,'<?php echo addslashes($b['title']);?>','<?php echo addslashes($b['author']);?>',<?php echo $b['copies'];?>)">Select</button>
        </td>
        <td>
          <form method="post" style="display:inline;">
            <input type="hidden" name="id" value="<?php echo $b['book_id'];?>">
            <button type="submit" class="delete-btn" name="action" value="delete" onclick="return confirm('Are you sure you want to delete this book?')">🗑️ Delete</button>
          </form>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

</div>
</body>
</html>
