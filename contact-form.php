<?php
	$name = $_POST['name'];
	$number = $_POST['number'];
	$email = $_POST['email'];
	$message = $_POST['message'];
	
	$email_from ='Penge Mosque';
	$email_subject ='New Message from Penge Mosque';
	$email_body = "Name: $name.\n".
		        "Number: $number.\n".
				"Email: $email.\n".
				"Message: $message.\n";

	$to ="irshad.gaf@googlemail.com";
	$headers = "From: $email_from \r\n";
	$headers .= "Reply-To: $email \r\n";


	mail($to,$email_subject,$email_body,$headers);

	header("location: success.html");
	?>
