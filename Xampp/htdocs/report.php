<?php
session_start();

	include("php/db_connect.php");
	include("php/core.php");

	validate_login();
	validate_role(1);
?>

<!DOCTYPE html>
<html>
<head>
	<link rel="stylesheet" href="css/style.css">
	<script src="js/DOMHandlers.js"></script>
</head>

<body>
<?php include 'header.php';?>
<div class="main">
	<select name="locationSelector" id="locationSelector" class="input-holiday"></select>
	<input type="date" id="dateSelector" disabled class="input-holiday"><br><br>

	<table id="scheduleTable"></table><br><br>
	<button type="button" id="exportCSVButton" disabled class="button-half">Export Checkin Data</button>
	<button type="button" id="exportCSVSchedButton" disabled class="button-half">Export Scheduled Data</button>
</div>

<script>
	let calendarHandler = null;
	let locationSelector = new DOMHandlers.SelectHandler("locationSelector", Data.DBGetOperations.LocationList, "", "ID", "locationName", function () {
		if(locationSelector.getData().length > 0){
			document.getElementById("dateSelector").disabled = false;

			let roleHandler = new Data.DataQuerryReader(Data.DBGetOperations.RoleList, "", function () {
				const lunchBreakDuration = locationSelector.getData().entry(0).value("lunchBreakDuration");
				calendarHandler = new Calendar.CalendarHandler("scheduleTable", "dateSelector", lunchBreakDuration, Data.DBGetOperations.UserListNoOwner, roleHandler, function() {
					calendarHandler.setHoursTable("hoursTable");
					document.getElementById("exportCSVButton").disabled = false;
					document.getElementById("exportCSVSchedButton").disabled = false;

					document.getElementById("exportCSVButton").addEventListener("click", function (event) {
						calendarHandler.exportCSV(false);
					});

					document.getElementById("exportCSVSchedButton").addEventListener("click", function (event) {
						calendarHandler.exportCSV(true);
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
</script>

</body>
</html>
