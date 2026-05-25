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
	<script src="js/Enums.js"></script>

	<script src="js/crypto/core.js"></script>
	<script src="js/crypto/sha256.js"></script>
</head>

<body>
<?php include 'header.php';?>
<div class="main">
	</br><form id="userForm">
		<label for="userName">Username:</label><input type="text" id="userName" name="userName"
			value=<?php echo $_SESSION["userName"]?> disabled class="input-small"></br>
		<label for="role">Role:</label><select name="role" id="role" disabled class="input-small"></select></br></br>

		<label for="firstName">First Name:</label><input type="text" id="firstName" name="firstName" class="input-small"></br>
		<label for="fatherInitial">Father Initial:</label><input type="text" id="fatherInitial" name="fatherInitial" class="input-small"></br>
		<label for="lastName">Last Name:</label><input type="text" id="lastName" name="lastName" class="input-small"></br>
		<label for="nationalId">National ID:</label><input type="text" id="nationalId" name="nationalId" class="input-small"></br></br>

		<label for="contractStart">Contract Start:</label><input type="date" id="contractStart" name="contractStart" disabled class="input-small"></br>
		<label for="contractEnd">Contract End:</label><input type="date" id="contractEnd" name="contractEnd" disabled class="input-small"></br></br>

		<input type="submit" value="Update" id="updateButton" class="button"/>
	</form> </br></br></br>

	<form id="passwordForm">
		<label for="password">Password:</label><input type="password" id="password" name="password" class="input-small"></br>
		<label for="oldPassword">Old Password:</label><input type="password" id="oldPassword" name="oldPassword" class="input-small"></br></br>

		<input type="submit" value="Reset Password" id="passwordResetButton" class="button"/>
	</form> 
</div>

<script type="text/JavaScript">
	let roleElement = document.getElementById("role");
	for (const [key, value] of Enums.Roles) {
		const newOption = document.createElement("option");
        newOption.value = key;
        newOption.text = value;
        roleElement.appendChild(newOption);
	}

	const username = document.getElementById("userName").value;
	let UserData = new Data.DataQuerryReader(Data.DBGetOperations.UserData, "", function(){
		if(UserData.length == 1){
			let userData = UserData.entry(0);

			document.getElementById("role").value = userData.value("role");
			document.getElementById("firstName").value = userData.value("firstName");
			document.getElementById("fatherInitial").value = userData.value("fatherInitial");
			document.getElementById("lastName").value = userData.value("lastName");
			document.getElementById("nationalId").value = userData.value("nationalId");

			document.getElementById("contractStart").valueAsDate = new Date(userData.value("contractStart"));
			document.getElementById("contractEnd").valueAsDate = new Date(userData.value("contractEnd"));

			Data.addFormListener(Data.DBSetOperations.UpdateUser, "updateButton", "userForm", function(queryWriter){
				queryWriter.addFormData("userName", userData.value("username"));

				queryWriter.validateStringMinLength("firstName", 4, "First name");
				queryWriter.validateStringMaxLength("firstName", 70, "First name");
				queryWriter.validateStringContainsOnly("firstName", /^[a-zA-Z]+$/, "First name", "letters");
				queryWriter.validateStringMinLength("lastName", 4, "Last name");
				queryWriter.validateStringMaxLength("lastName", 30, "Last name");
				queryWriter.validateStringContainsOnly("lastName", /^[a-zA-Z]+$/, "Last name", "letters");
				//queryWriter.validateStringLength("nationalId", 13, "National ID must contain 13 numbers!");
				queryWriter.validateStringContainsOnly("nationalId", /^[0-9]+$/, "National ID", "numbers");
				queryWriter.validateStringLength("fatherInitial", 1, "Father initial");
				queryWriter.validateStringContainsOnly("fatherInitial", /^[A-Z]+$/, "Father initial", "a single uppercase letter");

				queryWriter.pushData(function(){});
			});

			Data.addFormListener(Data.DBSetOperations.UpdatePassword, "passwordResetButton", "passwordForm", function(queryWriter){
				let newPassword = document.getElementById("password").value;
				if(newPassword.length < 21 && newPassword.length > 5){

					const encryptedOldPassword = CryptoJS.SHA256(document.getElementById("oldPassword").value);
					if(encryptedOldPassword == userData.value("password") || userData.value("password") == ""){
						queryWriter.addFormData("userName", userData.value("username"));
						const password = document.getElementById("password").value;
						queryWriter.addFormData("password", password.toString());
						queryWriter.pushData(function(){});
					}
					else{
						alert("Old password is incorrect!");
					}
				}
				else{
					alert("New password must contain between 6 and 20 characters!");
				}
			}, true);
		}
	});

</script>

</body>
</html>
