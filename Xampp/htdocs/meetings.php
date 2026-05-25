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
	</br><table id="meetingTable"></table>

	<div id="meetingModal" class="modal">
		<div class="modal-content-base modal-content-meeting">	
			<form id="meetingForm">
				<label for="meetingDate">Date:</label><input type="date" id="meetingDate" name="dateSelector" class="input"></input></br>
				<label for="meetingDuration">Duration:</label><input type="number" id="meetingDuration" name="meetingDuration" min="0" max="1440" class="input"></br></br>

				<select id="userSelect" name="userSelect[]" multiple class="input">
				</select></br></br>

				<input type="submit" value="Update" id="updateMeetingButton" class="button-quad">
				<input type="submit" value="New Meeting" id="createMeetingButton" class="button-quad">
				<input type="submit" value="Delete" id="deleteMeetingButton" class="button-quad"/>
				<button type="button" id="CloseData" onclick="CloseMeetingModal()" class="button-quad">Close</button>
			</form>
		</div>
	</div>
</div>

<script type="text/JavaScript">
	let meetingTable = new DOMHandlers.TableHandler("meetingTable", Data.DBGetOperations.MeetingList, "", function () {
		meetingTable.setHeader("Date", "Duration");
		meetingTable.insertRow(1, "...", "...");

		let userSelect = new DOMHandlers.SelectHandler("userSelect", Data.DBGetOperations.UserListFullName, "", "ID", "fullName", function () {
			Data.addFormListener(Data.DBSetOperations.UpdateMeeting, "updateMeetingButton", "meetingForm", function(queryWriter){
				let meetingData = meetingTable.getCallbackData();
				if(meetingData){
					queryWriter.addFormData("meeetingID", meetingData.value("ID"));

					let date = document.getElementById("meetingDate").valueAsDate; 
					queryWriter.addFormData("monthString", `${date.getFullYear()}${String(date.getMonth()).padStart(2, '0')}`);
					queryWriter.addFormData("meetingDate", `${date.getFullYear()}-${String(date.getMonth()+1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`);
					
					queryWriter.validateNumberMinValue("meetingDuration", 1, "Meeting can't have 0 duration!");
					queryWriter.validateNumberMaxValue("meetingDuration", 1440, "Meeting can't have more than 1440 minutes!");
					
					queryWriter.pushData(function(){});
				}
			});

			Data.addFormListener(Data.DBSetOperations.CreateMeeting, "createMeetingButton", "meetingForm", function(queryWriter){
				let date = document.getElementById("meetingDate").valueAsDate; 
				queryWriter.addFormData("monthString", `${date.getFullYear()}${String(date.getMonth()).padStart(2, '0')}`);
				queryWriter.addFormData("meetingDate", `${date.getFullYear()}-${String(date.getMonth()+1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`);
				
				queryWriter.validateNumberMinValue("meetingDuration", 1, "Meeting can't have 0 duration!");
				queryWriter.validateNumberMaxValue("meetingDuration", 1440, "Meeting can't have more than 1440 minutes!");

				queryWriter.pushData(function(){});
			});

			Data.addFormListener(Data.DBSetOperations.DeleteMeeting, "deleteMeetingButton", "meetingForm", function(queryWriter){
				let meetingData = meetingTable.getCallbackData();
				if(meetingData){
					queryWriter.addFormData("meeetingID", meetingData.value("ID"));
					queryWriter.pushData(function(){});
				}
			}, true);

			meetingTable.setRowCallback(function(rowIndex, rowData) {
				if(rowData != null){
					document.getElementById("meetingDate").valueAsDate = new Date(rowData.value("date"));
					document.getElementById("meetingDuration").value = rowData.value("duration");

					document.getElementById("updateMeetingButton").disabled = false;
					document.getElementById("updateMeetingButton").classList.remove("disabled");

					document.getElementById("createMeetingButton").disabled = true;
					document.getElementById("createMeetingButton").classList.add("disabled");

					document.getElementById("deleteMeetingButton").disabled = false;
					document.getElementById("deleteMeetingButton").classList.remove("disabled");
				}
				else{
					document.getElementById("meetingDate").valueAsDate = new Date();
					document.getElementById("meetingDuration").value = "0";

					document.getElementById("updateMeetingButton").disabled = true;
					document.getElementById("updateMeetingButton").classList.add("disabled");

					document.getElementById("createMeetingButton").disabled = false;
					document.getElementById("createMeetingButton").classList.remove("disabled");

					document.getElementById("deleteMeetingButton").disabled = true;
					document.getElementById("deleteMeetingButton").classList.add("disabled");
				}

				const modal = document.getElementById("meetingModal");
				modal.style.display = "block";
			});
		});
	}, "date", "duration");

	function CloseMeetingModal(){
		if(meetingTable){
			meetingTable.clearCallbackStorage();
		}

		const modal = document.getElementById("meetingModal");
		modal.style.display = "none";
	}

</script>

</body>
</html>
