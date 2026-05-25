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
</head>

<body>
<?php include 'header.php';?>
<div class="main">
	</br><table id="requestTable"></table>

	<div id="requestModal" class="modal">
		<div class="modal-content-base modal-content-holiday">	
			<form id="requestForm">
				<input type="date" id="reqStartDate" onchange="validateRequest()" name="reqStartDate" class="input-holiday"></input> - 
				<input type="date" id="reqEndDate" onchange="validateRequest()" name="reqEndDate" class="input-holiday"></input></br>
				<select name="holidayType" id="holidayType" class="input"></select>
				<input type="text" id="statusText" name="statusText" disabled class="input"></input></br></br></br>

				<div id="holidayUsers" class="validation-output"></div></br></br>

				<input type="submit" value="Update" id="updateRequestButton" class="button-quad">
				<input type="submit" value="New Request" id="createRequestButton" class="button-quad">
				<input type="submit" value="Delete" id="deleteRequestButton" class="button-quad"/>
				<button type="button" id="CloseData" onclick="CloseRequestModal()" class="button-quad">Close</button>
			</form>
		</div>
	</div>
</div>

<script type="text/JavaScript">
	let requestTable = new DOMHandlers.TableHandler("requestTable", Data.DBGetOperations.HolidayReqUser, "", function () {
		requestTable.setHeader("Start Date", "End Date", "Status", "Type");
		requestTable.insertRow(1, "...", "...", "...", "...");

		let holidayType = document.getElementById("holidayType");
		for (const [key, value] of Enums.HolidayTypesText) {
			const newOption = document.createElement("option");
			newOption.value = key;
			newOption.text = value;
			holidayType.appendChild(newOption);
		}

		Data.addFormListener(Data.DBSetOperations.UpdateHolidayReq, "updateRequestButton", "requestForm", function(queryWriter){
			let requestData = requestTable.getCallbackData();
			if(requestData){
				let startDate = document.getElementById("reqStartDate").valueAsDate; 
				let endDate = document.getElementById("reqEndDate").valueAsDate;

				if (startDate > endDate) {
					alert("End date must be set after start date!")
					return;
				}

				queryWriter.addFormData("startDate", `${startDate.getFullYear()}-${String(startDate.getMonth()+1).padStart(2, '0')}-${String(startDate.getDate()).padStart(2, '0')}`);
				queryWriter.addFormData("endDate", `${endDate.getFullYear()}-${String(endDate.getMonth()+1).padStart(2, '0')}-${String(endDate.getDate()).padStart(2, '0')}`);
			
				queryWriter.addFormData("requestId", requestData.value("ID"));
				queryWriter.pushData(function(){});
			}
		});

		Data.addFormListener(Data.DBSetOperations.CreateHolidayReq, "createRequestButton", "requestForm", function(queryWriter){
			let startDate = document.getElementById("reqStartDate").valueAsDate; 
			let endDate = document.getElementById("reqEndDate").valueAsDate;
			if (startDate > endDate) {
					alert("End date must be set after start date!")
					return;
				}

			queryWriter.addFormData("startDate", `${startDate.getFullYear()}-${String(startDate.getMonth()+1).padStart(2, '0')}-${String(startDate.getDate()).padStart(2, '0')}`);
			queryWriter.addFormData("endDate", `${endDate.getFullYear()}-${String(endDate.getMonth()+1).padStart(2, '0')}-${String(endDate.getDate()).padStart(2, '0')}`);
			
			queryWriter.pushData(function(){}, true);
		});

		Data.addFormListener(Data.DBSetOperations.DeleteSubRequest, "deleteRequestButton", "requestForm", function(queryWriter){
			let requestData = requestTable.getCallbackData();
			if(requestData){
				let startDate = document.getElementById("reqStartDate").valueAsDate; 
				let endDate = document.getElementById("reqEndDate").valueAsDate; 
				if (startDate > endDate) {
					alert("End date must be set after start date!")
					return;
				}
			
				queryWriter.addFormData("startDate", `${startDate.getFullYear()}-${String(startDate.getMonth()).padStart(2, '0')}-${String(startDate.getDate()).padStart(2, '0')}`);
				queryWriter.addFormData("endDate", `${endDate.getFullYear()}-${String(endDate.getMonth()).padStart(2, '0')}-${String(endDate.getDate()).padStart(2, '0')}`);
			
				queryWriter.addFormData("requestId", requestData.value("ID"));
				queryWriter.pushData(function(){});
			}
		}, true);

		requestTable.setRowCallback(function(rowIndex, rowData) {
			
			if(rowData != null){
				document.getElementById("reqStartDate").valueAsDate = new Date(rowData.value("startDate"));
				document.getElementById("reqEndDate").valueAsDate = new Date(rowData.value("endDate"));
				document.getElementById("holidayType").value = rowData.value("holidayType");
				document.getElementById("statusText").value = rowData.value("reqStatus");

				if(rowData.value("reqStatus") != "Pending"){
					document.getElementById("updateRequestButton").disabled = true;
					document.getElementById("updateRequestButton").classList.add("disabled");

					document.getElementById("deleteRequestButton").disabled = true;
					document.getElementById("deleteRequestButton").classList.add("disabled");
				}
				else{
					document.getElementById("updateRequestButton").disabled = false;
					document.getElementById("updateRequestButton").classList.remove("disabled");

					document.getElementById("deleteRequestButton").disabled = false;
					document.getElementById("deleteRequestButton").classList.remove("disabled");
				}

				document.getElementById("createRequestButton").disabled = true;
				document.getElementById("createRequestButton").classList.add("disabled");
			}
			else{
				const date = new Date();
				document.getElementById("reqStartDate").valueAsDate = date;
				document.getElementById("reqEndDate").valueAsDate = date;
				document.getElementById("holidayType").selectedIndex = 0;
				document.getElementById("statusText").value = "New Request";

				document.getElementById("updateRequestButton").disabled = true;
				document.getElementById("updateRequestButton").classList.add("disabled");

				document.getElementById("createRequestButton").disabled = false;
				document.getElementById("createRequestButton").classList.remove("disabled");

				document.getElementById("deleteRequestButton").disabled = true;
				document.getElementById("deleteRequestButton").classList.add("disabled");
			}

			validateRequest();
			const modal = document.getElementById("requestModal");
			modal.style.display = "block";
		});
	}, "startDate", "endDate", "reqStatus", "holidayType");

	function CloseRequestModal(){
		if(requestTable){
			requestTable.clearCallbackStorage();
		}

		const modal = document.getElementById("requestModal");
		modal.style.display = "none";
	}

	let ruleValidator = new Data.RuleValidator("holidayUsers", Data.DBCheckRule.OtherUsersInHoliday)
	function validateRequest(){
		let startDate = document.getElementById("reqStartDate").valueAsDate; 
		let endDate = document.getElementById("reqEndDate").valueAsDate; 

		let dataObject = {
			startDate: `${startDate.getFullYear()}-${String(startDate.getMonth()).padStart(2, '0')}-${String(startDate.getDate()).padStart(2, '0')}`,
			endDate: `${endDate.getFullYear()}-${String(endDate.getMonth()).padStart(2, '0')}-${String(endDate.getDate()).padStart(2, '0')}`
		} 
		ruleValidator.validate(dataObject);
	}
</script>

</body>
</html>
