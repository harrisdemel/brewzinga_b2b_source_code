<div class="vc-row-wrapper full_width_content" data-parallax_sense="30"><div class="wpb_row row">
	<div class="twelve columns vc-column-extra-class-5ad0da39e652c vc_custom_1522420451298" data-parallax_sense="30">
		<div class="wpb_wrapper">
			<div class="dfd-spacer-module" data-units="px" data-wide_resolution="1280" data-wide_size="180" data-normal_resolution="1024" data-normal_size="60" data-tablet_resolution="800" data-tablet_size="10" data-mobile_resolution="480" data-mobile_size="10" style="height: 180px;"></div>
		</div> 
	</div> 
</div><div class="dfd-row-bg-overlay" style="opacity: 0.8;"></div></div>
<div class="vc-row-wrapper" data-parallax_sense="30"><div class="wpb_row row">
	<div class="twelve columns vc-column-extra-class-5ad0da39e652c vc_custom_1522420451298" data-parallax_sense="30">
		<div class="wpb_wrapper">
<?php
/**	bz_order_form.php
 *
 *	Display form allowing user to select quantities of products, confirm and submit their order
 *
 */

if (gethostname() == "HDpc")
	$emailRecipients = 'harris.demel@gmail.com';		// E-mail address to which contact info will be sent
else
	$emailRecipients = 'orders@brewzingacoffee.com';		// E-mail address to which contact info will be sent

// Debugging on/off
$DEBUG = false;
if ($DEBUG) {
	error_reporting(E_ALL);
	ini_set('display_errors', 1);
}

/*****************/
/* Handle $_POST */
/*****************/
foreach($_POST as $key => $value) {
	if(ini_get('magic_quotes_gpc'))
		$_POST[$key] = stripslashes($_POST[$key]);

	$_POST[$key] = htmlspecialchars(strip_tags($_POST[$key]));
}

// FOR DEBUGGING
// foreach($_POST as $key => $value) {
// 	echo "_POST[" . $key . "] = " . $_POST[$key] . "<br>\n";
// }

$action = isset($_POST['action']) ? $_POST['action'] : "";

/***********************************/
/* Check that user's authenticated */
/***********************************/
if(! $logged_in) {
	// The user is not logged in - Send them to end, where they'll be informed their order hasn't been entered
	goto end;
}
/***********************************/

/******************/
/* Database setup */
/******************/
$config = parse_ini_file('../db_config.ini');	// Load db configuration as an array

// Create connection
$db_connect = ($config['db_name'] == 'qa-brewzinga') ? new mysqli('localhost', 'qa-bz-superuser', 'CrI5^a0Pmo{]', 'qa-brewzinga') : $db_connect = new mysqli($config['db_host'], $config['db_username'], $config['db_password'], $config['db_name']);

// Check connection
if ($db_connect->connect_error) {
	die("Connection failed: " . $db_connect->connect_error);
}
/******************/

if ($action == "enter") {
	// Order ready for DB submission
	//
	// Pick out each product from db to ensure data from the client is valid
	// If all is valid, swap in new favorites (if any), then enter new order into database (order_meta (summary) and orders (specifics) tables)

	if (! isset($_POST['order'])) {
		die("Error: Data corruption.  Please reenter order.");
	}

	$order = $_POST['order'];					// The client's product order in 'sku:quantity' format
	$poNumber = $_POST['poNumber'];				// The purchase order #
	$poNumberStr = ($poNumber != "") ? "	<tr id='OFconfPONumber'><td><strong>PO # </strong>" . $_POST['poNumber'] . "</td></tr>\n" : "";	// The purchase order # string
	$eMailPONumberStr = ($poNumberStr != "") ? $poNumberStr . "	<tr><td>&nbsp;</td></tr>\n" : "";	// The purchase order # string as it will appear in e-mail
	$pairs = explode(',', $order);				// $order split into an array of SKU:quantity
	$sku = 0;									// Unique product key
	$quantity = 0;								// # of particular product ordered
	$favorites = "";							// Array of client-chosen favorites
	$emailMsg = "";								// The email message for recipient(s)
	$category = "";								// Product category
	$image_url = "";							// Product image URL
	$desc1 = "";								// Production description, line 1
	$desc2 = "";								// Production description, line 2
	$previousCategory = "";						// Determine new category row
	$total = 0;									// Total # of products ordered for client summary
	$output = "";								// The result to be displayed after an order # is produced/displayed
	$order_num = 0;								// ID of the order placed into the db
	$pseudo_order_num = 0;						// ID with two-digit year pre-pended for storage in 'orders' table
	$sqlValuesStr = "";							// String for db multi-insert

	$output = "<h3>Thank you! Order #order_num has been placed:</h3>\n" .
		"<table>\n" .
		$poNumberStr .
		"<tr id='OFconfHeadingBG'><td id='OFconfHeadingLeft'>Description</td><td id='OFconfHeadingRight'>Quantity</td></tr>\n";
	$emailMsg = "<img src='http://brewzingacoffee.com/wp-content/uploads/images/logo.png'><br><br>" .
		"<p style='line-height: 1.25; font-size: 18px; font-weight: bold;'>Thank you for your order!  Order #order_num has been placed and will ship to:</p><p></p>\n" .
		"<table>\n" .
		"	<tr><td align='center' colspan='2'>\n" .
		"		<table>\n" .
		"			<tr><td><strong>Contact Name:</strong></td><td>" . $current_user->user_firstname . " " . $current_user->user_lastname . "</td></tr>\n" .
		"			<tr><td><strong>Company Name:</strong></td><td>" . $current_user->companyName . "</td></tr>\n" .
		"			<tr><td valign='top'><strong>Shipping Address:</strong></td><td>" . $current_user->addr1 . "<br>\n";

	if (strlen($current_user->addr2) > 0) {
		$emailMsg .= $current_user->addr2 . "<br>\n";
	}

	$emailMsg .= $current_user->city . ", " . $current_user->thestate . " " . $current_user->zip . "</td></tr>\n" .
		"			<tr><td></td><td>United States</td></tr>\n" .
		"			<tr><td><p>&nbsp;</p></td></tr>\n" .
		"		</table>\n" .
		"	</td></tr>\n" .
		$eMailPONumberStr .
		"	<tr style='background-color: #000; color: #fff; line-height: 1.25; font-size: 18px; padding: 5px; font-weight: bold;'><td style='text-transform: none;'>Description</td><td style='text-transform: none; text-align: center;'>Quantity</td></tr>\n";

	for ($i = 0; $i < count($pairs); $i++) {
		$lineItem = explode(':', $pairs[$i]);
		$sku = $lineItem[0];
		$quantity = $lineItem[1];

		if (! isset($quantity) || $quantity < 1)
			die("Error: Data corruption - Please reenter your order");

		$sql = "SELECT sku, category, image_url, desc1, desc2 FROM products WHERE sku = " . addslashes($sku);
		$result = $db_connect->query($sql);

		if ($result) {
			if ($result->num_rows > 0) {
				$row = $result->fetch_assoc();
				$category = $row['category'];
				$image_url = $row['image_url'];
				$desc1 = $row['desc1'];
				$desc2 = $row['desc2'];

				if ($category != $previousCategory) {
					$output .= "	<tr><td class='OFenterCategoryGray' colspan='2'>" . $category . "</td></tr>\n";
					$emailMsg .= "	<tr><td style='background-color: #ddd; line-height: 15px; font-size: 18px; font-weight: bold;' colspan='2'>" . $category . "</td></tr>\n";
					$previousCategory = $category;
				}

				$output .= "	<tr><td id='OFenterDesc'>" . $row['desc1'] . " " . $row['desc2'] . "</td><td id='OFconfNum'>" . $quantity . "</td></tr>\n";
				$emailMsg .= "	<tr><td style='line-height: 1.25; font-size: 18px; padding-left: 40px; font-size: 16px;'>" . $row['desc1'] . " " . $row['desc2'] . "</td><td align='right'>" . $quantity . "&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</td></tr>\n";
				$total += $quantity;
				$sqlValuesStr .= ($sqlValuesStr) ? ", " : "";
				$sqlValuesStr .= "('order_num', '" . $quantity . "', '" . addslashes($sku) . "', '" . addslashes($category) . "', '" . addslashes($image_url) .
					"', '" . addslashes($desc1) . "', '" . addslashes($desc2) . "')";
			}
		} else {
			// Error connecting to the db
			$db_connect->close();
			die("Error: " . $db_connect->error);
		}
	}
	$output .=	"	<tr><td colspan='2'><hr></td></tr>\n" .
				"	<tr><td id='OFconfHeadingLeft'>Total</td><td id='OFconfNum'>" . $total . "</td></tr>\n" .
				"</table>\n";
	$emailMsg .=	"	<tr><td colspan='2'><hr></td></tr>\n" .
					"	<tr><td style='line-height: 1.25; font-size: 16px; font-weight: bold;'>Total</td><td align='right'>" . $total . "&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</td></tr>\n" .
					"</table>\n";

	// Insert new record into order_meta table
	$sql = "INSERT INTO order_meta (user_login, company_name, po_number) VALUES ('" . addslashes($current_user->user_login) . "', '" . addslashes($current_user->companyName) . "', '" . addslashes($poNumber) . "')";
if ( isset($current_user->user_login) && $current_user->user_login != "" ) {
	if ($db_connect->query($sql) === TRUE) {
		$order_num = $db_connect->insert_id;
		$pseudo_order_num = date('y') . $db_connect->insert_id;

		$sql = "UPDATE order_meta SET pseudo_order_num = '" . $pseudo_order_num . "' WHERE order_num = '" . $order_num . "'";

		if ($db_connect->query($sql) === TRUE) {
			// Populate the orders table with all the order details
			$sqlValuesStr = str_replace("order_num", $pseudo_order_num, $sqlValuesStr);
			$output = str_replace("order_num", $pseudo_order_num, $output);
			$emailMsg = str_replace("order_num", $pseudo_order_num, $emailMsg);
			$sql = "INSERT INTO orders (order_num, quantity, sku, category, image_url, desc1, desc2) VALUES " . $sqlValuesStr;

			if ($db_connect->query($sql) === TRUE) {
				// Records successfully added to the order_meta and orders tables.  Now add/delete to/from favorites table
				if (! $_POST['favorites']) {
					// User either never had any favorites, or they deleted all their favorites
					// Therefore, knowing no favorites were submitted, check if user_login already has records in the favorites table
					$sql = "SELECT user_login FROM favorites WHERE user_login = '" . addslashes($current_user->user_login) . "'";
					$result = $db_connect->query($sql);

					if ($result) {
						if ($result->num_rows > 0) {
							// This is a case of the user deleting all favorites - We'll remove their records from the favorites table
							$sql = "DELETE FROM favorites WHERE user_login = '" . addslashes($current_user->user_login) . "'";
							$result = $db_connect->query($sql);

							if (! $result) {
								// Error connecting to the db
								$db_connect->close();
								die("Error modifying 'favorites' table: " . $db_connect->error);
							}
						}
					}
				} else {
					// First delete all of user's records from the favorites table, then add the new favorites
					$favorites = explode(',', $_POST['favorites']);
					// Delete this user's favorites
					$sql = "DELETE FROM favorites WHERE user_login = '" . addslashes($current_user->user_login) . "'";
					$result = $db_connect->query($sql);

					if (! $result) {
						// Error connecting to the db
						$db_connect->close();
						die("Error modifying 'favorites' table: " . $db_connect->error);
					}

					// Add all the new favorites to the favorites table
					$sql = "INSERT INTO favorites (sku, user_login) VALUES ";
					$moreThanOne = false;

					for ($i = 0; $i < count($favorites); $i++) {
						$sql .= ($moreThanOne) ? ", " : "";
						$sql .= "(" . $favorites[$i] . ", '" . addslashes($current_user->user_login) . "')";
						$moreThanOne = true;
					}

					$result = $db_connect->query($sql);

					if (! $result) {
						// Error connecting to the db
						$db_connect->close();
						die("Error writing to 'favorites' table (sql = " . $sql . "): " . $db_connect->error);
					}
				}

				echo $output;

				/* Send e-mail */
				$emailRecipients .= ", " . $current_user->user_email;
				$subject = "Brewzinga Product Order";
				$from = "info@brewzingacoffee.com";
				$headers  = "MIME-Version: 1.0\r\n" .
					"Content-type: text/html; charset=iso-8859-1\r\n" .
					"From: " . $from . "\r\n" .
					"Reply-To: " . $from . "\r\n" .
					"X-Mailer: PHP/" . phpversion();

				// Send email
				if (mail($emailRecipients, $subject, $emailMsg, $headers)){
					echo "				<hr>\n";
					echo "				<p>&nbsp;&nbsp;Your order will ship in 2-3 business days.</p>\n";
				} else{
					echo "<div class='center'><h3>ERROR:</h3><p>Unable to send email. Please try again.</div></p>";
				}
				/* End send e-mail */
			} else {
				die("Error: " . $db_connect->error);
			}
		} else {
			die("Error: " . $db_connect->error);
		}
	} else {
		die("Error: " . $db_connect->error);
	}
	} else {
		die("Error: An error has occured. Please refresh the page and try again.");
	}
}

$busPhoneStripped = preg_replace("/[^0-9]/", "", $current_user->phone2);
$businessPhone = "(".substr($busPhoneStripped,0,3).") ".substr($busPhoneStripped,3,3)."-".substr($busPhoneStripped,6);
$ext = isset($current_user->ext) ? preg_replace("/[^0-9]/", "", $current_user->ext) : "";
?>

<div id="OFconfirmWindow"></div>

<div class="center">
	<h3 class="indent40px">Order will ship to:</h3>

	<div id="contactTableContainer">
		<div class="contactTable">
			<div id="CTRow">
				<div id="CTCellBold">Contact Name:</div>
				<div id="CTCell"><?php echo $current_user->user_firstname . " " . $current_user->user_lastname; ?></div>
			</div>
			<div id="CTRow">
				<div id="CTCellBold">Company Name:</div>
				<div id="CTCell"><?php echo $current_user->companyName ?></div>
			</div>
			<div id="CTRow">
				<div id="CTCellBold">Shipping&nbsp;Address:</div>
				<div id="CTCell"><?php echo $current_user->addr1 ?><br>
<?php

if (strlen($current_user->addr2) > 0) {
	echo "$current_user->addr2<br>\n";
}

echo "			" . $current_user->city . ", " . $current_user->thestate . " " . $current_user->zip . "<br>United States</div>\n";
?>
			</div>
			<div id="CTRow">
				<div id="CTCellBold">E-mail Address:</div>
				<div id="CTCell"><?php echo $current_user->user_email ?></div>
			</div>
			<div id="CTRow">
				<div id="CTCellBold">Phone:</div>
				<div id="CTCell">
<?php

if (strlen($businessPhone) > 0) {
	echo $businessPhone;
	if ($ext != "") {
		echo "&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<strong>Ext.</strong>" . $ext;
	}
} else {
	echo "&mdash;";
}
?>
				</div>
			</div>
		</div>
	</div>
<?php
if ($action == "enter") {
	goto end;	// The record's been added to the DB, status has been displayed with order conf., our work is done.
}
?>
	<br>
	<p class="indent40px"><a href="/update-customer-profile/">Change shipping address (update profile)</a></p>
	<hr>
	<a href="javascript:showFavs()"><div id="favIcon"><img src="/wp-content/uploads/images/favorites_icon.png"></div></a>

	<div id="theModal" class="modal">
		<div class="modal-content">
			<div class="modal-header">
				<span id="closeModal" class="close" title="Close favorites window">&times;</span>
				<strong>Product Favorites</strong>
			</div>
			<div id="favContainer"></div>
				<?php // Grab favorites from DB, create string holding array of favorites for inclusion in Javascript

				$sql = "SELECT favorites.sku, user_login, category, image_url, desc1, desc2 " .
					"FROM favorites " .
					"JOIN products ON favorites.sku = products.sku " .
					"WHERE user_login = '" . addslashes($current_user->user_login) . "'" .
					" ORDER BY products.category, products.desc1 ASC";
				//echo $sql ;
				$result = $db_connect->query($sql);

				if (!$result) {
					// Error connecting to the db
					$db_connect->close();
					die("Error: " . $db_connect->error);
				}

				// Create string containing favorites array from DB to be included in JS
				$favJSStr = "var favorites = [";	// Javascript to be placed with other Javascript functions
				$favCount = 0;					// Favorites counter
				$lastSKU = "";					// Placeholder for last SKU to be used outside of while loop

				if ($result->num_rows < 1) {
					$favJSStr .= "];\n";			// No favorites, so no SKUs to add to favorites array
				} else {
					while($row = $result->fetch_assoc()) {
						if ( ($favCount++ + 1) < $result->num_rows )	// Add comma if this isn't the last favorite being added to the array
							$favJSStr .= $row['sku'] . ", ";
						$lastSKU = $row['sku'];
					}
					$favJSStr .= $lastSKU . "];\n";
				}
?>
			<br><button id="btnGrayBG" class="alignRight" onclick="toggleModal(false); return false;">cancel</button><p class="alignRight">&nbsp;&nbsp;</p><apsn id="favAddToOrderBtn"><button class="alignRight" onclick="favAddToOrder()">add to order</button></span>
		</div> <!-- modal-content -->
	</div> <!-- modal -->
	<div id="OFContainer">
		<form name="orderForm" id="orderForm" action="/order-form/" method="post">
		<p><h3 class="indent40px">Order Form</h3></p>
		<p class="indent40px"><strong>PO # </strong><input type="text" id="poNumber" placeholder="(Optional)"></p>
<?php

// Grab and display all products
$sql = "SELECT sort_order, sku, product_meta.category, image_url, desc1, desc2 FROM product_meta JOIN products ON product_meta.category = products.category ORDER BY sort_order, desc1";
$result = $db_connect->query($sql);

if (! $result) {
	// Error connecting to the db
	$db_connect->close();
	die("Error: " . $db_connect->error);
}

if ($result->num_rows > 0) {
	// Display each product
	$previousCategory = "";
	$sku = array();
	$sku_key = 0;

	while($row = $result->fetch_assoc()) {
		if ($row['category'] != $previousCategory) {
			echo "		<div class='OFcategory'>" . $row['category'] . "</div>\n";
		}

		echo "		<div class='OFCell'>\n";
		echo "			<input type='hidden' id='OFcategory" . $row['sku'] . "' value='" . $row['category'] . "'>\n";
		echo "			<span class='fav' title='Add to/remove from favorites'>\n";
		echo "				<input type='checkbox' class='fav-input' id='fav-input-" . $row['sku'] . "' onclick='favToggle(" . $row['sku'] . ")'>\n";
		echo "				<label for='fav-input-" . $row['sku'] . "' class='fav-star'></label>\n";
		echo "			</span>\n";
		echo "			<div id='OFimage_url" . $row['sku'] . "' class='OFimage_url'><img src='" . $row['image_url'] . "' height='100' width='100' alt='" . $row['desc1'] . "'></div>\n";
		echo "			<div id='OFdesc1" . $row['sku'] . "' class='OFdesc1'>" . $row['desc1'] . "</div>\n";
		echo "			<div id='OFdesc2" . $row['sku'] . "' class='OFdesc2'>" . $row['desc2'] . "</div>\n";
		echo "			<div class='OFquantity'>Quantity: <input id='OFquantity" . $row['sku'] . "' type='number' step='1' min='0'></div>\n";
		echo "		</div>\n";
		$previousCategory = $row['category'];
		$sku[$sku_key++] = $row['sku'];
	}
} else {
	echo "<br><h3>Error: No products to display.</h3><br><br>\n";
}
?>
		<p id="OFEndOfForm"></p>
	</div> <!-- OFContainer -->
	<p id="OFEndOfForm"><input type="button" value="Order Now!" onclick="confirmOrder()"></p>
	</form>
</div>

<style>
	.OFCell {
		white-space: normal;
	}
</style>

<script type="text/javascript">
	var sku = [<?php
		// Add the SKU array into client-side Javascript as a global variable (array)
		for ($i = 0; $i < (count($sku) - 1); $i++) {
			echo $sku[$i] . ", ";
		}

		echo $sku[(count($sku) - 1)];

		?>];
	var skuPicks = [ 0 ];	// Global to allow single pass to populate
	var maxFavs = 10;		// The maximum number of favorites
	<?php echo $favJSStr /* Write the 'favorites' array of SKUs out to the client for initialization */ ?>
	var span = document.getElementsByClassName("close")[0];	// "x" in favorites window
	var modal = document.getElementById("theModal");		// The modal

	// Initialize favorite stars
	for (i = 0; i < favorites.length; i++)
		document.getElementById("fav-input-" + favorites[i]).checked = true;

	// Help users avoid double entry of form
	window.onbeforeunload = function() {
		return true;
	};

	function toggleModal(openClose) {
		modal.style.height = (openClose) ? "100%" : "0%";
	}

	// When the user clicks on <span> (x), close the modal
	span.onclick = function() {
		toggleModal(false);
	}

	// When the user clicks anywhere outside of the modal, close it
	window.onclick = function(event) {
		if (event.target == modal)
			toggleModal(false);
	}

	function showFavs() {
		var outputStr = "";

		if (favorites.length < 1) {
			outputStr = "<h3>No favorites chosen.</h3><br><br>To add an item to your favorites list, click the star to the upper-right of any product.";
		} else {
			outputStr = reconstructFavs(false);
		}

		document.getElementById("favContainer").innerHTML = outputStr;
		toggleModal(true);
	}

	function favToggle(theSKU) {
		if (document.getElementById("fav-input-" + theSKU).checked) {
			// Attempt to add new favorite
			favAdd(theSKU);
		} else {
			index = "";
			desc = "";

			for (i = 0; i < favorites.length; i++) {
				if (favorites[i] == theSKU) {
					index = i;
					break;
				}
			}

			favDel(index, desc);
		}
	}

	function favAdd(theSKU) {
	//console.log("Log favourite",theSKU);
		var tmpFavArray = [];
		var delimeter = '\u0007';
		var label = "";

		if (favorites.length == maxFavs) {
			alert("Maximum number of favorites (" + maxFavs + ") reached - Cannot add any new favorites until others are deleted");
			document.getElementById("fav-input-" + theSKU).checked = false;
		} else {
			var theSKUCategory = "";
			var theSKUDesc1 = "";
			var label = "";				// Concatenation of new favorite's 'category' and 'desc1' with delimiter

			// Toss all favorites, plus new favorite, into tmpFavArray
			for (i = 0; i < favorites.length; i++) {
				theSKUCategory = document.getElementById("OFcategory" + favorites[i]).value;
				theSKUDesc1 = document.getElementById("OFdesc1" + favorites[i]).innerHTML;
				label = theSKUCategory + delimeter + theSKUDesc1;
				tmpFavArray.push ({category: label, sku: favorites[i]});
			}
			
			theSKUCategory = document.getElementById("OFcategory" + theSKU).value;
			theSKUDesc1 = document.getElementById("OFdesc1" + theSKU).innerHTML;
			label = theSKUCategory + delimeter + theSKUDesc1;
			tmpFavArray.push ({category: label, sku: theSKU});
			
			// Sort tmpFavArray

			tmpFavArray.sort(function(a, b) {
				var categoryA = a.category.toUpperCase(); // ignore upper and lowercase
				var categoryB = b.category.toUpperCase(); // " " " "
				if (categoryA < categoryB) {
					return -1;
				}
				if (categoryA > categoryB) {
					return 1;
				}

				// categories must be equal
				return 0;
			});
			//console.log("Temp Favourite Array",tmpFavArray);
			favorites = [];

			for (i = 0; i < tmpFavArray.length ; i++)
				favorites.push (tmpFavArray[i].sku);
				//console.log("Favourites Array",favorites);
		}
		document.getElementById("favAddToOrderBtn").innerHTML = "<button class='alignRight' onclick='favAddToOrder()'>add to order</button>";
	}

	function favDel(index, desc) {
		if (desc) {		// Favorite delete being done inside favorites window: desc = something, via star clicked: desc = ""
			if (! confirm("Are you sure you want to delete '" + desc + "' from your favorites list?")) {
				return false;
			}
		}

		var outputStr = "";

		// Un-light the product's favorites star
		document.getElementById("fav-input-" + favorites[index]).checked = false;

		for (i = index; i < favorites.length - 1; i++)
			favorites[i] = favorites[i + 1];

		favorites.pop();

		if (favorites.length > 0) {
			outputStr = reconstructFavs(true);
		} else {
			// Disappear "add to order" button
			document.getElementById("favAddToOrderBtn").innerHTML = "";
			outputStr = "<h3>No favorites chosen.</h3><br><br>To add a product to your favorites list, click the star to the upper-right of any product.";
		}

		document.getElementById("favContainer").innerHTML = outputStr;
	}

	function reconstructFavs(isDelete) {
		var category = "";
		var image_url = "";
		var desc1 = "";
		var desc2 = "";
		var favCollectionStr = "";
		var origQuantitiesStr = "<form>";

		for (i = 0; i < favorites.length; i++) {
			category = document.getElementById("OFcategory" + favorites[i]).value;
			image_url = document.getElementById("OFimage_url" + favorites[i]).innerHTML;
			desc1 = document.getElementById("OFdesc1" + favorites[i]).innerHTML;
			desc2 = document.getElementById("OFdesc2" + favorites[i]).innerHTML;
			origOFQuantVal = Number(document.getElementById("OFquantity" + favorites[i]).value);
			OFQuantVal = isDelete ? Number(document.getElementById("favQuantity" + favorites[i]).value) : origOFQuantVal;
			favCollectionStr +=	"<div id='fav-" + i + "'>" +
							"	<div class='favCategory'>" + category + "</div>" +
							"	<span onclick='favDel(" + i + ", \"" + desc1 + " " + desc2 + "\")' class='boxclose' title='Delete product from favorites list'>&times;</span>" +
							"	<input type='hidden' id='sku' value='" + favorites[i] + "'>" +
							"	<div class='OFimage_url'>" + image_url + "</div>" +
							"	<div class='OFdesc1'>" + desc1 + "</div>" +
							"	<div class='OFdesc2'>" + desc2 + "</div>" +
							"	<div id='OFquantity'>Quantity: <input id='favQuantity" + favorites[i] + "' type='number' step='1' min='0'" + (OFQuantVal > 0 ? " value='" + OFQuantVal + "'" : "") + "></div>" +
							"</div>";
			// Capture order form original values
			origQuantitiesStr += "<input type='hidden' id='favOrigQuantity" + i + "' value='" + origOFQuantVal + "'>";
		}
		origQuantitiesStr += "</form>";
		return favCollectionStr + origQuantitiesStr;
	}

	function favAddToOrder() {
		if (validateOrder(favorites, "favQuantity")) {
			for (i = 0; i < favorites.length; i++) {
				// If favorites quantity changed, set within order form
				if (Number(document.getElementById("favQuantity" + favorites[i]).value) != Number(document.getElementById("favOrigQuantity" + i).value)) {
					document.getElementById("OFquantity" + favorites[i]).value = Number(document.getElementById("favQuantity" + favorites[i]).value);
				}
			}
			toggleModal(false);
		}
	}

	function validateOrder(collection, elID) {
		var total = 0;
		var quantity = 0;
		var count = 0;

		skuPicks.length = 0;

		for (i = 0; i < collection.length; i++) {
			quantity = Number(document.getElementById(elID + collection[i]).value);

			if (quantity > 0) {
				if ((quantity % 1 != 0) || (quantity < 1)) {
					alert("Quantities that are floating or negative numbers are not allowed - Please adjust your order");
					return false;
				}

				total += quantity;
				skuPicks[count++] = collection[i];
			}
		}

		// For favorites window "add to order" submission: If product quantities == 0 and nothing's changed (i.e. user didn't reduce quantity(ies)), yell
		// For order form submission: If product quantities == 0, yell
		if (total == 0) {
			if (collection == "favorites") {
				var changeFlag = false;
				for (i = 0; i < collection.length; i++) {
					if (Number(document.getElementById("favQuantity" + collection[i]).value) != Number(document.getElementById("favOrigQuantity" + i).value)) {
						changeFlag = true;
					}
				}
				if (! changeFlag) {
					alert("No quantities entered - Either add quantities or click 'cancel'");
				}
			} else {
				alert("You must select at least one product to submit an order");
			}
			return false;
		}
		return true;
	}

	function toggleWindow(toggle, win) {
		toggle ? document.getElementById(win).style.display = "block" : document.getElementById(win).style.display = "none";
		return false;
	}

	function confirmOrder() {
		// If form is valid, displays the order confirmation window
		var theDiv = document.getElementById('OFconfirmWindow');	// Div to appear with confirm info
		var previousCategory = "";									// Used to determine whether new category
		var total = 0;												// Sum of product quantities being ordered
		var poNumber = document.getElementById('poNumber').value;	// PO Number (optional)
		var poNumberStr = (poNumber != "") ? "<strong>PO # </strong>" + poNumber + "<br><br>" : "";	// PO Number string
		var category = "";											// Product category
		var desc1 = "";												// Product description 1 line
		var desc2 = "";												// Product description 2 line
		var quantity = 0;											// Number of items being ordered for specific product
		var orderString = "";										// To pass to server on order confirmation
		var output = "";											// HTML to populate theDiv

		if (validateOrder(sku, "OFquantity")) {
			output = "<h3>Please confirm your order:</h3>" +
				"<form id='enterOrder' action='/order-form/' method='post'>" +
				poNumberStr +
				"<input type='hidden' name='poNumber' value='" + poNumber + "'>" +
				"<input type='hidden' name='action' value='enter'>" +
				"<input type='hidden' name='favorites' value='" + favorites.join() + "'>" +
				"<div id='OFconfirmWindowInner'><table>" +
				"<tr><td id='OFconfHeadingLeft'>Description</td><td id='OFconfHeadingRight'>Quantity</td></tr>";

			for (i = 0; i < skuPicks.length; i++) {
				category = document.getElementById('OFcategory' + skuPicks[i]).value;

				if (category != previousCategory) {
					output += "<tr><td class='OFconfCategory' colspan='2'>" + category + "</td></tr>";
					previousCategory = category;
				}

				desc1 = document.getElementById('OFdesc1' + skuPicks[i]).innerHTML;
				desc2 = document.getElementById('OFdesc2' + skuPicks[i]).innerHTML;
				quantity = parseInt(document.getElementById('OFquantity' + skuPicks[i]).value);

				output += "<tr class='OFconfHoverable'><td id='OFconfDesc'>" + desc1 + " " + desc2 + "</td><td id='OFconfNum'>" + quantity + "</td></tr>";
				orderString += (orderString) ? ", " : "";
				orderString += skuPicks[i] + ":" + quantity;
				total += quantity;
			}
			output += "<tr><td colspan='2'><hr></td></tr>" +
				"<tr><td id='OFconfHeadingLeft'>Total</td><td id='OFconfNum'>" + total + "</td></tr>" +
				"</table></div>" +
				"<button id='btnGrayBG' class='alignRight' onclick=\"toggleWindow(false, 'OFconfirmWindow'); return false;\">cancel</button><p class='alignRight'>&nbsp;&nbsp;</p><button class='alignRight' id='submitBtn' onclick=\"doSubmit()\">submit</button>" +
				"<input type='hidden' name='order' value='" + orderString + "'>" +
				"</form>";
			theDiv.innerHTML = output;
			toggleWindow(true, "OFconfirmWindow");
		}
	}

	function doSubmit() {
		document.getElementById("submitBtn").disabled = true;
		window.onbeforeunload = null;
		document.getElementById("enterOrder").submit();
	}
</script>

<?php
end:

if(! $logged_in) {
	if (! $action) {
		// User reached order form while not logged in.  Redirect them to login page
		echo "<script>window.location.href = '/login/';</script>\n";
	} else {
		// User was already on login form but session timed out.  Inform them their order has not been entered and offer a link to the login page
		echo "<h2>ERROR:</h2>\n";
		echo "<strong>Your login session has expired and your order has NOT been submitted.</strong><br><br>\n";
		echo "<strong>Please <a href='/login/'>login</a> again and re-enter your order.</strong>\n";
	}
}


/*
if ( $num & 1 ) {
  //odd
} else {
  //even
}
*/

?>
</div> 
	</div> 
</div><div class="dfd-row-bg-overlay" style="opacity: 0.8;"></div></div>
<div class="vc-row-wrapper full_width_content" data-parallax_sense="30"><div class="wpb_row row">
	<div class="twelve columns vc-column-extra-class-5ad0da39e652c vc_custom_1522420451298" data-parallax_sense="30">
		<div class="wpb_wrapper">
			<div class="dfd-spacer-module" data-units="px" data-wide_resolution="1280" data-wide_size="80" data-normal_resolution="1024" data-normal_size="60" data-tablet_resolution="800" data-tablet_size="10" data-mobile_resolution="480" data-mobile_size="10" style="height: 80px;"></div>
		</div> 
	</div> 
</div><div class="dfd-row-bg-overlay" style="opacity: 0.8;"></div></div>