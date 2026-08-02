<?php 

$ip = $_SERVER['HTTP_CF_CONNECTING_IP'] ?? 
      $_SERVER['HTTP_X_FORWARDED_FOR'] ?? 
      $_SERVER['REMOTE_ADDR'];

$response = @file_get_contents("http://ip-api.com/json/{$ip}");

if ($response !== false) {
    $data = json_decode($response);

   if ($data && $data->country === "Dominican Republic") {
        $showContent = true;
    } else {
        header('Location: ./bienvenidos.html');
        exit();
    }
} else {
    header('Location: ./bienvenidos.html');
    exit();
}
?>
