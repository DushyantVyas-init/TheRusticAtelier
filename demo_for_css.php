<!-- This is old add_recipe.php code, so add the changes of above into this code and give me modified and full code without skipping any import line of code - -->
<?php
// session_start();
// require_once 'db.php';
require_once __DIR__ . "/config/init.php";

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    die("Access denied. Only admin can access this page.");
}

$categories = $conn->query("SELECT id, name FROM categories ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = $_POST['title'] ?? '';
    $slug = $_POST['slug'] ?? '';
    $intro = $_POST['intro'] ?? '';
    $description = $_POST['description'] ?? '';
    $ingredients = $_POST['ingredients'] ?? '';
    $cooking_time = $_POST['cooking_time'] ?? '';
    $category_id = $_POST['category_id'] ?? null;

    // Image upload
    $image_path = null;
    if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
        $image_name = time() . '_' . basename($_FILES['image']['name']);
        $target_dir = "uploads/";
        $target_file = $target_dir . $image_name;

        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0755, true);
        }

        if (move_uploaded_file($_FILES['image']['tmp_name'], $target_file)) {
            $image_path = $target_file;
        }
    }

    // Insert into database
    $stmt = $conn->prepare("INSERT INTO recipes (title, slug, image, intro, content, ingredients, cooking_time, category_id, created_at)
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())");
    $stmt->execute([$title, $slug, $image_path, $intro, $description, $ingredients, $cooking_time, $category_id]);

    header("Location: manage_recipes.php?msg=Recipe+added+successfully");
    exit();
}
?>

<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add New Recipe</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f9f9f9;
            padding: 20px;
        }

        .container {
            max-width: 720px;
            margin: auto;
            background: white;
            padding: 25px 30px;
            border-radius: 10px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }

        h2 {
            text-align: center;
            margin-bottom: 25px;
        }

        label {
            font-weight: bold;
            display: block;
            margin-top: 15px;
            margin-bottom: 5px;
        }

        input[type="text"],
        input[type="number"],
        textarea,
        select {
            width: 100%;
            padding: 10px;
            margin-bottom: 12px;
            border: 1px solid #ccc;
            border-radius: 6px;
            font-size: 15px;
        }

        /* Styled file input container */
        .file-upload-wrapper {
            position: relative;
            display: inline-block;
            margin-bottom: 12px;
        }

        .file-upload-wrapper input[type="file"] {
            position: absolute;
            left: 0;
            top: 0;
            opacity: 0;
            width: 100%;
            height: 100%;
            cursor: pointer;
        }

        .file-upload-button {
            background-color: black;
            color: white;
            padding: 10px 16px;
            border: none;
            border-radius: 5px;
            font-size: 14px;
            display: inline-block;
            cursor: pointer;
        }

        .file-upload-button:hover {
            background-color: #333;
        }

        .file-name {
            margin-left: 10px;
            font-size: 14px;
        }

        button[type="submit"] {
            background-color: black;
            color: white;
            padding: 12px 20px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 16px;
            margin-top: 15px;
        }

        button[type="submit"]:hover {
            /* background-color: #218838; */
            background-color: rgb(238, 150, 17);
        }
    </style>
</head>

<body>

    <div class="container">
        <h2>Add New Recipe</h2>
        <form method="POST" enctype="multipart/form-data">
            <label for="title">Title</label>
            <input type="text" name="title" id="title" required>

            <label for="slug">Slug (URL-friendly title)</label>
            <input type="text" name="slug" id="slug" required>

            <label for="image">Recipe Image</label>
            <div class="file-upload-wrapper">
                <button type="button" class="file-upload-button">Choose File</button>
                <input type="file" name="image" id="image" accept="image/*" onchange="updateFileName(event)">
                <span class="file-name" id="file-name">No file chosen</span>
            </div>



            <label for="intro">Intro (Short Description)</label>
            <textarea name="intro" id="intro" rows="2"></textarea>

            <label for="description">Full Description</label>
            <textarea name="description" id="description" rows="5"></textarea>

            <label for="ingredients">Ingredients</label>
            <textarea name="ingredients" id="ingredients" rows="3"></textarea>

            <label for="cooking_time">Cooking Time (in minutes)</label>
            <input type="text" name="cooking_time" id="cooking_time" min="1">

            <label for="category_id">Category</label>
            <select name="category_id" id="category_id" required>
                <option value="">-- Select Category --</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= htmlspecialchars($cat['id']) ?>"><?= htmlspecialchars($cat['name']) ?></option>
                <?php endforeach; ?>
            </select>

            <button type="submit">Add Recipe</button>
        </form>
    </div>

    <script>
        function updateFileName(event) {
            const input = event.target;
            const fileName = input.files.length > 0 ? input.files[0].name : 'No file chosen';
            document.getElementById('file-name').textContent = fileName;
        }
    </script>


</body>

</html>