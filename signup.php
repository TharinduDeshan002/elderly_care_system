<?php
require_once 'config/database.php';

$success_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $email = trim($_POST['email'] ?? '');
    $full_name = trim($_POST['full_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $user_type = $_POST['user_type'] ?? '';
    
    // Validation
    if (empty($username) || empty($password) || empty($email) || empty($full_name) || empty($user_type)) {
        $error_message = "Please fill in all required fields.";
    } elseif ($password !== $confirm_password) {
        $error_message = "Passwords do not match.";
    } elseif (strlen($password) < 6) {
        $error_message = "Password must be at least 6 characters long.";
    } elseif (preg_match('/\d/', $full_name)) {
        $error_message = "Full Name cannot contain numbers.";
    } elseif (!preg_match('/^\d{10}$/', $phone)) {
        $error_message = "Phone number must be exactly 10 digits.";
    } else {
        try {
            $database = new Database();
            $conn = $database->getConnection();
            
            // Check if username or email already exists separately
            $error_msg_arr = [];
            $check_username = $conn->prepare("SELECT id FROM users WHERE username = :username");
            $check_username->bindParam(':username', $username);
            $check_username->execute();
            if ($check_username->rowCount() > 0) {
                $error_msg_arr[] = "Username already exists.";
            }
            $check_email = $conn->prepare("SELECT id FROM users WHERE email = :email");
            $check_email->bindParam(':email', $email);
            $check_email->execute();
            if ($check_email->rowCount() > 0) {
                $error_msg_arr[] = "Email already exists.";
            }
            if (!empty($error_msg_arr)) {
                $error_message = implode(' ', $error_msg_arr);
            } else {
                // Hash password
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                
                // Insert user
                $insert_query = "INSERT INTO users (username, password, email, full_name, phone, user_type) 
                                VALUES (:username, :password, :email, :full_name, :phone, :user_type)";
                $insert_stmt = $conn->prepare($insert_query);
                $insert_stmt->bindParam(':username', $username);
                $insert_stmt->bindParam(':password', $hashed_password);
                $insert_stmt->bindParam(':email', $email);
                $insert_stmt->bindParam(':full_name', $full_name);
                $insert_stmt->bindParam(':phone', $phone);
                $insert_stmt->bindParam(':user_type', $user_type);
                
                if ($insert_stmt->execute()) {
                    $user_id = $conn->lastInsertId();
                    
                    // Insert user-specific profile based on user type
                    if ($user_type === 'elderly') {
                        $date_of_birth = $_POST['date_of_birth'] ?? '';
                        $emergency_contact = trim($_POST['emergency_contact'] ?? '');
                        $emergency_phone = trim($_POST['emergency_phone'] ?? '');
                        $medical_conditions = trim($_POST['medical_conditions'] ?? '');
                        $allergies = trim($_POST['allergies'] ?? '');
                        $address = trim($_POST['address'] ?? '');
                        
                        $profile_query = "INSERT INTO elderly_profiles (user_id, date_of_birth, emergency_contact, emergency_phone, medical_conditions, allergies, address) 
                                        VALUES (:user_id, :date_of_birth, :emergency_contact, :emergency_phone, :medical_conditions, :allergies, :address)";
                        $profile_stmt = $conn->prepare($profile_query);
                        $profile_stmt->bindParam(':user_id', $user_id);
                        $profile_stmt->bindParam(':date_of_birth', $date_of_birth);
                        $profile_stmt->bindParam(':emergency_contact', $emergency_contact);
                        $profile_stmt->bindParam(':emergency_phone', $emergency_phone);
                        $profile_stmt->bindParam(':medical_conditions', $medical_conditions);
                        $profile_stmt->bindParam(':allergies', $allergies);
                        $profile_stmt->bindParam(':address', $address);
                        $profile_stmt->execute();
                    }
                    
                    $success_message = "Account created successfully! You can now login.";
                } else {
                    $error_message = "Error creating account. Please try again.";
                }
            }
        } catch (Exception $e) {
            $error_message = "Database error: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Elderly Care System - Sign Up</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 2rem 0;
        }
        .signup-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            overflow: hidden;
            margin-bottom: 2rem;
        }
        .signup-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 2rem;
            text-align: center;
        }
        .signup-body {
            padding: 2rem;
        }
        .btn-signup {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            padding: 12px;
            font-weight: 600;
        }
        .user-type-section {
            display: none;
            margin-top: 1rem;
            padding: 1rem;
            background: #f8f9fa;
            border-radius: 10px;
            border-left: 4px solid #667eea;
        }
        .user-type-section.active {
            display: block;
        }
        .form-section-title {
            color: #667eea;
            font-weight: 600;
            margin-bottom: 1rem;
            border-bottom: 2px solid #e9ecef;
            padding-bottom: 0.5rem;
        }
        .required {
            color: #dc3545;
        }
        .back-to-login {
            text-align: center;
            margin-top: 1rem;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6">
                <div class="signup-card">
                    <div class="signup-header">
                        <h3><i class="fas fa-user-plus me-2"></i>Create Account</h3>
                        <p class="mb-0">Join the Elderly Care Management System</p>
                    </div>
                    <div class="signup-body">
                        <?php if ($success_message): ?>
                            <div class="alert alert-success" role="alert">
                                <i class="fas fa-check-circle me-2"></i><?php echo $success_message; ?>
                                <div class="mt-2">
                                    <a href="login.php" class="btn btn-success btn-sm">
                                        <i class="fas fa-sign-in-alt me-1"></i>Go to Login
                                    </a>
                                </div>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($error_message): ?>
                            <div class="alert alert-danger" role="alert">
                                <i class="fas fa-exclamation-triangle me-2"></i><?php echo $error_message; ?>
                            </div>
                        <?php endif; ?>
                        
                        <form method="POST" id="signupForm">
                            <!-- Basic Information Section -->
                            <h5 class="form-section-title">
                                <i class="fas fa-user me-2"></i>Basic Information
                            </h5>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="full_name" class="form-label">Full Name <span class="required">*</span></label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-user"></i></span>
                                        <input type="text" class="form-control" id="full_name" name="full_name" 
                                               value="<?php echo htmlspecialchars($_POST['full_name'] ?? ''); ?>" required
                                               pattern="^[A-Za-z\s'.-]+$" title="Use letters, spaces, apostrophes, periods, or hyphens only.">
                                    </div>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label for="username" class="form-label">Username <span class="required">*</span></label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-at"></i></span>
                                        <input type="text" class="form-control" id="username" name="username" 
                                               value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>" required>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="email" class="form-label">Email Address <span class="required">*</span></label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                                        <input type="email" class="form-control" id="email" name="email" 
                                               value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>
                                    </div>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label for="phone" class="form-label">Phone Number</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-phone"></i></span>
                                        <input type="tel" class="form-control" id="phone" name="phone" 
                                               value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>" maxlength="10"
                                               inputmode="numeric" pattern="^\d{10}$" title="Enter exactly 10 digits.">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="password" class="form-label">Password <span class="required">*</span></label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                        <input type="password" class="form-control" id="password" name="password" required>
                                    </div>
                                    <small class="form-text text-muted">Minimum 6 characters</small>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label for="confirm_password" class="form-label">Confirm Password <span class="required">*</span></label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="mb-4">
                                <label for="user_type" class="form-label">Account Type <span class="required">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-users"></i></span>
                                    <select class="form-select" id="user_type" name="user_type" required onchange="toggleUserTypeFields()">
                                        <option value="">Select Account Type</option>
                                        <option value="elderly" <?php echo ($_POST['user_type'] ?? '') === 'elderly' ? 'selected' : ''; ?>>Elderly Person</option>
                                        <option value="family" <?php echo ($_POST['user_type'] ?? '') === 'family' ? 'selected' : ''; ?>>Family Member</option>
                                        <option value="caregiver" <?php echo ($_POST['user_type'] ?? '') === 'caregiver' ? 'selected' : ''; ?>>Caregiver</option>
                                    </select>
                                </div>
                            </div>
                            
                            <!-- Elderly User Specific Fields -->
                            <div id="elderly-fields" class="user-type-section">
                                <h5 class="form-section-title">
                                    <i class="fas fa-heart-pulse me-2"></i>Health Information
                                </h5>
                                
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="date_of_birth" class="form-label">Date of Birth</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="fas fa-calendar"></i></span>
                                            <input type="date" class="form-control" id="date_of_birth" name="date_of_birth" 
                                                   value="<?php echo htmlspecialchars($_POST['date_of_birth'] ?? ''); ?>">
                                        </div>
                                    </div>
                                    
                                    <div class="col-md-6 mb-3">
                                        <label for="emergency_contact" class="form-label">Emergency Contact Name</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="fas fa-user-friends"></i></span>
                                            <input type="text" class="form-control" id="emergency_contact" name="emergency_contact" 
                                                   value="<?php echo htmlspecialchars($_POST['emergency_contact'] ?? ''); ?>">
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="emergency_phone" class="form-label">Emergency Contact Phone</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="fas fa-phone-alt"></i></span>
                                            <input type="tel" class="form-control" id="emergency_phone" name="emergency_phone" 
                                                   value="<?php echo htmlspecialchars($_POST['emergency_phone'] ?? ''); ?>">
                                        </div>
                                    </div>
                                    
                                    <div class="col-md-6 mb-3">
                                        <label for="address" class="form-label">Address</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="fas fa-home"></i></span>
                                            <input type="text" class="form-control" id="address" name="address" 
                                                   value="<?php echo htmlspecialchars($_POST['address'] ?? ''); ?>">
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="medical_conditions" class="form-label">Medical Conditions</label>
                                    <textarea class="form-control" id="medical_conditions" name="medical_conditions" rows="3" 
                                              placeholder="e.g., Diabetes, Hypertension, Heart Disease"><?php echo htmlspecialchars($_POST['medical_conditions'] ?? ''); ?></textarea>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="allergies" class="form-label">Allergies</label>
                                    <textarea class="form-control" id="allergies" name="allergies" rows="2" 
                                              placeholder="e.g., Penicillin, Shellfish, Pollen"><?php echo htmlspecialchars($_POST['allergies'] ?? ''); ?></textarea>
                                </div>
                            </div>
                            
                            <!-- Family User Specific Fields -->
                            <div id="family-fields" class="user-type-section">
                                <h5 class="form-section-title">
                                    <i class="fas fa-heart me-2"></i>Family Information
                                </h5>
                                
                                <div class="mb-3">
                                    <label for="family_relationship" class="form-label">Relationship to Elderly Person</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-users"></i></span>
                                        <select class="form-select" id="family_relationship" name="family_relationship">
                                            <option value="">Select Relationship</option>
                                            <option value="spouse" <?php echo ($_POST['family_relationship'] ?? '') === 'spouse' ? 'selected' : ''; ?>>Spouse</option>
                                            <option value="child" <?php echo ($_POST['family_relationship'] ?? '') === 'child' ? 'selected' : ''; ?>>Child</option>
                                            <option value="sibling" <?php echo ($_POST['family_relationship'] ?? '') === 'sibling' ? 'selected' : ''; ?>>Sibling</option>
                                            <option value="parent" <?php echo ($_POST['family_relationship'] ?? '') === 'parent' ? 'selected' : ''; ?>>Parent</option>
                                            <option value="grandchild" <?php echo ($_POST['family_relationship'] ?? '') === 'grandchild' ? 'selected' : ''; ?>>Grandchild</option>
                                            <option value="other" <?php echo ($_POST['family_relationship'] ?? '') === 'other' ? 'selected' : ''; ?>>Other</option>
                                        </select>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="elderly_person_name" class="form-label">Elderly Person's Name</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-user"></i></span>
                                        <input type="text" class="form-control" id="elderly_person_name" name="elderly_person_name" 
                                               value="<?php echo htmlspecialchars($_POST['elderly_person_name'] ?? ''); ?>" 
                                               placeholder="Name of the elderly person you're caring for">
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="family_notes" class="form-label">Additional Notes</label>
                                    <textarea class="form-control" id="family_notes" name="family_notes" rows="3" 
                                              placeholder="Any additional information about your role as a family member"><?php echo htmlspecialchars($_POST['family_notes'] ?? ''); ?></textarea>
                                </div>
                            </div>
                            
                            <!-- Caregiver User Specific Fields -->
                            <div id="caregiver-fields" class="user-type-section">
                                <h5 class="form-section-title">
                                    <i class="fas fa-user-md me-2"></i>Professional Information
                                </h5>
                                
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="license_number" class="form-label">License/ID Number</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="fas fa-id-card"></i></span>
                                            <input type="text" class="form-control" id="license_number" name="license_number" 
                                                   value="<?php echo htmlspecialchars($_POST['license_number'] ?? ''); ?>" 
                                                   placeholder="Professional license or ID number">
                                        </div>
                                    </div>
                                    
                                    <div class="col-md-6 mb-3">
                                        <label for="specialization" class="form-label">Specialization</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="fas fa-stethoscope"></i></span>
                                            <select class="form-select" id="specialization" name="specialization">
                                                <option value="">Select Specialization</option>
                                                <option value="general_care" <?php echo ($_POST['specialization'] ?? '') === 'general_care' ? 'selected' : ''; ?>>General Care</option>
                                                <option value="nursing" <?php echo ($_POST['specialization'] ?? '') === 'nursing' ? 'selected' : ''; ?>>Nursing</option>
                                                <option value="physical_therapy" <?php echo ($_POST['specialization'] ?? '') === 'physical_therapy' ? 'selected' : ''; ?>>Physical Therapy</option>
                                                <option value="occupational_therapy" <?php echo ($_POST['specialization'] ?? '') === 'occupational_therapy' ? 'selected' : ''; ?>>Occupational Therapy</option>
                                                <option value="medical_assistant" <?php echo ($_POST['specialization'] ?? '') === 'medical_assistant' ? 'selected' : ''; ?>>Medical Assistant</option>
                                                <option value="other" <?php echo ($_POST['specialization'] ?? '') === 'other' ? 'selected' : ''; ?>>Other</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="years_experience" class="form-label">Years of Experience</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="fas fa-calendar-alt"></i></span>
                                            <input type="number" class="form-control" id="years_experience" name="years_experience" 
                                                   value="<?php echo htmlspecialchars($_POST['years_experience'] ?? ''); ?>" 
                                                   min="0" max="50" placeholder="Years">
                                        </div>
                                    </div>
                                    
                                    <div class="col-md-6 mb-3">
                                        <label for="availability" class="form-label">Availability</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="fas fa-clock"></i></span>
                                            <select class="form-select" id="availability" name="availability">
                                                <option value="">Select Availability</option>
                                                <option value="full_time" <?php echo ($_POST['availability'] ?? '') === 'full_time' ? 'selected' : ''; ?>>Full Time</option>
                                                <option value="part_time" <?php echo ($_POST['availability'] ?? '') === 'part_time' ? 'selected' : ''; ?>>Part Time</option>
                                                <option value="on_call" <?php echo ($_POST['availability'] ?? '') === 'on_call' ? 'selected' : ''; ?>>On Call</option>
                                                <option value="weekends" <?php echo ($_POST['availability'] ?? '') === 'weekends' ? 'selected' : ''; ?>>Weekends Only</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="caregiver_notes" class="form-label">Professional Notes</label>
                                    <textarea class="form-control" id="caregiver_notes" name="caregiver_notes" rows="3" 
                                              placeholder="Additional professional information, certifications, or notes"><?php echo htmlspecialchars($_POST['caregiver_notes'] ?? ''); ?></textarea>
                                </div>
                            </div>
                            
                            <button type="submit" class="btn btn-primary btn-signup w-100">
                                <i class="fas fa-user-plus me-2"></i>Create Account
                            </button>
                        </form>
                        
                        <div class="back-to-login">
                            <p class="mb-0">Already have an account? 
                                <a href="login.php" class="text-decoration-none">
                                    <i class="fas fa-sign-in-alt me-1"></i>Login here
                                </a>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Client-side input constraints
        (function(){
            const fullName = document.getElementById('full_name');
            const phone = document.getElementById('phone');

            // Prevent digits in full name while typing
            if (fullName) {
                fullName.addEventListener('input', function(){
                    // Allow letters, spaces, apostrophes, periods, hyphens
                    this.value = this.value.replace(/[^A-Za-z\s'.-]/g, '');
                });
            }

            // Enforce numeric-only and 10 digits for phone
            if (phone) {
                phone.addEventListener('input', function(){
                    this.value = this.value.replace(/\D/g, '').slice(0, 10);
                });
            }
        })();
        function toggleUserTypeFields() {
            const userType = document.getElementById('user_type').value;
            const elderlyFields = document.getElementById('elderly-fields');
            const familyFields = document.getElementById('family-fields');
            const caregiverFields = document.getElementById('caregiver-fields');
            
            // Hide all sections first
            elderlyFields.classList.remove('active');
            familyFields.classList.remove('active');
            caregiverFields.classList.remove('active');
            
            // Show relevant section
            if (userType === 'elderly') {
                elderlyFields.classList.add('active');
            } else if (userType === 'family') {
                familyFields.classList.add('active');
            } else if (userType === 'caregiver') {
                caregiverFields.classList.add('active');
            }
        }
        
        // Initialize on page load
        document.addEventListener('DOMContentLoaded', function() {
            toggleUserTypeFields();
        });
        
        // Password confirmation validation
        document.getElementById('confirm_password').addEventListener('input', function() {
            const password = document.getElementById('password').value;
            const confirmPassword = this.value;
            
            if (password !== confirmPassword) {
                this.setCustomValidity('Passwords do not match');
            } else {
                this.setCustomValidity('');
            }
        });
    </script>
</body>
</html>
