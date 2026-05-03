<?php

function generateAccountNumber() {
    return "NB" . date("Y") . rand(100000, 999999);
}

function logAdminAction($conn, $admin_id, $action){
    $action = $conn->real_escape_string($action);
    $conn->query("INSERT INTO admin_logs (admin_id, action) VALUES ($admin_id, '$action')");
}
function generateReference(){
    return "TXN" . strtoupper(uniqid());
}

?>
