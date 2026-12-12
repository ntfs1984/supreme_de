<?php
// Additional easy-using functions around GTK and PHP
function gtk_img_to_gd($gtkimage) { // Function converting GTK IMAGE object to PHP-GD
	if (!is_object($gtkimage)) {return false;}
	$pixbuf = $gtkimage->get_pixbuf();
	if (!is_object($pixbuf)) {return false;}
	print_r($pixbuf);
	$px = $pixbuf->save_to_buffer("png");
	echo "PX = $px \n";
	$gd = imagecreatefromstring(base64_decode($px));
	imagesavealpha($gd, true);
	return $gd;
}

function gdk_pixbuf_to_gd($pixbuf) { // Function converting 
	$px = $pixbuf->save_to_buffer("png");
	$gd = imagecreatefromstring(base64_decode($px));
//	if (!is_object($gd)) {return false;}
	imagesavealpha($gd, true);
	return $gd;
}

function gd_to_pixbuf($gd) { // Function make pixbuf object from php-gd
//	if (!is_object($gd)) {return false;}
	ob_start();
	imagepng($gd);
	$image_data = ob_get_clean(); // Это бинарные данные PNG
	imagedestroy($gd);
	$size = strlen(bin2hex($image_data));
	$pixbuf = GdkPixbuf::new_from_bytes($image_data, $size);
	return $pixbuf;	
}
