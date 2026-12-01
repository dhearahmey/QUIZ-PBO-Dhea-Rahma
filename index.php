<?php
session_start();

// ================= CLASS AUTHENTICATION =================
class Authentication {
    private $userFile;

    public function __construct() {
        // Data akun User disimpan di file JSON agar tidak hilang saat session berakhir.
        $this->userFile = __DIR__ . "/users.json";
        if (!file_exists($this->userFile)) {
            file_put_contents($this->userFile, json_encode([], JSON_PRETTY_PRINT), LOCK_EX);
        }
    }

    private function getUsers() {
        $data = json_decode(file_get_contents($this->userFile), true);
        return is_array($data) ? $data : [];
    }

    private function saveUsers($users) {
        return file_put_contents($this->userFile, json_encode($users, JSON_PRETTY_PRINT), LOCK_EX) !== false;
    }

    public function isValidPassword($password) {
        return strlen($password) >= 8 &&
            preg_match('/[A-Z]/', $password) &&
            preg_match('/[a-z]/', $password) &&
            preg_match('/[0-9]/', $password);
    }

    public function register($name, $username, $email, $phone, $password, $confirmPassword) {
        $name = trim($name);
        $username = trim($username);
        $email = trim($email);
        $phone = trim($phone);

        if ($name === "" || $username === "" || $email === "" || $phone === "" || $password === "") {
            return "Semua kolom wajib diisi.";
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return "Format email tidak valid.";
        }
        if (!preg_match('/^[0-9]{10,15}$/', $phone)) {
            return "Nomor HP harus terdiri dari 10-15 angka.";
        }
        if (strtolower($username) === "admin") {
            return "Username admin tidak dapat digunakan.";
        }
        if (!preg_match('/^[a-zA-Z0-9_]{3,20}$/', $username)) {
            return "Username harus 3-20 karakter dan hanya boleh berisi huruf, angka, atau underscore.";
        }
        if (!$this->isValidPassword($password)) {
            return "Password harus minimal 8 karakter serta memiliki huruf besar, huruf kecil, dan angka.";
        }
        if ($password !== $confirmPassword) {
            return "Konfirmasi password tidak sama.";
        }

        $users = $this->getUsers();
        foreach ($users as $user) {
            if (strtolower($user["username"]) === strtolower($username)) {
                return "Username sudah digunakan. Silakan pilih username lain.";
            }
            if (isset($user["email"]) && strtolower($user["email"]) === strtolower($email)) {
                return "Email sudah terdaftar. Gunakan email lain.";
            }
            if (isset($user["phone"]) && $user["phone"] === $phone) {
                return "Nomor HP sudah terdaftar. Gunakan nomor lain.";
            }
        }

        $users[] = [
            "name" => $name,
            "username" => $username,
            "email" => $email,
            "phone" => $phone,
            "password" => password_hash($password, PASSWORD_DEFAULT)
        ];

        if (!$this->saveUsers($users)) {
            return "Akun gagal disimpan. Pastikan folder project memiliki izin menulis.";
        }
        return true;
    }

    public function login($username, $password) {
        // Akun admin tetap menggunakan username dan password khusus.
        if ($username === "admin") {
            if ($password !== "admin123") {
                return false;
            }
            $_SESSION["login"] = [
                "username" => "admin",
                "name" => "Administrator",
                "role" => "admin"
            ];
            return true;
        }

        // User hanya dapat login jika sudah terdaftar.
        foreach ($this->getUsers() as $user) {
            if (strtolower($user["username"]) === strtolower(trim($username)) &&
                password_verify($password, $user["password"])) {
                $_SESSION["login"] = [
                    "username" => $user["username"],
                    "name" => $user["name"],
                    "role" => "user"
                ];
                return true;
            }
        }
        return false;
    }

    public function logout() {
        unset($_SESSION["login"]);
    }

    public function isLoggedIn() {
        return isset($_SESSION["login"]);
    }

    public function getUser() {
        return $_SESSION["login"] ?? null;
    }
}

// ================= CLASS AUTHORIZATION =================
class Authorization {
    public function canAccess($role, $action) {
        $access = [
            "admin" => ["view", "add", "update", "delete", "booking"],
            "user"  => ["view", "booking"]
        ];

        return isset($access[$role]) && in_array($action, $access[$role]);
    }
}

// ================= CLASS MOVIE =================
class Movie {
    public $title;
    public $genre;
    private $price;

    public function __construct($title, $genre, $price) {
        $this->title = $title;
        $this->genre = $genre;
        $this->price = $price;
    }

    public function getPrice() {
        return $this->price;
    }
}

// ================= CLASS CINEMA =================
class Cinema {
    public $name;
    protected $location;

    public function __construct($name, $location) {
        $this->name = $name;
        $this->location = $location;
    }

    public function getLocation() {
        return $this->location;
    }
}

// ================= CLASS CUSTOMER =================
class Customer {
    public $name;

    public function __construct($name) {
        $this->name = $name;
    }
}

// ================= CLASS BOOKING =================
class Booking {
    protected $customer;
    protected $movie;
    protected $cinema;
    protected $schedule;
    protected $tickets;

    public function __construct($customer, $movie, $cinema, $schedule, $tickets) {
        $this->customer = $customer;
        $this->movie = $movie;
        $this->cinema = $cinema;
        $this->schedule = $schedule;
        $this->tickets = $tickets;
    }

    public function calculateTotal() {
        return $this->movie->getPrice() * $this->tickets;
    }

    public function getBookingInfo() {
        return [
            "customer" => $this->customer->name,
            "movie" => $this->movie->title,
            "genre" => $this->movie->genre,
            "cinema" => $this->cinema->name,
            "location" => $this->cinema->getLocation(),
            "schedule" => $this->schedule,
            "tickets" => $this->tickets,
            "subtotal" => $this->movie->getPrice() * $this->tickets,
            "total" => $this->calculateTotal()
        ];
    }
}

// ================= CLASS PREMIUM BOOKING =================
class PremiumBooking extends Booking {
    public function calculateTotal() {
        return parent::calculateTotal() * 0.9;
    }
}

// ================= OBJECT =================
$auth = new Authentication();
$authorization = new Authorization();
$cinema = new Cinema("Cinema XXI", "Bandung");

// ================= DATA FILM =================
if (!isset($_SESSION["movies"])) {
    $_SESSION["movies"] = [
        1 => [
            "title" => "Avengers: Endgame",
            "genre" => "Action",
            "price" => 50000,
            "poster" => "images/avangers.jpeg"
        ],
        2 => [
            "title" => "The Hunger Games: Sunrise on the Reaping",
            "genre" => "Action",
            "price" => 40000,
            "poster" => "images/the hunger.jpeg"
        ],
        3 => [
            "title" => "Seporsi Mie Ayam Sebelum Mati",
            "genre" => "Drama",
            "price" => 45000,
            "poster" => "images/seporsi mie ayam.jpeg"
        ],
        4 => [
            "title" => "The Conjuring",
            "genre" => "Horror",
            "price" => 45000,
            "poster" => "images/conjuring.jpeg"
        ]
    ];
}


// ================= FIX PATH POSTER FILM =================
// Paksa alamat poster film bawaan agar session lama ikut diperbarui.
// Folder images harus berada satu folder dengan index.php.
$posterDefaults = [
    1 => "images/avangers.jpeg",
    2 => "images/the hunger.jpeg",
    3 => "images/seporsi mie ayam.jpeg",
    4 => "images/conjuring.jpeg"
];

foreach ($posterDefaults as $id => $poster) {
    if (isset($_SESSION["movies"][$id])) {
        $_SESSION["movies"][$id]["poster"] = $poster;
    }
}


$movies = &$_SESSION["movies"];

$error = "";
$success = "";
$page = $_GET["page"] ?? "login";
$receipt = null;
$editMovie = null;
$editId = 0;
$type = "regular";

// ================= FUNGSI UPLOAD POSTER =================
function uploadPoster($fieldName, &$error) {
    if (!isset($_FILES[$fieldName]) || $_FILES[$fieldName]["error"] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ($_FILES[$fieldName]["error"] !== UPLOAD_ERR_OK) {
        $error = "Poster gagal diunggah. Coba pilih gambar lagi.";
        return false;
    }

    if ($_FILES[$fieldName]["size"] > 5 * 1024 * 1024) {
        $error = "Ukuran poster maksimal 5 MB.";
        return false;
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($_FILES[$fieldName]["tmp_name"]);
    $allowed = ["image/jpeg" => "jpg", "image/png" => "png", "image/webp" => "webp"];

    if (!isset($allowed[$mime])) {
        $error = "Format poster harus JPG, PNG, atau WEBP.";
        return false;
    }

    $uploadDir = __DIR__ . "/uploads/posters/";
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0775, true)) {
        $error = "Folder poster tidak bisa dibuat. Periksa izin folder project.";
        return false;
    }

    $fileName = "poster_" . bin2hex(random_bytes(8)) . "." . $allowed[$mime];
    if (!move_uploaded_file($_FILES[$fieldName]["tmp_name"], $uploadDir . $fileName)) {
        $error = "Poster gagal disimpan. Periksa izin folder project.";
        return false;
    }

    return "uploads/posters/" . $fileName;
}

// ================= PROSES LOGIN DAN LOGOUT =================
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $action = $_POST["action"] ?? "";

    if ($action == "register") {
        $result = $auth->register(
            $_POST["name"] ?? "",
            $_POST["username"] ?? "",
            $_POST["email"] ?? "",
            $_POST["phone"] ?? "",
            $_POST["password"] ?? "",
            $_POST["confirm_password"] ?? ""
        );
        if ($result === true) {
            $success = "Pendaftaran berhasil! Silakan login menggunakan akun yang sudah dibuat.";
            $page = "login";
        } else {
            $error = $result;
            $page = "register";
        }
    }

    if ($action == "login") {
        $username = trim($_POST["username"] ?? "");
        $password = $_POST["password"] ?? "";

        if ($auth->login($username, $password)) {
            header("Location: index.php");
            exit;
        } else {
            $error = "Username atau password salah.";
        }
    }

    if ($action == "logout") {
        $auth->logout();
        header("Location: index.php");
        exit;
    }

    // Proses berikut hanya untuk pengguna yang sudah login
    if (in_array($action, ["add", "update", "delete", "booking"])) {
        if (!$auth->isLoggedIn()) {
            $error = "Silakan login terlebih dahulu.";
        } else {
            $user = $auth->getUser();

            if (!$authorization->canAccess($user["role"], $action)) {
                $error = "Akses ditolak. Kamu tidak memiliki izin untuk melakukan tindakan ini.";
            } else {
                // CREATE
                if ($action == "add") {
                    $title = trim($_POST["title"] ?? "");
                    $genre = trim($_POST["genre"] ?? "");
                    $price = (int)($_POST["price"] ?? 0);
                    $poster = uploadPoster("poster", $error);

                    if ($poster !== false && $title != "" && $genre != "" && $price > 0) {
                        $id = empty($movies) ? 1 : max(array_keys($movies)) + 1;
                        $movies[$id] = ["title" => $title, "genre" => $genre, "price" => $price, "poster" => $poster ?? ""];
                    } elseif ($error === "") {
                        $error = "Data film tidak valid. Periksa judul, genre, dan harga!";
                    }
                }

                // UPDATE
                if ($action == "update") {
                    $id = (int)($_POST["id"] ?? 0);
                    $title = trim($_POST["title"] ?? "");
                    $genre = trim($_POST["genre"] ?? "");
                    $price = (int)($_POST["price"] ?? 0);
                    $newPoster = uploadPoster("poster", $error);

                    if ($newPoster !== false && isset($movies[$id]) && $title != "" && $genre != "" && $price > 0) {
                        $oldPoster = $movies[$id]["poster"] ?? "";
                        $poster = $newPoster ?? $oldPoster;
                        $movies[$id] = ["title" => $title, "genre" => $genre, "price" => $price, "poster" => $poster];
                    } elseif ($error === "") {
                        $error = "Data film tidak valid. Periksa judul, genre, dan harga!";
                    }
                }

                // DELETE
                if ($action == "delete") {
                    $id = (int)($_POST["id"] ?? 0);
                    if (isset($movies[$id])) {
                        unset($movies[$id]);
                    }
                }

                // BOOKING
                if ($action == "booking") {
                    $name = trim($_POST["name"] ?? "");
                    $movieId = (int)($_POST["movie"] ?? 0);
                    $schedule = $_POST["schedule"] ?? "";
                    $tickets = (int)($_POST["tickets"] ?? 0);
                    $type = $_POST["type"] ?? "";

                    if ($name != "" && isset($movies[$movieId]) && $tickets >= 1 && $tickets <= 10 &&
                        in_array($schedule, ["13:00", "16:00", "19:00"]) && in_array($type, ["regular", "premium"])) {

                        $customer = new Customer($name);
                        $selectedMovie = new Movie($movies[$movieId]["title"], $movies[$movieId]["genre"], $movies[$movieId]["price"]);

                        if ($type == "premium") {
                            $booking = new PremiumBooking($customer, $selectedMovie, $cinema, $schedule, $tickets);
                        } else {
                            $booking = new Booking($customer, $selectedMovie, $cinema, $schedule, $tickets);
                        }
                        $receipt = $booking->getBookingInfo();
                    } else {
                        $error = "Booking gagal! Periksa kembali data yang dimasukkan.";
                    }
                }
            }
        }
    }
}

// ================= DATA EDIT =================
if (isset($_GET["edit"]) && $auth->isLoggedIn()) {
    $user = $auth->getUser();
    $editId = (int)$_GET["edit"];
    if ($authorization->canAccess($user["role"], "update") && isset($movies[$editId])) {
        $editMovie = $movies[$editId];
    }
}

function rupiah($angka) {
    return "Rp " . number_format($angka, 0, ",", ".");
}

function e($text) {
    return htmlspecialchars((string)$text, ENT_QUOTES, "UTF-8");
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Maison de Cinema</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background: #f7f3f3; margin: 0; color: #333; }
        header { background: #721c2b; color: white; text-align: center; padding: 25px 15px; }
        header h1 { margin: 0; }
        header p { margin-bottom: 0; }
        .container { width: 90%; max-width: 1000px; margin: 25px auto; }
        .card { background: white; padding: 20px; margin-bottom: 20px; border-radius: 8px; border: 1px solid #e4d5d7; }
        h2 { color: #721c2b; margin-top: 0; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th, td { border: 1px solid #ddd; padding: 10px; text-align: left; }
        th { background: #721c2b; color: white; }
        tr:nth-child(even) { background: #faf3f4; }
        input, select { width: 100%; padding: 10px; margin: 6px 0 15px; border: 1px solid #ccc; border-radius: 5px; }
        button, .btn { background: #721c2b; color: white; border: 0; padding: 9px 14px; border-radius: 5px; cursor: pointer; text-decoration: none; display: inline-block; font-size: 14px; }
        button:hover, .btn:hover { background: #4e111c; }
        .btn-edit { background: #a66b35; }
        .btn-delete { background: #b02a37; }
        .message { background: #f8d7da; color: #721c2b; padding: 12px; border-radius: 5px; margin-bottom: 15px; }
        .success-message { background: #d1e7dd; color: #0f5132; padding: 12px; border-radius: 5px; margin-bottom: 15px; }
        a { color: #721c2b; }
        .receipt { border: 2px dashed #721c2b; background: #fffafa; }
        .total { font-weight: bold; color: #721c2b; }
        .topbar { display: flex; justify-content: space-between; align-items: center; gap: 10px; flex-wrap: wrap; }
        .login-box { max-width: 420px; margin: 45px auto; }
        .small { color: #666; font-size: 13px; line-height: 1.6; }
        .movie-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(190px, 1fr)); gap: 18px; margin-top: 18px; }
        .movie-card { border: 1px solid #eadadd; border-radius: 10px; overflow: hidden; background: #fff; }
        .movie-poster { width: 100%; height: 270px; object-fit: cover; display: block; background: #721c2b; }
        .poster-placeholder { height: 270px; display: flex; align-items: center; justify-content: center; text-align: center; padding: 18px; color: white; background: linear-gradient(145deg, #4e111c, #a33b50); font-size: 20px; font-weight: bold; }
        .movie-info { padding: 13px; }
        .movie-info h3 { margin: 0 0 8px; color: #721c2b; font-size: 17px; }
        .movie-info p { margin: 5px 0; font-size: 14px; }
        .movie-actions { display: flex; gap: 7px; flex-wrap: wrap; margin-top: 12px; }
        .movie-actions form { margin: 0; }
        .admin-panels { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; align-items: start; }
        .admin-panels .card { margin-bottom: 20px; min-width: 0; }
        .admin-panels input, .admin-panels select { width: 100%; }
        @media (max-width: 750px) { .admin-panels { grid-template-columns: 1fr; gap: 0; } }
        footer { background: #721c2b; color: white; text-align: center; padding: 15px; }
        @media (max-width: 650px) { .container { width: 95%; } table { font-size: 12px; } th, td { padding: 7px; } }
    </style>
</head>
<body>
<header>
    <h1>Maison de Cinema</h1>
    <p>Book Your Movie Ticket</p>
    <p><?php echo e($cinema->name); ?> | <?php echo e($cinema->getLocation()); ?></p>
</header>

<div class="container">
<?php if (!$auth->isLoggedIn()) { ?>
    <div class="card login-box">
        <?php if ($page === "register") { ?>
            <h2>Daftar Akun</h2>
            <p>Buat akun terlebih dahulu untuk menggunakan Maison de Cinema.</p>
            <?php if ($error != "") { ?><div class="message"><?php echo e($error); ?></div><?php } ?>
            <form method="POST">
                <input type="hidden" name="action" value="register">
                <label>Nama Lengkap</label>
                <input type="text" name="name" placeholder="Masukkan nama lengkap" maxlength="60" required>
                <label>Username</label>
                <input type="text" name="username" placeholder="Buat username" minlength="3" maxlength="20" pattern="[a-zA-Z0-9_]+" required>
                <label>Email</label>
                <input type="email" name="email" placeholder="Masukkan email aktif" maxlength="100" required>
                <label>Nomor HP</label>
                <input type="tel" name="phone" placeholder="Contoh: 081234567890" pattern="[0-9]{10,15}" minlength="10" maxlength="15" title="Nomor HP harus terdiri dari 10-15 angka" required>
                <label>Password</label>
                <input type="password" name="password" placeholder="Buat password" minlength="8" required>
                <label>Konfirmasi Password</label>
                <input type="password" name="confirm_password" placeholder="Ulangi password" minlength="8" required>
                <p class="small">Ketentuan password: minimal 8 karakter, memiliki huruf besar, huruf kecil, dan angka.</p>
                <button type="submit">Daftar</button>
            </form>
            <p class="small">Sudah punya akun? <a href="?page=login">Login di sini</a>.</p>
        <?php } else { ?>
            <h2>Login</h2>
            <p>Silakan login untuk menggunakan Maison de Cinema.</p>
            <?php if ($error != "") { ?><div class="message"><?php echo e($error); ?></div><?php } ?>
            <?php if ($success != "") { ?><div class="success-message"><?php echo e($success); ?></div><?php } ?>
            <form method="POST">
                <input type="hidden" name="action" value="login">
                <label>Username</label>
                <input type="text" name="username" placeholder="Masukkan username" required>
                <label>Password</label>
                <input type="password" name="password" placeholder="Masukkan password" required>
                <button type="submit">Login</button>
            </form>
            <p class="small">Belum punya akun? <a href="?page=register">Daftar di sini</a>.</p>
            <p class="small"><b>Login Admin:</b> admin / admin123<br>Admin tidak perlu melakukan pendaftaran.</p>
        <?php } ?>
    </div>
<?php } else {
    $currentUser = $auth->getUser();
    $isAdmin = $currentUser["role"] == "admin";
?>
    <div class="card topbar">
        <div>
            <b>Halo, <?php echo e($currentUser["name"]); ?>!</b><br>
            <span class="small">Login sebagai: <?php echo e(ucfirst($currentUser["role"])); ?></span>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="logout">
            <button type="submit">Logout</button>
        </form>
    </div>

    <?php if ($error != "") { ?><div class="message"><?php echo e($error); ?></div><?php } ?>

    <div class="card">
        <h2>Daftar Film</h2>
        <p>Pilih film favoritmu!</p>
        <div class="movie-grid">
            <?php foreach ($movies as $id => $movie) { ?>
            <div class="movie-card">
                <?php if (!empty($movie["poster"])) { ?>
                    <img class="movie-poster" src="<?php echo e($movie["poster"]); ?>" alt="Poster <?php echo e($movie["title"]); ?>" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                    <div class="poster-placeholder" style="display:none;"><?php echo e($movie["title"]); ?></div>
                <?php } else { ?>
                    <div class="poster-placeholder"><?php echo e($movie["title"]); ?></div>
                <?php } ?>
                <div class="movie-info">
                    <h3><?php echo e($movie["title"]); ?></h3>
                    <p>Genre: <?php echo e($movie["genre"]); ?></p>
                    <p><b><?php echo rupiah($movie["price"]); ?></b></p>
                    <?php if ($isAdmin) { ?>
                    <div class="movie-actions">
                        <a class="btn btn-edit" href="?edit=<?php echo $id; ?>">Edit</a>
                        <form method="POST">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?php echo $id; ?>">
                            <button class="btn-delete" type="submit" onclick="return confirm('Hapus film ini?')">Hapus</button>
                        </form>
                    </div>
                    <?php } ?>
                </div>
            </div>
            <?php } ?>
        </div>
    </div>

    <?php if ($isAdmin) { ?>
    <div class="admin-panels">
    <div class="card">
        <h2><?php echo $editMovie ? "Edit Film" : "Tambah Film"; ?></h2>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="action" value="<?php echo $editMovie ? "update" : "add"; ?>">
            <?php if ($editMovie) { ?><input type="hidden" name="id" value="<?php echo $editId; ?>"><?php } ?>
            <label>Judul Film</label>
            <input type="text" name="title" value="<?php echo e($editMovie["title"] ?? ""); ?>" placeholder="Masukkan judul film" required>
            <label>Genre</label>
            <input type="text" name="genre" value="<?php echo e($editMovie["genre"] ?? ""); ?>" placeholder="Masukkan genre film" required>
            <label>Harga Tiket</label>
            <input type="number" name="price" min="1" value="<?php echo e($editMovie["price"] ?? ""); ?>" placeholder="Masukkan harga tiket" required>
            <label>Upload Poster Film</label>
            <input type="file" name="poster" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
            <p class="small">Pilih gambar poster dari komputer (JPG, PNG, atau WEBP, maksimal 5 MB). Jika sedang mengedit dan tidak memilih gambar baru, poster lama tetap digunakan.</p>
            <?php if (!empty($editMovie["poster"])) { ?>
                <p class="small">Poster saat ini:</p>
                <img src="<?php echo e($editMovie["poster"]); ?>" alt="Poster saat ini" style="width:100px; height:140px; object-fit:cover; border-radius:6px; margin-bottom:12px;">
            <?php } ?>
            <button type="submit"><?php echo $editMovie ? "Update Film" : "Tambah Film"; ?></button>
            <?php if ($editMovie) { ?><a class="btn" href="index.php">Batal</a><?php } ?>
        </form>
    </div>
    <?php } ?>

    <div class="card">
        <h2>Booking Tiket</h2>
        <p>Isi formulir untuk memesan tiket.</p>
        <form method="POST">
            <input type="hidden" name="action" value="booking">
            <label>Nama Pelanggan</label>
            <input type="text" name="name" placeholder="Masukkan nama" required>
            <label>Pilih Film</label>
            <select name="movie" required>
                <?php foreach ($movies as $id => $movie) { ?>
                <option value="<?php echo $id; ?>"><?php echo e($movie["title"]); ?> - <?php echo rupiah($movie["price"]); ?></option>
                <?php } ?>
            </select>
            <label>Jadwal</label>
            <select name="schedule" required>
                <option value="13:00">13:00 WIB</option>
                <option value="16:00">16:00 WIB</option>
                <option value="19:00">19:00 WIB</option>
            </select>
            <label>Jumlah Tiket</label>
            <input type="number" name="tickets" min="1" max="10" value="1" required>
            <label>Jenis Booking</label>
            <select name="type" required>
                <option value="regular">Regular</option>
                <option value="premium">Premium (Diskon 10%)</option>
            </select>
            <button type="submit">Booking Sekarang</button>
        </form>
    </div>
    <?php if ($isAdmin) { ?></div><?php } ?>

    <?php if ($receipt != null) { ?>
    <div class="card receipt">
        <h2>Booking Berhasil!</h2>
        <p>Detail Pemesanan</p>
        <table>
            <tr><td>Nama</td><td><?php echo e($receipt["customer"]); ?></td></tr>
            <tr><td>Film</td><td><?php echo e($receipt["movie"]); ?></td></tr>
            <tr><td>Genre</td><td><?php echo e($receipt["genre"]); ?></td></tr>
            <tr><td>Bioskop</td><td><?php echo e($receipt["cinema"]); ?></td></tr>
            <tr><td>Lokasi</td><td><?php echo e($receipt["location"]); ?></td></tr>
            <tr><td>Jadwal</td><td><?php echo e($receipt["schedule"]); ?> WIB</td></tr>
            <tr><td>Jumlah Tiket</td><td><?php echo e($receipt["tickets"]); ?></td></tr>
            <tr><td>Jenis Booking</td><td><?php echo e(ucfirst($type)); ?></td></tr>
            <tr><td>Subtotal</td><td><?php echo rupiah($receipt["subtotal"]); ?></td></tr>
            <?php if ($type == "premium") { ?><tr><td>Diskon</td><td>10%</td></tr><?php } ?>
            <tr class="total"><td>Total Pembayaran</td><td><?php echo rupiah($receipt["total"]); ?></td></tr>
        </table>
        <p>Terima kasih sudah memesan. Selamat menonton!</p>
    </div>
    <?php } ?>
<?php } ?>
</div>
<footer><p>&copy; Maison de Cinema</p></footer>
</body>
</html>
