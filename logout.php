<?php
// logout.php - Destroy user session

session_start();
session_destroy();

echo "<script>
        alert('You have been logged out successfully.');
        window.location.href = 'index.html';
      </script>";
?>