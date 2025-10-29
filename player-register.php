<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Player Registration - Spotwon</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"/>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        /*
        **********************************************
        1. Base Style & Font Update
        **********************************************
        */
        body { 
            font-family: 'Inter', sans-serif; 
            background-color: #111827;
        }
        
        .w-full {
            font-size: 1rem; 
        }
        
        .text-lg { 
            font-size: 1rem;
        }
        
        .text-3xl { 
            font-size: 2rem;
        }
        
        .px-4.py-3 {
            padding: 0.5rem 0.75rem;
        }
        
        .px-6.py-3 {
            padding: 0.6rem 1.2rem;
        }

        .error { color: #f87171; font-size: 0.75rem; margin-top: 0.15rem; }

        .success-popup {
            position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%);
            background-color: #10b981; color: white; padding: 15px 30px;
            border-radius: 6px; box-shadow: 0 4px 10px rgba(0, 0, 0, 0.4);
            z-index: 5000; display: none; text-align: center;
        }
        .success-popup h3 {
            font-size: 1.5rem;
        }

        /* --- Custom Typewriter Effect Styles --- */
        .typewriter-area {
            height: 35px;
        }
        
        #typingArea {
            font-size: 1rem;
        }
        
        .typing-animation {
            border-right: .15em solid #06B6D4;
            white-space: nowrap; 
            overflow: hidden; 
        }
        
        @keyframes blink-caret {
            from, to { border-color: transparent }
            50% { border-color: #06B6D4; }
        }

        /* --- Custom Animation for Steps (Fade & Slide Up) --- */
        .form-step {
            transition: opacity 0.5s ease-in-out, transform 0.5s ease-in-out;
            position: absolute;
            width: 100%;
            left: 0;
            top: 0;
            opacity: 0; 
            transform: translateY(15px);
            pointer-events: none;
        }
        .form-step.active {
            opacity: 1;
            transform: translateY(0);
            position: relative;
            pointer-events: auto;
        }
    </style>
</head>
<body class="text-gray-300 min-h-screen flex items-center justify-center">

    <div class="w-full max-w-xl bg-gray-800 rounded-xl shadow-2xl border border-gray-700 p-7 md:p-8 m-4">
        
        <div class="text-center mb-6">
            <a href="index.php" class="inline-flex items-center gap-2 text-white hover:text-cyan-400 transition-colors">
                <i class="fas fa-gamepad text-2xl text-cyan-400"></i>
                <h1 class="text-3xl font-bold">Spotwon</h1>
            </a>
            <p class="text-gray-400 mt-1 text-lg">Create your Player Account and get into the action!</p>
        </div>

        <div class="typewriter-area mb-4 flex items-center justify-center">
            <h2 id="typingArea" class="font-semibold text-white"></h2>
        </div>
        
        <div class="mb-4">
            <div class="h-2 bg-gray-700 rounded-full">
                <div id="playerProgressBar" class="h-full bg-cyan-500 rounded-full transition-all duration-500 ease-in-out" style="width: 0%;"></div>
            </div>
            <p id="progressText" class="text-xs text-gray-400 mt-1 text-center">Loading...</p>
        </div>
        
        <form id="playerRegisterForm" action="register_user.php" method="POST" class="relative overflow-hidden min-h-[300px]">
            <input type="hidden" name="role" value="player">
            
            <div class="form-step" data-step="1">
                <div class="space-y-3">
                    <input type="text" id="p_username" name="username" placeholder="Username (Min 3 chars)" required class="w-full bg-gray-700 text-white border border-gray-600 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-cyan-500">
                    <p id="p_username_error" class="error"></p>

                    <input type="email" id="p_email" name="email" placeholder="Email Address" required class="w-full bg-gray-700 text-white border border-gray-600 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-cyan-500">
                    <p id="p_email_error" class="error"></p>
                </div>
                <button type="button" class="next-step-btn w-full mt-6 px-6 py-3 bg-cyan-500 text-white font-semibold rounded-lg text-lg hover:bg-cyan-600 transition-colors" data-step="1">Next Step <i class="fas fa-arrow-right ml-2"></i></button>
            </div>

            <div class="form-step" data-step="2">
                <div class="space-y-3">
                    <input type="password" id="p_password" name="password" placeholder="Password (Min 8 chars)" required class="w-full bg-gray-700 text-white border border-gray-600 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-cyan-500">
                    <p id="p_password_error" class="error"></p>
                    
                    <input type="password" id="p_confirm_password" name="confirm_password" placeholder="Confirm Password" required class="w-full bg-gray-700 text-white border border-gray-600 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-cyan-500">
                    <p id="p_confirm_password_error" class="error"></p>
                </div>
                <div class="flex gap-4 mt-6">
                    <button type="button" class="prev-step-btn w-1/2 px-6 py-3 bg-gray-600 text-white font-semibold rounded-lg hover:bg-gray-700 transition-colors text-lg" data-step="2"><i class="fas fa-arrow-left mr-2"></i> Previous</button>
                    <button type="button" class="next-step-btn w-1/2 px-6 py-3 bg-cyan-500 text-white font-semibold rounded-lg hover:bg-cyan-600 transition-colors text-lg" data-step="2">Next Step <i class="fas fa-arrow-right ml-2"></i></button>
                </div>
            </div>
            
            <div class="form-step" data-step="3">
                <div class="space-y-3">
                    <input type="text" id="p_ign" name="ign" placeholder="IGN (In-Game Name)" required class="w-full bg-gray-700 text-white border border-gray-600 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-cyan-500">
                    <p id="p_ign_error" class="error"></p>
                </div>
                <div class="flex gap-4 mt-6">
                    <button type="button" class="prev-step-btn w-1/2 px-6 py-3 bg-gray-600 text-white font-semibold rounded-lg hover:bg-gray-700 transition-colors text-lg" data-step="3"><i class="fas fa-arrow-left mr-2"></i> Previous</button>
                    <button type="button" class="next-step-btn w-1/2 px-6 py-3 bg-cyan-500 text-white font-semibold rounded-lg hover:bg-cyan-600 transition-colors text-lg" data-step="3">Next Step <i class="fas fa-arrow-right ml-2"></i></button>
                </div>
            </div>

            <div class="form-step" data-step="4">
                <h4 class="text-lg font-bold text-white mb-3 text-center">Review & Finish</h4>
                <p class="text-gray-400 mb-4 text-center text-sm">Confirm your details and complete registration.</p>
                <ul id="reviewList" class="space-y-2 text-left text-sm text-gray-300 bg-gray-700 p-5 rounded-lg border border-cyan-500/50">
                    <li><span class="font-semibold text-cyan-400">Username:</span> <span id="review_username"></span></li>
                    <li><span class="font-semibold text-cyan-400">Email:</span> <span id="review_email"></span></li>
                    <li><span class="font-semibold text-cyan-400">IGN:</span> <span id="review_ign"></span></li>
                    <li><span class="font-semibold text-cyan-400">Password:</span> ********** (Protected)</li>
                </ul>
                <div class="flex gap-4 mt-6">
                    <button type="button" class="prev-step-btn w-1/2 px-6 py-3 bg-gray-600 text-white font-semibold rounded-lg hover:bg-gray-700 transition-colors text-lg" data-step="4"><i class="fas fa-arrow-left mr-2"></i> Previous</button>
                    <button type="submit" class="w-1/2 px-6 py-3 bg-green-500 text-white font-semibold rounded-lg hover:bg-green-600 transition-colors text-lg">Create Account</button>
                </div>
            </div>
        </form>

        <p class="text-center text-xs text-gray-400 mt-4 pt-3 border-t border-gray-700">Already have an account? <a href="index.php#" id="playerRegisterToLogin" class="text-cyan-400 hover:underline">Login</a></p>
    </div>

    <div id="successPopup" class="success-popup">
        <h3 class="text-2xl font-bold mb-2">✅ Success!</h3>
        <p id="successMessage"></p>
    </div>
    
<script>
    const steps = [
        { text: 'Enter Your Username and Email Address', fields: ['p_username', 'p_email'], text_short: 'Account Details' },
        { text: 'Set Your Account Password & Confirm', fields: ['p_password', 'p_confirm_password'], text_short: 'Set Password' },
        { text: 'What is your In-Game Name (IGN)?', fields: ['p_ign'], text_short: 'In-Game Name (IGN)' },
        { text: 'Review Your Details and Finish', fields: [], text_short: 'Review & Finish' },
    ];

    const playerRegisterForm = document.getElementById('playerRegisterForm');
    const formSteps = document.querySelectorAll('.form-step');
    const nextButtons = document.querySelectorAll('.next-step-btn');
    const prevButtons = document.querySelectorAll('.prev-step-btn');
    const progressBar = document.getElementById('playerProgressBar');
    const progressText = document.getElementById('progressText');
    const typingArea = document.getElementById('typingArea');
    const successPopup = document.getElementById('successPopup');
    const successMessage = document.getElementById('successMessage');

    let currentStep = 1;
    const totalSteps = formSteps.length; 

    const clearErrors = () => {
        document.querySelectorAll('.error').forEach(el => el.textContent = '');
    };

    const showSuccess = (message) => {
        successMessage.textContent = message;
        successPopup.style.display = 'block';
        setTimeout(() => {
            successPopup.style.display = 'none';
        }, 4000);
    };

    let typingTimeout;

    const typeWriter = (text) => {
        clearTimeout(typingTimeout);
        typingArea.textContent = '';
        
        typingArea.classList.remove('typing-animation');
        void typingArea.offsetWidth;
        typingArea.classList.add('typing-animation');

        typingArea.style.animation = `typing ${text.length * 0.05}s steps(${text.length}, end) forwards, blink-caret .75s step-end infinite`;
        
        let i = 0;
        const speed = 35;

        const type = () => {
            if (i < text.length) {
                typingArea.textContent += text.charAt(i);
                i++;
                typingTimeout = setTimeout(type, speed);
            } else {
                typingArea.style.borderRight = 'none';
                typingArea.style.animation = 'blink-caret .75s step-end infinite';
            }
        };

        type();
    };

    const updateProgressBar = () => {
        const percentage = (currentStep / totalSteps) * 100;
        progressBar.style.width = percentage + '%';
        
        const currentStepData = steps[currentStep - 1];
        progressText.textContent = `Step ${currentStep} of ${totalSteps}: ${currentStepData.text_short}`;
        
        typeWriter(currentStepData.text);
    };

    const goToStep = (stepNumber) => {
        if (stepNumber < 1 || stepNumber > totalSteps) return;

        formSteps.forEach(step => {
            step.classList.remove('active');
        });

        currentStep = stepNumber;

        const newStep = document.querySelector(`.form-step[data-step="${currentStep}"]`);
        if (newStep) {
            newStep.classList.add('active');

            // Update Review Step (Step 4)
            if (currentStep === 4) {
                document.getElementById('review_username').textContent = document.getElementById('p_username').value || 'N/A';
                document.getElementById('review_email').textContent = document.getElementById('p_email').value || 'N/A';
                document.getElementById('review_ign').textContent = document.getElementById('p_ign').value || 'N/A';
            }
        }

        updateProgressBar();
    };

    const validateStep = (stepNumber) => {
        let stepValid = true;
        clearErrors();
        
        if (stepNumber === 1) {
            const username = document.getElementById('p_username').value.trim();
            const email = document.getElementById('p_email').value.trim();
            if (username.length < 3) {
                document.getElementById('p_username_error').textContent = 'Username must be at least 3 characters.';
                stepValid = false;
            }
            if (!/\S+@\S+\.\S+/.test(email)) {
                document.getElementById('p_email_error').textContent = 'Please enter a valid email address.';
                stepValid = false;
            }
        } else if (stepNumber === 2) {
             const password = document.getElementById('p_password').value;
             const confirmPassword = document.getElementById('p_confirm_password').value;
             
             if (password.length < 8) {
                 document.getElementById('p_password_error').textContent = 'Password must be at least 8 characters.';
                 stepValid = false;
             }
             
             if (password !== confirmPassword) {
                 document.getElementById('p_confirm_password_error').textContent = 'Passwords do not match.';
                 stepValid = false;
             } else if (password.length >= 8 && confirmPassword.length < 8) {
                 // Check if confirm password is too short even if it matches a valid length password
                 document.getElementById('p_confirm_password_error').textContent = 'Please confirm your password.';
                 stepValid = false;
             }
             
        } else if (stepNumber === 3) {
             const ign = document.getElementById('p_ign').value.trim();
             if (ign.length < 1) {
                 document.getElementById('p_ign_error').textContent = 'In-Game Name is required.';
                 stepValid = false;
             }
        }

        return stepValid;
    };

    nextButtons.forEach(button => {
        button.addEventListener('click', () => {
            const currentStepForButton = parseInt(button.getAttribute('data-step'));
            
            if (validateStep(currentStepForButton)) {
                goToStep(currentStepForButton + 1);
            }
        });
    });

    prevButtons.forEach(button => {
        button.addEventListener('click', () => {
            const currentStepForButton = parseInt(button.getAttribute('data-step'));
            clearErrors();
            goToStep(currentStepForButton - 1);
        });
    });

    // **********************************************
    // SUBMIT EVENT HANDLER (Sending data to PHP)
    // **********************************************
    playerRegisterForm.addEventListener('submit', function(event) {
        event.preventDefault();
        
        if (!validateStep(3)) {
              alert('Please re-check your previous details!');
              goToStep(3);
              return;
        }

        const submitButton = document.querySelector('.form-step[data-step="4"] button[type="submit"]');
        submitButton.disabled = true;
        submitButton.textContent = 'Processing...';

        const formData = new FormData(playerRegisterForm);
        // Remove the confirm_password field before sending to server
        formData.delete('confirm_password');
        
        fetch('register_user.php', {
            method: 'POST',
            body: formData
        })
        .then(response => {
             // Ensure the response is treated as JSON
             const contentType = response.headers.get("content-type");
             if (contentType && contentType.indexOf("application/json") !== -1) {
                 return response.json();
             } else {
                 throw new Error("Server returned a non-JSON response. Check PHP error logs.");
             }
        })
        .then(data => {
            submitButton.disabled = false;
            submitButton.textContent = 'Create Account'; // Reset button text

            if (data.success) {
                playerRegisterForm.reset();
                goToStep(1);
                showSuccess('Player account successfully registered! Redirecting...');
                
                // Redirect on success
                setTimeout(() => {
                    window.location.href = 'index.php'; // Change 'index.php' to your actual login/dashboard page
                }, 3000);

            } else {
                // Handle PHP validation errors
                alert('Registration Failed: ' + data.message);
                
                if (data.field) {
                    // Try to direct user to the step with the error
                    if (data.field === 'p_username' || data.field === 'p_email') goToStep(1);
                    else if (data.field === 'p_password') goToStep(2);
                    else if (data.field === 'p_ign') goToStep(3);
                    
                    // Show error message next to the field
                    const errorElement = document.getElementById(data.field + '_error');
                    if (errorElement) {
                        errorElement.textContent = data.message;
                    }
                } else {
                    goToStep(1);
                }
            }
        })
        .catch(error => {
            submitButton.disabled = false;
            submitButton.textContent = 'Create Account'; // Reset button text
            alert('A network error occurred. Please try again. Check console for details.');
            console.error('Fetch Error:', error);
            goToStep(1);
        });
    });

    document.addEventListener('DOMContentLoaded', () => {
        goToStep(1);
    });

</script>

</body>
</html>