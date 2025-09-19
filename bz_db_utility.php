<?php
/**
  * Brewzinga Product Database Maintenance Utility
  *
  * Allows administrators (only) to add, edit or delete records from the Brewzinga product database
  *
*/

global $logged_in;
global $current_user;
get_currentuserinfo();

if ($current_user->user_login != "marc@thebestofficecoffee.com" && $current_user->user_login != "harrisdemel@gmail.com" && $current_user->user_login != "ilovebrewz" && $current_user->user_login != "iluvbrewz") {
	echo "Restricted access...<br><br><a href='/'>Brewzinga home page</a>";
	die();
}

$DEBUG = false;
if ($DEBUG) {
	error_reporting(E_ALL);
	ini_set('display_errors', 1);
}

// Load database configuration as an array
$config = parse_ini_file('../db_config.ini');

// Create connection
$db_connect = new mysqli($config['db_host'], $config['db_username'], $config['db_password'], $config['db_name']);

// Check connection
if ($db_connect->connect_error) {
	die("Connection failed: " . $db_connect->connect_error);
}

foreach($_POST as $key => $value) {
	if(ini_get('magic_quotes_gpc'))
		$_POST[$key] = stripslashes($_POST[$key]);

	$_POST[$key] = htmlspecialchars(strip_tags($_POST[$key]));
}
?>

<html>
	<head>
		<style type="text/css">
			body {
				font-family: helvetica, arial, verdana;
				margin-left: 180px;
				margin-right: 180px;
			}

			.center {
				width: 100%;
				margin-left: auto;
				margin-right: auto;
				text-align: center;
			}

			#confirmWindow {
				position: fixed;
				top:expression(window.scrollTop + "px");
				width: 70%;
				left: 0;
				right: 0;
				margin: 10 auto;
				z-index: 200;
				border: 2px solid #000;
				padding: 10px;
				background-color: #ffd;
				display: none;
			}

			#addEditWindow {
				position: fixed;
				top:expression(window.scrollTop + "px");
				width: 70%;
				left: 0;
				right: 0;
				margin: 10 auto;
				z-index: 100;
				border: 2px solid #000;
				padding: 10px;
				background-color: #dff;
				display: none;
			}

			table, th, td {
				border-collapse: collapse;
				border: solid 1px #000;
				margin: 10px;
				padding: 10px;
			}

			th {
				font-weight: bold;
			}

			td.imgURL {
				max-width: 550px;
				word-wrap: break-word;
			}

			td.desc1 {
				max-width: 200px;
			}

			button, input[type=button], input[type=submit] {
				padding: 10px 20px;
				border: 0 none;
				cursor: pointer;
				-webkit-border-radius: 5px;
				border-radius: 5px;
				font-size: 16px;
				font-weight: bold;
				color: #fff;
			}

			#btnBlueBG {
				background: #1ba8ce;
			}

			#btnGreenBG {
				background: #093;
			}

			#btnRedBG {
				background: #f22;
			}

			#btnGrayBG {
				background: #999;
			}

			.required {
				background-image: url('/wp-content/uploads/images/required_red_dot.png');
				background-repeat: no-repeat;
				background-position-x: right;
			}

			select.required {
				width: 150px;
			}

			select:invalid {
				color: gray;
			}

			option[value=""][disabled] {
				display: none;
			}

			.alignRight {
				float: right;
			}
			</style>

		<script type="text/javascript">

			function handleAED(action, sku, category, image_url, desc1, desc2) {

				switch(action) {
					case "add":
						showAddEditWindow("add", sku, category, image_url, desc1, desc2);
						break;
					case "edit":
						showAddEditWindow("edit", sku, category, image_url, desc1, desc2);
						break;
					case "delete":
						showConfirmWindow("Delete the following product (WARNING: May affect favorites!)?", "delete", sku, category, image_url, desc1, desc2);
						break;
					case "addCommit":
						if (validateRecord(category, image_url, desc1)) {
							showConfirmWindow("Add the following new record?", "add", sku, category, image_url, desc1, desc2);
						}
						break;
					case "editCommit":
						if (validateRecord(category, image_url, desc1)) {
							showConfirmWindow("Submit the following changes?", "edit", sku, category, image_url, desc1, desc2);
						}
						break;
				}
			}

			function showAddEditWindow(action, sku, category, image_url, desc1, desc2) {
				// Displays the input field window
				var theDiv = document.getElementById("addEditWindow");
				var img = action == "add" ? "" : "<img src='" + image_url + "' width='100' height='100'>";

				theDiv.innerHTML = "<form>" +
					"<input id='" + action + "sku' name='sku' type='hidden' value='" + sku + "'>" +
					"<table class='dbTable center'><tr><th>Category</th><th>Image</th><th>Image URL</th><th>Description 1</th><th>Description 2</th></tr>" +
					"<tr><td><select id='" + action + "CategoryDropdown' class='required' name='categoryDropdown' onchange=\"setOtherInput('" + action + "')\">" +
					"<option value='' disabled selected>Select one...</option>" +
<?php
	$sql = "SELECT DISTINCT category FROM products ORDER BY category ASC";
	$result = $db_connect->query($sql);

	if ($result->num_rows > 0) {
		while($row = $result->fetch_assoc()) {
			$value = $row['category'];
			echo "\"<option value='" . $value . "'>" . $value . "</option>\" +";
		}
	}
?>
					"<option>Other</option></select><br><br>" +
					"<input type='text' id='" + action + "CategoryInput' name='categoryInput' placeholder='Enter \"Other\" category' disabled></td>" +
					"<td>" + img + "</td>" +
					"<td><input id='" + action + "ImageURL' class='required' name='imageURL' type='text' value='" + image_url + "' placeholder='Image URL' size='60'></td>" +
					"<td><input id='" + action + "Desc1' class='required' name='desc1' type='text' value='" + desc1 + "' placeholder='Description 1'></td>" +
					"<td><input id='" + action + "Desc2' name='desc2' type='text' value='" + desc2 + "' placeholder='Description 2'></td>" +
					"</tr></table></form>" +
					"<button id='btnGrayBG' class='alignRight' onclick=\"toggleWindow(false, 'addEditWindow')\">cancel</button><p class='alignRight'>&nbsp;&nbsp;</p><button id='btnBlueBG' class='alignRight' onclick=\"handleAED('" + action + "Commit', getElementById('" + action + "sku').value, determineCategory(getElementById('" + action + "CategoryDropdown').value, getElementById('" + action + "CategoryInput').value), getElementById('" + action + "ImageURL').value, getElementById('" + action + "Desc1').value, getElementById('" + action + "Desc2').value)\">submit</button>";

				// If category has a value, select it in the category dropdown
				if (category != "") {
					document.getElementById(action + "CategoryDropdown").value = category;
				}

				toggleWindow(true, "addEditWindow");
				return true;
			}

			function showConfirmWindow(msg, action, sku, category, image_url, desc1, desc2) {
				// Displays the confirm window
				var theDiv = document.getElementById("confirmWindow");

				theDiv.innerHTML = "<h3>Please confirm: " + msg + "</h3>" +
					"<form id='confirmForm' name='confirmForm' action='/bz-db-utility' method='post'>" +
					"<input name='action' type='hidden' value='" + action + "'>" +
					"<input name='sku' type='hidden' value='" + sku + "'>" +
					"<input name='category' type='hidden' value='" + category + "'>" +
					"<input name='image_url' type='hidden' value='" + image_url + "'>" +
					"<input name='desc1' type='hidden' value='" + desc1 + "'>" +
					"<input name='desc2' type='hidden' value='" + desc2 + "'>" +
					"<table class='dbTable center'>" +
					"<tr><th>Category</th><th>Image</th><th>Image URL</th><th>Description 1</th><th>Description 2</th></tr>" +
					"<tr><td>" + category + "</td><td><img src='" + image_url + "' width='100' height='100'></td><td>" + image_url + "</td><td>" + desc1 + "</td><td>" + desc2 + "</td></tr>" +
					"</table>" +
					"</form>" +
					"<button id='btnGrayBG' class='alignRight' onclick=\"toggleWindow(false, 'confirmWindow')\">cancel</button><p class='alignRight'>&nbsp;&nbsp;</p><button id='btnGreenBG' class='alignRight' onclick=\"document.getElementById('confirmForm').submit()\">submit</button>";
				toggleWindow(true, "confirmWindow");
			}

			function determineCategory(dropdown, input) {
				return dropdown == "Other" ? input : dropdown;
			}

			function setOtherInput(action) {
				document.getElementById(action + "CategoryInput").disabled = document.getElementById(action + "CategoryDropdown").value != "Other" ? true : false;
			}

			function toggleWindow(toggle, win) {
				toggle ? document.getElementById(win).style.display = "block" : document.getElementById(win).style.display = "none";
				return false;
			}

			function validateRecord(category, image_url, desc1) {
				// Ensure all required fields are populated
				if (category != "" && image_url != "" && desc1 != "") {
					return true;
				} else {
					alert("Please ensure all required fields are filled in.");
					return false;
				}
			}
		</script>
	</head>
	<body class="site">
		<h2 class="center">Brewzinga Product Database</h2>
		<h3 class="center">Maintenance Utility</h2>
		<br>
<?php

// Check if an add, edit or delete action was taken
if (isset($_POST['action'])) {
	$action = $_POST['action'];
	$sku = $_POST['sku'];
	$category = $_POST['category'];
	$image_url = $_POST['image_url'];
	$desc1 = $_POST['desc1'];
	$desc2 = $_POST['desc2'];
	$log_file = "../logs/bz.log";

	// Check for data integrity
	if ($category == "" || $image_url == "" || $desc1 == "") {
		echo "<h3>Error: Data corruption.  Please report the following to the system administrator:</h3><br>\n";
		echo date("Y-m-d H:i:s") . "<br>\n";
		echo "action = $action<br>";
		echo "SKU = $sku<br>";
		echo "category = $category<br>";
		echo "imageURL = $imageURL<br>";
		echo "desc1 = $desc1<br>";
		echo "desc2 = $desc2<br>";
		$db_connect->close();
		die();
	}

	switch ($action) {
		case "add":
			$sql = "SELECT desc1 FROM products WHERE desc1 = '" . addslashes($desc1) . "'";
			$result = $db_connect->query($sql);

			if (! $result) {
				echo "Error: " . $db_connect->error . "<br>\n";
				echo "<a href=\"/bz-db-utility\">Return to main screen</a>\n";
				$db_connect->close();
				die();
			}

			if ($result->num_rows > 0) {
				echo "<br><h3>Error: A record with the description '" . $desc1 . "' already exists!  Record not added.</h3><br><br>\n";
				echo "<a href=\"/bz-db-utility\">Return to main screen</a>\n";
				$db_connect->close();
				die();
			} else {
				// Prepare to insert new record into database
				$sql = "INSERT INTO products (category, image_url, desc1, desc2) VALUES ('" . addslashes($category) . "', '" . addslashes($image_url) . "', '" . addslashes($desc1) . "', '" . addslashes($desc2) . "')";
				$statusMsg = "<h3>The following product was successfully added:</h3>";
			}
			break;
		case "edit":
			// Prepare to update existing record in database
			$sql = "UPDATE products SET category = '" . addslashes($category) . "', image_url = '" . addslashes($image_url) . "', desc1 = '" . addslashes($desc1) . "', desc2 = '" . addslashes($desc2) . "' WHERE sku = '" . addslashes($sku) . "'";
			$statusMsg = "<h3>The following product was successfully modified:</h3>";
			break;
		case "delete":
			// Prepare to delete record from database
			$sql = "DELETE FROM products WHERE sku = '" . addslashes($sku) . "'";
			$statusMsg = "<h3>The following product was successfully deleted:</h3>";
			break;
	} // switch

	if ($db_connect->query($sql) === TRUE) {
		$actionResultRow = <<<EOF
							<tr>
								<td>$category</td>
								<td><img src="$image_url" width="100" height="100"></td>
								<td>$image_url</td>
								<td>$desc1</td>
								<td>$desc2</td>
							</tr>
EOF;
		echo "<br><br>$statusMsg<br>\n";
	} else {
		echo "Error: " . $db_connect->error . "<br>\n";
		die();
	}

	// Update log file
	$log_entry = date("Y-m-d H:i:s") . ": " . $current_user->user_login . "(" . $action . "): " . $sku . ", " . $category . ", " . $image_url . ", " . $desc1 . ", " . $desc2 . "\r\n";
	file_put_contents($log_file, $log_entry, FILE_APPEND | LOCK_EX);

} else { // Show the divs for the clean maintenance page
	echo "		<div id=\"confirmWindow\"></div>\n";
	echo "		<div id=\"addEditWindow\"></div>\n";
}

// Regardless of the action, display the following...
?>

		<table class="dbTable center">
			<tr>
				<th>Category</th>
				<th>Image</th>
				<th>Image URL</th>
				<th>Description 1</th>
				<th>Description 2</th>
<?php echo (! isset($action)) ? "			<th><button id='btnGreenBG' onclick=\"handleAED('add', '', '', '', '', '')\">add new product</button></th>\n" : ""; ?>
			</tr>
<?php

if (isset($action)) {
	// This pass is an add, edit or delete action - Display results
	echo $actionResultRow;
} else {
	// No add, edit or delete action, so display the clean maintenance page
	$sql = "SELECT * FROM products ORDER BY category, desc1";
	$result = $db_connect->query($sql);

	if ($result->num_rows > 0) {
		// output data of each row
		while($row = $result->fetch_assoc()) {
			echo "			<tr>\n";
			echo "				<td>" . $row['category'] . "</td>\n";
			echo "				<td><img src=\"" . $row['image_url'] . "\" width=\"100\" height=\"100\"></td>\n";
			echo "				<td class='imgURL'>" . $row['image_url'] . "</td>\n";
			echo "				<td class='desc1'>" . $row['desc1'] . "</td>\n";
			echo "				<td>" . $row['desc2'] . "</td>\n";
			echo "				<td><button id=\"btnBlueBG\" onclick=\"handleAED('edit', " . $row['sku'] . ", '" . $row['category'] . "', '" . $row['image_url'] . "', '" . $row['desc1'] . "', '" . $row['desc2'] . "')\">edit</button>&nbsp;<button id=\"btnRedBG\" onclick=\"handleAED('delete', " . $row['sku'] . ", '" . $row['category'] . "', '" . $row['image_url'] . "', '" . $row['desc1'] . "', '" . $row['desc2'] . "')\">delete</button></td>\n";
			echo "			</tr>\n";
		}
	} else {
		echo "<tr><td>0 results</td></tr>\n";
	}
}
?>
		</table>
	</body>
</html>

<?php

if (isset($action)) {
	echo "<br>\n";
	echo "<a href=\"/bz-db-utility\">Return to main screen</a>\n";
}

$db_connect->close();

?>
