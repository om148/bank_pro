<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

include "config/database.php";
include "includes/functions.php";

if($_SERVER["REQUEST_METHOD"] == "POST"){

$account_number = generateAccountNumber();

$full_name = $conn->real_escape_string($_POST['full_name']);
$father_name = $conn->real_escape_string($_POST['father_name']);
$dob = $_POST['dob'];
$gender = $_POST['gender'];
$phone = $_POST['phone'];
$email = $conn->real_escape_string($_POST['email']);

$password = password_hash($_POST['password'], PASSWORD_BCRYPT);
$transaction_pin = password_hash($_POST['transaction_pin'], PASSWORD_BCRYPT);

$address = $conn->real_escape_string($_POST['address']);
$city = $_POST['city'];
$state = $_POST['state'];
$pincode = $_POST['pincode'];

$aadhaar = $_POST['aadhaar'];
$pan = $_POST['pan'];

$account_type = $_POST['account_type'];
$initial_deposit = floatval($_POST['initial_deposit']);

$occupation = $_POST['occupation'];
$annual_income = $_POST['annual_income'];

$nominee_name = $_POST['nominee_name'];
$nominee_relation = $_POST['nominee_relation'];

/* EMAIL CHECK */

$check = $conn->query("SELECT id FROM users WHERE email='$email'");

if($check->num_rows > 0){
echo "<script>alert('Email already registered');</script>";
}

elseif($initial_deposit < 1000){
echo "<script>alert('Minimum deposit must be ₹1000');</script>";
}

else{

if(!is_dir("uploads/profile")){
mkdir("uploads/profile",0777,true);
}

if(!is_dir("uploads/documents")){
mkdir("uploads/documents",0777,true);
}

$timestamp=time();

$profile_path="uploads/profile/".$timestamp."_".basename($_FILES['profile_photo']['name']);
$aadhaar_path="uploads/documents/".$timestamp."_".basename($_FILES['aadhaar_image']['name']);
$pan_path="uploads/documents/".$timestamp."_".basename($_FILES['pan_image']['name']);
$signature_path="uploads/documents/".$timestamp."_".basename($_FILES['signature_image']['name']);

move_uploaded_file($_FILES['profile_photo']['tmp_name'],$profile_path);
move_uploaded_file($_FILES['aadhaar_image']['tmp_name'],$aadhaar_path);
move_uploaded_file($_FILES['pan_image']['tmp_name'],$pan_path);
move_uploaded_file($_FILES['signature_image']['tmp_name'],$signature_path);

$conn->begin_transaction();

try{

$sql="INSERT INTO users(
account_number,full_name,father_name,dob,gender,
phone,email,password,transaction_pin,
account_type,balance,account_status,
address,city,state,pincode,
aadhaar,pan,
occupation,annual_income,
nominee_name,nominee_relation,
profile_photo,aadhaar_image,pan_image,signature_image
)

VALUES(

'$account_number','$full_name','$father_name','$dob','$gender',
'$phone','$email','$password','$transaction_pin',
'$account_type','$initial_deposit','pending',
'$address','$city','$state','$pincode',
'$aadhaar','$pan',
'$occupation','$annual_income',
'$nominee_name','$nominee_relation',
'$profile_path','$aadhaar_path','$pan_path','$signature_path'

)";

if(!$conn->query($sql)){
throw new Exception($conn->error);
}

$user_id=$conn->insert_id;

$conn->query("
INSERT INTO transactions(user_id,type,amount,status)
VALUES($user_id,'deposit',$initial_deposit,'approved')
");

$conn->commit();

echo "<script>
alert('Account Request Submitted Successfully! Wait for admin approval.');
window.location='login.php';
</script>";

}catch(Exception $e){

$conn->rollback();
echo "Error: ".$e->getMessage();

}

}

}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Open Account - NB Secure Bank</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/styles.css">
</head>

<body>
    <div id="tsparticles" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; z-index: -1; pointer-events: none;"></div>
    <div class="form-container">

        <a href="index.php" class="logo">
            <i class="fa-solid fa-building-columns"></i> NB Secure
        </a>

        <h2>Digital Account Opening</h2>

        <div class="progress-bar">
            <div class="step active"><i class="fa-solid fa-user"></i></div>
            <div class="step"><i class="fa-solid fa-location-dot"></i></div>
            <div class="step"><i class="fa-solid fa-file-contract"></i></div>
            <div class="step"><i class="fa-solid fa-piggy-bank"></i></div>
        </div>

        <form id="multiStepForm" method="POST" enctype="multipart/form-data">

        <!-- STEP 1 -->
        <div class="form-step active">
            <h3 style="margin-bottom: 20px; font-size: 1.2rem;">Personal Details</h3>
            
            <input type="text" name="full_name" placeholder="Full Legal Name" required>
            <input type="text" name="father_name" placeholder="Father's Name" required>
            
            <div style="display: flex; gap: 15px;">
                <input type="date" name="dob" required style="flex: 1;">
                <select name="gender" required style="flex: 1;">
                    <option value="" disabled selected>Select Gender</option>
                    <option>Male</option>
                    <option>Female</option>
                    <option>Other</option>
                </select>
            </div>

            <div style="display: flex; gap: 15px;">
                <input type="text" name="phone" placeholder="Phone Number" required style="flex: 1;">
                <input type="email" name="email" placeholder="Email Address" required style="flex: 1;">
            </div>

            <input type="password" name="password" placeholder="Create Secure Password" required>

            <button type="button" class="next-btn">Next Step <i class="fa-solid fa-arrow-right"></i></button>
            <a href="login.php" class="back-home-btn" style="border: none;">Already have an account? Login here</a>
        </div>

        <!-- STEP 2 -->
        <div class="form-step">
            <h3 style="margin-bottom: 20px; font-size: 1.2rem;">Address Information</h3>

            <textarea name="address" placeholder="Residential Address / Flat No / Street"></textarea>
            
            <div style="display: flex; gap: 15px;">
                <input type="text" name="city" placeholder="City" style="flex: 1;">
                <input type="text" name="state" placeholder="State" style="flex: 1;">
            </div>
            
            <input type="text" name="pincode" placeholder="Postal / Pin Code">

            <div style="display: flex; gap: 10px; margin-top: 15px;">
                <button type="button" class="prev-btn" style="flex: 1;"><i class="fa-solid fa-arrow-left"></i> Previous</button>
                <button type="button" class="next-btn" style="flex: 1;">Next Step <i class="fa-solid fa-arrow-right"></i></button>
            </div>
        </div>

        <!-- STEP 3 -->
        <div class="form-step">
            <h3 style="margin-bottom: 20px; font-size: 1.2rem;">Identity Verification</h3>

            <div style="display: flex; gap: 15px;">
                <input type="text" name="aadhaar" placeholder="Aadhaar Number (12 Digits)" style="flex: 1;">
                <input type="text" name="pan" placeholder="PAN Card Number" style="flex: 1;">
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                <div class="upload-group">
                    <label>Profile Picture</label>
                    <input type="file" name="profile_photo" required>
                    <small>Upload recent passport size photo</small>
                </div>

                <div class="upload-group">
                    <label>Aadhaar Card copy</label>
                    <input type="file" name="aadhaar_image" required>
                    <small>Front and Back in single image</small>
                </div>

                <div class="upload-group">
                    <label>PAN Card copy</label>
                    <input type="file" name="pan_image" required>
                    <small>Clear scanned image</small>
                </div>

                <div class="upload-group">
                    <label>Digital Signature</label>
                    <input type="file" name="signature_image" required>
                    <small>Sign on white paper and scan</small>
                </div>
            </div>

            <div style="display: flex; gap: 10px; margin-top: 15px;">
                <button type="button" class="prev-btn" style="flex: 1;"><i class="fa-solid fa-arrow-left"></i> Previous</button>
                <button type="button" class="next-btn" style="flex: 1;">Next Step <i class="fa-solid fa-arrow-right"></i></button>
            </div>
        </div>

        <!-- STEP 4 -->
        <div class="form-step">
            <h3 style="margin-bottom: 20px; font-size: 1.2rem;">Account & Nominee</h3>

            <div style="display: flex; gap: 15px;">
                <select name="account_type" style="flex: 1;">
                    <option>Savings Account</option>
                    <option>Current Account</option>
                    <option>Salary Account</option>
                </select>
                <input type="number" name="initial_deposit" placeholder="Initial Deposit (Min ₹1000)" style="flex: 1;">
            </div>

            <div style="display: flex; gap: 15px;">
                <input type="text" name="occupation" placeholder="Occupation" style="flex: 1;">
                <input type="number" name="annual_income" placeholder="Annual Income (in ₹)" style="flex: 1;">
            </div>

            <h4 style="margin: 20px 0 10px; color: var(--text-muted); font-size: 1rem;">Nominee Details</h4>
            
            <div style="display: flex; gap: 15px;">
                <input type="text" name="nominee_name" placeholder="Nominee Full Name" style="flex: 1;">
                <input type="text" name="nominee_relation" placeholder="Relationship" style="flex: 1;">
            </div>

            <h4 style="margin: 20px 0 10px; color: var(--text-muted); font-size: 1rem;">Security</h4>

            <input type="password" name="transaction_pin" placeholder="Create 4-Digit Transaction PIN" required>

            <div style="display: flex; gap: 10px; margin-top: 25px;">
                <button type="button" class="prev-btn" style="flex: 1;"><i class="fa-solid fa-arrow-left"></i> Previous</button>
                <button type="submit" style="flex: 1;"><i class="fa-solid fa-check"></i> Submit Application</button>
            </div>
        </div>

        </form>

    </div>

<script>
    const steps = document.querySelectorAll(".form-step");
    const nextBtns = document.querySelectorAll(".next-btn");
    const prevBtns = document.querySelectorAll(".prev-btn");
    const progress = document.querySelectorAll(".step");

    let current = 0;

    function updateSteps(){
        steps.forEach((step, i) => {
            step.classList.toggle("active", i === current);
            progress[i].classList.toggle("active", i <= current);
        });
    }

    nextBtns.forEach(btn => {
        btn.onclick = () => {
            if(current < steps.length - 1){
                current++;
                updateSteps();
            }
        };
    });

    prevBtns.forEach(btn => {
        btn.onclick = () => {
            if(current > 0){
                current--;
                updateSteps();
            }
        };
    });
</script>

</body>
</html>