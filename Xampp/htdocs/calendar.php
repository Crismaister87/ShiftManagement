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
</head>

<body>
<?php include 'header.php';?>
<div class="main">
	<select name="locationSelector" id="locationSelector" class="input-holiday"></select>
	<input type="date" id="dateSelector" class="input-holiday" disabled><br><br>

	<table id="scheduleTable"></table><br><br>

	<button type="button" id="showHoursTableButton" disabled class="button disabled">Show Hours</button>
	<div id="hoursTableModal" class="modal">
		<div class="modal-content-base hour-table-content">
			<table id="hoursTable" class="hour-table">
			</table></br>
			<button type="button" id="closeHourTable" onclick="CloseHoursTableModal()" class="button">Close</button>
		</div>
	</div>
</div>

<script>
	let calendarHandler = null;
	let locationSelector = new DOMHandlers.SelectHandler("locationSelector", Data.DBGetOperations.LocationList, "", "ID", "locationName", function () {
		if(locationSelector.getData().length > 0){
			document.getElementById("dateSelector").disabled = false;

			let roleHandler = new Data.DataQuerryReader(Data.DBGetOperations.RoleList, "", function () {
				const lunchBreakDuration = locationSelector.getData().entry(0).value("lunchBreakDuration");
				calendarHandler = new Calendar.CalendarHandler("scheduleTable", "dateSelector", lunchBreakDuration, Data.DBGetOperations.UserListOwner, roleHandler, function() {
					calendarHandler.setHoursTable("hoursTable");
					document.getElementById("showHoursTableButton").disabled = false;
					document.getElementById("showHoursTableButton").classList.remove("disabled");

					document.getElementById("showHoursTableButton").addEventListener("click", function (event) {
						calendarHandler.buildHoursTable("Role");
						const modal = document.getElementById("hoursTableModal");
						modal.style.display = "block";
					});
				});

				locationSelector.setOnSelectCallback(function (selectId, selectData) {
					if(calendarHandler){
						const locationId = document.getElementById("locationSelector").value;
						calendarHandler.initialize(selectData.value("ID"), selectData.value("lunchBreakDuration"));
					}
				});
			});
		}
	});

	function CloseHoursTableModal() {
		const modal = document.getElementById("hoursTableModal");
		modal.style.display = "none";
	}
</script>

</body>
</html>
