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
	<form id="workHoursForm">
		</br>
		<select id="yearPicker" name="selectedYear" onchange="PopulateYearData()" class="input"></select>
		<table>
			<tr>
				<th>Month</th><th>Hours</th>
			</tr>
			<tr>
				<td>January</td><td><input type="number" id="00" name="00" min="0" max="744" class="input-small"></input></td>
			</tr>
			<tr>
				<td>February</td><td><input type="number" id="01" name="01" min="0" max="744" class="input-small"></input></td>
			</tr>
			<tr>
				<td>March</td><td><input type="number" id="02" name="02" min="0" max="744" class="input-small"></input></td>
			</tr>
			<tr>
				<td>April</td><td><input type="number" id="03" name="03" min="0" max="744" class="input-small"></input></td>
			</tr>
			<tr>
				<td>May</td><td><input type="number" id="04" name="04" min="0" max="744" class="input-small"></input></td>
			</tr>
			<tr>
				<td>June</td><td><input type="number" id="05" name="05" min="0" max="744" class="input-small"></input></td>
			</tr>
			<tr>
				<td>July</td><td><input type="number" id="06" name="06" min="0" max="744" class="input-small"></input></td>
			</tr>
			<tr>
				<td>August</td><td><input type="number" id="07" name="07" min="0" max="744" class="input-small"></input></td>
			</tr>
			<tr>
				<td>Sepbember</td><td><input type="number" id="08" name="08" min="0" max="744" class="input-small"></input></td>
			</tr>
			<tr>
				<td>October</td><td><input type="number" id="09" name="09" min="0" max="744" class="input-small"></input></td>
			</tr>
			<tr>
				<td>November</td><td><input type="number" id="10" name="10" min="0" max="744" class="input-small"></input></td>
			</tr>
			<tr>
				<td>December</td><td><input type="number" id="11" name="11" min="0" max="744" class="input-small"></input></td>
			</tr>
		</table>
		<input type="submit" value="Insert" id="createHoursButton" class="button-half">
		<input type="submit" value="Update" id="updateHoursButton" class="button-half">
	</form>
</div>

<script type="text/JavaScript">
	const shownPriorYears = 2;
	const shownFutureYears = 5;
	let yearPicker = document.getElementById("yearPicker");
	
	let curentDate = new Date();
	for(let yearOption = curentDate.getFullYear() - shownPriorYears; yearOption < curentDate.getFullYear() + shownFutureYears; yearOption++){
		const newOption = document.createElement("option");
		newOption.value = yearOption;
        newOption.text = yearOption;
		yearPicker.appendChild(newOption);
	}
	PopulateYearData();

	Data.addFormListener(Data.DBSetOperations.CreateWorkingHours, "createHoursButton", "workHoursForm", function(queryWriter){
		queryWriter.addFormData("00", document.getElementById("00").value * 60);	
		queryWriter.addFormData("01", document.getElementById("01").value * 60);
		queryWriter.addFormData("02", document.getElementById("02").value * 60);
		queryWriter.addFormData("03", document.getElementById("03").value * 60);
		queryWriter.addFormData("04", document.getElementById("04").value * 60);
		queryWriter.addFormData("05", document.getElementById("05").value * 60);
		queryWriter.addFormData("06", document.getElementById("06").value * 60);
		queryWriter.addFormData("07", document.getElementById("07").value * 60);
		queryWriter.addFormData("08", document.getElementById("08").value * 60);
		queryWriter.addFormData("09", document.getElementById("09").value * 60);
		queryWriter.addFormData("10", document.getElementById("10").value * 60);
		queryWriter.addFormData("11", document.getElementById("11").value * 60);
		queryWriter.pushData(function(){});
	});

	Data.addFormListener(Data.DBSetOperations.UpdateWorkingHours, "updateHoursButton", "workHoursForm", function(queryWriter){
		queryWriter.addFormData("00", document.getElementById("00").value * 60);
		queryWriter.addFormData("01", document.getElementById("01").value * 60);
		queryWriter.addFormData("02", document.getElementById("02").value * 60);
		queryWriter.addFormData("03", document.getElementById("03").value * 60);
		queryWriter.addFormData("04", document.getElementById("04").value * 60);
		queryWriter.addFormData("05", document.getElementById("05").value * 60);
		queryWriter.addFormData("06", document.getElementById("06").value * 60);
		queryWriter.addFormData("07", document.getElementById("07").value * 60);
		queryWriter.addFormData("08", document.getElementById("08").value * 60);
		queryWriter.addFormData("09", document.getElementById("09").value * 60);
		queryWriter.addFormData("10", document.getElementById("10").value * 60);
		queryWriter.addFormData("11", document.getElementById("11").value * 60);	
		queryWriter.pushData(function(){});
	});

	function PopulateYearData(){
		let selectedYear = yearPicker.value;
		let dataHandler = new Data.DataQuerryReader(Data.DBGetOperations.WorkHours, `year=${selectedYear}`, function () {
			if(dataHandler.length > 0){

				yearEntry = dataHandler.entry(0);
				document.getElementById("00").value = yearEntry.value("_00")/60;
				document.getElementById("01").value = yearEntry.value("_01")/60;
				document.getElementById("02").value = yearEntry.value("_02")/60;
				document.getElementById("03").value = yearEntry.value("_03")/60;
				document.getElementById("04").value = yearEntry.value("_04")/60;
				document.getElementById("05").value = yearEntry.value("_05")/60;
				document.getElementById("06").value = yearEntry.value("_06")/60;
				document.getElementById("07").value = yearEntry.value("_07")/60;
				document.getElementById("08").value = yearEntry.value("_08")/60;
				document.getElementById("09").value = yearEntry.value("_09")/60;
				document.getElementById("10").value = yearEntry.value("_10")/60;
				document.getElementById("11").value = yearEntry.value("_11")/60;

				document.getElementById("createHoursButton").disabled = true;
				document.getElementById("createHoursButton").classList.add("disabled");

				document.getElementById("updateHoursButton").disabled = false;
				document.getElementById("updateHoursButton").classList.remove("disabled");
			}
			else{
				document.getElementById("00").value = 0;
				document.getElementById("01").value = 0;
				document.getElementById("02").value = 0;
				document.getElementById("03").value = 0;
				document.getElementById("04").value = 0;
				document.getElementById("05").value = 0;
				document.getElementById("06").value = 0;
				document.getElementById("07").value = 0;
				document.getElementById("08").value = 0;
				document.getElementById("09").value = 0;
				document.getElementById("10").value = 0;
				document.getElementById("11").value = 0;

				document.getElementById("createHoursButton").disabled = false;
				document.getElementById("createHoursButton").classList.remove("disabled");

				document.getElementById("updateHoursButton").disabled = true;
				document.getElementById("updateHoursButton").classList.add("disabled");
			}
		});
	}
</script>

</body>
</html>
