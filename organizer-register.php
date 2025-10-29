<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Organizer Registration - Spotwon</title>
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
        
        /* FIX: Remove absolute positioning from the message */
        #organizerPendingMessage {
            width: 100%;
            /* Removed unnecessary absolute/transform styles */
        }
        
        /* FIX: Give the form container a minimum height for the steps to be correctly positioned */
        #formContainer {
            position: relative;
            min-height: 400px; /* Set a fixed height for a stable container */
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
            <p class="text-gray-400 mt-1 text-lg">Register your Club/College and Host Tournaments!</p>
        </div>

        <div class="typewriter-area mb-4 flex items-center justify-center">
            <h2 id="typingArea" class="font-semibold text-white"></h2>
        </div>
        
        <div class="mb-4">
            <div class="h-2 bg-gray-700 rounded-full">
                <div id="organizerProgressBar" class="h-full bg-cyan-500 rounded-full transition-all duration-500 ease-in-out" style="width: 0%;"></div>
            </div>
            <p id="progressText" class="text-xs text-gray-400 mt-1 text-center">Loading...</p>
        </div>
        
        <div id="formContainer">
            <form id="organizerRegisterForm" action="register_user.php" method="POST" class="relative overflow-hidden">
                <input type="hidden" name="role" value="organizer">
                
                <div class="form-step" data-step="1">
                    <h4 class="text-lg font-bold text-white mb-3 text-center">Step 1: Club/Organization Details</h4>
                    <div class="space-y-4">
                        <input type="text" id="o_club_name" name="club_name" placeholder="Club/Organization Name (Min 3 chars)" required class="w-full bg-gray-700 text-white border border-gray-600 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-cyan-500">
                        <p id="o_club_name_error" class="error"></p>

                        <input type="email" id="o_club_email" name="club_email" placeholder="Official Club Email" required class="w-full bg-gray-700 text-white border border-gray-600 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-cyan-500">
                        <p id="o_club_email_error" class="error"></p>

                        <input type="text" id="o_president_name" name="club_president_name" placeholder="Club President/Head Name" required class="w-full bg-gray-700 text-white border border-gray-600 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-cyan-500">
                        <p id="o_president_name_error" class="error"></p>

                        <input type="text" id="o_clg_name" name="clg_name" placeholder="College/Institution Name" required class="w-full bg-gray-700 text-white border border-gray-600 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-cyan-500">
                        <p id="o_clg_name_error" class="error"></p>
                    </div>
                    <button type="button" class="next-step-btn w-full mt-6 px-6 py-3 bg-cyan-500 text-white font-semibold rounded-lg text-lg hover:bg-cyan-600 transition-colors" data-step="1">Next Step <i class="fas fa-arrow-right ml-2"></i></button>
                    <p class="text-center text-sm text-gray-400 mt-4">Already have an account? <a href="index.php" class="text-cyan-400 hover:underline">Login</a></p>
                </div>

                <div class="form-step" data-step="2">
                    <h4 class="text-lg font-bold text-white mb-3 text-center">Step 2: Location & Contact Person</h4>
                    <div class="space-y-4">
                        <input type="text" id="o_city" name="city" placeholder="City" required class="w-full bg-gray-700 text-white border border-gray-600 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-cyan-500">
                        <p id="o_city_error" class="error"></p>

                        <input type="text" id="o_state" name="state" placeholder="State" required class="w-full bg-gray-700 text-white border border-gray-600 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-cyan-500">
                        <p id="o_state_error" class="error"></p>

                        <input type="text" id="o_full_name" name="full_name" placeholder="Contact Person Full Name (for login)" required class="w-full bg-gray-700 text-white border border-gray-600 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-cyan-500">
                        <p id="o_full_name_error" class="error"></p>

                        <input type="email" id="o_email" name="email" placeholder="Contact Person Email (for login)" required class="w-full bg-gray-700 text-white border border-gray-600 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-cyan-500">
                        <p id="o_email_error" class="error"></p>
                    </div>
                    <div class="flex gap-4 mt-6">
                        <button type="button" class="prev-step-btn w-1/2 px-6 py-3 bg-gray-600 text-white font-semibold rounded-lg hover:bg-gray-700 transition-colors text-lg" data-step="2"><i class="fas fa-arrow-left mr-2"></i> Previous</button>
                        <button type="button" class="next-step-btn w-1/2 px-6 py-3 bg-cyan-500 text-white font-semibold rounded-lg hover:bg-cyan-600 transition-colors text-lg" data-step="2">Next Step <i class="fas fa-arrow-right ml-2"></i></button>
                    </div>
                </div>
                
                <div class="form-step" data-step="3">
                    <h4 class="text-lg font-bold text-white mb-3 text-center">Step 3: Account Security</h4>
                    <div class="space-y-4">
                        <input type="password" id="o_password" name="password" placeholder="Password (Min 8 chars)" required class="w-full bg-gray-700 text-white border border-gray-600 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-cyan-500">
                        <p id="o_password_error" class="error"></p>
                        
                        <input type="password" id="o_confirm_password" name="confirm_password" placeholder="Confirm Password" required class="w-full bg-gray-700 text-white border border-gray-600 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-cyan-500">
                        <p id="o_confirm_password_error" class="error"></p>
                    </div>
                    <div class="flex gap-4 mt-6">
                        <button type="button" class="prev-step-btn w-1/2 px-6 py-3 bg-gray-600 text-white font-semibold rounded-lg hover:bg-gray-700 transition-colors text-lg" data-step="3"><i class="fas fa-arrow-left mr-2"></i> Previous</button>
                        <button type="submit" class="w-1/2 px-6 py-3 bg-green-500 text-white font-semibold rounded-lg hover:bg-green-600 transition-colors text-lg">Finish & Submit</button>
                    </div>
                </div>
            </form>

            <div id="organizerPendingMessage" class="hidden text-center py-10">
                <i class="fas fa-hourglass-half text-6xl text-yellow-400 mb-4 animate-pulse"></i>
                <h5 class="text-2xl font-semibold text-white">Registration Request Pending</h5>
                <p class="text-gray-400 mt-2">Your club's registration request has been successfully submitted for review.</p>
                <p class="text-gray-400">We will notify you via the Contact Person Email (<span id="display_contact_email" class="text-cyan-400"></span>) after approval.</p>
                <a href="index.php" class="inline-block mt-6 px-6 py-3 bg-cyan-500 text-white font-semibold rounded-lg hover:bg-cyan-600 transition-colors">Go to Homepage</a>
            </div>
        </div>
    </div>

    <div id="successPopup" class="success-popup">
        <h3 class="text-2xl font-bold mb-2">✅ Success!</h3>
        <p id="successMessage"></p>
    </div>

<script>
    const form = document.getElementById('organizerRegisterForm');
    const steps = document.querySelectorAll('.form-step');
    const progressBar = document.getElementById('organizerProgressBar');
    const progressText = document.getElementById('progressText');
    const typingArea = document.getElementById('typingArea');
    const organizerPendingMessage = document.getElementById('organizerPendingMessage');

    let currentStep = 1;
    const totalSteps = 3;
    const progressMessages = [
        "Setting up your Club's Details...", 
        "Where is your Club located?", 
        "Setup your Admin Login Password..."
    ];

    // --- Utility Functions ---
    const showStep = (step) => {
        steps.forEach((s, index) => {
            s.classList.toggle('active', index + 1 === step);
        });
        currentStep = step;
        updateProgress();
    };

    const updateProgress = () => {
        const percentage = ((currentStep / totalSteps) * 100);
        progressBar.style.width = percentage + '%';
        progressText.textContent = `Step ${currentStep} of ${totalSteps}`;
        typewriterEffect(progressMessages[currentStep - 1]);
    };

    const typewriterEffect = (text) => {
        typingArea.textContent = '';
        typingArea.classList.add('typing-animation');
        let i = 0;
        const speed = 50; 
        
        function type() {
            if (i < text.length) {
                typingArea.textContent += text.charAt(i);
                i++;
                setTimeout(type, speed);
            } else {
                typingArea.classList.remove('typing-animation');
            }
        }
        type();
    };

    const clearErrors = () => {
        document.querySelectorAll('.error').forEach(el => el.textContent = '');
    };

    // --- Validation Logic ---
    function validateStep(step) {
        clearErrors();
        let isValid = true;
        
        if (step === 1) {
            const clubName = document.getElementById('o_club_name').value.trim();
            const clubEmail = document.getElementById('o_club_email').value.trim();
            const presidentName = document.getElementById('o_president_name').value.trim();
            const clgName = document.getElementById('o_clg_name').value.trim();

            if (clubName.length < 3) {
                document.getElementById('o_club_name_error').textContent = 'Club name must be at least 3 characters.';
                isValid = false;
            }
            if (!/\S+@\S+\.\S+/.test(clubEmail)) {
                document.getElementById('o_club_email_error').textContent = 'Please enter a valid official club email.';
                isValid = false;
            }
            if (presidentName.length < 5) {
                document.getElementById('o_president_name_error').textContent = 'Club President/Head Name is required.';
                isValid = false;
            }
            if (clgName.length < 3) {
                document.getElementById('o_clg_name_error').textContent = 'College Name is required.';
                isValid = false;
            }
        } else if (step === 2) {
            const city = document.getElementById('o_city').value.trim();
            const state = document.getElementById('o_state').value.trim();
            const fullName = document.getElementById('o_full_name').value.trim();
            const email = document.getElementById('o_email').value.trim();

            if (city.length < 2) {
                document.getElementById('o_city_error').textContent = 'City name is required.';
                isValid = false;
            }
            if (state.length < 2) {
                document.getElementById('o_state_error').textContent = 'State name is required.';
                isValid = false;
            }
            if (fullName.length < 5) {
                document.getElementById('o_full_name_error').textContent = 'Contact Person Full Name is required.';
                isValid = false;
            }
            if (!/\S+@\S+\.\S+/.test(email)) {
                document.getElementById('o_email_error').textContent = 'Please enter a valid Contact Email.';
                isValid = false;
            }
        } else if (step === 3) {
            const password = document.getElementById('o_password').value;
            const confirmPassword = document.getElementById('o_confirm_password').value;

            if (password.length < 8) {
                document.getElementById('o_password_error').textContent = 'Password must be at least 8 characters.';
                isValid = false;
            }
            if (password !== confirmPassword) {
                document.getElementById('o_confirm_password_error').textContent = 'Passwords do not match.';
                isValid = false;
            }
        }
        return isValid;
    }

    // --- Event Listeners for Steps ---
    document.querySelectorAll('.next-step-btn').forEach(button => {
        button.addEventListener('click', () => {
            const current = parseInt(button.dataset.step);
            if (validateStep(current) && current < totalSteps) {
                showStep(current + 1);
            }
        });
    });

    document.querySelectorAll('.prev-step-btn').forEach(button => {
        button.addEventListener('click', () => {
            const current = parseInt(button.dataset.step);
            if (current > 1) {
                showStep(current - 1);
            }
        });
    });

    // --- Form Submission (AJAX) ---
    form.addEventListener('submit', function(event) {
        event.preventDefault();
        
        // Final validation for Step 3
        if (!validateStep(3)) {
            return;
        }

        const formData = new FormData(form);
        
        fetch('register_user.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // FIX: Use Tailwind class 'hidden' to remove it from layout flow
                form.classList.add('hidden'); 
                document.getElementById('display_contact_email').textContent = document.getElementById('o_email').value.trim();
                
                // Show the pending message, which now flows correctly
                organizerPendingMessage.classList.remove('hidden');
                
                progressBar.style.width = '100%'; // Final progress
                progressText.textContent = `Completed!`;
                typewriterEffect("Registration Successful. Awaiting Review.");

            } else {
                alert('Registration Failed: ' + data.message);
                
                // Handle specific field errors returned from PHP
                if (data.field) {
                    const errorElement = document.getElementById(data.field + '_error');
                    if (errorElement) {
                        errorElement.textContent = data.message;
                        // Determine which step to go back to based on the field error
                        const fieldElement = document.getElementById(data.field);
                        if(fieldElement) {
                            const parentStep = fieldElement.closest('.form-step');
                            if(parentStep) showStep(parseInt(parentStep.dataset.step));
                        }
                    }
                }
            }
        })
        .catch(error => {
            alert('A network error occurred. Please try again.');
            console.error('Error:', error);
        });
    });

    // Initialize form
    showStep(1);
</script>

</body>
</html>