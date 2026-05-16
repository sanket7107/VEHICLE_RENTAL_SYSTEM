<?php include_once __DIR__ . '/includes/session_helper.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <title>Signup | ZHOOMiGO</title>
  <meta charset="utf-8">
  <meta name="author" content="ZOOMiGO">
  <meta name="description" content="Sign up for a car rental account with ZHOOMiGO"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0, minimum-scale=1.0" />

 

  <style>
    body {
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      background: url('img/car-bg.jpg') no-repeat center center fixed;
      background-size: cover;
      margin: 0;
      padding: 0;
      color: #333;
    }

    .signup-section {
      display: flex;
      justify-content: center;
      align-items: center;
      padding: 60px 20px;
    }

    .signup-card {
      background: rgba(255, 255, 255, 0.95);
      padding: 40px;
      border-radius: 10px;
      box-shadow: 0 8px 20px rgba(0,0,0,0.15);
      max-width: 680px;
      width: 100%;
    }

    .signup-card h3 {
      text-align: center;
      margin-bottom: 30px;
      color: #1c3655;
      font-size: 26px;
      text-transform: uppercase;
      letter-spacing: 1px;
    }

    .signup-card table {
      width: 100%;
    }

    .signup-card td {
      padding: 10px;
    }

    .signup-card input[type="text"],
    .signup-card input[type="email"],
    .signup-card input[type="password"],
    .signup-card input[type="date"],
    .signup-card input[type="file"],
    .signup-card select,
    .signup-card textarea {
      width: 100%;
      padding: 10px;
      border: 1px solid #ccc;
      border-radius: 6px;
      font-size: 15px;
      box-sizing: border-box;
      transition: border-color 0.3s ease;
    }

    .signup-card input[type="password"] {
      padding-right: 45px;
    }

    .signup-card input:focus,
    .signup-card select:focus,
    .signup-card textarea:focus {
      outline: none;
      border-color: #1c3655;
      box-shadow: 0 0 5px rgba(28, 54, 85, 0.3);
    }

    .signup-card input.error,
    .signup-card select.error,
    .signup-card textarea.error {
      border-color: #dc3545;
      background-color: #fff5f5;
    }

    .signup-card input.success,
    .signup-card select.success,
    .signup-card textarea.success {
      border-color: #28a745;
      background-color: #f5fff5;
    }

    .field-group {
      position: relative;
    }

    .password-input-wrapper {
      position: relative;
      display: block;
    }

    #togglePassword {
      position: absolute;
      right: 12px;
      top: 50%;
      transform: translateY(-50%);
      background: none;
      border: none;
      cursor: pointer;
      font-size: 16px;
      padding: 0;
      width: auto;
      height: auto;
      margin: 0;
      z-index: 10;
    }

    .error-message {
      color: #dc3545;
      font-size: 12px;
      margin-top: 4px;
      display: none;
    }

    .error-message.show {
      display: block;
    }

    .success-message {
      color: #28a745;
      font-size: 12px;
      margin-top: 4px;
      display: none;
    }

    .success-message.show {
      display: block;
    }

    .password-strength {
      margin-top: 8px;
      height: 6px;
      border-radius: 3px;
      display: none;
    }

    .password-strength.show {
      display: block;
    }

    .password-strength.weak {
      background-color: #dc3545;
      width: 33%;
    }

    .password-strength.fair {
      background-color: #ffc107;
      width: 66%;
    }

    .password-strength.strong {
      background-color: #28a745;
      width: 100%;
    }

    .password-requirements {
      font-size: 11px;
      margin-top: 6px;
      display: none;
    }

    .password-requirements.show {
      display: block;
    }

    .requirement {
      color: #999;
      margin: 2px 0;
    }

    .requirement.met {
      color: #28a745;
    }

    .signup-card textarea { min-height: 80px; resize: vertical; }
    .signup-card .form-section { margin: 25px 0; padding-top: 20px; border-top: 1px solid #e0e0e0; }
    .signup-card .form-section-title { font-weight: bold; color: #1c3655; margin-bottom: 15px; font-size: 14px; text-transform: uppercase; }
    .signup-card input[type="checkbox"] { width: auto; margin-right: 8px; vertical-align: middle; }

    .form-error-summary {
      background-color: #f8d7da;
      border: 1px solid #f5c6cb;
      color: #721c24;
      padding: 12px;
      border-radius: 6px;
      margin-bottom: 20px;
      display: none;
    }

    .form-error-summary.show {
      display: block;
    }

    .form-error-summary ul {
      margin: 5px 0;
      padding-left: 20px;
    }

    .form-error-summary li {
      margin: 3px 0;
      font-size: 13px;
    }

    .signup-card input[type="submit"] {
      background-color: #1c3655;
      color: white;
      padding: 10px 20px;
      border: none;
      border-radius: 6px;
      font-size: 16px;
      font-weight: bold;
      cursor: pointer;
      transition: background-color 0.3s ease;
    }

    .signup-card input[type="submit"]:hover:not(:disabled) {
      background-color: #2f507a;
    }

    .signup-card input[type="submit"]:disabled {
      background-color: #ccc;
      cursor: not-allowed;
    }

    .caption h2 {
      color: white;
      font-size: 28px;
      text-align: center;
      padding: 30px 0;
      background: rgba(28, 54, 85, 0.8);
    }

    footer {
      margin-top: 50px;
    }

    @media screen and (max-width: 768px) {
      .signup-card {
        padding: 25px;
      }

      .signup-card td {
        display: block;
        width: 100%;
      }
    }
  </style>

  <script type="text/javascript" src="js/jquery.js"></script>
  <script type="text/javascript" src="js/main.js"></script>

  <script>
    // Comprehensive validation functions
    const validationRules = {
      fname: {
        validate: function(value) {
          if (!value || value.trim().length === 0) return { valid: false, message: 'Full name is required' };
          if (value.trim().length < 2) return { valid: false, message: 'Full name must be at least 2 characters' };
          if (value.trim().length > 100) return { valid: false, message: 'Full name must not exceed 100 characters' };
          if (!/^[a-zA-Z\s'-]+$/.test(value.trim())) return { valid: false, message: 'Full name can only contain letters, spaces, hyphens and apostrophes' };
          return { valid: true, message: 'Name looks good' };
        }
      },
      phone: {
        validate: function(value) {
          if (!value || value.trim().length === 0) return { valid: false, message: 'Phone number is required' };
          if (!/^\d{10}$/.test(value.trim())) return { valid: false, message: 'Phone number must be exactly 10 digits' };
          return { valid: true, message: 'Phone number is valid' };
        }
      },
      email: {
        validate: function(value) {
          if (!value || value.trim().length === 0) return { valid: false, message: 'Email is required' };
          const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
          if (!emailRegex.test(value.trim())) return { valid: false, message: 'Please enter a valid email address' };
          if (value.trim().length > 100) return { valid: false, message: 'Email must not exceed 100 characters' };
          return { valid: true, message: 'Email is valid' };
        }
      },
      id_no: {
        validate: function(value) {
          if (!value || value.trim().length === 0) return { valid: false, message: 'Password is required' };
          if (value.length < 6) return { valid: false, message: 'Password must be at least 6 characters' };
          if (value.length > 50) return { valid: false, message: 'Password must not exceed 50 characters' };
          
          const strength = checkPasswordStrength(value);
          if (strength.score < 2) return { valid: false, message: 'Password is too weak. Use uppercase, lowercase, numbers and special characters' };
          return { valid: true, message: 'Password strength: ' + strength.level };
        }
      },
      gender: {
        validate: function(value) {
          if (!value || value.trim().length === 0) return { valid: false, message: 'Gender is required' };
          if (!['Male', 'Female', 'Other'].includes(value.trim())) return { valid: false, message: 'Please select a valid gender' };
          return { valid: true, message: 'Gender selected' };
        }
      },
      dob: {
        validate: function(value) {
          if (!value) return { valid: true, message: 'Date of birth is optional' };
          const dob = new Date(value);
          const today = new Date();
          let age = today.getFullYear() - dob.getFullYear();
          const monthDiff = today.getMonth() - dob.getMonth();
          if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < dob.getDate())) age--;
          
          if (isNaN(age) || age < 0) return { valid: false, message: 'Please enter a valid date of birth' };
          if (age < 18) return { valid: false, message: 'You must be at least 18 years old' };
          if (age > 120) return { valid: false, message: 'Please enter a valid date of birth' };
          return { valid: true, message: 'Age: ' + age + ' years' };
        }
      },
      location: {
        validate: function(value) {
          if (!value || value.trim().length === 0) return { valid: false, message: 'Location is required' };
          if (value.trim().length < 2) return { valid: false, message: 'Location must be at least 2 characters' };
          if (value.trim().length > 50) return { valid: false, message: 'Location must not exceed 50 characters' };
          if (!/^[a-zA-Z\s,.-]+$/.test(value.trim())) return { valid: false, message: 'Location can only contain letters, spaces, commas, dots and hyphens' };
          return { valid: true, message: 'Location is valid' };
        }
      },
      address: {
        validate: function(value) {
          if (value && value.trim().length > 0) {
            if (value.trim().length < 5) return { valid: false, message: 'Address must be at least 5 characters' };
            if (value.trim().length > 200) return { valid: false, message: 'Address must not exceed 200 characters' };
          }
          return { valid: true, message: 'Address is valid' };
        }
      },
      aadhar_no: {
        validate: function(value) {
          if (!value || value.trim().length === 0) return { valid: false, message: 'Aadhar number is required' };
          if (!/^\d{12}$/.test(value.trim())) return { valid: false, message: 'Aadhar number must be exactly 12 digits' };
          return { valid: true, message: 'Aadhar number is valid' };
        }
      },
      aadhar_photo: {
        validate: function(fileInput) {
          if (fileInput.files.length === 0) return { valid: false, message: 'Aadhar card photo is required' };
          
          const file = fileInput.files[0];
          const maxSize = 5 * 1024 * 1024; // 5MB
          const allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
          
          if (file.size > maxSize) return { valid: false, message: 'Photo must be smaller than 5MB' };
          if (!allowedTypes.includes(file.type)) return { valid: false, message: 'Photo must be JPG, PNG, GIF or WebP format' };
          return { valid: true, message: 'Aadhar photo is valid' };
        }
      },
      driving_license_no: {
        validate: function(value) {
          if (!value || value.trim().length === 0) return { valid: false, message: 'Driving license number is required' };
          if (value.trim().length < 10) return { valid: false, message: 'Driving license number must be at least 10 characters' };
          if (value.trim().length > 20) return { valid: false, message: 'Driving license number must not exceed 20 characters' };
          return { valid: true, message: 'Driving license number is valid' };
        }
      },
      driving_license_photo: {
        validate: function(fileInput) {
          if (fileInput.files.length === 0) return { valid: false, message: 'Driving license photo is required' };
          
          const file = fileInput.files[0];
          const maxSize = 5 * 1024 * 1024; // 5MB
          const allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
          
          if (file.size > maxSize) return { valid: false, message: 'Photo must be smaller than 5MB' };
          if (!allowedTypes.includes(file.type)) return { valid: false, message: 'Photo must be JPG, PNG, GIF or WebP format' };
          return { valid: true, message: 'Driving license photo is valid' };
        }
      },
      emergency_contact_name: {
        validate: function(value) {
          if (value && value.trim().length > 0) {
            if (value.trim().length < 2) return { valid: false, message: 'Emergency contact name must be at least 2 characters' };
            if (value.trim().length > 100) return { valid: false, message: 'Emergency contact name must not exceed 100 characters' };
            if (!/^[a-zA-Z\s'-]+$/.test(value.trim())) return { valid: false, message: 'Emergency contact name can only contain letters, spaces, hyphens and apostrophes' };
          }
          return { valid: true, message: 'Emergency contact name is valid' };
        }
      },
      emergency_contact_phone: {
        validate: function(value) {
          if (value && value.trim().length > 0) {
            if (!/^\d{10,15}$/.test(value.trim())) return { valid: false, message: 'Emergency contact phone must be 10-15 digits' };
          }
          return { valid: true, message: 'Emergency contact phone is valid' };
        }
      },
      occupation: {
        validate: function(value) {
          if (value && value.trim().length > 0) {
            if (value.trim().length < 2) return { valid: false, message: 'Occupation must be at least 2 characters' };
            if (value.trim().length > 50) return { valid: false, message: 'Occupation must not exceed 50 characters' };
            if (!/^[a-zA-Z\s'-]+$/.test(value.trim())) return { valid: false, message: 'Occupation can only contain letters, spaces, hyphens and apostrophes' };
          }
          return { valid: true, message: 'Occupation is valid' };
        }
      },
      photo: {
        validate: function(fileInput) {
          if (fileInput.files.length === 0) return { valid: true, message: 'Photo is optional' };
          
          const file = fileInput.files[0];
          const maxSize = 5 * 1024 * 1024; // 5MB
          const allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
          
          if (file.size > maxSize) return { valid: false, message: 'Photo must be smaller than 5MB' };
          if (!allowedTypes.includes(file.type)) return { valid: false, message: 'Photo must be JPG, PNG, GIF or WebP format' };
          return { valid: true, message: 'Photo is valid' };
        }
      },
      terms_accepted: {
        validate: function(checkbox) {
          if (!checkbox.checked) return { valid: false, message: 'You must accept the Terms & Conditions' };
          return { valid: true, message: 'Terms accepted' };
        }
      }
    };

    function checkPasswordStrength(password) {
      let score = 0;
      const hasUppercase = /[A-Z]/.test(password);
      const hasLowercase = /[a-z]/.test(password);
      const hasNumbers = /\d/.test(password);
      const hasSpecialChar = /[!@#$%^&*(),.?":{}|<>]/.test(password);
      const isLongEnough = password.length >= 8;

      if (hasUppercase) score++;
      if (hasLowercase) score++;
      if (hasNumbers) score++;
      if (hasSpecialChar) score++;
      if (isLongEnough) score++;

      let level = 'Weak';
      if (score >= 4) level = 'Strong';
      else if (score >= 2) level = 'Fair';

      return { score, level, hasUppercase, hasLowercase, hasNumbers, hasSpecialChar, isLongEnough };
    }

    function validateField(fieldName) {
      const field = document.querySelector(`[name="${fieldName}"]`);
      if (!field) return { valid: true };

      let value = field.value;
      if (fieldName === 'photo') {
        value = field;
      } else if (fieldName === 'terms_accepted') {
        value = field;
      }

      const rule = validationRules[fieldName];
      if (!rule) return { valid: true };

      const result = rule.validate(value);
      
      // Update UI
      const errorMsg = field.parentElement.querySelector('.error-message');
      const successMsg = field.parentElement.querySelector('.success-message');
      const strengthBar = field.parentElement.querySelector('.password-strength');
      const requirements = field.parentElement.querySelector('.password-requirements');

      if (result.valid) {
        field.classList.remove('error');
        field.classList.add('success');
        if (errorMsg) {
          errorMsg.classList.remove('show');
        }
        if (successMsg) {
          successMsg.textContent = result.message;
          successMsg.classList.add('show');
        }

        // Handle password strength display
        if (fieldName === 'id_no' && strengthBar && requirements) {
          const strength = checkPasswordStrength(value);
          strengthBar.classList.add('show');
          strengthBar.className = 'password-strength show ' + strength.level.toLowerCase();
          requirements.classList.add('show');
          updatePasswordRequirements(requirements, strength);
        }
      } else {
        field.classList.remove('success');
        field.classList.add('error');
        if (errorMsg) {
          errorMsg.textContent = result.message;
          errorMsg.classList.add('show');
        }
        if (successMsg) {
          successMsg.classList.remove('show');
        }
      }

      return result;
    }

    function updatePasswordRequirements(container, strength) {
      container.innerHTML = `
        <div class="requirement ${strength.hasUppercase ? 'met' : ''}">✓ Uppercase letters (A-Z)</div>
        <div class="requirement ${strength.hasLowercase ? 'met' : ''}">✓ Lowercase letters (a-z)</div>
        <div class="requirement ${strength.hasNumbers ? 'met' : ''}">✓ Numbers (0-9)</div>
        <div class="requirement ${strength.hasSpecialChar ? 'met' : ''}">✓ Special characters (!@#$%^&*)</div>
        <div class="requirement ${strength.isLongEnough ? 'met' : ''}">✓ At least 8 characters</div>
      `;
    }

    function validateForm() {
      const requiredFields = ['fname', 'phone', 'email', 'id_no', 'gender', 'location', 'terms_accepted'];
      const allFields = Object.keys(validationRules);
      let isValid = true;
      const errors = [];

      for (let fieldName of allFields) {
        const result = validateField(fieldName);
        if (!result.valid) {
          isValid = false;
          const field = document.querySelector(`[name="${fieldName}"]`);
          if (field && field.parentElement) {
            const label = field.parentElement.parentElement.querySelector('td:first-child');
            const labelText = label ? label.textContent.trim() : fieldName;
            errors.push(`${labelText}: ${result.message}`);
          }
        }
      }

      // Display error summary
      const errorSummary = document.querySelector('.form-error-summary');
      if (errors.length > 0) {
        errorSummary.innerHTML = '<strong>Please fix the following errors:</strong><ul>' + 
          errors.map(e => `<li>${e}</li>`).join('') + 
          '</ul>';
        errorSummary.classList.add('show');
        window.scrollTo(0, 0);
      } else {
        errorSummary.classList.remove('show');
      }

      return isValid;
    }

    // Handle ID Type changes and show/hide relevant fields
    function updateIdTypeFields() {
      // This function is no longer needed as all ID fields are always visible
      return;
    }

    // Initialize on page load
    document.addEventListener('DOMContentLoaded', function() {
      // Attach validation to all form fields
      const form = document.querySelector('form');
      const fields = form.querySelectorAll('input, select, textarea');

      fields.forEach(field => {
        const fieldName = field.name;
        if (validationRules[fieldName]) {
          field.addEventListener('blur', function() {
            validateField(fieldName);
          });

          // Real-time validation for certain fields
          if (['fname', 'phone', 'email', 'id_no'].includes(fieldName)) {
            field.addEventListener('input', function() {
              validateField(fieldName);
            });
          }
        }

        // Add ID type change listener
        if (fieldName === 'id_type') {
          field.addEventListener('change', updateIdTypeFields);
        }
      });

      // Form submission
      form.addEventListener('submit', function(e) {
        if (!validateForm()) {
          e.preventDefault();
          return false;
        }
      });

      // Initialize ID type fields on page load
      updateIdTypeFields();

      // Toggle password visibility
      const togglePasswordBtn = document.getElementById('togglePassword');
      if (togglePasswordBtn) {
        togglePasswordBtn.addEventListener('click', function() {
          const passwordInput = document.getElementById('password');
          if (passwordInput.type === 'password') {
            passwordInput.type = 'text';
            this.textContent = '🙈';
          } else {
            passwordInput.type = 'password';
            this.textContent = '👁️';
          }
        });
      }
    });
  </script>
</head>
<body>
<?php include 'headerin.php'; ?>
  <section>
    
    <section class="caption">
      <h2>FOR YOUR DREAM CAR? WE ARE HERE!</h2>
    </section>
  </section>

  <section class="signup-section">
    <div class="signup-card">
      <h3>Signup Here</h3>
      <div class="form-error-summary"></div>
      <form method="post" enctype="multipart/form-data" id="signupForm">
      <table width="100%">
        <tr>
          <td>Full Name:</td>
          <td>
            <div class="field-group">
              <input type="text" name="fname" required>
              <div class="error-message"></div>
              <div class="success-message"></div>
            </div>
          </td>
        </tr>
        <tr>
          <td>Phone:</td>
          <td>
            <div class="field-group">
              <input type="text" name="phone" minlength="10" maxlength="10" required placeholder="10 digits">
              <div class="error-message"></div>
              <div class="success-message"></div>
            </div>
          </td>
        </tr>
        <tr>
          <td>Email:</td>
          <td>
            <div class="field-group">
              <input type="email" name="email" required>
              <div class="error-message"></div>
              <div class="success-message"></div>
            </div>
          </td>
        </tr>
        <tr>
          <td>Password:</td>
          <td>
            <div class="field-group">
              <div class="password-input-wrapper">
                <input type="password" name="id_no" id="password" required minlength="6" placeholder="Min 6 characters">
                <button type="button" id="togglePassword">👁️</button>
              </div>
              <div class="password-strength"></div>
              <div class="password-requirements"></div>
              <div class="error-message"></div>
              <div class="success-message"></div>
            </div>
          </td>
        </tr>
        <tr>
          <td>Gender:</td>
          <td>
            <div class="field-group">
              <select name="gender" required>
                <option value="">Select</option>
                <option>Male</option>
                <option>Female</option>
                <option>Other</option>
              </select>
              <div class="error-message"></div>
              <div class="success-message"></div>
            </div>
          </td>
        </tr>
        <tr>
          <td>Date of Birth:</td>
          <td>
            <div class="field-group">
              <input type="date" name="dob">
              <div class="error-message"></div>
              <div class="success-message"></div>
            </div>
          </td>
        </tr>
        <tr>
          <td>Location:</td>
          <td>
            <div class="field-group">
              <input type="text" name="location" required>
              <div class="error-message"></div>
              <div class="success-message"></div>
            </div>
          </td>
        </tr>
        <tr>
          <td>Address:</td>
          <td>
            <div class="field-group">
              <textarea name="address" placeholder="Full address"></textarea>
              <div class="error-message"></div>
              <div class="success-message"></div>
            </div>
          </td>
        </tr>

        <tr><td colspan="2"><div class="form-section"><div class="form-section-title">ID & License Verification</div></div></td></tr>
        <tr>
          <td>Aadhar Number:</td>
          <td>
            <div class="field-group">
              <input type="text" name="aadhar_no" maxlength="12" required placeholder="12 digits">
              <div class="error-message"></div>
              <div class="success-message"></div>
            </div>
          </td>
        </tr>
        <tr>
          <td>Aadhar Card Photo:</td>
          <td>
            <div class="field-group">
              <input type="file" name="aadhar_photo" accept="image/*" required>
              <div class="error-message"></div>
              <div class="success-message"></div>
            </div>
          </td>
        </tr>
        <tr>
          <td>Driving License Number:</td>
          <td>
            <div class="field-group">
              <input type="text" name="driving_license_no" required placeholder="License number">
              <div class="error-message"></div>
              <div class="success-message"></div>
            </div>
          </td>
        </tr>
        <tr>
          <td>Driving License Photo:</td>
          <td>
            <div class="field-group">
              <input type="file" name="driving_license_photo" accept="image/*" required>
              <div class="error-message"></div>
              <div class="success-message"></div>
            </div>
          </td>
        </tr>

        <tr><td colspan="2"><div class="form-section"><div class="form-section-title">Emergency Contact</div></div></td></tr>
        <tr>
          <td>Emergency Contact Name:</td>
          <td>
            <div class="field-group">
              <input type="text" name="emergency_contact_name" placeholder="Contact person name">
              <div class="error-message"></div>
              <div class="success-message"></div>
            </div>
          </td>
        </tr>
        <tr>
          <td>Emergency Contact Phone:</td>
          <td>
            <div class="field-group">
              <input type="text" name="emergency_contact_phone" maxlength="15" placeholder="Phone number">
              <div class="error-message"></div>
              <div class="success-message"></div>
            </div>
          </td>
        </tr>

        <tr>
          <td>Occupation:</td>
          <td>
            <div class="field-group">
              <input type="text" name="occupation" placeholder="e.g. Engineer, Student">
              <div class="error-message"></div>
              <div class="success-message"></div>
            </div>
          </td>
        </tr>

        <tr>
          <td>Photo:</td>
          <td>
            <div class="field-group">
              <input type="file" name="photo" accept="image/*">
              <div class="error-message"></div>
              <div class="success-message"></div>
            </div>
          </td>
        </tr>

        <tr>
          <td></td>
          <td>
            <div class="field-group">
              <label><input type="checkbox" name="terms_accepted" value="1" required href="terms.php" align="center"> I accept the Terms & Conditions</label>
              <div class="error-message"></div>
              <div class="success-message"></div>
            </div>
          </td>
        </tr>

        <tr>
          <td colspan="2" align="right" style="padding-top:20px;">
            <input type="submit" name="save" value="Register">
          </td>
        </tr>
      </table>
    </form>

<?php
if (isset($_POST['save'])) {
    include 'includes/config.php';

    // Collect and sanitize all input
    $full_name   = isset($_POST['fname']) ? trim($_POST['fname']) : '';
    $phone       = isset($_POST['phone']) ? trim($_POST['phone']) : '';
    $email       = isset($_POST['email']) ? trim($_POST['email']) : '';
    $id_no       = isset($_POST['id_no']) ? trim($_POST['id_no']) : '';  // password
    $gender      = isset($_POST['gender']) ? trim($_POST['gender']) : '';
    $location    = isset($_POST['location']) ? trim($_POST['location']) : '';
    $dob         = isset($_POST['dob']) && !empty($_POST['dob']) ? trim($_POST['dob']) : null;
    $address     = isset($_POST['address']) && !empty($_POST['address']) ? trim($_POST['address']) : null;
    $aadhar_no   = isset($_POST['aadhar_no']) ? trim($_POST['aadhar_no']) : '';
    $driving_license_no = isset($_POST['driving_license_no']) ? trim($_POST['driving_license_no']) : '';
    $emergency_contact_name  = isset($_POST['emergency_contact_name']) && !empty($_POST['emergency_contact_name']) ? trim($_POST['emergency_contact_name']) : null;
    $emergency_contact_phone = isset($_POST['emergency_contact_phone']) && !empty($_POST['emergency_contact_phone']) ? trim($_POST['emergency_contact_phone']) : null;
    $occupation  = isset($_POST['occupation']) && !empty($_POST['occupation']) ? trim($_POST['occupation']) : null;
    $terms_accepted = isset($_POST['terms_accepted']) ? 1 : 0;

    // ============================================================================
    // SERVER-SIDE VALIDATION
    // ============================================================================
    $errors = [];

    // Validate Full Name
    if (empty($full_name)) {
        $errors['fname'] = 'Full name is required';
    } elseif (strlen($full_name) < 2) {
        $errors['fname'] = 'Full name must be at least 2 characters';
    } elseif (strlen($full_name) > 100) {
        $errors['fname'] = 'Full name must not exceed 100 characters';
    } elseif (!preg_match("/^[a-zA-Z\s'-]+$/", $full_name)) {
        $errors['fname'] = 'Full name can only contain letters, spaces, hyphens and apostrophes';
    }

    // Validate Phone
    if (empty($phone)) {
        $errors['phone'] = 'Phone number is required';
    } elseif (!preg_match('/^\d{10}$/', $phone)) {
        $errors['phone'] = 'Phone number must be exactly 10 digits';
    }

    // Validate Email
    if (empty($email)) {
        $errors['email'] = 'Email is required';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Please enter a valid email address';
    } elseif (strlen($email) > 100) {
        $errors['email'] = 'Email must not exceed 100 characters';
    }

    // Validate Password (id_no)
    if (empty($id_no)) {
        $errors['id_no'] = 'Password is required';
    } elseif (strlen($id_no) < 6) {
        $errors['id_no'] = 'Password must be at least 6 characters';
    } elseif (strlen($id_no) > 50) {
        $errors['id_no'] = 'Password must not exceed 50 characters';
    } else {
        // Check password strength
        $hasUppercase = preg_match('/[A-Z]/', $id_no);
        $hasLowercase = preg_match('/[a-z]/', $id_no);
        $hasNumbers = preg_match('/\d/', $id_no);
        $hasSpecialChar = preg_match('/[!@#$%^&*(),.?":{}|<>]/', $id_no);
        
        $strengthScore = 0;
        if ($hasUppercase) $strengthScore++;
        if ($hasLowercase) $strengthScore++;
        if ($hasNumbers) $strengthScore++;
        if ($hasSpecialChar) $strengthScore++;
        
        if ($strengthScore < 2) {
            $errors['id_no'] = 'Password is too weak. Use uppercase, lowercase, numbers and special characters';
        }
    }

    // Validate Gender
    if (empty($gender)) {
        $errors['gender'] = 'Gender is required';
    } elseif (!in_array($gender, ['Male', 'Female', 'Other'])) {
        $errors['gender'] = 'Please select a valid gender';
    }

    // Validate Date of Birth
    if ($dob) {
        $dobDate = DateTime::createFromFormat('Y-m-d', $dob);
        if (!$dobDate || $dobDate === false) {
            $errors['dob'] = 'Please enter a valid date of birth';
        } else {
            $today = new DateTime();
            $age = $today->diff($dobDate)->y;
            
            if ($age < 18) {
                $errors['dob'] = 'You must be at least 18 years old';
            } elseif ($age > 120) {
                $errors['dob'] = 'Please enter a valid date of birth';
            }
        }
    }

    // Validate Location
    if (empty($location)) {
        $errors['location'] = 'Location is required';
    } elseif (strlen($location) < 2) {
        $errors['location'] = 'Location must be at least 2 characters';
    } elseif (strlen($location) > 50) {
        $errors['location'] = 'Location must not exceed 50 characters';
    } elseif (!preg_match("/^[a-zA-Z\s,.-]+$/", $location)) {
        $errors['location'] = 'Location can only contain letters, spaces, commas, dots and hyphens';
    }

    // Validate Address
    if ($address) {
        if (strlen($address) < 5) {
            $errors['address'] = 'Address must be at least 5 characters';
        } elseif (strlen($address) > 200) {
            $errors['address'] = 'Address must not exceed 200 characters';
        }
    }

    // Validate Aadhar Number
    if (empty($aadhar_no)) {
        $errors['aadhar_no'] = 'Aadhar number is required';
    } elseif (!preg_match('/^\d{12}$/', $aadhar_no)) {
        $errors['aadhar_no'] = 'Aadhar number must be exactly 12 digits';
    }

    // Validate Driving License Number
    if (empty($driving_license_no)) {
        $errors['driving_license_no'] = 'Driving license number is required';
    } elseif (strlen($driving_license_no) < 10) {
        $errors['driving_license_no'] = 'Driving license number must be at least 10 characters';
    } elseif (strlen($driving_license_no) > 20) {
        $errors['driving_license_no'] = 'Driving license number must not exceed 20 characters';
    }

    // Validate Emergency Contact Name
    if ($emergency_contact_name) {
        if (strlen($emergency_contact_name) < 2) {
            $errors['emergency_contact_name'] = 'Emergency contact name must be at least 2 characters';
        } elseif (strlen($emergency_contact_name) > 100) {
            $errors['emergency_contact_name'] = 'Emergency contact name must not exceed 100 characters';
        } elseif (!preg_match("/^[a-zA-Z\s'-]+$/", $emergency_contact_name)) {
            $errors['emergency_contact_name'] = 'Emergency contact name can only contain letters, spaces, hyphens and apostrophes';
        }
    }

    // Validate Emergency Contact Phone
    if ($emergency_contact_phone) {
        if (!preg_match('/^\d{10,15}$/', $emergency_contact_phone)) {
            $errors['emergency_contact_phone'] = 'Emergency contact phone must be 10-15 digits';
        }
    }

    // Validate Occupation
    if ($occupation) {
        if (strlen($occupation) < 2) {
            $errors['occupation'] = 'Occupation must be at least 2 characters';
        } elseif (strlen($occupation) > 50) {
            $errors['occupation'] = 'Occupation must not exceed 50 characters';
        } elseif (!preg_match("/^[a-zA-Z\s'-]+$/", $occupation)) {
            $errors['occupation'] = 'Occupation can only contain letters, spaces, hyphens and apostrophes';
        }
    }

    // Validate Terms & Conditions
    if ($terms_accepted != 1) {
        $errors['terms_accepted'] = 'You must accept the Terms & Conditions';
    }

    // Validate Photo if uploaded
    $photo = null;
    if (!empty($_FILES['photo']['name']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['photo'];
        $maxSize = 5 * 1024 * 1024; // 5MB
        $allowedMimes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $allowedExts = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

        if ($file['size'] > $maxSize) {
            $errors['photo'] = 'Photo must be smaller than 5MB';
        } elseif (!in_array($file['type'], $allowedMimes)) {
            $errors['photo'] = 'Photo must be JPG, PNG, GIF or WebP format';
        } else {
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, $allowedExts)) {
                $errors['photo'] = 'Invalid file extension';
            } else {
                // Generate unique filename with timestamp
                $uploadDir = __DIR__ . '/uploads/user_photos/';
                if (!is_dir($uploadDir)) {
                    @mkdir($uploadDir, 0755, true);
                }
                
                // Sanitize filename
                $baseFileName = preg_replace('/[^a-zA-Z0-9._-]/', '', pathinfo($file['name'], PATHINFO_FILENAME));
                $photo = time() . '_' . uniqid() . '_' . $baseFileName . '.' . $ext;
                
                if (!move_uploaded_file($file['tmp_name'], $uploadDir . $photo)) {
                    $errors['photo'] = 'Failed to upload photo. Please try again.';
                    $photo = null;
                } else {
                    $photo = 'uploads/user_photos/' . $photo;
                }
            }
        }
    } elseif (!empty($_FILES['photo']['name']) && $_FILES['photo']['error'] !== UPLOAD_ERR_NO_FILE && $_FILES['photo']['error'] !== UPLOAD_ERR_OK) {
        $errors['photo'] = 'Error uploading photo. Please try again.';
    }

    // If there are validation errors, display them and stop processing
    if (!empty($errors)) {
        $errorJson = json_encode($errors);
        echo "<script>
            alert('Please fix the validation errors:\n\n' + " . json_encode(implode('\n', array_values($errors))) . ");
            // Mark form fields as invalid
            var errors = " . $errorJson . ";
            for (var field in errors) {
                var elem = document.querySelector('[name=\"' + field + '\"]');
                if (elem) {
                    elem.classList.add('error');
                }
            }
        </script>";
        exit;
    }

    // Check duplicate email before inserting
    $checkEmail = $conn->prepare("SELECT user_id FROM users WHERE email = ?");
    if ($checkEmail) {
        $checkEmail->bind_param("s", $email);
        $checkEmail->execute();
        $checkEmail->store_result();

        if ($checkEmail->num_rows > 0) {
            echo "<script>alert('Email already registered. Please login or use a different email.');</script>";
            $checkEmail->close();
            exit;
        }
        $checkEmail->close();
    }

    // Hash the password
    $hashed_password = password_hash($id_no, PASSWORD_DEFAULT);

    // Insert user with enhanced fields
    $sql = "INSERT INTO users (full_name, email, phone, gender, id_no, location, role, dob, address, id_type, aadhar_no, driving_license_no, photo, emergency_contact_name, emergency_contact_phone, occupation, terms_accepted) 
            VALUES (?, ?, ?, ?, ?, ?, 'client', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    
    $stmt = $conn->prepare($sql);
    if ($stmt) {
        $stmt->bind_param(
            "sssssssssssssssi",
            $full_name, $email, $phone, $gender, $hashed_password, $location,
            $dob, $address, $id_type, $aadhar_no, $driving_license_no, $photo,
            $emergency_contact_name, $emergency_contact_phone, $occupation, $terms_accepted
        );
        
        if ($stmt->execute()) {
            echo "<script>alert('Registration Successful! Welcome to ZHOOMiGO'); window.location='account.php';</script>";
        } else {
            echo "<script>alert('Registration Failed: " . addslashes($stmt->error) . "');</script>";
        }
        $stmt->close();
    } else {
        // Fallback to basic insertion if enhanced columns don't exist
        $stmt2 = $conn->prepare("INSERT INTO users (full_name, email, phone, gender, id_no, location, role) VALUES (?, ?, ?, ?, ?, ?, 'client')");
        if ($stmt2) {
            $stmt2->bind_param("sssssss", $full_name, $email, $phone, $gender, $hashed_password, $location);
            if ($stmt2->execute()) {
                echo "<script>alert('Registration Successful! Welcome to ZHOOMiGO'); window.location='account.php';</script>";
            } else {
                echo "<script>alert('Registration Failed: " . addslashes($stmt2->error) . "');</script>";
            }
            $stmt2->close();
        } else {
            echo "<script>alert('Database error. Please contact support.');</script>";
        }
    }
    
    $conn->close();
}
?>
    </div>
  </section>

  <?php include 'footer.php'; ?>
</body>
</html>
