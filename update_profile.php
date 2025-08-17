<?php
include '../components/connect.php';
include 'admin_manager.php';

session_start();

$admin_id = $_SESSION['admin_id'];

if (!isset($admin_id)) {
   header('location:admin_login.php');
   exit;
}

$profileManager = new AdminProfileManager($conn);
$profile = $profileManager->getProfile($admin_id);

if (isset($_POST['submit'])) {
    $profileManager->updateProfile($admin_id, [
        'name' => $_POST['name'],
        'prev_pass' => $_POST['prev_pass'],
        'old_pass' => $_POST['old_pass'] ?? '',
        'new_pass' => $_POST['new_pass'] ?? '',
        'confirm_pass' => $_POST['confirm_pass'] ?? ''
    ]);
}

$messages = $profileManager->getMessages();
?>

<!DOCTYPE html>
<html lang="en">
<head>
   <meta charset="UTF-8">
   <title>Update Profile | Admin</title>
   <meta name="viewport" content="width=device-width, initial-scale=1.0">
   <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.1/css/all.min.css">
   <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;700&display=swap" rel="stylesheet">
   <link rel="stylesheet" href="../css/admin_update.css">
</head>
<body>

<?php include '../components/admin_navbar.php'; ?>

<section class="form-container">
   <form action="" method="post" onsubmit="return validateForm();">
      <h3>Update Profile</h3>

      <?php if (!empty($messages)): ?>
         <?php foreach ($messages as $msg): ?>
            <div class="message"><?= htmlspecialchars($msg) ?></div>
         <?php endforeach; ?>
      <?php endif; ?>

      <input type="hidden" name="prev_pass" value="<?= $profile['password'] ?>">

      <input type="text" name="name" value="<?= htmlspecialchars($profile['name']) ?>" 
             required placeholder="Enter your username" maxlength="20" class="box" 
             oninput="this.value = this.value.replace(/\s/g, '')">

      <div class="password-toggle">
         <input type="password" name="old_pass" placeholder="Enter old password" 
                maxlength="20" class="box" id="old_pass">
         <i class="fa fa-eye" onclick="toggleVisibility('old_pass', this)"></i>
      </div>

      <div class="password-toggle">
         <input type="password" name="new_pass" placeholder="Enter new password" 
                maxlength="20" class="box" id="new_pass">
         <i class="fa fa-eye" onclick="toggleVisibility('new_pass', this)"></i>
      </div>

      <div class="password-toggle">
         <input type="password" name="confirm_pass" placeholder="Confirm the password" 
                maxlength="20" class="box" id="confirm_pass">
         <i class="fa fa-eye" onclick="toggleVisibility('confirm_pass', this)"></i>
      </div>

      <input type="submit" value="Update Now" class="btn" name="submit">
   </form>
</section>

<script>
function toggleVisibility(fieldId, icon) {
   const field = document.getElementById(fieldId);
   if (field.type === "password") {
      field.type = "text";
      icon.classList.replace("fa-eye", "fa-eye-slash");
   } else {
      field.type = "password";
      icon.classList.replace("fa-eye-slash", "fa-eye");
   }
}

function validateForm() {
   const newPass = document.getElementById("new_pass").value;
   const confirmPass = document.getElementById("confirm_pass").value;

   if (newPass && newPass.length < 6) {
      alert("New password must be at least 6 characters long!");
      return false;
   }

   if (newPass !== confirmPass) {
      alert("New password and confirm password do not match!");
      return false;
   }

   return true;
}
</script>

<script src="../js/admin_script.js"></script>
</body>
</html>