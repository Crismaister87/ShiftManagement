<?php
	session_start();

	include("php/db_connect.php");
	include("php/core.php");

	validate_login();
	validate_role(2);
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
	</br><table id="userTable"></table>

	<div id="userModal" class="modal">
		<div class="modal-content-base modal-content-users">
			<form id="userForm">
				<label for="userName">Username:</label><input type="text" id="userName" name="userName" class="input-small"></br>
				<label for="role">Role:</label><select name="role" id="role" class="input-small"></select></br>
				<label for="password">Password:</label><input type="password" id="password" name="password" class="input-small"></br></br>

				<label for="firstName">First Name:</label><input type="text" id="firstName" name="firstName" class="input-small"></br>
				<label for="fatherInitial">Father Initial:</label><input type="text" id="fatherInitial" name="fatherInitial" class="input-small"></br>
				<label for="lastName">Last Name:</label><input type="text" id="lastName" name="lastName" class="input-small"></br>
				<label for="nationalId">National ID:</label><input type="text" id="nationalId" name="nationalId" class="input-small"></br></br>

				<label for="contractStart">Contract Start:</label><input type="date" id="contractStart" name="contractStart" class="input-small"></br>
				<label for="contractEnd">Contract End:</label><input type="date" id="contractEnd" name="contractEnd" class="input-small"></br>
				Work Hours: <input type="number" name="workHours" id="workHours" min="0" max="744" class="input-small-workhours">
				</input>hours<input type="number" name="workMinutes" id="workMinutes" min="0" max="59" class="input-small-workhours"></input>minutes</br></br>
				

				<label for="activeUser">Active:</label><input type="checkbox" id="activeUser" name="activeUser" checked></br>
				<input type="submit" value="Update" id="updateUserButton" class="button-san"/>
				<input type="submit" value="Create User" id="createUserButton" class="button-san"/>
				<button type="button" id="CloseData" onclick="CloseUserModal()" class="button-san">Close</button>
			</form>
		</div>
	</div>
</div>

<script type="text/JavaScript">
	let userTable = new DOMHandlers.TableHandler("userTable", Data.DBGetOperations.UserList, "", function() {
		userTable.setHeader("Username", "First Name", "Last Name", "Father Initial", "National ID", "Active");
		userTable.insertRow(1, "...", "...", "...", "...", "...", "...");

		let roleElement = document.getElementById("role");
		for (const [key, value] of Enums.Roles) {
			const newOption = document.createElement("option");
			newOption.value = key;
			newOption.text = value;
			roleElement.appendChild(newOption);
		}

		Data.addFormListener(Data.DBSetOperations.UpdateUserFull, "updateUserButton", "userForm", function(queryWriter){
			let userData = userTable.getCallbackData();
			if(userData){
				queryWriter.addFormData("userID", userData.value("ID"));
				queryWriter.addFormData("userName", document.getElementById("userName").value);
				queryWriter.addFormData("workTime", Number(document.getElementById("workHours").value) * 60 + Number(document.getElementById("workMinutes").value));
				
				const password = document.getElementById("password").value;
				if(password.length > 0 && password.length < 20){
					queryWriter.validateStringMinLength("password", 6, "Password");
					queryWriter.validateStringMaxLength("password", 20, "Password");
					queryWriter.addFormData("password", password.toString());
				}
				else{
					queryWriter.addFormData("password", '');
				}

				queryWriter.validateStringMinLength("firstName", 3, "First name");
				queryWriter.validateStringMaxLength("firstName", 70, "First name");
				queryWriter.validateStringContainsOnly("firstName", /^[a-zA-Z]+$/, "First name", "letters");
				queryWriter.validateStringMinLength("lastName", 3, "Last name");
				queryWriter.validateStringMaxLength("lastName", 30, "Last name");
				queryWriter.validateStringContainsOnly("lastName", /^[a-zA-Z]+$/, "Last name", "letters");
				queryWriter.validateStringLength("nationalId", 13, "National ID must contain 13 numbers!");
				queryWriter.validateStringContainsOnly("nationalId", /^[0-9]+$/, "National ID", "numbers");
				queryWriter.validateStringLength("fatherInitial", 1, "Father initial");
				queryWriter.validateStringContainsOnly("fatherInitial", /^[A-Z]+$/, "Father initial", "a single uppercase letter");
				queryWriter.pushData(function(){});
			}
		});

		Data.addFormListener(Data.DBSetOperations.CreateUser, "createUserButton", "userForm", function(queryWriter){
			queryWriter.validateStringMinLength("password", 6, "Password");
			queryWriter.validateStringMaxLength("password", 20, "Password");
			queryWriter.addFormData("workTime", Number(document.getElementById("workHours").value) * 60 + Number(document.getElementById("workMinutes").value));
			queryWriter.validateStringMinLength("userName", 4, "Username");
			queryWriter.validateStringMaxLength("userName", 20, "Username");
			queryWriter.validateStringContainsOnly("userName", /^[a-zA-Z0-9]+$/, "Username", "letters and numbers");
			queryWriter.validateStringMinLength("firstName", 4, "First name");
			queryWriter.validateStringMaxLength("firstName", 70, "First name");
			queryWriter.validateStringContainsOnly("firstName", /^[a-zA-Z]+$/, "First name", "letters");
			queryWriter.validateStringMinLength("lastName", 4, "Last name");
			queryWriter.validateStringMaxLength("lastName", 30, "Last name");
			queryWriter.validateStringContainsOnly("lastName", /^[a-zA-Z]+$/, "Last name", "letters");
			queryWriter.validateStringLength("nationalId", 13, "National ID must contain 13 numbers!");
			queryWriter.validateStringContainsOnly("nationalId", /^[0-9]+$/, "National ID", "numbers");
			queryWriter.validateStringLength("fatherInitial", 1, "Father initial");
			queryWriter.validateStringContainsOnly("fatherInitial", /^[A-Z]+$/, "Father initial", "a single uppercase letter");
			queryWriter.pushData(function(){});
		});

		userTable.setRowCallback(function(rowIndex, rowData) {
			if(rowData != null){
				document.getElementById("userName").value = rowData.value("username");
				document.getElementById("role").value = rowData.value("role");

				document.getElementById("firstName").value = rowData.value("firstName");
				document.getElementById("fatherInitial").value = rowData.value("fatherInitial");
				document.getElementById("lastName").value = rowData.value("lastName");
				document.getElementById("nationalId").value = rowData.value("nationalID");

				document.getElementById("contractStart").valueAsDate = new Date( rowData.value("contractStartDate"));
				document.getElementById("contractEnd").valueAsDate =  new Date(rowData.value("contractEndDate"));
				document.getElementById("workHours").value = Math.floor(rowData.value("workTime")/60);
				document.getElementById("workMinutes").value = rowData.value("workTime")%60;
				document.getElementById("activeUser").checked = rowData.value("active") == "true";

				document.getElementById("userName").disabled = true;
				document.getElementById("userName").classList.add("disabled-text");

				document.getElementById("updateUserButton").disabled = false;
				document.getElementById("updateUserButton").classList.remove("disabled");

				document.getElementById("createUserButton").disabled = true;
				document.getElementById("createUserButton").classList.add("disabled");
			}
			else{
				document.getElementById("userName").value = "";
				document.getElementById("role").value = 0;

				document.getElementById("firstName").value = "";
				document.getElementById("fatherInitial").value = "";
				document.getElementById("lastName").value = "";
				document.getElementById("nationalId").value = "";

				document.getElementById("contractStart").valueAsDate = new Date();
				document.getElementById("contractEnd").valueAsDate = new Date();
				document.getElementById("workHours").value = 0;
				document.getElementById("workMinutes").value = 0;
				document.getElementById("activeUser").checked = true;

				document.getElementById("userName").disabled = false;
				document.getElementById("userName").classList.remove("disabled-text");

				document.getElementById("updateUserButton").disabled = true;
				document.getElementById("updateUserButton").classList.add("disabled");

				document.getElementById("createUserButton").disabled = false;
				document.getElementById("createUserButton").classList.remove("disabled");
			}

			const modal = document.getElementById("userModal");
			modal.style.display = "block";
		});
	}, "username", "firstName", "lastName", "fatherInitial", "nationalID", "active");

	function CloseUserModal() {
		if(userTable){
			userTable.clearCallbackStorage();
		}

		const modal = document.getElementById("userModal");
		modal.style.display = "none";
	}
</script>

</body>
</html>