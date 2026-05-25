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
	<input type="date" id="dateSelector" class="input-holiday" disabled><br><br>

	<table id="scheduleTable"></table><br><br>
	<button type="button" id="showHoursTableButton" disabled class="button disabled">Show Hours</button>

	<div id="entryModal" class="modal">
		<div class="modal-content-base modal-content-calendar">
			Entry for employee <div id="employeeString" class="modal-data"></div> on day <div id="selectedDate" class="modal-data"></div></br></br>
			<form id="shiftForm">
				<label for="startTime">Start Time:</label><input type="time" id="startTime" name="startTime" class="input-small">
				<label for="endTime">End Time:</label><input type="time" id="endTime" name="endTime" class="input-small"></br></br>
				<input type="checkbox" id="lunchBreak" name="lunchBreak" value="true" checked>Lunch Break</input></br></br>
		
				<select name="roleSelector" id="roleSelector" class="input-small"></select>
				<input type="text" id="colorPreview" size="2" disabled></input>
				</br></br></br>

				<label for="checkInTime">Check In Time:</label><input type="time" id="checkInTime" name="checkInTime" class="input-ckin"></br>
				<label for="checkOutTime">Check Out Time:</label><input type="time" id="checkOutTime" name="checkOutTime" class="input-ckin"></br>
				</br><textarea id="shiftMemo" name="shiftMemo" rows="4" cols="50"></textarea>
				</br></br></br></br>
	
				<button type="button" id="newShiftButton" class="button-quad">Create</button>
				<button type="button" id="updateShiftButton" class="button-quad">Submit</button>
				<button type="button" id="deleteShiftButton" class="button-quad">Delete</button>
				<button type="button" id="closeModalButton" onclick="CloseShiftModal()" class="button-quad">Close</button>

				<button type="button" id="copyButton" onclick="CopyToClipboard()" class="button-clipboard-c">C</button>
				<button type="button" id="pasteButton" onclick="PasteFromClipboard()" class="button-clipboard-p">P</button>
			</form>
		</div>
	</div>

	<div id="templateModal" class="modal">
		<div class="modal-content-base modal-content-calendar">
			Entry for employee <div id="employeeTemplateString" class="modal-data"></div></br></br>
			<form id="templateForm">
				<label for="startTimeTemplate">Start Time:</label><input type="time" id="startTimeTemplate" name="startTimeTemplate" class="input-small">
				<label for="endTimeTemplate">End Time:</label><input type="time" id="endTimeTemplate" name="endTimeTemplate" class="input-small"></br></br>
				<input type="checkbox" id="lunchBreakTemplate" name="lunchBreakTemplate" value="true" checked>Lunch Break</input></br></br>
		
				<select name="roleSelectorTemplate" id="roleSelectorTemplate" class="input-small"></select>
				</br></br></br>

				<input type="checkbox" id="templateMonday" name="templateMonday" value="false">Monday</input>
				<input type="checkbox" id="templateTuesday" name="templateTuesday" value="false">Tuesday</input>
				<input type="checkbox" id="templateWednesday" name="templateWednesday" value="false">Wednesday</input>
				<input type="checkbox" id="templateThursday" name="templateThursday" value="false">Thursday</input>
				<input type="checkbox" id="templateFriday" name="templateFriday" value="false">Friday</input>
				<input type="checkbox" id="templateSaturday" name="templateSaturday" value="false">Saturday</input>
				<input type="checkbox" id="templateSunday" name="templateSunday" value="false">Sunday</input></br>

				<input type="checkbox" id="templateOverride" name="templateOverride" value="false" checked>Override Data</input></br></br>
				<button type="button" id="newTemplateButton" class="button-quad">Submit</button>
				<button type="button" id="closeTemplateModalButton" onclick="CloseTemplateModal()" class="button-quad">Close</button>
			</form>
		</div>
	</div>

	<div id="hoursTableModal" class="modal">
		<div class="modal-content-base hour-table-content">
			<table id="hoursTable"></table></br>
			<button type="button" id="closeHourTable" onclick="CloseHoursTableModal()" class="button">Close</button>
		</div>
	</div>
</div>

<script>
	let calendarHandler = null;
	let locationSelector = new DOMHandlers.SelectHandler("locationSelector", Data.DBGetOperations.LocationList, "", "ID", "locationName", function () {
		if(locationSelector.getData().length > 0){
			document.getElementById("dateSelector").disabled = false;

			let roleSelector = new DOMHandlers.SelectHandler("roleSelector", Data.DBGetOperations.RoleList, "", "ID", "roleName", function () {
				const roleData = roleSelector.getAssociatedData(document.getElementById("roleSelector").value);
				if(roleData){
					document.getElementById("colorPreview").style.backgroundColor = roleData.value("roleColor");
				}

				roleSelector.setOnSelectCallback(function (selectId, selectData) {
					document.getElementById("colorPreview").style.backgroundColor = selectData.value("roleColor");
				});

				for (let option of document.getElementById("roleSelector").options) {
					document.getElementById("roleSelectorTemplate").append(option.cloneNode(true));
				}

				const lunchBreakDuration = locationSelector.getData().entry(0).value("lunchBreakDuration");
				calendarHandler = new Calendar.CalendarHandler("scheduleTable", "dateSelector", lunchBreakDuration, Data.DBGetOperations.UserListNoOwner, roleSelector.getData(), function() {

					calendarHandler.setEntryCallbackWithDataStorage(function (date, employee, activity) {						
						document.getElementById("selectedDate").textContent  = `${String(date.getDate()).padStart(2, '0')}-${String(date.getMonth()).padStart(2, '0')}-${date.getFullYear()}`;
						document.getElementById("employeeString").textContent = employee.FullName;

						if(activity){
							document.getElementById("startTime").value = activity.StartTime;
							document.getElementById("endTime").value = activity.EndTime;
							document.getElementById("lunchBreak").checked = activity.LunchBreakDuration > 0;
							document.getElementById("roleSelector").value = activity.CatID;
							document.getElementById("colorPreview").style.backgroundColor = activity.CatColor;
							document.getElementById("checkInTime").value = activity.CheckInTime;
							document.getElementById("checkOutTime").value = activity.CheckOutTime;
							document.getElementById("shiftMemo").value = activity.Memo;

							document.getElementById("newShiftButton").disabled = true;
							document.getElementById("newShiftButton").classList.add("disabled");

							document.getElementById("updateShiftButton").disabled = false;
							document.getElementById("updateShiftButton").classList.remove("disabled");

							document.getElementById("deleteShiftButton").disabled = false;
							document.getElementById("deleteShiftButton").classList.remove("disabled");
						}
						else{
							document.getElementById("startTime").value = "00:00";
							document.getElementById("endTime").value = "00:00";
							document.getElementById("lunchBreak").checked = true;
							document.getElementById("roleSelector").selectedIndex = 0;
							document.getElementById("checkInTime").value = "";
							document.getElementById("checkOutTime").value = "";
							document.getElementById("shiftMemo").value = "";

							document.getElementById("newShiftButton").disabled = false;
							document.getElementById("newShiftButton").classList.remove("disabled");

							document.getElementById("updateShiftButton").disabled = true;
							document.getElementById("updateShiftButton").classList.add("disabled");

							document.getElementById("deleteShiftButton").disabled = true;
							document.getElementById("deleteShiftButton").classList.add("disabled");
						}

						const modal = document.getElementById("entryModal");
						modal.style.display = "block";
					}, function (employee) {
						document.getElementById("employeeTemplateString").textContent = employee.FullName;

						document.getElementById("startTimeTemplate").value = "00:00";
						document.getElementById("endTimeTemplate").value = "00:00";
						document.getElementById("lunchBreakTemplate").checked = true;

						document.getElementById("templateMonday").checked = false;
						document.getElementById("templateTuesday").checked = false;
						document.getElementById("templateWednesday").checked = false;
						document.getElementById("templateThursday").checked = false;
						document.getElementById("templateFriday").checked = false;
						document.getElementById("templateSaturday").checked = false;
						document.getElementById("templateSunday").checked = false;
						document.getElementById("templateOverride").checked = true;
						
						const modal = document.getElementById("templateModal");
						modal.style.display = "block";
					});

					Data.addFormListener(Data.DBSetOperations.CreateShift, "newShiftButton", "shiftForm", function (queryWriter) {
						const startTime = document.getElementById("startTime").value;
						const endTime = document.getElementById("endTime").value;
						if(startTime == endTime){
							alert("Start time must differ from end time!");
							return;
						}

						const checkInTime = document.getElementById("checkInTime").value;
						if(checkInTime.length == 0){
							queryWriter.removeFormData("checkInTime");
						}
						const checkOutTime = document.getElementById("checkOutTime").value;
						if(checkOutTime.length == 0){
							queryWriter.removeFormData("checkOutTime");
						}
						
						const memo = document.getElementById("shiftMemo").value;
						const roleID = document.getElementById("roleSelector").value;
						const hasLunchBreak = document.getElementById("lunchBreak").checked;
						queryWriter.addFormData("lunchBreakDuration", hasLunchBreak ? calendarHandler.LunchBreakDuration : 0);

						const locationId = document.getElementById("locationSelector").value;
						queryWriter.addFormData("locationID", locationId);

						const dateInput = document.getElementById("selectedDate").textContent;
						const [day, month, year] = dateInput.split("-").map(String);
						queryWriter.addFormData("monthString", `${year}${month}`);

						let selectedDate = calendarHandler.getCallbackDate();
						let selectedRowData = calendarHandler.getCallbackRowData();
						if(selectedDate && selectedRowData){
							queryWriter.addFormData("selectedDay", selectedDate.getDate());
							queryWriter.addFormData("userID", selectedRowData.ID);

							queryWriter.pushData(function(){
								
								calendarHandler.createCallbackEntry(startTime, endTime, hasLunchBreak, checkInTime, checkOutTime, memo, parseInt(roleID));
								CloseShiftModal();
							});
						}					
					});

					Data.addFormListener(Data.DBSetOperations.UpdateShift, "updateShiftButton", "shiftForm", function (queryWriter) {
						const startTime = document.getElementById("startTime").value;
						const endTime = document.getElementById("endTime").value;
						if(startTime == endTime){
							alert("Start time must differ from end time!");
							return;
						}

						const checkInTime = document.getElementById("checkInTime").value;
						if(checkInTime.length == 0){
							queryWriter.removeFormData("checkInTime");
						}
						const checkOutTime = document.getElementById("checkOutTime").value;
						if(checkOutTime.length == 0){
							queryWriter.removeFormData("checkOutTime");
						}

						const memo = document.getElementById("shiftMemo").value;
						const roleID = document.getElementById("roleSelector").value;
						const hasLunchBreak = document.getElementById("lunchBreak").checked;
						queryWriter.addFormData("lunchBreakDuration", hasLunchBreak ? calendarHandler.LunchBreakDuration : 0);

						const locationId = document.getElementById("locationSelector").value;
						queryWriter.addFormData("locationID", locationId);

						const dateInput = document.getElementById("selectedDate").textContent;
						const [day, month, year] = dateInput.split("-").map(String);
						queryWriter.addFormData("monthString", `${year}${month}`);

						let selectedDate = calendarHandler.getCallbackDate();
						let selectedRowData = calendarHandler.getCallbackRowData();
						if(selectedDate && selectedRowData){
							queryWriter.addFormData("selectedDay", selectedDate.getDate());
							queryWriter.addFormData("userID", selectedRowData.ID);							
							queryWriter.pushData(function(){
								calendarHandler.updateCallbackEntry(startTime, endTime, hasLunchBreak, checkInTime, checkOutTime, memo, parseInt(roleID));
								CloseShiftModal();
							});
						}
					});

					Data.addFormListener(Data.DBSetOperations.DeleteShift, "deleteShiftButton", "shiftForm", function (queryWriter) {
						const locationId = document.getElementById("locationSelector").value;
						queryWriter.addFormData("locationID", locationId);

						const dateInput = document.getElementById("selectedDate").textContent;
						const [day, month, year] = dateInput.split("-").map(String);
						queryWriter.addFormData("monthString", `${year}${month}`);

						let selectedDate = calendarHandler.getCallbackDate();
						let selectedRowData = calendarHandler.getCallbackRowData();
						if(selectedDate && selectedRowData){
							queryWriter.addFormData("selectedDay", selectedDate.getDate());
							queryWriter.addFormData("userID", selectedRowData.ID);

							queryWriter.pushData(function(){
								calendarHandler.deleteCallbackEntry();
								CloseShiftModal();
							});
						}
					}, true);

					Data.addFormListener(Data.DBSetOperations.CreateTemplate, "newTemplateButton", "templateForm", function (queryWriter) {
						const startTime = document.getElementById("startTimeTemplate").value;
						const endTime = document.getElementById("endTimeTemplate").value;
						if(startTime == endTime){
							alert("Start time must differ from end time!");
							return;
						}
						
						const roleID = document.getElementById("roleSelectorTemplate").value;
						const hasLunchBreak = document.getElementById("lunchBreakTemplate").checked;
						queryWriter.addFormData("lunchBreakDuration", hasLunchBreak ? calendarHandler.LunchBreakDuration : 0);

						const locationId = document.getElementById("locationSelector").value;
						queryWriter.addFormData("locationID", locationId);			
						queryWriter.addFormData("monthString", calendarHandler.getDateString());
						//console.log(calendarHandler.getDateString());

						let selectedRowData = calendarHandler.getCallbackRowData();
						if(selectedRowData){
							queryWriter.addFormData("userID", selectedRowData.ID);

							queryWriter.pushData(function(){
								const weekdaysArray = [document.getElementById("templateMonday").checked, document.getElementById("templateTuesday").checked, 
								document.getElementById("templateWednesday").checked, document.getElementById("templateThursday").checked, 
								document.getElementById("templateFriday").checked, document.getElementById("templateSaturday").checked, 
								document.getElementById("templateSunday").checked];
								const canOverride = document.getElementById("templateOverride").checked;

								calendarHandler.createTemplatedEntry(startTime, endTime, hasLunchBreak, parseInt(roleID), weekdaysArray, canOverride);
								CloseTemplateModal();
							});
						}					
					});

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
						calendarHandler.initialize(selectData.value("ID"), selectData.value("lunchBreakDuration"));
					}
				});
			});
		}
	});

	function CloseShiftModal() {
		if(calendarHandler){
			calendarHandler.clearCallbackStorage();
		}
		
		const modal = document.getElementById("entryModal");
		modal.style.display = "none";
	}

	function CloseTemplateModal() {
		const modal = document.getElementById("templateModal");
		modal.style.display = "none";
	}

	function CopyToClipboard() {
		sessionStorage.setItem("startTime", document.getElementById("startTime").value);
		sessionStorage.setItem("endTime", document.getElementById("endTime").value);

		if(document.getElementById("lunchBreak").checked) {
			sessionStorage.setItem("lunchBreak", "true");
		} else {
			sessionStorage.setItem("lunchBreak", "false");
		}
		
		sessionStorage.setItem("roleSelector", document.getElementById("roleSelector").value);
		sessionStorage.setItem("colorPreview", document.getElementById("colorPreview").style.backgroundColor);
		sessionStorage.setItem("shiftMemo", document.getElementById("shiftMemo").value);
	}

	function PasteFromClipboard() {
		document.getElementById("startTime").value = sessionStorage.getItem("startTime");
		document.getElementById("endTime").value = sessionStorage.getItem("endTime");

		if(sessionStorage.getItem("lunchBreak") === "true") {
			document.getElementById("lunchBreak").checked = true;
		} else {
			document.getElementById("lunchBreak").checked = false;
		}
		
		document.getElementById("roleSelector").value = sessionStorage.getItem("roleSelector");
		document.getElementById("colorPreview").style.backgroundColor = sessionStorage.getItem("colorPreview");
		document.getElementById("shiftMemo").value = sessionStorage.getItem("shiftMemo");
	}

	function CloseHoursTableModal() {
		const modal = document.getElementById("hoursTableModal");
		modal.style.display = "none";
	}

</script>

</body>
</html>