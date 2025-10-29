<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Spotwon - Dominate the Competition</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"/>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Exo+2:wght@700;800;900&family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-dark: #0D0D1A;
            --primary: #00F2FE;
            --secondary: #A435F0;
            --border-color: rgba(255, 255, 255, 0.1);
        }

        body { 
            font-family: 'Poppins', sans-serif; 
            background-color: var(--bg-dark);
            background-image: radial-gradient(circle at 1px 1px, rgba(255,255,255,0.05) 1px, transparent 0);
            background-size: 25px 25px;
            color: #E0E0E0;
        }
        
        .hero-bg {
            background-image: linear-gradient(rgba(13, 13, 26, 0.9), var(--bg-dark)), url('https://images.unsplash.com/photo-1542751371-adc38448a05e?q=80&w=2070&auto=format&fit=crop');
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
        }

        h1, h2, h3, h4, h5, h6 { font-family: 'Exo 2', sans-serif; }
        
        .glass-header {
            background: rgba(13, 13, 26, 0.6);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid var(--border-color);
        }

        .animated-title span {
            display: inline-block;
            opacity: 0;
            transform: translateY(20px) scale(0.8);
            animation: revealChar 0.5s forwards;
            text-shadow: 0 0 5px var(--primary), 0 0 15px var(--primary), 0 0 30px var(--primary);
        }
        @keyframes revealChar { to { opacity: 1; transform: translateY(0) scale(1); } }

        .hero-btn {
            position: relative;
            overflow: hidden;
            transition: all 0.4s ease-out;
            background-size: 200% auto;
            border: none;
        }
        .hero-btn .btn-text {
            position: relative;
            transition: transform 0.4s ease-out;
        }
        .hero-btn .btn-icon {
            position: absolute;
            left: -40px;
            top: 50%;
            transform: translateY(-50%);
            transition: left 0.4s ease-out;
            opacity: 0.8;
        }
        .hero-btn:hover {
            background-position: right center; /* Change gradient direction */
            transform: scale(1.05);
        }
        .hero-btn:hover .btn-text {
            transform: translateX(14px); /* Make space for icon */
        }
        .hero-btn:hover .btn-icon {
            left: 20px; /* Slide icon in */
        }

        .btn-primary {
            background-image: linear-gradient(to right, #00F2FE 0%, #4facfe 51%, #00F2FE 100%);
            color: black;
        }
        .btn-primary:hover {
            box-shadow: 0 0 25px rgba(0, 242, 254, 0.6);
        }
        .btn-secondary {
            background-image: linear-gradient(to right, #6b7280 0%, #4b5563 51%, #6b7280 100%);
            color: white;
        }
        .btn-secondary:hover {
            box-shadow: 0 0 25px rgba(150, 150, 150, 0.4);
        }

        .btn-glow { position: relative; overflow: hidden; z-index: 1; }
        .btn-glow::before {
            content: ''; position: absolute; top: 50%; left: 50%;
            width: 300%; padding-bottom: 300%; background: conic-gradient(from 0deg, transparent, var(--primary), transparent 30%);
            transform: translate(-50%, -50%); animation: rotate 4s linear infinite; z-index: -2;
            opacity: 0; transition: opacity 0.3s ease;
        }
        .btn-glow:hover::before { opacity: 1; }
        .btn-glow span { position: relative; z-index: 2; }
        @keyframes rotate { from { transform: translate(-50%, -50%) rotate(0deg); } to { transform: translate(-50%, -50%) rotate(360deg); } }

        .feature-card {
            background: linear-gradient(145deg, rgba(255, 255, 255, 0.05), rgba(255, 255, 255, 0));
            border: 1px solid var(--border-color); position: relative;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .feature-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 0 25px rgba(0, 242, 254, 0.3);
            border-color: var(--primary);
        }

        .modal-content {
            background: #10101E; border: 1px solid var(--border-color);
            box-shadow: 0 0 50px rgba(0, 0, 0, 0.5);
        }
        .modal-input {
            background-color: #1A1A2E; border: 1px solid #33334D;
            transition: border-color 0.3s ease, box-shadow 0.3s ease;
        }
        .modal-input:focus {
            outline: none; border-color: var(--primary);
            box-shadow: 0 0 10px rgba(0, 242, 254, 0.5);
        }

        .reveal-on-scroll {
            opacity: 0; transform: translateY(30px);
            transition: opacity 0.6s ease-out, transform 0.6s ease-out;
        }
        .reveal-on-scroll.revealed { opacity: 1; transform: translateY(0); }
        
        #support-button {
            position: fixed; bottom: 20px; right: 20px; z-index: 1000;
            animation: pulse 2s infinite;
        }
        @keyframes pulse {
            0% { box-shadow: 0 0 0 0 rgba(0, 242, 254, 0.7); }
            70% { box-shadow: 0 0 0 15px rgba(0, 242, 254, 0); }
            100% { box-shadow: 0 0 0 0 rgba(0, 242, 254, 0); }
        }
        
         .success-popup {
            position: fixed; top: 20px; left: 50%; transform: translateX(-50%);
            background: linear-gradient(90deg, #10b981, #12d492);
            color: white; padding: 16px 30px; border-radius: 8px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.5);
            z-index: 5000; display: none; text-align: center;
            border: 1px solid #34d399;
            animation: slideDown 0.5s ease-out forwards;
        }
        @keyframes slideDown { from { top: -100px; opacity: 0; } to { top: 20px; opacity: 1; } }

    </style>
</head>
<body class="overflow-x-hidden">

    <header class="glass-header sticky top-0 z-40">
        <nav class="container mx-auto px-6 py-4 flex justify-between items-center">
            <a href="#" class="flex items-center gap-3">
                <i class="fas fa-gamepad text-3xl" style="color: var(--primary);"></i>
                <h1 class="text-2xl font-bold text-white tracking-wider">Spotwon</h1>
            </a>
            <div class="hidden md:flex items-center space-x-8 text-gray-300">
                <a href="#features" class="hover:text-cyan-300 transition-colors">Features</a>
                <a href="#about" class="hover:text-cyan-300 transition-colors">About</a>
                <a href="#" class="hover:text-cyan-300 transition-colors">Tournaments</a>
            </div>
            <a href="#" id="openLoginChoiceModal" class="font-medium px-5 py-2 rounded-lg border border-cyan-400 text-cyan-400 hover:bg-cyan-400 hover:text-black transition-all">Login</a>
        </nav>
    </header>

    <main>
        <section class="hero-bg relative min-h-screen flex items-center overflow-hidden">
            <div class="container mx-auto px-6 sm:px-10 md:px-12 py-24 grid grid-cols-1 md:grid-cols-2 gap-12 items-center z-20">
                <div class="text-center md:text-left">
                    <h2 id="hero-title" class="text-2xl sm:text-5xl lg:text-[4.8rem] xl:text-[5.5rem] font-extrabold leading-tight text-white animated-title">
                    </h2>
                    <p class="mt-4 text-lg text-gray-300 max-w-sm sm:max-w-lg md:max-w-xl mx-auto md:mx-0 reveal-on-scroll">Host, manage, and compete in esports tournaments with ease. Join a thriving community of players and organizers.</p>
                    <div class="mt-10 flex justify-center md:justify-start gap-4 flex-wrap reveal-on-scroll">
                        <a href="player-register.php" class="hero-btn btn-primary font-bold py-3 px-8 rounded-lg text-lg inline-flex items-center justify-center w-60">
                            <i class="fas fa-gamepad btn-icon"></i>
                            <span class="btn-text">Join as a Player</span>
                        </a>
                        <a href="organizer-register.php" class="hero-btn btn-secondary font-bold py-3 px-8 rounded-lg text-lg inline-flex items-center justify-center w-60">
                             <i class="fas fa-sitemap btn-icon"></i>
                            <span class="btn-text">Organize as a Club</span>
                        </a>
                    </div>
                </div>

                <div class="hidden md:flex justify-center reveal-on-scroll" style="transition-delay: 200ms;">
                    <div class="p-1 rounded-xl bg-gradient-to-br from-cyan-400 to-purple-600 transform -rotate-3 hover:rotate-0 hover:scale-105 transition-transform duration-500 w-full max-w-md">
                        <div class="bg-gray-900 bg-opacity-80 backdrop-blur-sm rounded-lg shadow-2xl overflow-hidden">
                            <img src="https://static.toiimg.com/thumb/msid-121630185,imgsize-1592288,width-400,resizemode-4/Apex-Legends-June-update-brings-no-new-content-but-improves-characters-here-are-all-the-details.jpg" alt="Featured Game" class="w-full h-56 object-cover">
                            <div class="p-6">
                                <h4 class="text-2xl font-bold text-white">Featured Tournament</h4>
                                <p class="text-cyan-300 font-semibold mt-1">Apex Legends - Season Finals</p>
                                <div class="mt-4 flex justify-between items-center">
                                    <span class="text-gray-400">Prize Pool: <strong class="text-white">$5,000</strong></span>
                                    <a href="#" class="text-sm font-bold text-black bg-cyan-400 px-4 py-2 rounded-md hover:bg-cyan-300 transition">View Details</a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section id="features" class="py-20">
            <div class="container mx-auto px-6">
                <div class="text-center mb-16 reveal-on-scroll">
                    <h3 class="text-4xl font-bold text-white">For The <span style="color:var(--primary);">Players</span></h3>
                    <p class="text-gray-400 mt-2 max-w-xl mx-auto">Everything you need to showcase your skills and win big.</p>
                </div>
                <div class="grid md:grid-cols-2 lg:grid-cols-4 gap-8">
                    <div class="feature-card p-8 rounded-lg text-center reveal-on-scroll">
                        <i class="fas fa-trophy text-5xl mb-4" style="color:var(--primary);"></i>
                        <h4 class="font-bold text-xl text-white">Find Tournaments</h4>
                        <p class="text-gray-400 mt-2">Discover and join tournaments for your favorite games.</p>
                    </div>
                    <div class="feature-card p-8 rounded-lg text-center reveal-on-scroll" style="transition-delay: 100ms;">
                        <i class="fas fa-user-circle text-5xl mb-4" style="color:var(--primary);"></i>
                        <h4 class="font-bold text-xl text-white">Build Your Profile</h4>
                        <p class="text-gray-400 mt-2">Create a unique player profile and track your stats.</p>
                    </div>
                    <div class="feature-card p-8 rounded-lg text-center reveal-on-scroll" style="transition-delay: 200ms;">
                        <i class="fas fa-sitemap text-5xl mb-4" style="color:var(--primary);"></i>
                        <h4 class="font-bold text-xl text-white">Team Up</h4>
                        <p class="text-gray-400 mt-2">Form teams with friends and conquer the competition.</p>
                    </div>
                    <div class="feature-card p-8 rounded-lg text-center reveal-on-scroll" style="transition-delay: 300ms;">
                        <i class="fas fa-gift text-5xl mb-4" style="color:var(--primary);"></i>
                        <h4 class="font-bold text-xl text-white">Win Prizes</h4>
                        <p class="text-gray-400 mt-2">Compete for prize pools, badges, and glory.</p>
                    </div>
                </div>

                <div class="text-center my-16 pt-10 reveal-on-scroll">
                    <h3 class="text-4xl font-bold text-white">For The <span style="color:var(--secondary);">Organizers</span></h3>
                    <p class="text-gray-400 mt-2 max-w-xl mx-auto">Powerful tools to manage your esports club and events effortlessly.</p>
                </div>
                <div class="grid md:grid-cols-2 lg:grid-cols-4 gap-8">
                     <div class="feature-card p-8 rounded-lg text-center reveal-on-scroll">
                        <i class="fas fa-cogs text-5xl mb-4" style="color:var(--secondary);"></i>
                        <h4 class="font-bold text-xl text-white">Easy Management</h4>
                        <p class="text-gray-400 mt-2">Create and manage matches with an intuitive dashboard.</p>
                    </div>
                    <div class="feature-card p-8 rounded-lg text-center reveal-on-scroll" style="transition-delay: 100ms;">
                        <i class="fas fa-project-diagram text-5xl mb-4" style="color:var(--secondary);"></i>
                        <h4 class="font-bold text-xl text-white">Auto Brackets</h4>
                        <p class="text-gray-400 mt-2">Automatically generate and update tournament brackets.</p>
                    </div>
                     <div class="feature-card p-8 rounded-lg text-center reveal-on-scroll" style="transition-delay: 200ms;">
                        <i class="fas fa-users text-5xl mb-4" style="color:var(--secondary);"></i>
                        <h4 class="font-bold text-xl text-white">Player Registration</h4>
                        <p class="text-gray-400 mt-2">Easily manage player sign-ups and view their details.</p>
                    </div>
                    <div class="feature-card p-8 rounded-lg text-center reveal-on-scroll" style="transition-delay: 300ms;">
                        <i class="fas fa-credit-card text-5xl mb-4" style="color:var(--secondary);"></i>
                        <h4 class="font-bold text-xl text-white">Payment Gateway</h4>
                        <p class="text-gray-400 mt-2">Securely collect entry fees and manage payouts.</p>
                    </div>
                </div>
            </div>
        </section>

        <section id="about" class="bg-black bg-opacity-20">
             <div class="container mx-auto px-6 py-20 text-center reveal-on-scroll">
                 <h2 class="text-5xl font-extrabold text-white">Ready to <span class="bg-clip-text text-transparent bg-gradient-to-r from-cyan-400 to-purple-500">Level Up?</span></h2>
                 <p class="mt-4 text-lg text-gray-300 max-w-2xl mx-auto">Join thousands of gamers and organizers on the ultimate esports platform.</p>
                 <div class="mt-8">
                      <a href="player-register.php" class="btn-glow inline-block bg-gray-900 text-white font-bold py-4 px-10 rounded-lg text-xl transition-all">
                        <span class="absolute inset-0 bg-gray-900 rounded-lg z-[-1]"></span>
                        <span>Get Started Now</span>
                      </a>
                 </div>
             </div>
        </section>
    </main>
    
    <button id="support-button" onclick="openModal('supportChatModal')" class="bg-cyan-500 text-white p-4 rounded-full shadow-lg hover:bg-cyan-400 transition-colors transform hover:scale-110">
        <i class="fas fa-headset text-2xl"></i>
    </button>
        
    <footer class="border-t" style="border-color: var(--border-color);">
        <div class="container mx-auto px-6 py-8 text-center text-gray-400">
             <p>&copy; 2025 Spotwon. All Rights Reserved.</p>
             <div class="mt-4 flex justify-center gap-6">
                 <a href="#" class="text-2xl hover:text-cyan-400 transition-transform hover:scale-125"><i class="fab fa-discord"></i></a>
                 <a href="#" class="text-2xl hover:text-cyan-400 transition-transform hover:scale-125"><i class="fab fa-twitter"></i></a>
                 <a href="#" class="text-2xl hover:text-cyan-400 transition-transform hover:scale-125"><i class="fab fa-instagram"></i></a>
             </div>
        </div>
    </footer>

    <div id="successPopup" class="success-popup">
        <h3 class="text-xl font-bold mb-1 flex items-center"><i class="fas fa-check-circle mr-2"></i> Success!</h3>
        <p id="successMessage"></p>
    </div>

    <div id="loginChoiceModal" class="fixed inset-0 bg-black bg-opacity-70 flex items-center justify-center hidden z-50 p-4">
        <div class="modal-content rounded-lg shadow-xl w-full max-w-sm m-4">
            <div class="flex justify-between items-center p-4 border-b" style="border-color: var(--border-color);">
                <h5 class="text-xl font-semibold text-white">Choose Your Path</h5>
                <button class="close-modal-btn text-gray-400 hover:text-white text-3xl" data-target="loginChoiceModal">&times;</button>
            </div>
            <div class="p-6 text-center space-y-4">
                <button id="openPlayerLoginBtn" class="w-full bg-cyan-500 text-black font-bold py-3 rounded-lg text-lg hover:bg-cyan-400 transition-colors">Player Login</button>
                <button id="openOrganizerLoginBtn" class="w-full bg-gray-700 text-white font-bold py-3 rounded-lg text-lg hover:bg-gray-600 transition-colors">Organizer Login</button>
            </div>
        </div>
    </div>

    <div id="playerLoginModal" class="fixed inset-0 bg-black bg-opacity-70 flex items-center justify-center hidden z-50 p-4">
        <div class="modal-content rounded-lg shadow-xl w-full max-w-md m-4">
            <div class="flex justify-between items-center p-4 border-b" style="border-color: var(--border-color);">
                <h5 class="text-xl font-semibold text-white">Player Login</h5>
                <button class="close-modal-btn text-gray-400 hover:text-white text-3xl" data-target="playerLoginModal">&times;</button>
            </div>
            <div class="p-6">
                <form id="playerLoginForm" action="login_user.php" method="POST">
                    <input type="hidden" name="role_check" value="player">
                    <div class="space-y-4">
                        <input type="text" id="p_login_input" name="login_input" placeholder="Username / Email" required class="modal-input w-full text-white rounded-lg px-4 py-3">
                        <input type="password" id="p_login_password" name="password" placeholder="Password" required class="modal-input w-full text-white rounded-lg px-4 py-3">
                    </div>
                    <button type="submit" class="w-full mt-6 px-4 py-3 bg-cyan-500 text-black font-semibold rounded-lg hover:bg-cyan-400 transition-colors">Login</button>
                    <p class="text-center text-sm text-gray-400 mt-4">Don't have an Account? <a href="player-register.php" class="text-cyan-400 hover:underline">Register</a></p>
                    <p id="p_login_error" class="text-red-400 text-center mt-3 text-sm"></p>
                </form>
            </div>
        </div>
    </div>

    <div id="organizerLoginModal" class="fixed inset-0 bg-black bg-opacity-70 flex items-center justify-center hidden z-50 p-4">
        <div class="modal-content rounded-lg shadow-xl w-full max-w-md m-4">
             <div class="flex justify-between items-center p-4 border-b" style="border-color: var(--border-color);">
                <h5 class="text-xl font-semibold text-white">Organizer Login</h5>
                <button class="close-modal-btn text-gray-400 hover:text-white text-3xl" data-target="organizerLoginModal">&times;</button>
            </div>
            <div class="p-6">
                <form id="organizerLoginForm" action="login_user.php" method="POST">
                    <input type="hidden" name="role_check" value="organizer">
                    <div class="space-y-4">
                        <input type="email" id="o_login_email" name="login_input" placeholder="Contact Person Email" required class="modal-input w-full text-white rounded-lg px-4 py-3">
                        <input type="password" id="o_login_password" name="password" placeholder="Password" required class="modal-input w-full text-white rounded-lg px-4 py-3">
                    </div>
                    <button type="submit" class="w-full mt-6 px-4 py-3 bg-cyan-500 text-black font-semibold rounded-lg hover:bg-cyan-400 transition-colors">Login</button>
                    <p class="text-center text-sm text-gray-400 mt-4">Don't have a Club Account? <a href="organizer-register.php" class="text-cyan-400 hover:underline">Register</a></p>
                    <p id="o_login_error" class="text-red-400 text-center mt-3 text-sm"></p>
                </form>
            </div>
        </div>
    </div>

    <div id="supportChatModal" class="fixed inset-0 bg-black bg-opacity-70 flex items-center justify-center hidden z-50 p-4">
        <div class="modal-content rounded-lg shadow-xl w-full max-w-lg h-full max-h-[90vh] flex flex-col m-4">
            <div class="flex justify-between items-center p-4 border-b" style="border-color: var(--border-color);">
                <h5 class="text-xl font-semibold text-white"><i class="fas fa-headset mr-2" style="color:var(--primary);"></i> Customer Support</h5>
                <button class="close-modal-btn text-gray-400 hover:text-white text-3xl" data-target="supportChatModal">&times;</button>
            </div>
            <div class="p-6 flex-1 overflow-y-auto">
                 <div class="text-center text-gray-500 text-sm py-4">
                     <p>Please describe your issue clearly and attach any relevant files.</p>
                 </div>
            </div>
            <div class="p-4 border-t" style="border-color: var(--border-color);">
                <form id="supportChatForm" action="submit_support_ticket.php" method="POST" enctype="multipart/form-data">
                    <div class="flex flex-col sm:flex-row gap-3 mb-3">
                        <input type="text" name="name" placeholder="Your Name" required class="modal-input w-full text-white rounded-lg px-4 py-3">
                        <input type="email" name="email" placeholder="Your Email" required class="modal-input w-full text-white rounded-lg px-4 py-3">
                    </div>
                    <textarea name="message" placeholder="Type your message here..." rows="3" required class="modal-input w-full text-white rounded-lg px-4 py-3 mb-3"></textarea>
                    <div class="flex items-center justify-between">
                        <label for="image_upload" class="flex items-center px-3 py-2 bg-gray-700 text-gray-300 rounded-lg cursor-pointer hover:bg-gray-600 transition-colors text-sm">
                            <i class="fas fa-paperclip mr-2"></i> <span id="file-label-text">Attach Image</span>
                            <input type="file" id="image_upload" name="image" accept="image/*" class="hidden">
                        </label>
                        <button type="submit" class="bg-cyan-500 text-black font-semibold py-2 px-5 rounded-lg hover:bg-cyan-400 transition-colors">
                            <i class="fas fa-paper-plane mr-1"></i> Send
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        // Text is now explicitly split with a <br> tag for consistent line breaks
        const titleText = "Your Gateway <br>to Competitive <br>Gaming";
        const titleElement = document.getElementById('hero-title');
        
        if (titleElement) {
            titleElement.innerHTML = ''; // Clear existing content
            let charDelay = 0; // Use a single counter for character delay
            
            // Split the main string into lines based on the <br> tag
            const lines = titleText.split('<br>');

            lines.forEach((line, index) => {
                // Animate each character in the current line
                line.split('').forEach(char => {
                    const span = document.createElement('span');
                    span.textContent = char === ' ' ? '\u00A0' : char; // Use non-breaking space
                    span.style.animationDelay = `${charDelay * 0.05}s`;
                    titleElement.appendChild(span);
                    charDelay++;
                });

                // Add a <br> element after each line except the last one
                if (index < lines.length - 1) {
                    titleElement.appendChild(document.createElement('br'));
                }
            });
        }
    });

    const scrollObserver = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) { entry.target.classList.add('revealed'); }
        });
    }, { threshold: 0.1 });
    document.querySelectorAll('.reveal-on-scroll').forEach(el => { scrollObserver.observe(el); });

    // --- All other scripts for modals and forms remain unchanged ---
    const successPopup = document.getElementById('successPopup');
    const successMessageElement = document.getElementById('successMessage');
    const showSuccessPopup = (message) => {
        successMessageElement.textContent = message;
        successPopup.style.display = 'block';
        setTimeout(() => { successPopup.style.display = 'none'; }, 4000);
    };
    
    const loginChoiceModal = document.getElementById('loginChoiceModal');
    const playerLoginModal = document.getElementById('playerLoginModal');
    const supportChatForm = document.getElementById('supportChatForm');
    const organizerLoginModal = document.getElementById('organizerLoginModal');
    const supportChatModal = document.getElementById('supportChatModal');
    const allCloseButtons = document.querySelectorAll('.close-modal-btn');
    const openLoginChoiceModalBtn = document.getElementById('openLoginChoiceModal');
    const openPlayerLoginBtn = document.getElementById('openPlayerLoginBtn');
    const openOrganizerLoginBtn = document.getElementById('openOrganizerLoginBtn');
    
    const getAllModals = () => [loginChoiceModal, playerLoginModal, organizerLoginModal, supportChatModal];

    const openModal = (modalId) => {
        closeAllModals();
        const modal = document.getElementById(modalId);
        if (modal) { modal.classList.remove('hidden'); }
    };

    const closeAllModals = () => { getAllModals().forEach(modal => modal.classList.add('hidden')); };
    
    allCloseButtons.forEach(button => {
        button.addEventListener('click', () => {
            const targetId = button.getAttribute('data-target');
            document.getElementById(targetId)?.classList.add('hidden');
        });
    });

    window.addEventListener('click', (event) => {
        getAllModals().forEach(modal => { if (event.target === modal) { closeAllModals(); } });
    });

    openLoginChoiceModalBtn.addEventListener('click', () => openModal('loginChoiceModal'));
    openPlayerLoginBtn.addEventListener('click', () => openModal('playerLoginModal'));
    openOrganizerLoginBtn.addEventListener('click', () => openModal('organizerLoginModal'));

    document.getElementById('image_upload')?.addEventListener('change', function(e) {
        const label = document.getElementById('file-label-text');
        label.textContent = this.files.length > 0 ? `File: ${this.files[0].name}` : `Attach Image`;
    });

    supportChatForm?.addEventListener('submit', function(event) {
        event.preventDefault();
        const formData = new FormData(supportChatForm);
        const formButton = supportChatForm.querySelector('button[type="submit"]');
        formButton.disabled = true;
        formButton.innerHTML = '<i class="fas fa-circle-notch fa-spin mr-1"></i> Sending...';
        fetch('submit_support_ticket.php', { method: 'POST', body: formData })
        .then(response => response.ok ? response.json() : response.json().then(err => Promise.reject(err)))
        .then(data => {
            if (data.success) {
                supportChatModal.classList.add('hidden');
                showSuccessPopup(data.message);
                supportChatForm.reset();
                document.getElementById('file-label-text').textContent = 'Attach Image';
            } else { alert('Submission Failed: ' + data.message); }
        })
        .catch(error => { console.error('Support Submission Error:', error); alert('An error occurred: ' + (error.message || 'Unknown error')); })
        .finally(() => {
            formButton.disabled = false;
            formButton.innerHTML = '<i class="fas fa-paper-plane mr-1"></i> Send';
        });
    });

    const playerLoginForm = document.getElementById('playerLoginForm');
    const organizerLoginForm = document.getElementById('organizerLoginForm');
    const playerLoginError = document.getElementById('p_login_error');
    const organizerLoginError = document.getElementById('o_login_error');

    const handleLogin = (form, errorElement) => {
        if (!form) return;
        form.addEventListener('submit', function(event) {
            event.preventDefault();
            errorElement.textContent = ''; 
            const formData = new FormData(form);
            fetch('login_user.php', { method: 'POST', body: formData })
            .then(response => {
                if (!response.ok) throw new Error('HTTP Error: ' + response.status);
                return response.text().then(text => { try { return JSON.parse(text); } catch (e) { console.error('JSON Parse Failed:', text); throw new Error('Invalid server response.'); } });
            })
            .then(data => { data.success ? window.location.href = data.redirect : errorElement.textContent = data.message; })
            .catch(error => { errorElement.textContent = 'A server error occurred.'; console.error('Fetch Error:', error); });
        });
    };

    handleLogin(playerLoginForm, playerLoginError);
    handleLogin(organizerLoginForm, organizerLoginError);
</script>
</body>
</html>