<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EsportAdmin - Manage. Organize. Dominate.</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"/>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Exo+2:wght@700;800;900&family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-dark: #0D0D1A;
            --primary: #00FF85;
            --secondary: #00BFFF;
            --border-color: rgba(255, 255, 255, 0.1);
        }

        body { 
            font-family: 'Poppins', sans-serif; 
            background-color: var(--bg-dark);
            background-image: radial-gradient(circle at 1px 1px, rgba(255,255,255,0.05) 1px, transparent 0);
            background-size: 25px 25px;
            color: #E0E0E0;
        }
        
        /* MODIFIED: Updated Hero BG structure for new animations */
        .hero-bg {
            background-color: var(--bg-dark); /* Fallback color */
        }
        .hero-bg::before { /* Gradient Overlay */
            content: '';
            position: absolute; top: 0; left: 0; right: 0; bottom: 0;
            background-image: linear-gradient(rgba(13, 13, 26, 0.9), var(--bg-dark));
            z-index: 1;
        }
        .hero-bg::after { /* Animated Background Image */
            content: '';
            position: absolute; top: 0; left: 0; right: 0; bottom: 0;
            background-image: url('https://images.unsplash.com/photo-1542751371-adc38448a05e?q=80&w=2070&auto=format&fit=crop');
            background-size: cover;
            background-position: center;
            animation: zoom-pan 25s linear infinite alternate;
            z-index: 0;
        }
        @keyframes zoom-pan {
            from { transform: scale(1); }
            to { transform: scale(1.1); }
        }

        /* NEW: Particle styles */
        #hero-particles {
            position: absolute; top: 0; left: 0; width: 100%; height: 100%;
            overflow: hidden; z-index: 2;
        }
        #hero-particles span {
            position: absolute; bottom: -50px;
            background: var(--primary);
            border-radius: 50%;
            opacity: 0;
            box-shadow: 0 0 4px var(--primary), 0 0 8px var(--primary);
            animation: particle-rise 15s linear infinite;
        }
        @keyframes particle-rise {
            0% { transform: translateY(0) translateX(0); opacity: 0; }
            10%, 90% { opacity: 0.4; }
            100% { transform: translateY(-120vh) translateX(10vw); opacity: 0; }
        }
        
        #hero-content {
            transition: transform 0.2s ease-out; /* For smooth parallax */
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
        .hero-btn:hover {
            background-position: right center;
            transform: scale(1.05);
        }

        .btn-primary {
            background-image: linear-gradient(to right, #00FF85 0%, #00C96E 51%, #00FF85 100%);
            color: black;
        }
        .btn-primary:hover {
            box-shadow: 0 0 25px rgba(0, 255, 133, 0.6);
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

        .feature-card, .info-card {
            position: relative; overflow: hidden;
            background: linear-gradient(145deg, rgba(30, 30, 48, 0.9), rgba(18, 18, 32, 0.9));
            border: 1px solid var(--border-color);
            transition: transform 0.3s ease, box-shadow 0.3s ease, border-color 0.3s ease;
        }
        .feature-card::before, .info-card::before {
            content: ''; position: absolute; top: 50%; left: 50%; width: 150%;
            padding-bottom: 150%;
            background: conic-gradient(transparent, rgba(255, 255, 255, 0.05), transparent 15%);
            animation: rotateGlow 8s linear infinite;
            z-index: 1;
        }
        .feature-card:hover, .info-card:hover { transform: translateY(-10px); }
        .feature-card:hover { border-color: var(--primary); box-shadow: 0 0 25px rgba(0, 255, 133, 0.3); }
        .info-card:hover { border-color: var(--secondary); box-shadow: 0 0 25px rgba(0, 191, 255, 0.3); }
        .feature-card > *, .info-card > * { position: relative; z-index: 2; }
        @keyframes rotateGlow {
            from { transform: translate(-50%, -50%) rotate(0deg); }
            to { transform: translate(-50%, -50%) rotate(360deg); }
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
            box-shadow: 0 0 10px rgba(0, 255, 133, 0.5);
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
            0% { box-shadow: 0 0 0 0 rgba(0, 255, 133, 0.7); }
            70% { box-shadow: 0 0 0 15px rgba(0, 255, 133, 0); }
            100% { box-shadow: 0 0 0 0 rgba(0, 255, 133, 0); }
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

        .process-step-circle {
            background-color: #1A1A2E; border: 2px solid var(--border-color);
            color: #888; transition: all 0.3s ease;
        }
        .process-step.active .process-step-circle {
            background-color: var(--primary); border-color: var(--primary);
            color: #0D0D1A; transform: scale(1.1);
            animation: pulseIcon 2.5s infinite;
        }
        @keyframes pulseIcon {
            0% { box-shadow: 0 0 0 0 rgba(0, 255, 133, 0.6); }
            70% { box-shadow: 0 0 0 12px rgba(0, 255, 133, 0); }
            100% { box-shadow: 0 0 0 0 rgba(0, 255, 133, 0); }
        }
        .process-line-progress {
            width: 0;
            background-image: linear-gradient(90deg, var(--primary), #9cffce, var(--primary));
            background-size: 200% 100%;
            animation: energyFlow 2s linear infinite;
            transition: width 1s linear;
        }
        @keyframes energyFlow {
            0% { background-position: 200% 0; }
            100% { background-position: -200% 0; }
        }
        .process-line-progress.active { width: 100%; }
        .process-card-content {
            background: linear-gradient(145deg, rgba(255, 255, 255, 0.05), rgba(255, 255, 255, 0));
            border: 1px solid var(--border-color); opacity: 0.6; transform: scale(0.95);
            transition: all 0.4s ease;
        }
        .process-card.active .process-card-content {
            opacity: 1; transform: scale(1); border-color: var(--primary);
            box-shadow: 0 0 25px rgba(0, 255, 133, 0.3);
        }
    </style>
</head>
<body class="overflow-x-hidden">

    <header class="glass-header sticky top-0 z-40">
        <nav class="container mx-auto px-6 py-3 flex justify-between items-center">
            <a href="#">
                <img src="uploads/logos/logo.png" alt="eSportAdmin Logo" class="h-12">
            </a>
            <div class="hidden md:flex items-center space-x-8 text-gray-300">
                <a href="#features" class="hover:text-green-400 transition-colors">Features</a>
                <a href="#about-esportadmin" class="hover:text-green-400 transition-colors">About</a>
                <a href="#process" class="hover:text-green-400 transition-colors">How It Works</a>
            </div>
            <a href="#" id="openLoginChoiceModal" class="font-medium px-5 py-2 rounded-lg border border-green-400 text-green-400 hover:bg-green-400 hover:text-black transition-all">Login</a>
        </nav>
    </header>

    <main>
        <section class="hero-bg relative min-h-screen flex items-center justify-center overflow-hidden">
            <div id="hero-particles"></div>
            <div id="hero-content" class="container mx-auto px-6 text-center z-10">
                <h2 id="hero-title" class="text-4xl sm:text-6xl lg:text-7xl font-extrabold leading-tight text-white animated-title"></h2>
                <p class="mt-4 text-lg text-gray-300 max-w-3xl mx-auto reveal-on-scroll">EsportAdmin by Spotwon: the ultimate platform to manage, monitor, and master your eSports tournaments with ease.</p>
                <div class="mt-10 flex justify-center gap-4 flex-wrap reveal-on-scroll">
                    <a href="organizer-register.php" class="hero-btn btn-primary font-bold py-3 px-8 rounded-lg text-lg inline-flex items-center justify-center w-52">
                        Get Started
                    </a>
                    <a href="#" class="hero-btn btn-secondary font-bold py-3 px-8 rounded-lg text-lg inline-flex items-center justify-center w-52">
                        View Demo
                    </a>
                </div>
            </div>
        </section>

        <section id="features" class="py-20">
            <div class="container mx-auto px-6">
                <div class="text-center mb-16 reveal-on-scroll">
                    <h3 class="text-4xl font-bold text-white">Everything You Need to Run a Tournament <span class="text-[color:var(--primary)]">Like a Pro</span></h3>
                </div>
                <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-8">
                    
                    <div class="feature-card rounded-lg reveal-on-scroll group">
                        <img src="https://cdn.dribbble.com/userupload/36923319/file/original-98c873ba3b0abc6755e9525c9410b014.png?format=webp&resize=400x300&vertical=center" alt="Tournament Creation" class="w-full h-40 object-cover transition-transform duration-300 group-hover:scale-105">
                        <div class="p-6">
                            <div class="flex items-start gap-4">
                                <i class="fas fa-tasks text-3xl mt-1" style="color:var(--primary);"></i>
                                <div>
                                    <h4 class="font-bold text-xl text-white">Tournament Creation</h4>
                                    <p class="text-gray-400 mt-1 text-sm">Set up tournaments in minutes with custom rules, formats, and registration types.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="feature-card rounded-lg reveal-on-scroll group" style="transition-delay: 100ms;">
                        <img src="https://cdn.dribbble.com/userupload/36923319/file/original-98c873ba3b0abc6755e9525c9410b014.png?format=webp&resize=400x300&vertical=center" alt="Team & Player Management" class="w-full h-40 object-cover transition-transform duration-300 group-hover:scale-105">
                        <div class="p-6">
                            <div class="flex items-start gap-4">
                                <i class="fas fa-users-cog text-3xl mt-1" style="color:var(--primary);"></i>
                                <div>
                                    <h4 class="font-bold text-xl text-white">Team & Player Management</h4>
                                    <p class="text-gray-400 mt-1 text-sm">Track teams, players, and standings automatically in one centralized dashboard.</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="feature-card rounded-lg reveal-on-scroll group" style="transition-delay: 200ms;">
                        <img src="https://cdn.dribbble.com/userupload/36923319/file/original-98c873ba3b0abc6755e9525c9410b014.png?format=webp&resize=400x300&vertical=center" alt="Live Scoreboard" class="w-full h-40 object-cover transition-transform duration-300 group-hover:scale-105">
                        <div class="p-6">
                            <div class="flex items-start gap-4">
                                <i class="fas fa-clipboard-list text-3xl mt-1" style="color:var(--primary);"></i>
                                <div>
                                    <h4 class="font-bold text-xl text-white">Live Scoreboard</h4>
                                    <p class="text-gray-400 mt-1 text-sm">Display real-time match updates, results, and dynamic leaderboards for viewers.</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="feature-card rounded-lg reveal-on-scroll group" style="transition-delay: 300ms;">
                        <img src="https://cdn.dribbble.com/userupload/36923319/file/original-98c873ba3b0abc6755e9525c9410b014.png?format=webp&resize=400x300&vertical=center" alt="Automated Scheduling" class="w-full h-40 object-cover transition-transform duration-300 group-hover:scale-105">
                        <div class="p-6">
                            <div class="flex items-start gap-4">
                                <i class="fas fa-calendar-alt text-3xl mt-1" style="color:var(--primary);"></i>
                                <div>
                                    <h4 class="font-bold text-xl text-white">Automated Scheduling</h4>
                                    <p class="text-gray-400 mt-1 text-sm">Generate match fixtures and tournament brackets effortlessly, saving you hours.</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="feature-card rounded-lg reveal-on-scroll group" style="transition-delay: 400ms;">
                        <img src="https://cdn.dribbble.com/userupload/36923319/file/original-98c873ba3b0abc6755e9525c9410b014.png?format=webp&resize=400x300&vertical=center" alt="Communication Hub" class="w-full h-40 object-cover transition-transform duration-300 group-hover:scale-105">
                        <div class="p-6">
                            <div class="flex items-start gap-4">
                                <i class="fas fa-comments text-3xl mt-1" style="color:var(--primary);"></i>
                                <div>
                                    <h4 class="font-bold text-xl text-white">Communication Hub</h4>
                                    <p class="text-gray-400 mt-1 text-sm">Use built-in chat and announcements to keep teams and admins informed.</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="feature-card rounded-lg reveal-on-scroll group" style="transition-delay: 500ms;">
                        <img src="https://cdn.dribbble.com/userupload/36923319/file/original-98c873ba3b0abc6755e9525c9410b014.png?format=webp&resize=400x300&vertical=center" alt="Secure Admin Controls" class="w-full h-40 object-cover transition-transform duration-300 group-hover:scale-105">
                        <div class="p-6">
                            <div class="flex items-start gap-4">
                                <i class="fas fa-user-shield text-3xl mt-1" style="color:var(--primary);"></i>
                                <div>
                                    <h4 class="font-bold text-xl text-white">Secure Admin Controls</h4>
                                    <p class="text-gray-400 mt-1 text-sm">Manage access levels, user permissions, and generate reports securely.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section id="about-esportadmin" class="py-20 bg-black bg-opacity-20">
            <div class="container mx-auto px-6 text-center reveal-on-scroll">
                <h2 class="text-4xl font-bold text-white mb-4">About <span class="text-[color:var(--primary)]">EsportAdmin</span></h2>
                <div class="max-w-3xl mx-auto text-lg text-gray-300 space-y-4 leading-relaxed">
                    <p>EsportAdmin by Spotwon is designed to simplify tournament management for gaming communities, colleges, and eSports organizations. From registrations to results everything happens in one place.</p>
                    <p class="font-semibold text-white">Built by gamers, for gamers—so you can focus on the competition, not the chaos.</p>
                </div>
            </div>
        </section>

        <section id="process" class="py-20">
            <div class="container mx-auto px-6">
                <div class="text-center mb-16 reveal-on-scroll">
                    <h3 class="text-4xl font-bold text-white">How It Works in <span class="text-[color:var(--primary)]">3 Simple Steps</span></h3>
                </div>
                <div class="max-w-2xl mx-auto mb-12 px-4">
                    <div id="process-steps-container" class="flex items-start"></div>
                </div>
                <div id="process-cards-container" class="grid grid-cols-1 md:grid-cols-3 gap-8 max-w-5xl mx-auto"></div>
            </div>
        </section>

        <section id="dashboard-preview" class="py-20 bg-black bg-opacity-20">
            <div class="container mx-auto px-6 text-center reveal-on-scroll">
                 <h3 class="text-4xl font-bold text-white">An Intuitive, Powerful Dashboard</h3>
                 <p class="text-gray-400 mt-2 max-w-2xl mx-auto">A sleek, responsive dashboard that keeps every detail at your fingertips.</p>
                 <div class="mt-10 p-1 rounded-xl bg-gradient-to-br from-green-400 to-blue-500 inline-block">
                     <img src="https://img.freepik.com/free-photo/high-angle-gaming-setup-with-computer_23-2149829138.jpg" alt="Dashboard Preview" class="rounded-lg shadow-2xl max-w-4xl w-full">
                 </div>
            </div>
        </section>

        <section id="why-choose-us" class="py-20">
            <div class="container mx-auto px-6">
                <div class="text-center mb-16 reveal-on-scroll">
                    <h3 class="text-4xl font-bold text-white">Why Choose <span class="text-[color:var(--primary)]">EsportAdmin?</span></h3>
                </div>
                 <div class="grid md:grid-cols-2 lg:grid-cols-4 gap-8">
                    <div class="info-card p-8 rounded-lg text-center reveal-on-scroll">
                        <i class="fas fa-mouse-pointer text-5xl mb-4" style="color:var(--secondary);"></i>
                        <h4 class="font-bold text-xl text-white">Easy-to-Use Interface</h4>
                        <p class="text-gray-400 mt-2">An intuitive platform that requires no coding or technical expertise.</p>
                    </div>
                    <div class="info-card p-8 rounded-lg text-center reveal-on-scroll" style="transition-delay: 100ms;">
                        <i class="fas fa-rocket text-5xl mb-4" style="color:var(--secondary);"></i>
                        <h4 class="font-bold text-xl text-white">Fast and Scalable</h4>
                        <p class="text-gray-400 mt-2">Built for both small community tournaments and large-scale eSports events.</p>
                    </div>
                    <div class="info-card p-8 rounded-lg text-center reveal-on-scroll" style="transition-delay: 200ms;">
                        <i class="fas fa-shield-alt text-5xl mb-4" style="color:var(--secondary);"></i>
                        <h4 class="font-bold text-xl text-white">Secure and Reliable</h4>
                        <p class="text-gray-400 mt-2">Backed by Spotwon's robust gaming tech ecosystem for total peace of mind.</p>
                    </div>
                    <div class="info-card p-8 rounded-lg text-center reveal-on-scroll" style="transition-delay: 300ms;">
                        <i class="fas fa-users text-5xl mb-4" style="color:var(--secondary);"></i>
                        <h4 class="font-bold text-xl text-white">Designed for Gamers</h4>
                        <p class="text-gray-400 mt-2">Built by gamers, for gamers. We help you focus on the competition, not the chaos.</p>
                    </div>
                </div>
            </div>
        </section>

        <section id="final-cta" class="py-20 bg-black bg-opacity-20">
             <div class="container mx-auto px-6 text-center reveal-on-scroll">
                 <h2 class="text-5xl font-extrabold text-white">Ready to manage your next tournament <span class="bg-clip-text text-transparent bg-gradient-to-r from-green-400 to-blue-500">like a pro?</span></h2>
                 <p class="mt-4 text-lg text-gray-300 max-w-2xl mx-auto">Start now with EsportAdmin by Spotwon.</p>
                 <div class="mt-8">
                      <a href="organizer-register.php" class="btn-glow inline-block bg-gray-900 text-white font-bold py-4 px-10 rounded-lg text-xl transition-all">
                          <span class="absolute inset-0 bg-gray-900 rounded-lg z-[-1]"></span>
                          <span>Get Started Now</span>
                      </a>
                 </div>
             </div>
        </section>
    </main>
    
    <button id="support-button" onclick="openModal('supportChatModal')" class="bg-green-500 text-black p-4 rounded-full shadow-lg hover:bg-green-400 transition-colors transform hover:scale-110">
        <i class="fas fa-headset text-2xl"></i>
    </button>
        
    <footer class="border-t" style="border-color: var(--border-color);">
        <div class="container mx-auto px-6 py-8 text-center text-gray-400">
             <p class="mb-4">&copy; 2025 Spotwon. All Rights Reserved.</p>
             <div class="flex justify-center gap-x-6 gap-y-2 flex-wrap mb-6">
                <a href="#" class="hover:text-green-400 transition-colors text-sm">About Spotwon</a>
                <a href="#" class="hover:text-green-400 transition-colors text-sm">Contact & Support</a>
                <a href="#" class="hover:text-green-400 transition-colors text-sm">Privacy Policy</a>
                <a href="#" class="hover:text-green-400 transition-colors text-sm">Terms of Service</a>
             </div>
              <div class="flex justify-center gap-6">
                   <a href="#" class="text-2xl hover:text-green-400 transition-transform hover:scale-125"><i class="fab fa-discord"></i></a>
                   <a href="#" class="text-2xl hover:text-green-400 transition-transform hover:scale-125"><i class="fab fa-twitter"></i></a>
                   <a href="#" class="text-2xl hover:text-green-400 transition-transform hover:scale-125"><i class="fab fa-linkedin"></i></a>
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
                <h5 class="text-xl font-semibold text-white">Choose Login Type</h5>
                <button class="close-modal-btn text-gray-400 hover:text-white text-3xl" data-target="loginChoiceModal">&times;</button>
            </div>
            <div class="p-6 text-center space-y-4">
                <button id="openPlayerLoginBtn" class="w-full bg-green-500 text-black font-bold py-3 rounded-lg text-lg hover:bg-green-400 transition-colors">Player Login</button>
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
                    <button type="submit" class="w-full mt-6 px-4 py-3 bg-green-500 text-black font-semibold rounded-lg hover:bg-green-400 transition-colors">Login</button>
                    <p class="text-center text-sm text-gray-400 mt-4">Don't have an Account? <a href="player-register.php" class="text-green-400 hover:underline">Register</a></p>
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
                    <button type="submit" class="w-full mt-6 px-4 py-3 bg-green-500 text-black font-semibold rounded-lg hover:bg-green-400 transition-colors">Login</button>
                    <p class="text-center text-sm text-gray-400 mt-4">Don't have a Club Account? <a href="organizer-register.php" class="text-green-400 hover:underline">Register</a></p>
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
                        <button type="submit" class="bg-green-500 text-black font-semibold py-2 px-5 rounded-lg hover:bg-green-400 transition-colors">
                            <i class="fas fa-paper-plane mr-1"></i> Send
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const titleText = "Manage. Organize. <br>Dominate the Game.";
        const titleElement = document.getElementById('hero-title');
        
        if (titleElement) {
            titleElement.innerHTML = ''; 
            let charDelay = 0;
            const lines = titleText.split('<br>');
            lines.forEach((line, index) => {
                line.split('').forEach(char => {
                    const span = document.createElement('span');
                    span.textContent = char === ' ' ? '\u00A0' : char;
                    span.style.animationDelay = `${charDelay * 0.05}s`;
                    titleElement.appendChild(span);
                    charDelay++;
                });
                if (index < lines.length - 1) {
                    titleElement.appendChild(document.createElement('br'));
                }
            });
        }
        
        // --- NEW: Hero Section Enhancements ---
        const heroSection = document.querySelector('.hero-bg');
        const heroContent = document.getElementById('hero-content');
        if (heroSection && heroContent) {
            heroSection.addEventListener('mousemove', (e) => {
                const { clientX, clientY } = e;
                const { offsetWidth, offsetHeight } = heroSection;
                const xPos = (clientX / offsetWidth - 0.5) * 2;
                const yPos = (clientY / offsetHeight - 0.5) * 2;
                heroContent.style.transform = `translate(${xPos * 10}px, ${yPos * 8}px)`;
            });
        }
        const particleContainer = document.getElementById('hero-particles');
        if (particleContainer) {
            for (let i = 0; i < 20; i++) {
                let span = document.createElement('span');
                const size = Math.random() * 8 + 2;
                span.style.width = `${size}px`; span.style.height = `${size}px`;
                span.style.left = `${Math.random() * 100}%`;
                span.style.animationDuration = `${Math.random() * 10 + 10}s`;
                span.style.animationDelay = `${Math.random() * 5}s`;
                particleContainer.appendChild(span);
            }
        }

        const stepsData = [
            { icon: 'fa-plus-circle', title: "Create Tournament", description: "Customize your event format, entry rules, prize pools, and registration details in just a few clicks." },
            { icon: 'fa-cogs', title: "Manage Dashboard", description: "Oversee teams, generate schedules, and update results with a powerful and intuitive admin dashboard." },
            { icon: 'fa-chart-line', title: "Track & Analyze", description: "Monitor real-time scores, view player statistics, and display live leaderboards for your audience." }
        ];
        
        const stepsContainer = document.getElementById('process-steps-container');
        const cardsContainer = document.getElementById('process-cards-container');
        const processSection = document.getElementById('process');
        
        let allSteps, allLines, allCards;
        let animationTimeout = null;

        stepsContainer.innerHTML = '';
        cardsContainer.innerHTML = '';
        stepsData.forEach((step, index) => {
            stepsContainer.innerHTML += `
                <div class="process-step flex-shrink-0 text-center relative w-16">
                    <div class="process-step-circle w-16 h-16 rounded-full flex items-center justify-center relative z-10">
                        <i class="fas ${step.icon} text-3xl"></i>
                    </div>
                </div>
                ${index < stepsData.length - 1 ? `
                <div class="process-line flex-grow h-1 bg-gray-700 mt-8 relative">
                    <div class="process-line-progress absolute h-full top-0 left-0"></div>
                </div>` : ''}
            `;
            cardsContainer.innerHTML += `
                <div class="process-card text-center">
                    <div class="process-card-content p-6 rounded-xl h-full">
                        <h3 class="font-bold text-xl mb-3 text-white">${step.title}</h3>
                        <p class="text-gray-400 text-sm">${step.description}</p>
                    </div>
                </div>
            `;
        });
        
        allSteps = stepsContainer.querySelectorAll('.process-step');
        allLines = stepsContainer.querySelectorAll('.process-line-progress');
        allCards = cardsContainer.querySelectorAll('.process-card');

        const runAnimationSequence = () => {
            allSteps.forEach(s => s.classList.remove('active'));
            allLines.forEach(l => l.classList.remove('active'));
            allCards.forEach(c => c.classList.remove('active'));
            clearTimeout(animationTimeout);
            setTimeout(() => { allSteps[0].classList.add('active'); allCards[0].classList.add('active'); }, 100);
            setTimeout(() => { allLines[0].classList.add('active'); }, 1100);
            setTimeout(() => { allSteps[1].classList.add('active'); allCards[1].classList.add('active'); }, 2100);
            setTimeout(() => { allLines[1].classList.add('active'); }, 3100);
            setTimeout(() => { allSteps[2].classList.add('active'); allCards[2].classList.add('active'); }, 4100);
            animationTimeout = setTimeout(runAnimationSequence, 6000);
        };

        const stopAnimation = () => { clearTimeout(animationTimeout); animationTimeout = null; };
        
        const observer = new IntersectionObserver(([entry]) => {
            if (entry.isIntersecting) { if (!animationTimeout) runAnimationSequence(); } 
            else { stopAnimation(); }
        }, { threshold: 0.4 });
        
        if (processSection) { observer.observe(processSection); }

        const scrollObserver = new IntersectionObserver((entries) => {
            entries.forEach(entry => { if (entry.isIntersecting) { entry.target.classList.add('revealed'); } });
        }, { threshold: 0.1 });
        document.querySelectorAll('.reveal-on-scroll').forEach(el => { scrollObserver.observe(el); });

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
        const closeAllModals = () => { getAllModals().forEach(modal => modal && modal.classList.add('hidden')); };
        allCloseButtons.forEach(button => {
            button.addEventListener('click', () => {
                const targetId = button.getAttribute('data-target');
                document.getElementById(targetId)?.classList.add('hidden');
            });
        });
        window.addEventListener('click', (event) => {
            getAllModals().forEach(modal => { if (event.target === modal) { closeAllModals(); } });
        });
        openLoginChoiceModalBtn.addEventListener('click', (e) => { e.preventDefault(); openModal('loginChoiceModal'); });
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
                    closeAllModals();
                    showSuccessPopup(data.message || 'Your message has been sent!');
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
    });
</script>
</body>
</html>