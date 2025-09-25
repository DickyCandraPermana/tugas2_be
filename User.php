<?php

require_once "db.php";

class User
{

  static function register(PDO $db, $data)
  {
    $username = $data['username'];
    $password = password_hash($data['password'], PASSWORD_BCRYPT); // hash password

    try {
      $stmt = $db->prepare('INSERT INTO user (username, password) VALUES (:username, :password)');
      $stmt->bindValue(':username', $username, PDO::PARAM_STR);
      $stmt->bindValue(':password', $password, PDO::PARAM_STR);

      if ($stmt->execute()) {
        return true;
      } else {
        return false;
      }
    } catch (PDOException $e) {
      echo "Error: " . $e->getMessage();
      return false;
    }
  }


  static function login(PDO $db, $data)
  {
    $username = $data['username'];
    $password = $data['password'];

    try {
      $stmt = $db->prepare('SELECT * FROM user WHERE username = :username');
      $stmt->bindValue(':username', $username, PDO::PARAM_STR);
      $stmt->execute();
      $user = $stmt->fetch(PDO::FETCH_ASSOC);

      if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        return true;
      } else {
        return false;
      }
    } catch (PDOException $e) {
      echo "Error: " . $e->getMessage();
      return false;
    }
  }

  static function logout()
  {
    session_start();
    session_unset();
    session_destroy();
    header('Location: index.php');
    exit();
  }
}
