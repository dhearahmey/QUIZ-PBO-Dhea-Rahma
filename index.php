
<?php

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
            "subtotal" => $this->calculateTotal(),
            "total" => $this->calculateTotal()
        ];
    }
}

// ================= CLASS PREMIUM =================
class PremiumBooking extends Booking {
    public function calculateTotal() {
        return parent::calculateTotal() * 0.9;
    }
}

// ================= DATA FILM =================
if (!isset($_SESSION['movies'])) {
    $_SESSION['movies'] = [
        1 => ["title" => "Avengers: Endgame", "genre" => "Action", "price" => 50000],
        2 => ["title" => "The Hunger Games: Sunrise on the Reaping", "genre" => "Action", "price" => 40000],
        3 => ["title" => "Seporsi Mie Ayam Sebelum Mati", "genre" => "Drama", "price" => 45000],
        4 => ["title" => "The Conjuring", "genre" => "Horror", "price" => 45000]
    ];
}

$movies = &$_SESSION['movies'];
$cinema = new Cinema("Cinema XXI", "Bandung");

$error = "";
$receipt = null;
$editMovie = null;
$editId = 0;

// ================= PROSES CRUD =================
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $action = $_POST['action'] ?? '';

    // CREATE
    if ($action == "add") {
        $title = trim($_POST['title'] ?? '');
        $genre = trim($_POST['genre'] ?? '');
        $price = (int)($_POST['price'] ?? 0);

        if ($title != "" && $genre != "" && $price > 0) {
            $id = empty($movies) ? 1 : max(array_keys($movies)) + 1;

            $movies[$id] = [
                "title" => $title,
                "genre" => $genre,
                "price" => $price
            ];
        } else {
            $error = "Data film tidak valid!";
        }
    }

    // UPDATE
    if ($action == "update") {
        $id = (int)($_POST['id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $genre = trim($_POST['genre'] ?? '');
        $price = (int)($_POST['price'] ?? 0);

        if (isset($movies[$id]) && $title != "" && $genre != "" && $price > 0) {
            $movies[$id] = [
                "title" => $title,
                "genre" => $genre,
                "price" => $price
            ];
        } else {
            $error = "Data film tidak valid!";
        }
    }

    // DELETE
    if ($action == "delete") {
        $id = (int)($_POST['id'] ?? 0);
        unset($movies[$id]);
    }

    // BOOKING
    if ($action == "booking") {
        $name = trim($_POST['name'] ?? '');
        $movieId = (int)($_POST['movie'] ?? 0);
        $schedule = $_POST['schedule'] ?? '';
        $tickets = (int)($_POST['tickets'] ?? 0);
        $type = $_POST['type'] ?? '';

        if (
            $name != "" &&
            isset($movies[$movieId]) &&
            $tickets >= 1 && $tickets <= 10 &&
            in_array($schedule, ["13:00", "16:00", "19:00"]) &&
            in_array($type, ["regular", "premium"])
        ) {
            $customer = new Customer($name);

            $selectedMovie = new Movie(
                $movies[$movieId]['title'],
                $movies[$movieId]['genre'],
                $movies[$movieId]['price']
            );

            if ($type == "premium") {
                $booking = new PremiumBooking(
                    $customer, $selectedMovie, $cinema, $schedule, $tickets
                );
            } else {
                $booking = new Booking(
                    $customer, $selectedMovie, $cinema, $schedule, $tickets
                );
            }

            $receipt = $booking->getBookingInfo();
        } else {
            $error = "Booking gagal! Periksa kembali data.";
        }
    }
}

// ================= DATA EDIT =================
if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];

    if (isset($movies[$editId])) {
        $editMovie = $movies[$editId];
    }
}

// ================= FUNGSI BANTUAN =================
function rupiah($angka) {
    return "Rp " . number_format($angka, 0, ',', '.');
}

function e($text) {
    return htmlspecialchars((string)$text, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cinema Booking</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f7f3f3;
            margin: 0;
            color: #333;
        }

        header {
            background: #721c2b;
            color: white;
            text-align: center;
            padding: 25px;
        }

        header h1 {
            margin: 0;
        }

        header p {
            margin-bottom: 0;
        }

        .container {
            width: 90%;
            max-width: 1000px;
            margin: 25px auto;
        }

        .card {
            background: white;
            padding: 20px;
            margin-bottom: 20px;
            border-radius: 8px;
            border: 1px solid #e4d5d7;
        }

        h2 {
            color: #721c2b;
            margin-top: 0;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }

        th, td {
            border: 1px solid #ddd;
            padding: 10px;
            text-align: left;
        }

        th {
            background: #721c2b;
            color: white;
        }

        tr:nth-child(even) {
            background: #faf3f4;
        }

        input, select {
            width: 100%;
            padding: 10px;
            margin: 6px 0 15px;
            border: 1px solid #ccc;
            border-radius: 5px;
            box-sizing: border-box;
        }

        button, .btn {
            background: #721c2b;
            color: white;
            border: none;
            padding: 9px 14px;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            font-size: 14px;
        }

        button:hover, .btn:hover {
            background: #4e111c;
        }

        .btn-edit {
            background: #a66b35;
        }

        .btn-delete {
            background: #b02a37;
        }

        .message {
            background: #f8d7da;
            color: #721c2b;
            padding: 12px;
            border-radius: 5px;
        }

        .receipt {
            border: 2px dashed #721c2b;
            background: #fffafa;
        }

        .receipt table th {
            background: #721c2b;
        }

        .total {
            font-weight: bold;
            color: #721c2b;
        }

        footer {
            background: #721c2b;
            color: white;
            text-align: center;
            padding: 15px;
        }

        @media (max-width: 600px) {
            .container {
                width: 95%;
            }

            table {
                font-size: 13px;
            }

            th, td {
                padding: 7px;
            }
        }
    </style>
</head>

<body>

<header>
    <h1>CINEMA BOOKING</h1>
    <p>Book Your Movie Ticket</p>
    <p><?php echo e($cinema->name); ?> | <?php echo e($cinema->getLocation()); ?></p>
</header>

<div class="container">

    <!-- DAFTAR FILM -->
    <div class="card">
        <h2>Daftar Film</h2>
        <p>Pilih film favoritmu!</p>

        <table>
            <tr>
                <th>No</th>
                <th>Judul Film</th>
                <th>Genre</th>
                <th>Harga</th>
                <th>Aksi</th>
            </tr>

            <?php $no = 1; foreach ($movies as $id => $movie) { ?>
            <tr>
                <td><?php echo $no++; ?></td>
                <td><?php echo e($movie['title']); ?></td>
                <td><?php echo e($movie['genre']); ?></td>
                <td><?php echo rupiah($movie['price']); ?></td>
                <td>
                    <a class="btn btn-edit" href="?edit=<?php echo $id; ?>">Edit</a>

                    <form method="POST" style="display:inline;">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?php echo $id; ?>">
                        <button class="btn-delete" type="submit"
                            onclick="return confirm('Hapus film ini?')">
                            Hapus
                        </button>
                    </form>
                </td>
            </tr>
            <?php } ?>
        </table>
    </div>

    <!-- TAMBAH / EDIT FILM -->
    <div class="card">
        <h2><?php echo $editMovie ? "Edit Film" : "Tambah Film"; ?></h2>

        <form method="POST">
            <input type="hidden" name="action"
                value="<?php echo $editMovie ? 'update' : 'add'; ?>">

            <?php if ($editMovie) { ?>
                <input type="hidden" name="id" value="<?php echo $editId; ?>">
            <?php } ?>

            <label>Judul Film</label>
            <input type="text" name="title"
                value="<?php echo e($editMovie['title'] ?? ''); ?>"
                placeholder="Masukkan judul film" required>

            <label>Genre</label>
            <input type="text" name="genre"
                value="<?php echo e($editMovie['genre'] ?? ''); ?>"
                placeholder="Masukkan genre film" required>

            <label>Harga Tiket</label>
            <input type="number" name="price" min="1"
                value="<?php echo e($editMovie['price'] ?? ''); ?>"
                placeholder="Masukkan harga tiket" required>

            <button type="submit">
                <?php echo $editMovie ? "Update Film" : "Tambah Film"; ?>
            </button>

            <?php if ($editMovie) { ?>
                <a class="btn" href="index.php">Batal</a>
            <?php } ?>
        </form>
    </div>

    <!-- BOOKING TIKET -->
    <div class="card">
        <h2>Booking Tiket</h2>
        <p>Isi formulir untuk memesan tiket.</p>

        <form method="POST">
            <input type="hidden" name="action" value="booking">

            <label>Nama Pelanggan</label>
            <input type="text" name="name"
                placeholder="Masukkan nama" required>

            <label>Pilih Film</label>
            <select name="movie" required>
                <?php foreach ($movies as $id => $movie) { ?>
                    <option value="<?php echo $id; ?>">
                        <?php echo e($movie['title']); ?> -
                        <?php echo rupiah($movie['price']); ?>
                    </option>
                <?php } ?>
            </select>

            <label>Jadwal</label>
            <select name="schedule" required>
                <option value="13:00">13:00 WIB</option>
                <option value="16:00">16:00 WIB</option>
                <option value="19:00">19:00 WIB</option>
            </select>

            <label>Jumlah Tiket</label>
            <input type="number" name="tickets"
                min="1" max="10" value="1" required>

            <label>Jenis Booking</label>
            <select name="type" required>
                <option value="regular">Regular</option>
                <option value="premium">Premium (Diskon 10%)</option>
            </select>

            <button type="submit">Booking Sekarang</button>
        </form>
    </div>

    <!-- PESAN ERROR -->
    <?php if ($error != "") { ?>
        <div class="message">
            <?php echo e($error); ?>
        </div>
    <?php } ?>

    <!-- STRUK BOOKING -->
    <?php if ($receipt != null) { ?>
    <div class="card receipt">
        <h2>Booking Berhasil!</h2>
        <p>Detail Pemesanan</p>

        <table>
            <tr><td>Nama</td><td><?php echo e($receipt['customer']); ?></td></tr>
            <tr><td>Film</td><td><?php echo e($receipt['movie']); ?></td></tr>
            <tr><td>Genre</td><td><?php echo e($receipt['genre']); ?></td></tr>
            <tr><td>Bioskop</td><td><?php echo e($receipt['cinema']); ?></td></tr>
            <tr><td>Lokasi</td><td><?php echo e($receipt['location']); ?></td></tr>
            <tr><td>Jadwal</td><td><?php echo e($receipt['schedule']); ?> WIB</td></tr>
            <tr><td>Jumlah Tiket</td><td><?php echo e($receipt['tickets']); ?></td></tr>
            <tr><td>Subtotal</td><td><?php echo rupiah($receipt['subtotal']); ?></td></tr>

            <?php if ($type == "premium") { ?>
                <tr><td>Diskon</td><td>10%</td></tr>
            <?php } ?>

            <tr class="total">
                <td>Total Pembayaran</td>
                <td><?php echo rupiah($receipt['total']); ?></td>
            </tr>
        </table>

        <p>Terima kasih sudah memesan. Selamat menonton!</p>
    </div>
    <?php } ?>

</div>

<footer>
    <p>&copy; 2026 Cinema Booking</p>
</footer>

</body>
</html>
