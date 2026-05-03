<?php

function bankEmailTemplate($title, $content, $buttonText = "", $buttonLink = ""){

$year = date("Y");

$button = "";

if($buttonText != "" && $buttonLink != ""){
    $button = "
    <div style='text-align:center;margin-top:25px;'>
        <a href='$buttonLink' 
        style='background:linear-gradient(135deg,#00c3ff,#0099ff);
        color:#fff;
        padding:12px 22px;
        text-decoration:none;
        border-radius:6px;
        font-weight:600;
        display:inline-block;'>
        $buttonText
        </a>
    </div>";
}

return "

<!DOCTYPE html>
<html>
<head>
<meta charset='UTF-8'>
<meta name='viewport' content='width=device-width, initial-scale=1.0'>

<style>

body{
    margin:0;
    padding:0;
    background:#f4f6f8;
    font-family:'Segoe UI',Arial,sans-serif;
}

.wrapper{
    width:100%;
    padding:30px 10px;
}

.container{
    max-width:620px;
    margin:auto;
    background:#ffffff;
    border-radius:12px;
    overflow:hidden;
    box-shadow:0 5px 25px rgba(0,0,0,0.08);
}

/* HEADER */
.header{
    background:linear-gradient(135deg,#0b0018,#140033);
    color:white;
    padding:25px;
    text-align:center;
}

.logo{
    font-size:22px;
    font-weight:700;
    color:#00c3ff;
    letter-spacing:1px;
}

.header p{
    margin:5px 0 0;
    opacity:0.8;
}

/* CONTENT */
.content{
    padding:30px;
    color:#333;
    line-height:1.6;
    font-size:15px;
}

.title{
    font-size:20px;
    font-weight:600;
    margin-bottom:15px;
    color:#111;
}

/* INFO BOX */
.info-box{
    background:#f0f7ff;
    border-left:4px solid #00c3ff;
    padding:15px;
    border-radius:6px;
    margin:20px 0;
}

/* SECURITY NOTICE */
.security{
    background:#fff4f4;
    border-left:4px solid #ff4d4d;
    padding:12px;
    font-size:13px;
    color:#555;
    border-radius:6px;
    margin-top:20px;
}

/* FOOTER */
.footer{
    background:#f1f1f1;
    padding:20px;
    text-align:center;
    font-size:12px;
    color:#666;
}

.footer strong{
    color:#111;
}

</style>

</head>

<body>

<div class='wrapper'>

<div class='container'>

    <div class='header'>
        <div class='logo'>NB Secure Bank</div>
        <p>Digital Banking You Can Trust</p>
    </div>

    <div class='content'>

        <div class='title'>$title</div>

        $content

        $button

        <div class='security'>
        If you did not initiate this activity, please contact our support team immediately.
        Never share your OTP, password, or banking details with anyone.
        </div>

    </div>

    <div class='footer'>
        © $year <strong>NB Secure Bank</strong><br>
        This is an automated email. Please do not reply.<br>
        Customer Support: support@nbsecurebank.com
    </div>

</div>

</div>

</body>
</html>

";
}

?>