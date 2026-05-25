<?php
	session_start();

	include("php/db_connect.php");
	include("php/core.php");

	validate_login();
	validate_role(3);
?>

<!DOCTYPE html>
<html>

<head>
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<link rel="stylesheet" href="css/style.css">
	<script src="js/DOMHandlers.js"></script>
</head>

<body>
<?php include 'header.php';?>
<div class="main">
	<form id="companyForm">
		<select name="companyID" id="companySelect" class="company-input"></select>
		<button type="button" onclick="ShowNewCompanyModal()" class="new-company-button"><img src="images/add.png" width="15" height="15"></button>

		</br></br>
		<input type="submit" id="selectCompanyButton" value="Use" class="button-half">
		<input type="submit" id="deleteCompanyButton" value="Delete" class="button-half">
	</form> 

	<div id="newCompanyModal" class="modal">
		<div class="modal-content-base modal-content-company">	
			<form id="newCompanyForm">
				<label for="newCompanyName">Company Name:</label><input type="text" id="newCompanyName" name="newCompanyName" class="input">
	
				</br></br>
				<input type="submit" id="createCompanyButton" value="Create" class="button-half">
				<button type="button" id="closeCompanyModal" onclick="CloseNewCompanyModal()" class="button-half">Close</button>
			</form> 
		</div>
	</div>
</div>

<script type="text/JavaScript">
	let handlerList = new DOMHandlers.SelectHandler("companySelect", Data.DBGetOperations.CompanyList, "", "ID", "companyName", function () {

		Data.addFormListener(Data.DBSetOperations.CreateCompany, "createCompanyButton", "newCompanyForm", function(queryWriter){
			queryWriter.validateStringMinLength("newCompanyName", 3, "Company name");
			queryWriter.validateStringMaxLength("newCompanyName", 30, "Company name");
			queryWriter.pushData(function(){});
		});

		Data.addFormListener(Data.DBSetOperations.DeleteCompany, "deleteCompanyButton", "companyForm", function(queryWriter){
			queryWriter.pushData(function(){});
		});

		Data.addFormListener(Data.DBSetOperations.SelectWorkCompany, "selectCompanyButton", "companyForm", function(queryWriter){
			const companySelect = document.getElementById('companySelect');
			queryWriter.addFormData("companyName", companySelect.options[companySelect.selectedIndex].textContent);
			queryWriter.addFormData("companyID", companySelect.options[companySelect.selectedIndex].value);
			queryWriter.pushData(function(){});
		});
	});

	function ShowNewCompanyModal() {
		const modal = document.getElementById("newCompanyModal");
		modal.style.display = "block";	
	}

	function CloseNewCompanyModal() {
		const modal = document.getElementById("newCompanyModal");
		modal.style.display = "none";
	}

</script>

</body>
</html>
