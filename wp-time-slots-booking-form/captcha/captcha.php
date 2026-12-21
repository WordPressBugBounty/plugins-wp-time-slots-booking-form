<?php
/*
PHP Captcha by Codepeople.net
http://www.codepeople.net
*/

if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

if (!ini_get("zlib.output_compression")) ob_clean();

header("Cache-Control: no-store, no-cache, must-revalidate");
header("Pragma: no-cache");    

if (!isset($_GET["ps"])) $_GET["ps"] = '';
if (!isset($_GET["bcolor"]) || $_GET["bcolor"] == '') $_GET["bcolor"] = "FFFFFF";
if (!isset($_GET["border"]) || $_GET["border"] == '') $_GET["border"] = "000000";

//configuration
$imgX = min( ( isset($_GET["width"]) && is_numeric( $_GET["width"] ) )? intval($_GET["width"]) : "180" , 800); 
$imgY = min( ( isset($_GET["height"]) && is_numeric( $_GET["height"] ) )? intval($_GET["height"]) : "60" , 600);

$letter_count = min( ( isset($_GET["letter_count"]) && is_numeric( $_GET["letter_count"] ) )? intval($_GET["letter_count"]) : "5", 20);
$min_size = min( ( isset($_GET["min_size"]) && is_numeric( $_GET["min_size"] ) )? intval($_GET["min_size"]) : "35", 200); 
$max_size = min( ( isset($_GET["max_size"]) && is_numeric( $_GET["max_size"] ) )? intval($_GET["max_size"]) : "45", 200); 
$noise = min( ( isset($_GET["noise"]) && is_numeric( $_GET["noise"] ) )? intval($_GET["noise"]) : "200", 5000); 
$noiselength = min( ( isset($_GET["noiselength"]) && is_numeric( $_GET["noiselength"] ) )? intval($_GET["noiselength"]) : "5", 50);  
$bcolor = cpcff_decodeColor($_GET["bcolor"]);  
$border = cpcff_decodeColor($_GET["border"]);  

$noisecolor = 0xcdcdcd;         
$random_noise_color= true;      
$tcolor = cpcff_decodeColor("666666"); 
$random_text_color= true;                                
                                               
function cpcff_decodeColor($hexcolor)
{
   $color = hexdec($hexcolor);
   $c["b"] = $color % 256;
   $color = $color / 256;
   $c["g"] = $color % 256;
   $color = $color / 256;
   $c["r"] = $color % 256;
   return $c;
}

function cpcff_similarColors($c1, $c2)
{
   return sqrt( pow($c1["r"]-$c2["r"],2) + pow($c1["g"]-$c2["g"],2) + pow($c1["b"]-$c2["b"],2)) < 125;
}

$wpts_is_admin_preview   = ( ! empty( $_GET['preview'] ) && is_user_logged_in() );
$wpts_cookieless_captcha = ( class_exists( 'CP_TimeSlotsBooking_GDPR' ) && CP_TimeSlotsBooking_GDPR::get_setting( 'captcha_cookieless', '1' ) === '1' );
$ctoken                  = isset( $_GET['ctoken'] ) ? sanitize_text_field( wp_unslash( $_GET['ctoken'] ) ) : '';
$use_cookieless          = $wpts_cookieless_captcha;

if ( ! $wpts_is_admin_preview ) {
    if ( $use_cookieless ) {
        if ( ! preg_match( '/^[a-f0-9]{16,32}$/', $ctoken ) ) {
            status_header( 400 );
            exit;
        }
    } else {
        if ( function_exists( 'session_start' ) && session_status() === PHP_SESSION_NONE ) {
            @session_start();
        }
    }
}

$str = "";
$length = 0;
for ($i = 0; $i < $letter_count; $i++) {
    $str .= chr( wp_rand( 97, 122 ) ) . " ";
}
$clean_code = strtolower( str_replace( " ", "", $str ) );

if ( ! $wpts_is_admin_preview ) {
    if ( $use_cookieless ) {
        set_transient( 'wpts_cap_' . $ctoken, wp_hash( $clean_code ), 1800 );
    } else {
        $ps_key = sanitize_key( $_GET["ps"] );
        $_SESSION[ 'rand_code' . $ps_key ] = $clean_code;

        $uidt = '';
        if ( function_exists( 'random_bytes' ) ) {
            try {
                $uidt = bin2hex( random_bytes( 16 ) );
            } catch ( Exception $e ) {
                $uidt = '';
            }
        }
        if ( $uidt === '' ) {
            $uidt = strtolower( wp_generate_password( 32, false, false ) );
        }
        set_transient( 'cpeople-captcha-' . $uidt, $clean_code, 1800 );
        setcookie( 'rand_code' . $ps_key, $uidt, time() + 36000, '/', '', is_ssl(), true );
    }
}

if (!function_exists('imagecreatetruecolor'))
{
    header("Content-type: image/png");
    readfile( dirname( __FILE__ ) . "/no-gd-library.png");
    exit;
}

$image = imagecreatetruecolor($imgX, $imgY);
$backgr_col = imagecolorallocate($image, $bcolor["r"],$bcolor["g"],$bcolor["b"]);
$border_col = imagecolorallocate($image, $border["r"],$border["g"],$border["b"]);

if ($random_text_color)
{
  do 
  {
     $selcolor = wp_rand( 0, 16777215 );
  } while ( cpcff_similarColors(cpcff_decodeColor($selcolor), $bcolor) );
  $tcolor = cpcff_decodeColor($selcolor);
}    

$text_col = imagecolorallocate($image, $tcolor["r"],$tcolor["g"],$tcolor["b"]);

switch (@$_GET["font"]) {
    case "font-2.ttf":
        $selected_font = "font-2.ttf";
        break;
    case "font-3.ttf":
        $selected_font = "font-3.ttf";
        break;
    case "font-4.ttf":
        $selected_font = "font-4.ttf";
        break;               
    default:
        $selected_font = "font-1.ttf";    
}

$font = dirname( __FILE__ ) . "/". $selected_font;

// 1. Create Image and Colors
$image = imagecreatetruecolor($imgX, $imgY);
imagealphablending($image, true);
imagesavealpha($image, true);

$bgColor = imagecolorallocate($image, $bcolor['r'], $bcolor['g'], $bcolor['b']);
$borderColor = imagecolorallocate($image, $border['r'], $border['g'], $border['b']);
imagefill($image, 0, 0, $bgColor);

// 1. Setup Margins
$leftPadding = 15;  // Explicit safe zone for the first character
$rightPadding = 15; // Safe zone for the last character
$availableWidth = $imgX - ($leftPadding + $rightPadding);

$charArray = str_split($str);
$totalChars = count($charArray);
$cellWidth = $availableWidth / $totalChars;

// 2. Decorative Background Noise
$safe_min_size = min( $min_size, $max_size );
$safe_max_size = max( $min_size, $max_size );
$safe_nlen     = max( 1, $noiselength );
for ($i = 0; $i < 6; $i++) {
    $shapeAlpha = imagecolorallocatealpha($image, wp_rand(220, 245), wp_rand(220, 245), wp_rand(220, 245), 90);
    imagefilledellipse($image, wp_rand(0, max(0, $imgX)), wp_rand(0, max(0, $imgY)), wp_rand(min(20, max(1, $imgX)), max(1, $imgX)), wp_rand(min(20, max(1, $imgY)), max(1, $imgY)), $shapeAlpha);
}

// 3. Render Characters with Safe Positioning
foreach ($charArray as $i => $char) {
    $fontSize = wp_rand($safe_min_size, $safe_max_size);
    $angle = wp_rand(-10, 10);
    
    $bbox = imagettfbbox($fontSize, $angle, $font, $char);
    
    // Calculate dimensions from bounding box
    $charWidth = abs($bbox[4] - $bbox[0]);
    $charHeight = abs($bbox[5] - $bbox[1]);

    // X = Base padding + (index * cell width) + centering within that cell
    $x = $leftPadding + ($i * $cellWidth) + ($cellWidth - $charWidth) / 2;
    
    // Y = Centered vertically with a slight random jitter for modern feel
    $y = ($imgY / 2) + ($charHeight / 2) - wp_rand(-2, 2);

    $textColor = imagecolorallocatealpha($image, wp_rand(40, 70), wp_rand(40, 70), wp_rand(80, 110), 0);
    
    imagettftext($image, $fontSize, $angle, $x, $y, $textColor, $font, $char);
}

// 4. Fine Grain Noise
for ($i = 0; $i < $noise; $i++) {
    $noiseColor = imagecolorallocatealpha($image, 80, 80, 80, wp_rand(90, 110));
    $x1 = wp_rand(0, max(0, $imgX));
    $y1 = wp_rand(0, max(0, $imgY));
    // Using noiselength to define the sprawl of the noise dots/lines
    imageline($image, $x1, $y1, $x1 + wp_rand(1, $safe_nlen), $y1 + wp_rand(1, $safe_nlen), $noiseColor);
}

// 5. Border and Output
imagerectangle($image, 0, 0, $imgX - 1, $imgY - 1, $borderColor);

header('Content-Type: image/png');
imagepng($image);
imagedestroy($image);
exit;
?>