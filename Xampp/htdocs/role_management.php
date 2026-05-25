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
</head>

<body>
<?php include 'header.php';?>
<div class="main">

</br><table id="roleTable"></table>

<div id="roleModal" class="modal">
    <div class="modal-content-base modal-content-role">	
		<form id="roleForm">
			<label for="roleName">Role Name:</label><input type="text" id="roleName" name="roleName" class="input"></br>
			<label for="roleNote">Note:</label><input type="text" id="roleNote" name="roleNote" class="input"></br>
			<label for="roleColor">Color:</label><input type="color" id="roleColor" name="roleColor" style="width: 100%;"></br></br>
			<label for="activeRole">Active:</label><input type="checkbox" id="activeRole" name="activeRole" checked>
	
			</br></br>
			<input type="submit" value="Update" id="updateRoleButton" class="button-san">
			<input type="submit" value="New Role" id="createRoleButton" class="button-san">
			<button type="button" id="CloseData" onclick="CloseRoleModal()" class="button-san">Close</button>			
		</form> 
		

	</div>
</div>

</div>

<script type="text/JavaScript">
	let roleTable = new DOMHandlers.TableHandler("roleTable", Data.DBGetOperations.RoleList, "", function () {
		roleTable.setHeader("Role Name", "Company", "Note", "Active");
		roleTable.insertRow(1, "...", "...", "...", "...");

		Data.addFormListener(Data.DBSetOperations.UpdateRole, "updateRoleButton", "roleForm", function(queryWriter){
			let roleData = roleTable.getCallbackData();
			if(roleData){
				queryWriter.addFormData("roleID", roleData.value("ID"));
				queryWriter.validateStringMinLength("roleName", 4, "Role name");
				queryWriter.validateStringMaxLength("roleName", 30, "Role name");
				
				if(document.getElementById("roleNote").value.lengh > 0){
					queryWriter.validateStringMaxLength("roleNote", 20, "Role note");
				}
				else{
					queryWriter.addFormData("roleNote", "");
				}
				
				queryWriter.pushData(function(formData){});
			}
		});

		Data.addFormListener(Data.DBSetOperations.CreateRole, "createRoleButton", "roleForm", function(queryWriter){
			queryWriter.validateStringMinLength("roleName", 4, "Role name");
			queryWriter.validateStringMaxLength("roleName", 30, "Role name");
			
			if(document.getElementById("roleNote").value.lengh > 0){
				queryWriter.validateStringMaxLength("roleNote", 20, "Role note");
			}
			else{
				queryWriter.addFormData("roleNote", "");
			}
			queryWriter.pushData(function(){});
		});

		roleTable.setRowCallback(function(rowIndex, rowData, row) {
			if(rowData != null){
				document.getElementById("roleName").value = rowData.value("roleName");
				document.getElementById("roleColor").value = rowData.value("roleColor");
				document.getElementById("roleNote").value = rowData.value("roleNote");
				document.getElementById("activeRole").checked = rowData.value("isActive") == "true";

				document.getElementById("updateRoleButton").disabled = false;
				document.getElementById("updateRoleButton").classList.remove("disabled");

				document.getElementById("createRoleButton").disabled = true;
				document.getElementById("createRoleButton").classList.add("disabled");
			}
			else{
				document.getElementById("roleName").value = "";
				document.getElementById("roleColor").value = "#ffffff";
				document.getElementById("roleNote").value = "";
				document.getElementById("activeRole").checked = true;

				document.getElementById("updateRoleButton").disabled = true;
				document.getElementById("updateRoleButton").classList.add("disabled");

				document.getElementById("createRoleButton").disabled = false;
				document.getElementById("createRoleButton").classList.remove("disabled");
			}
			const modal = document.getElementById("roleModal");
			modal.style.display = "block";
		});
	}, "roleName", "companyName", "roleNote", "isActive");

	function CloseRoleModal() {
		if(roleTable){
			roleTable.clearCallbackStorage();
		}

		const modal = document.getElementById("roleModal");
		modal.style.display = "none";
	}

</script>

</body>
</html>
