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

	</br><table id="locationTable"></table>

	<div id="locationModal" class="modal">
		<div class="modal-content-base modal-content-location">	
			<form id="locationForm">
				<label for="locationName">Location Name:</label><input type="text" id="locationName" name="locationName" class="input"></br>
				<label for="locationAdress">Location Adress:</label><input type="text" id="locationAdress" name="locationAdress" class="input"></br>
				<label for="lunchBreakDuration">Lunch Break Duration (minutes):</label><input type="number" id="lunchBreakDuration" name="lunchBreakDuration" class="input">
				
				</br></br>
				<input type="submit" value="Update" id="updateLocationButton" class="button-quad">
				<input type="submit" value="New Location" id="createLocationButton" class="button-quad">
				<input type="submit" value="Delete" id="deleteLocationButton" class="button-quad">
				<button type="button" id="CloseData" onclick="CloseLocationModal()" class="button-quad">Close</button>
			</form> 
		</div>
	</div>
</div>

<script type="text/JavaScript">
	let locationTable = new DOMHandlers.TableHandler("locationTable", Data.DBGetOperations.LocationList, "", function () {
		locationTable.setHeader("Name", "Address", "Lunch Break (minutes)", "Company");
		locationTable.insertRow(1, "...", "...", "...", "...");

		Data.addFormListener(Data.DBSetOperations.UpdateLocation, "updateLocationButton", "locationForm", function(queryWriter){
			let locationData = locationTable.getCallbackData();
			if(locationData){
				queryWriter.addFormData("locationID", locationData.value("ID"));

				queryWriter.validateStringMinLength("locationName", 4, "Location name");
				queryWriter.validateStringMaxLength("locationName", 30, "Location name");
				queryWriter.validateStringMaxLength("locationAdress", 100, "Location name");
				queryWriter.validateNumberMaxValue("lunchBreakDuration", 1440, "Lunch break");

				queryWriter.pushData(function(){});
			}
		});

		Data.addFormListener(Data.DBSetOperations.CreateLocation, "createLocationButton", "locationForm", function(queryWriter){
			queryWriter.validateStringMinLength("locationName", 4, "Location name");
			queryWriter.validateStringMaxLength("locationName", 30, "Location name");
			queryWriter.validateStringMaxLength("locationAdress", 100, "Location name");
			queryWriter.validateNumberMaxValue("lunchBreakDuration", 1440, "Lunch break");

			queryWriter.pushData(function(){});
		});

		Data.addFormListener(Data.DBSetOperations.DeleteLocation, "deleteLocationButton", "locationForm", function(queryWriter){
			let locationData = locationTable.getCallbackData();
			if(locationData){
				queryWriter.addFormData("locationID", locationData.value("ID"));
				queryWriter.pushData(function(){});
			}
		}, true);
			
		locationTable.setRowCallback(function(rowIndex, rowData, row) {
			if(rowData != null){
				document.getElementById("locationName").value = rowData.value("locationName");
				document.getElementById("locationAdress").value = rowData.value("locationAdress");
				document.getElementById("lunchBreakDuration").value = rowData.value("lunchBreakDuration");

				document.getElementById("updateLocationButton").disabled = false;
				document.getElementById("updateLocationButton").classList.remove("disabled");

				document.getElementById("createLocationButton").disabled = true;
				document.getElementById("createLocationButton").classList.add("disabled");

				document.getElementById("deleteLocationButton").disabled = false;
				document.getElementById("deleteLocationButton").classList.remove("disabled");
			}
			else{
				document.getElementById("locationName").value = "";
				document.getElementById("locationAdress").value = "";
				document.getElementById("lunchBreakDuration").value = "0";

				document.getElementById("updateLocationButton").disabled = true;
				document.getElementById("updateLocationButton").classList.add("disabled");

				document.getElementById("createLocationButton").disabled = false;
				document.getElementById("createLocationButton").classList.toggle("disabled");

				document.getElementById("deleteLocationButton").disabled = true;
				document.getElementById("deleteLocationButton").classList.add("disabled");
			}

			const modal = document.getElementById("locationModal");
			modal.style.display = "block";
		});
	}, "locationName", "locationAdress", "lunchBreakDuration", "companyName");	

	function CloseLocationModal() {
		if(locationTable){
			locationTable.clearCallbackStorage();
		}

		const modal = document.getElementById("locationModal");
		modal.style.display = "none";
	}
</script>

</body>
</html>
