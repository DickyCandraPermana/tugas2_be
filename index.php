<?php
session_start();

require_once 'Form.php';
require_once 'Layout.php';
require_once 'db.php';
require_once 'User.php';

function getDataByTable(string $table, array $selections, PDO $db): array
{
  if (count($selections) < 2) {
    throw new InvalidArgumentException("Selections must have at least 2 columns");
  }

  $query = "SELECT " . implode(", ", $selections) . " FROM $table";

  $stmt = $db->query($query);
  $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

  $result = [];
  foreach ($data as $item) {
    $result[$item[$selections[0]]] = $item[$selections[1]];
  }

  return $result;
}

function getBookingsByUser(PDO $db, int $userId): array
{
  $query = "
    SELECT 
      b.id, 
      b.tanggal, 
      j.mulai, 
      j.berakhir, 
      b.total 
    FROM 
      booking b 
      JOIN jadwal j ON b.id_jadwal = j.id 
    WHERE 
      b.id_user = :user_id 
    ORDER BY 
      b.tanggal DESC
  ";

  $stmt = $db->prepare($query);
  $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
  $stmt->execute();
  $bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

  $result = [];
  foreach ($bookings as $booking) {
    $serviceQuery = "
      SELECT 
        s.nama 
      FROM 
        detail_booking db 
        JOIN service s ON db.id_service = s.id 
      WHERE 
        db.id_booking = :booking_id
    ";
    $serviceStmt = $db->prepare($serviceQuery);
    $serviceStmt->bindValue(':booking_id', $booking['id'], PDO::PARAM_INT);
    $serviceStmt->execute();
    $services = $serviceStmt->fetchAll(PDO::FETCH_COLUMN);
    $booking['services'] = implode(', ', $services);
    $result[] = $booking;
  }

  return $result;
}


$app = new Layout();

// handle POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  global $db;
  switch ($_POST['action']) {
    case 'login':
      if (User::login($db, $_POST)) {
        header('Location: index.php');
        exit();
      } else {
        $app->addContent("Login failed");
      }
      break;
    case 'register':
      if ($_POST['password'] === $_POST['password_confirmation']) {
        if (User::register($db, $_POST)) {
          header('Location: index.php?page=login');
          exit();
        } else {
          $app->addContent("Register failed");
        }
      } else {
        $app->addContent("Password confirmation does not match");
      }
      break;
    case 'booking':
      if (isset($_SESSION['user_id'])) {
        $id_user = $_SESSION['user_id'];
        $id_jadwal = $_POST['jam'];
        $tanggal = $_POST['date'];
        $services = $_POST['service'];
        $total = 0;

        // Calculate total price
        $query = "SELECT harga FROM service WHERE id IN (" . implode(',', array_map('intval', $services)) . ")";
        $stmt = $db->query($query);
        $prices = $stmt->fetchAll(PDO::FETCH_COLUMN);
        foreach ($prices as $price) {
          $total += $price;
        }

        try {
          $db->beginTransaction();

          // Insert into booking table
          $stmt = $db->prepare("INSERT INTO booking (id_user, id_jadwal, tanggal, total) VALUES (:id_user, :id_jadwal, :tanggal, :total)");
          $stmt->bindValue(':id_user', $id_user, PDO::PARAM_INT);
          $stmt->bindValue(':id_jadwal', $id_jadwal, PDO::PARAM_INT);
          $stmt->bindValue(':tanggal', $tanggal, PDO::PARAM_STR);
          $stmt->bindValue(':total', $total, PDO::PARAM_INT);
          $stmt->execute();
          $id_booking = $db->lastInsertId();

          // Insert into detail_booking table
          $stmt = $db->prepare("INSERT INTO detail_booking (id_booking, id_service) VALUES (:id_booking, :id_service)");
          foreach ($services as $id_service) {
            $stmt->bindValue(':id_booking', $id_booking, PDO::PARAM_INT);
            $stmt->bindValue(':id_service', $id_service, PDO::PARAM_INT);
            $stmt->execute();
          }

          $db->commit();
          $app->addContent("Booking successful!");
        } catch (PDOException $e) {
          $db->rollBack();
          $app->addContent("Booking failed: " . $e->getMessage());
        }
      } else {
        header('Location: index.php?page=login');
        exit();
      }
      break;
  }
}

// Navigation
$app->addContent('<div class="bg-white shadow-md rounded-lg p-6">');

if (isset($_SESSION['user_id'])) {
  $app->addContent("<h2 class=\"text-2xl font-bold mb-4\">Welcome, " . $_SESSION['username'] . "!</h2>");
  $app->addContent('<nav class="flex space-x-4 mb-4"><a href="index.php?page=booking" class="text-indigo-600 hover:text-indigo-800">Booking</a>');
  $app->addContent('<a href="index.php?page=logout" class="text-indigo-600 hover:text-indigo-800">Logout</a></nav>');

  // Display bookings
  global $db;
  $bookings = getBookingsByUser($db, $_SESSION['user_id']);
  if (!empty($bookings)) {
    $table = "<h3 class=\"text-xl font-bold mb-2\">Your Bookings</h3><div class=\"overflow-x-auto\"><table class=\"min-w-full bg-white border border-gray-200\"><thead><tr><th class=\"px-4 py-2 border-b\">Date</th><th class=\"px-4 py-2 border-b\">Time</th><th class=\"px-4 py-2 border-b\">Services</th><th class=\"px-4 py-2 border-b\">Total</th></tr></thead><tbody>";
    foreach ($bookings as $booking) {
      $table .= "<tr class=\"hover:bg-gray-100\">";
      $table .= "<td class=\"px-4 py-2 border-b\">" . htmlspecialchars($booking['tanggal']) . "</td>";
      $table .= "<td class=\"px-4 py-2 border-b\">" . htmlspecialchars(substr($booking['mulai'], 0, 5)) . " - " . htmlspecialchars(substr($booking['berakhir'], 0, 5)) . "</td>";
      $table .= "<td class=\"px-4 py-2 border-b\">" . htmlspecialchars($booking['services']) . "</td>";
      $table .= "<td class=\"px-4 py-2 border-b\">" . htmlspecialchars($booking['total']) . "</td>";
      $table .= "</tr>";
    }
    $table .= "</tbody></table></div>";
    $app->addContent($table);
  }

} else {
  $app->addContent('<nav class="flex space-x-4"><a href="index.php?page=login" class="text-indigo-600 hover:text-indigo-800">Login</a>');
  $app->addContent('<a href="index.php?page=register" class="text-indigo-600 hover:text-indigo-800">Register</a></nav>');
}

// handle GET
switch ($_GET['page'] ?? 'home') {
  case 'login':
    $app->addContent('<h2 class="text-2xl font-bold mb-4">Login</h2>');
    $form = new Form("/", "post");
    $form->addHidden("action", "login");
    $form->addInput(new Input("Username", "username", "username"), "text");
    $form->addInput(new Input("Password", "password", "password"), "password");
    $form->addSubmit("Log in");
    $app->addContent($form->render());
    break;
  case 'register':
    $app->addContent('<h2 class="text-2xl font-bold mb-4">Register</h2>');
    $form = new Form("/", "post");
    $form->addHidden("action", "register");
    $form->addInput(new Input("Username", "username", "username"), "text");
    $form->addInput(new Input("Password", "password", "password"), "password");
    $form->addInput(new Input("Password Confirmation", "password_confirmation", "password_confirmation"), "password");
    $form->addSubmit("Register");
    $app->addContent($form->render());
    break;
  case 'logout':
    User::logout();
    break;
  case 'booking':
    $app->addContent('<h2 class="text-2xl font-bold mb-4">Booking</h2>');
    global $db;
    $form = new Form('/', 'post');
    $form->addHidden("action", "booking");
    $form->addInput(new Input("Tanggal", "date", "date"), "date");
    $form->addRadioInput(new InputMulti("Jam", "jam", "jam", getDataByTable('jadwal', ['id', 'mulai'], $db)));
    $form->addSelect(new InputMulti("Panjang rambut", "panjang_rambut", "panjang_rambut", ['panjang' => "Panjang", 'sedang' => "Sedang", "pendek" => "Pendek"]));
    $form->addCheckBox(new InputMulti("Layanan", "service", "service", getDataByTable('service', ['id', 'nama'], $db)));
    $form->addTextArea(new Input("Catatan", "catatan", "catatan"));
    $form->addSubmit("Pesan");
    $app->addContent($form->render());
    break;
  default:
    if (!isset($_SESSION['user_id'])) {
      $app->addContent("<h1 class=\"text-3xl font-bold mb-4\">Selamat datang di Yessa Salon</h1>");
      $app->addContent("<p class=\"text-gray-600\">Silakan login atau register untuk melanjutkan.</p>");
    }
    break;
}

$app->addContent('</div>');
$app->render();
