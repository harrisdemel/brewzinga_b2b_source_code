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

/**	bz_order_history.php
 *
 *	Display customer's order history via summary dates (links), which when clicked, expand to full order details
 *
 */

// Debugging on/off
$DEBUG = false;
if ($DEBUG) {
	error_reporting(E_ALL);
	ini_set('display_errors', 1);
}

/***********************************/
/* Check that user's authenticated */
/***********************************/
if(! $logged_in) {
	// The user is not logged in, redirect them to the login page
	header('Location: login');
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

$sql = "SELECT user_login, order_meta.order_num, po_number, timestamp, quantity, category, image_url, desc1, desc2 " .
	"FROM order_meta " .
	"JOIN orders ON order_meta.pseudo_order_num = orders.order_num " .
	"WHERE user_login = '" . addslashes($current_user->user_login) . "' " .
	"ORDER BY order_meta.order_num DESC";
$result = $db_connect->query($sql);

if (! $result) {
	// Error connecting to the db
	$db_connect->close();
	die("Error: " . $db_connect->error);
}

echo "<p><h3 class='indent20px'>Order History</h3></p>\n";

if ($result->num_rows > 0) {
	// Display each order
	$previousOrderNum = "";		// Separate orders from each other
	$previousCategory = "";		// Determine new category row
	$firstPass = true;			// Flag to prevent closing table on first order through whil loop
	$po_number = "";			// The record's PO number
	$total = 0;					// Total of each (product ordered) quantity

	while($row = $result->fetch_assoc()) {
		if ($row['order_num'] != $previousOrderNum) {
			if (! $firstPass) {
				echo "			<tr><td class='OHTotal'>Total</td><td class='OHCellRight OHTotal'>" . $total . "&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</td></tr>\n";
				echo "		</table>\n";
				echo "	</div>\n";
				$total = 0;
			}

			$po_number = ($row['po_number'] != "") ? "			<tr><td><strong>PO # </strong>" . $row['po_number'] . "</td></tr>\n" : "";

			echo "	<label class='OHList indent20px' for='" . $row['order_num'] . "'>" . date('D, M j, Y', strtotime($row['timestamp'])) . "</label>\n";
			echo "	<input id='" . $row['order_num'] . "' type='checkbox'>\n";
			echo "	<div class='OHDetails'>\n";
			echo "		<table class='OHTable'>\n";
			echo $po_number;
			echo "			<tr><td class='OHColumnLeft'>Description</td><td class='OHColumnRight'>Quantity</td></tr>\n";
			$previousOrderNum = $row['order_num'];
			$firstPass = false;
		}

		if ( $row['category'] != $previousCategory) {
			echo "			<tr class='OHCategory'><td colspan='2'>" . $row['category'] . "</td></tr>\n";
			$previousCategory = $row['category'];
		}

		echo "			<tr><td class='OHCellLeft'>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;" . $row['desc1'] . " " . $row['desc2'] . "</td><td class='OHCellRight'>" . $row['quantity'] . "&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</td></tr>\n";
		$total += $row['quantity'];
	}
	echo "		</table>\n";
	echo "	</div>\n";
} else {
	echo "<br><h5 class='indent20px'>No order history to display.  Orders will begin to appear after they are submitted.</h5><br /><br />\n";
}
?>
<br /><br />
</div> 
	</div> 
</div><div class="dfd-row-bg-overlay" style="opacity: 0.8;"></div></div>