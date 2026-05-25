<?php
session_start();

	include("php/db_connect.php");
	include("php/core.php");

	validate_login();
?>

<!DOCTYPE html>
<html>
<head>
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<link rel="stylesheet" href="css/style.css">
	<script src="js/DOMHandlers.js"></script>

	<script src="https://www.gstatic.com/firebasejs/8.6.1/firebase-app.js"></script>
	<script src="https://www.gstatic.com/firebasejs/8.6.1/firebase-messaging.js"></script>
</head>


<body>
<?php include 'header.php';?>
<div class="main">
	<h2>Welcome, <?php echo $_SESSION['name']?></h2>

	<form id="registrationForm" onsubmit="return false">
		<?php 
		if(isset($_SESSION['registered'])){
			echo '<input type="submit" value="De-register" id="deleteRegistrationButton" class="button">';
		}
		else{
			echo '<input type="submit" value="Register" id="createRegistrationButton" class="button">';
		}
		?>
	</form>
</div>

<script>
	Data.addFormListener(Data.DBSetOperations.DeleteRegistration, "deleteRegistrationButton", "registrationForm", function(queryWriter){
		queryWriter.pushData(function(){});
	});

	Data.addFormListener(Data.DBSetOperations.CreateRegistration, "createRegistrationButton", "registrationForm", function(queryWriter){
		const firebaseConfig = {
			apiKey: "AIzaSyC0-Spp7O5QqS_f37bkm3nAFVgXgi3sLP8",
			authDomain: "origohr-7ae84.firebaseapp.com",
			projectId: "origohr-7ae84",
			storageBucket: "origohr-7ae84.appspot.com",
			messagingSenderId: "869432576413",
			appId: "1:869432576413:web:27bb2ab4a07db750048774",
			measurementId: "G-SN2412LG2Z"
		};

		firebase.initializeApp(firebaseConfig);
		const messaging = firebase.messaging();

		messaging
		.requestPermission()
		.then(() => {
			return messaging.getToken();
		})
		.then((token) => {
			queryWriter.addFormData("token", token);
			queryWriter.pushData(function(){});
		})
		.catch((error) => {
			console.log(error);
			alert("Failed to activate notifications!");
		});
	});
</script>

</body>
</html>
