<?php
session_start();

	include("php/core.php");
	validate_login();
	
?>

<!DOCTYPE html>
<html>
<body>

<?php include 'header.php';?>

<div class="main">
<p id="response"></p>
</div>

<script>
const urlParams = new URLSearchParams(window.location.search);
const responseText = urlParams.get('rs');
document.getElementById("response").textContent = responseText;
</script>

</body>
</html>