<?php

/*	bz_submit_contact.php
//
// Validate contact submission.  Invalid submissions given error messages and chance to go "back,"
// Otherwise, submissions will be e-mailed
*/

if (gethostname() == "HDpc")
	$emailRecipient = 'harris.demel@gmail.com';		// E-mail address to which contact info will be sent
else
	$emailRecipient = 'info@brewzingacoffee.com';		// E-mail address to which contact info will be sent

// Clean up the input values
foreach($_POST as $key => $value) {
  if(ini_get('magic_quotes_gpc'))
    $_POST[$key] = stripslashes($_POST[$key]);

  $_POST[$key] = htmlspecialchars(strip_tags($_POST[$key]));
}

$initMessage = <<<EOF
<style type="text/css">
	body {
		font: normal 16px Verdana, Arial, sans-serif;
	}
	h1 {
		font-size: 18px;
		font-family: verdana, arial, helvetica, sans-serif;
		font-weight: bold;
		margin-top: 5px;
		margin-bottom: 5px;
		margin-left: 0;
		margin-right: 0;
	}
	table.contact {
		width: auto; 
		margin-left: 0%; 
		margin-right: 0%;
	}
	table.orderForm {
		width: 66%; 
		margin-left: 17%; 
		margin-right: 17%;
	}
	table.orderForm tr:nth-child(odd) {
		background: #dfdfdf;
		hover
	}
	.orderForm tr:hover {
		background-color: #E1F2F2;
	}
	input[type=text]:focus {
		border-color: #333;
	}
</style>

<script>
	function modOrder() {
		window.history.back();
	}
</script>

EOF;

$numCupsDay = $_POST["numCupsDay"];
$firstName = $_POST["firstName"];
$lastName = $_POST["lastName"];
$companyName = $_POST["companyName"];
$businessAddr1 = $_POST["businessAddr1"];
$businessAddr2 = $_POST["businessAddr2"];
$businessCity = $_POST["businessCity"];
$businessState = $_POST["businessState"];
$businessZip = $_POST["businessZip"];
$emailAddress = $_POST["emailAddress"];
$businessPhone = $_POST["businessPhone"];
$ext = $_POST["ext"];

$errMsg = "";

if (strlen($numCupsDay) < 1)
	$errMsg .= "<li>Invalid number of cups per day selected</li>\n";
if (strlen($firstName) < 1)
	$errMsg .= "<li>First name is a required field</li>\n";
if (strlen($lastName) < 1)
	$errMsg .= "<li>Last name is a required field</li>\n";
if (strlen($companyName) < 1)
	$errMsg .= "<li>Company name is a required field</li>\n";
if (strlen($businessAddr1) < 1)
	$errMsg .= "<li>Street address is a required field</li>\n";
if (strlen($businessCity) < 1)
	$errMsg .= "<li>City is a required field</li>\n";
if (strlen($businessState) < 2)
	$errMsg .= "<li>Invalid state entered for business location</li>\n";
if (strlen($businessZip) < 1)
	$errMsg .= "<li>Zip code is a required field</li>\n";
if (! filter_var($emailAddress, FILTER_VALIDATE_EMAIL))
	$errMsg .= "<li>Invalid e-mail address entered ($emailAddress)</li>\n";
$busPhoneStripped = preg_replace("/[^0-9]/", "", $businessPhone);
if (! is_numeric($busPhoneStripped))
	$errMsg .= "<li>Invalid phone number entered</li>\n";

echo "<div class='center'>\n";
if (strlen($errMsg) > 0) {
	echo "<h3>The following errors were detected in the contact form submission:</h3>\n";
	echo "<ul>\n" . $errMsg . "</ul>\n";
	echo "<span style='display: block; width: 100px; margin-left: auto; margin-right: auto;'><input type='button' value='Try Again' onclick='javascript:window.history.back();'></span></div>\n";
	die();
} else {
	$message = $initMessage;
	$message .= "<h3>The following contact information was received:</h3>\n";
	$message .= "<ul>\n";
	$message .= "<li>Number of cups per day: " . $numCupsDay . "</li>\n";
	$message .= "<li>Name: " . $firstName . " " . $lastName . "</li>\n";
	$message .= "<li>Company name: " . $companyName . "</li>\n";
	$message .= "<li>Address 1: " . $businessAddr1 . "</li>\n";
	$message .= "<li>Address 2: " . $businessAddr2 . "</li>\n";
	$message .= "<li>City: " . $businessCity . "</li>\n";
	$message .= "<li>State: " . $businessState . "</li>\n";
	$message .= "<li>Zip Code: " . $businessZip . "</li>\n";
	$message .= "<li>E-mail: " . $emailAddress . "</li>\n";
	$businessPhone = "(".substr($busPhoneStripped,0,3).") ".substr($busPhoneStripped,3,3)."-".substr($busPhoneStripped,6);
	$message .= "<li>Busines Phone: " . $businessPhone;
	$message .= ($ext) ? " Ext. " . $ext . "</li>\n" : "";
	$subject = 'Brewzinga Contact Submission';
	$from = 'info@brewzingacoffee.com';

	// To send HTML mail, the Content-type header must be set
	$headers  = 'MIME-Version: 1.0' . "\r\n";
	$headers .= 'Content-type: text/html; charset=iso-8859-1' . "\r\n";

	// Create email headers
	$headers .= 'From: '.$from."\r\n".
	'Reply-To: '.$from."\r\n" .
	'X-Mailer: PHP/' . phpversion();

	// Sending email
	if(mail($emailRecipient, $subject, $message, $headers)){
	    echo "<!-- Global site tag (gtag.js) - Google Analytics -->\n";
		echo "<script async src=\"https://www.googletagmanager.com/gtag/js?id=UA-111452297-1\"></script>\n";
		echo "<script>\n";
		echo "   window.dataLayer = window.dataLayer || [];\n";
		echo "   function gtag(){dataLayer.push(arguments);}\n";
		echo "   gtag('js', new Date());\n\n";
		echo "   gtag('config', 'UA-111452297-1');\n";
		echo "</script>\n";
		echo "<h2>&nbsp;&nbsp;Thank you!</h2><br><br>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;Your contact information was submitted and you will receive a response shortly.\n";

		// Send e-mail to contact
		$message = $initMessage;
		$message .= "<img src='http://brewzingacoffee.com/wp-content/uploads/images/logo.png'><br>";
		$message .= "<h3>Thank you for contacting us - Someone will follow-up with you shortly.</h3>\n";
		$message .= "<br>\n";
		$message .= "<h3>- Brewzinga Corporation</h3>\n";
		$subject = 'Brewzinga Contact Submission';
		$from = 'info@brewzingacoffee.com';
		$emailRecipient = $emailAddress;
		// To send HTML mail, the Content-type header must be set
		$headers  = 'MIME-Version: 1.0' . "\r\n";
		$headers .= 'Content-type: text/html; charset=iso-8859-1' . "\r\n";

		// Create email headers
		$headers .= 'From: '.$from."\r\n".
		'Reply-To: '.$from."\r\n" .
		'X-Mailer: PHP/' . phpversion();

		// Sending email
		if(! mail($emailRecipient, $subject, $message, $headers)){
			echo 'Unable to send email. Please try again.';
		}
	} else {
		echo 'Unable to send email. Please try again.';
	}
}
echo "</div>\n";
?>
