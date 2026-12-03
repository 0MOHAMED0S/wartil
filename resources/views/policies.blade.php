<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Privacy Policy | Wartil</title>

    <script src="https://cdn.tailwindcss.com"></script>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        @import url('https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');

        :root {
            --primary-dark: #2d8a74;
            --primary-medium: #4fb299;
            --primary-light: #f0f9f7;
            --gold-main: #d4a753;
            --gold-light: #fdf5e6;

            --bg-body: #fcfcfc;
            --text-main: #1e4d42;
            --text-muted: #6a8d85;
        }

        html, body {
            font-family: 'Plus Jakarta Sans', 'Cairo', sans-serif;
            background-color: var(--bg-body);
            color: var(--text-main);
            overflow-x: hidden !important;
            scroll-behavior: smooth;
        }

        /* =========================================
           NAVBAR
           ========================================= */
        .navbar {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(15px);
            padding: 12px 0;
            border-bottom: 1px solid rgba(0, 0, 0, 0.04);
            position: fixed;
            top: 0;
            width: 100%;
            z-index: 1030;
        }

        .navbar-brand img {
            height: 50px;
        }

        .back-link {
            text-decoration: none;
            color: var(--primary-dark);
            font-weight: 700;
            transition: 0.3s;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .back-link:hover {
            color: var(--gold-main);
            transform: translateX(-5px);
        }

        /* =========================================
           MAIN CONTENT CUSTOM STYLES
           ========================================= */
        main {
            padding-top: 120px;
        }

        .policy-card {
            scroll-margin-top: 105px;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .policy-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.05), 0 8px 10px -6px rgba(0, 0, 0, 0.01);
        }

        .toc-link {
            display: flex;
            align-items: baseline;
            gap: 8px;
            padding: 6px 10px;
            border-radius: 8px;
            color: #4b5563;
            text-decoration: none;
            font-size: 0.875rem;
            line-height: 1.4;
            transition: background-color 0.2s ease, color 0.2s ease;
        }

        .toc-link:hover {
            background-color: var(--primary-light);
            color: var(--primary-dark);
        }

        /* =========================================
           FOOTER
           ========================================= */
        footer {
            background-color: #0f2922;
            color: #ecf0f1;
            padding: 80px 0 30px;
            font-size: 0.95rem;
            text-align: left;
            margin-top: 60px;
        }

        .footer-logo {
            height: 70px;
            margin-bottom: 25px;
        }

        .footer-desc {
            color: #bdc3c7;
            margin-bottom: 30px;
            line-height: 1.8;
            max-width: 90%;
        }

        .footer-title {
            color: var(--gold-main);
            font-weight: 700;
            margin-bottom: 25px;
            font-size: 1.1rem;
            position: relative;
            padding-bottom: 10px;
        }

        .footer-title::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 40px;
            height: 3px;
            background: var(--gold-main);
            border-radius: 2px;
        }

        .footer-links {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .footer-links li {
            margin-bottom: 12px;
        }

        .footer-links a {
            text-decoration: none;
            color: #d1d5db;
            transition: all 0.3s;
            display: flex;
            align-items: center;
        }

        .footer-links a:hover {
            color: var(--gold-main);
            transform: translateX(5px);
        }

        .footer-links a i {
            font-size: 12px;
            margin-right: 8px;
            color: var(--gold-main);
        }

        .social-icons a {
            width: 40px;
            height: 40px;
            background: rgba(255, 255, 255, 0.1);
            color: white;
            display: inline-flex;
            justify-content: center;
            align-items: center;
            border-radius: 50%;
            margin-right: 10px;
            transition: 0.3s;
            font-size: 1.1rem;
            text-decoration: none;
        }

        .social-icons a:hover {
            background: var(--gold-main);
            transform: translateY(-3px);
        }

        .copyright {
            margin-top: 60px;
            padding-top: 25px;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            color: #9ca3af;
            font-size: 0.9rem;
        }
    </style>
</head>
<body>

    <nav class="navbar fixed-top">
        <div class="container">
            <a class="navbar-brand" href="{{ route('welcome') }}">
                <img src="{{ asset('images/mainlogo.png') }}" alt="Wartil">
            </a>
            <a href="{{ route('welcome') }}" class="back-link">
                <i class="fa-solid fa-arrow-left"></i> Back to Home
            </a>
        </div>
    </nav>

    <main class="container mx-auto px-4 lg:py-12">

        <header class="text-center mb-12 space-y-4">
            <span class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full text-sm font-bold" style="background-color: var(--primary-light); color: var(--primary-dark);">
                <i class="fa-solid fa-shield-halved"></i> Wartil
            </span>
            <h1 class="text-4xl lg:text-5xl font-extrabold tracking-tight" style="color: var(--primary-dark)">Privacy Policy</h1>
            <div class="flex flex-wrap items-center justify-center gap-3 pt-2 text-sm font-semibold">
                <span class="px-4 py-1.5 rounded-xl bg-white border border-gray-200 text-gray-700 shadow-2xs">
                    Version: 1.0
                </span>
                <span class="px-4 py-1.5 rounded-xl border text-amber-900 shadow-2xs" style="background-color: var(--gold-light); border-color: rgba(212, 167, 83, 0.35);">
                    Effective Date: December 3, 2026
                </span>
            </div>
        </header>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10">

            <div class="lg:col-span-8 space-y-6">

                {{-- 1. Introduction and Scope --}}
                <section id="section-1" class="policy-card bg-white p-6 lg:p-8 rounded-2xl border border-gray-100 shadow-sm">
                    <h2 class="text-xl lg:text-2xl font-bold text-gray-900 mb-5 flex items-center border-b border-gray-100 pb-4">
                        <span class="p-2.5 rounded-xl mr-3.5 shrink-0" style="background-color: var(--primary-light); color: var(--primary-dark);">
                            <i class="fa-solid fa-book-open text-lg"></i>
                        </span>
                        1. Introduction and Scope
                    </h2>
                    <div class="text-gray-600 leading-relaxed space-y-3.5 text-base">
                        <p>Wartil is committed to protecting the privacy and confidentiality of its users' personal information and processing such information responsibly and transparently in accordance with applicable laws and regulations.</p>
                        <p>Wartil is an online educational platform dedicated to Quran learning, foundational reading instruction, guided recitation, memorization, revision, Tajweed, Qira'at, and advanced Quran recitation instruction through live, one-to-one educational sessions connecting students with teachers using audio and video communication technologies.</p>
                        <p>This Privacy Policy applies to the Wartil Student application, the Wartil Teacher application, the official website, and all associated digital systems and services.</p>
                        <p>The terms “Wartil,” “Platform,” “we,” “us,” and “our” refer to the Wartil educational platform and its operators, based in 10th of Ramadan City, Arab Republic of Egypt.</p>
                    </div>
                </section>

                {{-- 2. Information We Collect --}}
                <section id="section-2" class="policy-card bg-white p-6 lg:p-8 rounded-2xl border border-gray-100 shadow-sm">
                    <h2 class="text-xl lg:text-2xl font-bold text-gray-900 mb-5 flex items-center border-b border-gray-100 pb-4">
                        <span class="p-2.5 rounded-xl mr-3.5 shrink-0" style="background-color: var(--primary-light); color: var(--primary-dark);">
                            <i class="fa-solid fa-database text-lg"></i>
                        </span>
                        2. Information We Collect
                    </h2>
                    <div class="text-gray-600 leading-relaxed space-y-5 text-base">
                        <p>Depending on the account type and features used, we collect information necessary to operate the Platform and provide educational services, including the following:</p>

                        <div class="p-4 lg:p-5 rounded-xl bg-gray-50/70 border border-gray-100 space-y-3">
                            <h3 class="text-lg font-bold" style="color: var(--text-main);">A. Account and Contact Information</h3>
                            <ul class="list-disc pl-5 space-y-1.5 marker:text-[var(--primary-dark)]">
                                <li>Name.</li>
                                <li>Email address.</li>
                                <li>Phone number.</li>
                                <li>Authentication information and account identifiers.</li>
                                <li>Profile picture, when provided.</li>
                                <li>Country and preferred language, when provided.</li>
                                <li>Age-related information and parental or legal guardian information, where necessary.</li>
                            </ul>
                        </div>

                        <div class="p-4 lg:p-5 rounded-xl bg-gray-50/70 border border-gray-100 space-y-3">
                            <h3 class="text-lg font-bold" style="color: var(--text-main);">B. Educational Information</h3>
                            <ul class="list-disc pl-5 space-y-1.5 marker:text-[var(--primary-dark)]">
                                <li>Educational programs and learning pathways.</li>
                                <li>Learning, recitation, and memorization levels.</li>
                                <li>Session schedules and attendance records.</li>
                                <li>Educational assessments and feedback.</li>
                                <li>Learning progress and achievement reports.</li>
                                <li>Learning preferences and teacher selections.</li>
                                <li>Educational service usage records.</li>
                            </ul>
                        </div>

                        <div class="p-4 lg:p-5 rounded-xl bg-gray-50/70 border border-gray-100 space-y-3">
                            <h3 class="text-lg font-bold" style="color: var(--text-main);">C. Teacher Information</h3>
                            <ul class="list-disc pl-5 space-y-1.5 marker:text-[var(--primary-dark)]">
                                <li>Educational and professional qualifications.</li>
                                <li>Teaching experience, certifications, and Quran teaching authorizations.</li>
                                <li>Documents and information necessary to verify identity and professional eligibility, where required.</li>
                                <li>Availability and session records.</li>
                                <li>Performance evaluations and professional feedback.</li>
                                <li>Financial earnings.</li>
                                <li>Information necessary to verify and process teacher payouts.</li>
                            </ul>
                        </div>

                        <div class="p-4 lg:p-5 rounded-xl bg-gray-50/70 border border-gray-100 space-y-3">
                            <h3 class="text-lg font-bold" style="color: var(--text-main);">D. Transaction and Financial Information</h3>
                            <ul class="list-disc pl-5 space-y-1.5 marker:text-[var(--primary-dark)]">
                                <li>Purchased packages and services.</li>
                                <li>Payment and transaction records.</li>
                                <li>Invoices and refunds.</li>
                                <li>Account balances and earnings.</li>
                                <li>Information necessary to verify transactions and prevent fraud.</li>
                            </ul>
                            <p class="pt-1">Payments are processed through authorized payment service providers according to the available payment method. Wartil does not retain complete payment card numbers or card security codes.</p>
                        </div>

                        <div class="p-4 lg:p-5 rounded-xl bg-gray-50/70 border border-gray-100 space-y-3">
                            <h3 class="text-lg font-bold" style="color: var(--text-main);">E. Technical Information</h3>
                            <ul class="list-disc pl-5 space-y-1.5 marker:text-[var(--primary-dark)]">
                                <li>Device type, operating system, and application version.</li>
                                <li>Account and device identifiers necessary for service operation.</li>
                                <li>Internet Protocol (IP) addresses.</li>
                                <li>Connection and usage logs, when retained.</li>
                                <li>Push notification tokens.</li>
                                <li>Crash reports and technical diagnostics.</li>
                                <li>Application performance and feature usage information.</li>
                            </ul>
                        </div>

                        <div class="p-4 lg:p-5 rounded-xl bg-gray-50/70 border border-gray-100 space-y-3">
                            <h3 class="text-lg font-bold" style="color: var(--text-main);">F. Communications and User Content</h3>
                            <ul class="list-disc pl-5 space-y-1.5 marker:text-[var(--primary-dark)]">
                                <li>Messages exchanged through available communication features.</li>
                                <li>Customer support requests and complaints.</li>
                                <li>Files, images, and documents voluntarily shared by users.</li>
                                <li>Audio and video information necessary to provide live educational sessions, subject to this Privacy Policy.</li>
                            </ul>
                        </div>
                    </div>
                </section>

                {{-- 3. How We Collect Information --}}
                <section id="section-3" class="policy-card bg-white p-6 lg:p-8 rounded-2xl border border-gray-100 shadow-sm">
                    <h2 class="text-xl lg:text-2xl font-bold text-gray-900 mb-5 flex items-center border-b border-gray-100 pb-4">
                        <span class="p-2.5 rounded-xl mr-3.5 shrink-0" style="background-color: var(--primary-light); color: var(--primary-dark);">
                            <i class="fa-solid fa-clipboard-list text-lg"></i>
                        </span>
                        3. How We Collect Information
                    </h2>
                    <div class="text-gray-600 leading-relaxed space-y-3.5 text-base">
                        <p>Personal information is collected through:</p>
                        <ul class="list-disc pl-5 space-y-2 marker:text-[var(--primary-dark)]">
                            <li>Information provided when users create or update their accounts.</li>
                            <li>Use of educational services and features.</li>
                            <li>Participation in live educational sessions.</li>
                            <li>Financial transactions.</li>
                            <li>Communications with customer support.</li>
                            <li>Technical information collected automatically during application use.</li>
                            <li>Information received from service providers involved in technical operations, payments, and verification.</li>
                        </ul>
                        <p>We limit the collection of personal information to what is necessary for the purposes described in this Privacy Policy.</p>
                    </div>
                </section>

                {{-- 4. How We Use Information --}}
                <section id="section-4" class="policy-card bg-white p-6 lg:p-8 rounded-2xl border border-gray-100 shadow-sm">
                    <h2 class="text-xl lg:text-2xl font-bold text-gray-900 mb-5 flex items-center border-b border-gray-100 pb-4">
                        <span class="p-2.5 rounded-xl mr-3.5 shrink-0" style="background-color: var(--primary-light); color: var(--primary-dark);">
                            <i class="fa-solid fa-gears text-lg"></i>
                        </span>
                        4. How We Use Information
                    </h2>
                    <div class="text-gray-600 leading-relaxed space-y-3.5 text-base">
                        <p>Wartil processes personal information to:</p>
                        <ul class="list-disc pl-5 space-y-2 marker:text-[var(--primary-dark)]">
                            <li>Create, verify, and manage user accounts.</li>
                            <li>Provide educational services and personalize the learning experience.</li>
                            <li>Connect students with suitable teachers.</li>
                            <li>Schedule, manage, and deliver live educational sessions.</li>
                            <li>Monitor educational performance and progress.</li>
                            <li>Evaluate the quality of educational services.</li>
                            <li>Manage packages, payments, and teacher earnings.</li>
                            <li>Deliver session reminders and service notifications.</li>
                            <li>Provide customer support and resolve complaints.</li>
                            <li>Improve service quality and technical performance.</li>
                            <li>Protect users and prevent fraud and misuse.</li>
                            <li>Identify and resolve technical and security issues.</li>
                            <li>Comply with legal and regulatory obligations.</li>
                            <li>Send marketing communications where the required consent has been obtained, with an option to unsubscribe.</li>
                        </ul>
                        <p>We do not process personal information for incompatible purposes without providing appropriate notice and obtaining the necessary consent.</p>
                    </div>
                </section>

                {{-- 5. Camera, Microphone, and Live Sessions --}}
                <section id="section-5" class="policy-card bg-white p-6 lg:p-8 rounded-2xl border border-gray-100 shadow-sm">
                    <h2 class="text-xl lg:text-2xl font-bold text-gray-900 mb-5 flex items-center border-b border-gray-100 pb-4">
                        <span class="p-2.5 rounded-xl mr-3.5 shrink-0" style="background-color: var(--primary-light); color: var(--primary-dark);">
                            <i class="fa-solid fa-video text-lg"></i>
                        </span>
                        5. Camera, Microphone, and Live Sessions
                    </h2>
                    <div class="text-gray-600 leading-relaxed space-y-3.5 text-base">
                        <p>Wartil uses the device camera and microphone to enable live audio and video communication between students and teachers during educational sessions.</p>
                        <p>User permission is requested before accessing the camera or microphone. Users may manage or revoke these permissions through their device settings.</p>
                        <p>Audio and video are processed and transmitted through the technical infrastructure supporting live communications.</p>
                        <p>Live sessions are not recorded, and their audio or video content is not stored, without the participants' knowledge and the necessary consent.</p>
                        <p>Where a session recording feature is available, the purpose of the recording, retention period, and authorized recipients are clearly communicated. The necessary explicit consent is obtained before recording begins, and a clear recording indicator is displayed throughout the recording.</p>
                        <p>Where children participate, parental or legal guardian consent is obtained when required.</p>
                        <p>Students and teachers must not record, distribute, publish, or share session content with third parties without obtaining the necessary permissions.</p>
                    </div>
                </section>

                {{-- 6. Device Permissions --}}
                <section id="section-6" class="policy-card bg-white p-6 lg:p-8 rounded-2xl border border-gray-100 shadow-sm">
                    <h2 class="text-xl lg:text-2xl font-bold text-gray-900 mb-5 flex items-center border-b border-gray-100 pb-4">
                        <span class="p-2.5 rounded-xl mr-3.5 shrink-0" style="background-color: var(--primary-light); color: var(--primary-dark);">
                            <i class="fa-solid fa-mobile-screen-button text-lg"></i>
                        </span>
                        6. Device Permissions
                    </h2>
                    <div class="text-gray-600 leading-relaxed space-y-3.5 text-base">
                        <p>Depending on the features used, Wartil may request access to:</p>
                        <ul class="list-disc pl-5 space-y-2 marker:text-[var(--primary-dark)]">
                            <li><strong>Camera:</strong> To enable video participation in educational sessions.</li>
                            <li><strong>Microphone:</strong> To enable Quran recitation and voice communication.</li>
                            <li><strong>Photos and files:</strong> To upload profile pictures, educational materials, or documents selected by the user.</li>
                            <li><strong>Notifications:</strong> To deliver session reminders and account-related or service-related updates.</li>
                        </ul>
                        <p>Permissions are requested only when necessary and may be managed or revoked through device settings.</p>
                        <p>Disabling a permission may limit the associated feature without affecting unrelated functionality.</p>
                    </div>
                </section>

                {{-- 7. Information Sharing and Third-Party Services --}}
                <section id="section-7" class="policy-card bg-white p-6 lg:p-8 rounded-2xl border border-gray-100 shadow-sm">
                    <h2 class="text-xl lg:text-2xl font-bold text-gray-900 mb-5 flex items-center border-b border-gray-100 pb-4">
                        <span class="p-2.5 rounded-xl mr-3.5 shrink-0" style="background-color: var(--primary-light); color: var(--primary-dark);">
                            <i class="fa-solid fa-share-nodes text-lg"></i>
                        </span>
                        7. Information Sharing and Third-Party Services
                    </h2>
                    <div class="text-gray-600 leading-relaxed space-y-3.5 text-base">
                        <p>We may share the minimum personal information necessary with:</p>
                        <ul class="list-disc pl-5 space-y-2 marker:text-[var(--primary-dark)]">
                            <li>Students and teachers involved in delivering educational services.</li>
                            <li>Hosting, storage, and infrastructure providers.</li>
                            <li>Audio and video communication providers.</li>
                            <li>Notification and technical service providers.</li>
                            <li>Payment processing and financial service providers.</li>
                            <li>Customer support, security, and diagnostic service providers.</li>
                            <li>Competent authorities where disclosure is legally required.</li>
                        </ul>
                        <p>Students and teachers are granted access only to information necessary for the educational process.</p>
                        <p>We require third parties processing personal information on our behalf to provide a level of data protection equivalent to that established by this Privacy Policy, applicable app marketplace requirements, and relevant laws.</p>
                        <p>We do not sell or rent personal information, share it with data brokers, or disclose it for cross-app or cross-website targeted advertising.</p>
                        <p>Personal information will not be shared with external artificial intelligence services without clear disclosure and the necessary explicit consent.</p>
                    </div>
                </section>

                {{-- 8. Children's Privacy --}}
                <section id="section-8" class="policy-card bg-white p-6 lg:p-8 rounded-2xl border border-gray-100 shadow-sm">
                    <h2 class="text-xl lg:text-2xl font-bold text-gray-900 mb-5 flex items-center border-b border-gray-100 pb-4">
                        <span class="p-2.5 rounded-xl mr-3.5 shrink-0" style="background-color: var(--primary-light); color: var(--primary-dark);">
                            <i class="fa-solid fa-child-reaching text-lg"></i>
                        </span>
                        8. Children's Privacy
                    </h2>
                    <div class="text-gray-600 leading-relaxed space-y-3.5 text-base">
                        <p>Wartil recognizes the educational nature of its services and the potential participation of children and minors. We place particular importance on protecting their privacy and safety.</p>
                        <p>Where applicable laws require parental consent for processing a child's personal information, consent must be obtained from a parent or legal guardian before collecting or processing that information.</p>
                        <p>We limit the collection of children's personal information to what is necessary to deliver educational services and protect their safety.</p>
                        <p>Children's information is not used for behavioral advertising or tracking-based targeted marketing.</p>
                        <p>Following appropriate verification, parents and legal guardians may:</p>
                        <ul class="list-disc pl-5 space-y-2 marker:text-[var(--primary-dark)]">
                            <li>Access their child's personal information.</li>
                            <li>Request correction or updating of information.</li>
                            <li>Request account and personal data deletion.</li>
                            <li>Withdraw consent to data processing.</li>
                            <li>Request that processing be discontinued in accordance with applicable laws.</li>
                            <li>Report inappropriate conduct or violations of their child's privacy.</li>
                        </ul>
                        <p>Wartil is committed to implementing appropriate safeguards against inappropriate communication and misuse and providing mechanisms for reporting and addressing misconduct.</p>
                        <p>If we become aware that a child's personal information has been collected without the necessary legal consent, we take appropriate corrective action and delete the information where required.</p>
                    </div>
                </section>

                {{-- 9. Data Security --}}
                <section id="section-9" class="policy-card bg-white p-6 lg:p-8 rounded-2xl border border-gray-100 shadow-sm">
                    <h2 class="text-xl lg:text-2xl font-bold text-gray-900 mb-5 flex items-center border-b border-gray-100 pb-4">
                        <span class="p-2.5 rounded-xl mr-3.5 shrink-0" style="background-color: var(--primary-light); color: var(--primary-dark);">
                            <i class="fa-solid fa-lock text-lg"></i>
                        </span>
                        9. Data Security
                    </h2>
                    <div class="text-gray-600 leading-relaxed space-y-3.5 text-base">
                        <p>We implement appropriate technical and organizational measures to protect personal information against unauthorized access, loss, alteration, disclosure, or misuse.</p>
                        <p>Depending on the nature of the information and systems used, security measures include:</p>
                        <ul class="list-disc pl-5 space-y-2 marker:text-[var(--primary-dark)]">
                            <li>Secure communications and data transmission.</li>
                            <li>Access control management.</li>
                            <li>Account and authentication protection.</li>
                            <li>Protection of systems and databases.</li>
                            <li>Monitoring for unauthorized or suspicious activities.</li>
                            <li>Security incident response procedures.</li>
                        </ul>
                        <p>Access to personal information is restricted to authorized individuals and entities who require it to perform their responsibilities.</p>
                        <p>Although we take appropriate security measures, no electronic system can guarantee absolute security.</p>
                        <p>In the event of a security incident involving personal information, we take appropriate corrective action and notify affected users and competent authorities where legally required.</p>
                    </div>
                </section>

                {{-- 10. Data Retention --}}
                <section id="section-10" class="policy-card bg-white p-6 lg:p-8 rounded-2xl border border-gray-100 shadow-sm">
                    <h2 class="text-xl lg:text-2xl font-bold text-gray-900 mb-5 flex items-center border-b border-gray-100 pb-4">
                        <span class="p-2.5 rounded-xl mr-3.5 shrink-0" style="background-color: var(--primary-light); color: var(--primary-dark);">
                            <i class="fa-solid fa-clock-rotate-left text-lg"></i>
                        </span>
                        10. Data Retention
                    </h2>
                    <div class="text-gray-600 leading-relaxed space-y-3.5 text-base">
                        <p>We retain personal information only for as long as necessary to fulfill the purposes for which it was collected, subject to applicable legal and contractual obligations.</p>
                        <ul class="list-disc pl-5 space-y-2 marker:text-[var(--primary-dark)]">
                            <li><strong>Account and educational information:</strong> For the duration of service provision and until applicable deletion procedures are completed.</li>
                            <li><strong>Financial information:</strong> For the period required by accounting, tax, and legal obligations.</li>
                            <li><strong>Security and diagnostic logs:</strong> For the period necessary for security, investigations, and performance improvement, according to the approved retention schedule.</li>
                            <li><strong>Backups:</strong> According to the applicable backup retention and deletion schedule, with restricted access.</li>
                            <li><strong>Audio and video recordings, if available:</strong> For the retention period disclosed to users before recording consent is obtained.</li>
                        </ul>
                        <p>Information is deleted or irreversibly anonymized when it is no longer required, unless retention is legally necessary.</p>
                    </div>
                </section>

                {{-- 11. Account and Personal Data Deletion --}}
                <section id="section-11" class="policy-card bg-white p-6 lg:p-8 rounded-2xl border border-gray-100 shadow-sm">
                    <h2 class="text-xl lg:text-2xl font-bold text-gray-900 mb-5 flex items-center border-b border-gray-100 pb-4">
                        <span class="p-2.5 rounded-xl mr-3.5 shrink-0" style="background-color: var(--primary-light); color: var(--primary-dark);">
                            <i class="fa-solid fa-user-xmark text-lg"></i>
                        </span>
                        11. Account and Personal Data Deletion
                    </h2>
                    <div class="text-gray-600 leading-relaxed space-y-3.5 text-base">
                        <p>Users may initiate the deletion of their account and associated personal information directly within the Wartil application by accessing the account and privacy settings and selecting the account deletion option.</p>
                        <p>Account and personal data deletion requests may also be submitted through our official email address:</p>
                        <p>
                            <a href="mailto:info@wartil.com" class="inline-flex items-center gap-2 font-bold px-4 py-2 rounded-xl border transition" style="background-color: var(--primary-light); color: var(--primary-dark); border-color: rgba(45, 138, 116, 0.2);">
                                <i class="fa-solid fa-envelope"></i> info@wartil.com
                            </a>
                        </p>
                        <p>We may verify the identity of the requester to prevent unauthorized account deletion.</p>
                        <p>Account deletion and associated personal data removal will be completed within the timeframe communicated to the user when submitting the request, subject to applicable legal requirements.</p>
                        <p>Certain information may be retained where necessary to comply with legal or financial obligations, resolve an ongoing dispute, or prevent fraud, as permitted by applicable law. Access to and use of such retained information will be restricted.</p>
                        <p>Uninstalling the application or signing out does not automatically delete a user account.</p>
                        <p>Users with active auto-renewing subscriptions managed by an app marketplace may need to cancel those subscriptions separately through the marketplace's subscription settings.</p>
                    </div>
                </section>

                {{-- 12. User Rights and Privacy Choices --}}
                <section id="section-12" class="policy-card bg-white p-6 lg:p-8 rounded-2xl border border-gray-100 shadow-sm">
                    <h2 class="text-xl lg:text-2xl font-bold text-gray-900 mb-5 flex items-center border-b border-gray-100 pb-4">
                        <span class="p-2.5 rounded-xl mr-3.5 shrink-0" style="background-color: var(--primary-light); color: var(--primary-dark);">
                            <i class="fa-solid fa-user-shield text-lg"></i>
                        </span>
                        12. User Rights and Privacy Choices
                    </h2>
                    <div class="text-gray-600 leading-relaxed space-y-3.5 text-base">
                        <p>Subject to applicable laws, users may have the right to:</p>
                        <ul class="list-disc pl-5 space-y-2 marker:text-[var(--primary-dark)]">
                            <li>Access their personal information.</li>
                            <li>Correct or update inaccurate information.</li>
                            <li>Request account and personal data deletion.</li>
                            <li>Withdraw consent where processing is based on consent.</li>
                            <li>Restrict or object to certain processing activities.</li>
                            <li>Request a copy or transfer of their information, where applicable.</li>
                            <li>Manage device permissions and notifications.</li>
                            <li>Unsubscribe from marketing communications.</li>
                            <li>Submit a complaint to the competent data protection authority.</li>
                        </ul>
                        <p>Users may exercise these rights through available in-app features or by contacting us through our official email address.</p>
                        <p>Withdrawal of consent does not affect the lawfulness of processing carried out before such withdrawal.</p>
                    </div>
                </section>

                {{-- 13. Legal Basis for Processing --}}
                <section id="section-13" class="policy-card bg-white p-6 lg:p-8 rounded-2xl border border-gray-100 shadow-sm">
                    <h2 class="text-xl lg:text-2xl font-bold text-gray-900 mb-5 flex items-center border-b border-gray-100 pb-4">
                        <span class="p-2.5 rounded-xl mr-3.5 shrink-0" style="background-color: var(--primary-light); color: var(--primary-dark);">
                            <i class="fa-solid fa-scale-balanced text-lg"></i>
                        </span>
                        13. Legal Basis for Processing
                    </h2>
                    <div class="text-gray-600 leading-relaxed space-y-3.5 text-base">
                        <p>Depending on the nature of the processing and applicable law, we process personal information on the basis of:</p>
                        <ul class="list-disc pl-5 space-y-2 marker:text-[var(--primary-dark)]">
                            <li>Contractual necessity to provide the requested services.</li>
                            <li>Consent from the user, parent, or legal guardian, where applicable.</li>
                            <li>Compliance with legal and regulatory obligations.</li>
                            <li>Legitimate interests that do not override users' rights and freedoms.</li>
                        </ul>
                        <p>Due to the Quranic and educational nature of the Platform, certain information or educational activities may directly or indirectly reveal information concerning a user's religious beliefs.</p>
                        <p>Where such information is subject to special legal protection, we apply the additional safeguards and legal grounds required for its processing, including explicit consent where required.</p>
                    </div>
                </section>

                {{-- 14. International Data Transfers --}}
                <section id="section-14" class="policy-card bg-white p-6 lg:p-8 rounded-2xl border border-gray-100 shadow-sm">
                    <h2 class="text-xl lg:text-2xl font-bold text-gray-900 mb-5 flex items-center border-b border-gray-100 pb-4">
                        <span class="p-2.5 rounded-xl mr-3.5 shrink-0" style="background-color: var(--primary-light); color: var(--primary-dark);">
                            <i class="fa-solid fa-globe text-lg"></i>
                        </span>
                        14. International Data Transfers
                    </h2>
                    <div class="text-gray-600 leading-relaxed space-y-3.5 text-base">
                        <p>Personal information may be processed or stored in countries other than the user's country of residence due to the use of international hosting, communication, and infrastructure services.</p>
                        <p>Where international data transfers occur, we implement the safeguards required by applicable data protection laws.</p>
                    </div>
                </section>

                {{-- 15. Tracking and Advertising --}}
                <section id="section-15" class="policy-card bg-white p-6 lg:p-8 rounded-2xl border border-gray-100 shadow-sm">
                    <h2 class="text-xl lg:text-2xl font-bold text-gray-900 mb-5 flex items-center border-b border-gray-100 pb-4">
                        <span class="p-2.5 rounded-xl mr-3.5 shrink-0" style="background-color: var(--primary-light); color: var(--primary-dark);">
                            <i class="fa-solid fa-eye-slash text-lg"></i>
                        </span>
                        15. Tracking and Advertising
                    </h2>
                    <div class="text-gray-600 leading-relaxed space-y-3.5 text-base">
                        <p>Wartil does not use personal information to track users across applications or websites owned by other companies for targeted advertising or advertising measurement.</p>
                        <p>We do not sell personal information or share it with data brokers.</p>
                        <p>If future features involve tracking, this Privacy Policy will be updated, and the necessary permissions will be obtained before tracking begins, including Apple's App Tracking Transparency authorization where applicable.</p>
                    </div>
                </section>

                {{-- 16. External Services and Cookies --}}
                <section id="section-16" class="policy-card bg-white p-6 lg:p-8 rounded-2xl border border-gray-100 shadow-sm">
                    <h2 class="text-xl lg:text-2xl font-bold text-gray-900 mb-5 flex items-center border-b border-gray-100 pb-4">
                        <span class="p-2.5 rounded-xl mr-3.5 shrink-0" style="background-color: var(--primary-light); color: var(--primary-dark);">
                            <i class="fa-solid fa-cookie-bite text-lg"></i>
                        </span>
                        16. External Services and Cookies
                    </h2>
                    <div class="text-gray-600 leading-relaxed space-y-3.5 text-base">
                        <p>The Platform may contain links to or integrations with external services. Information independently processed by those services is governed by their respective privacy policies.</p>
                        <p>We remain responsible for protecting information shared by us in accordance with this Privacy Policy and applicable laws.</p>
                        <p>Our website may use cookies and similar technologies necessary for website functionality, session management, account security, and performance improvement.</p>
                        <p>Where non-essential technologies require user consent, the necessary consent will be obtained in accordance with applicable laws.</p>
                    </div>
                </section>

                {{-- 17. Changes to This Privacy Policy --}}
                <section id="section-17" class="policy-card bg-white p-6 lg:p-8 rounded-2xl border border-gray-100 shadow-sm">
                    <h2 class="text-xl lg:text-2xl font-bold text-gray-900 mb-5 flex items-center border-b border-gray-100 pb-4">
                        <span class="p-2.5 rounded-xl mr-3.5 shrink-0" style="background-color: var(--primary-light); color: var(--primary-dark);">
                            <i class="fa-solid fa-pen-to-square text-lg"></i>
                        </span>
                        17. Changes to This Privacy Policy
                    </h2>
                    <div class="text-gray-600 leading-relaxed space-y-3.5 text-base">
                        <p>We may update this Privacy Policy to reflect changes in our services or applicable legal and regulatory requirements.</p>
                        <p>Updated versions will be published on our official website and made available within our applications, together with their effective dates.</p>
                        <p>Users will be notified of material changes, and renewed consent will be obtained where required.</p>
                    </div>
                </section>

                {{-- 18. Contact Us --}}
                <section id="section-18" class="policy-card bg-white p-6 lg:p-8 rounded-2xl border border-gray-100 shadow-sm">
                    <h2 class="text-xl lg:text-2xl font-bold text-gray-900 mb-5 flex items-center border-b border-gray-100 pb-4">
                        <span class="p-2.5 rounded-xl mr-3.5 shrink-0" style="background-color: var(--primary-light); color: var(--primary-dark);">
                            <i class="fa-solid fa-headset text-lg"></i>
                        </span>
                        18. Contact Us
                    </h2>
                    <div class="text-gray-600 leading-relaxed space-y-4 text-base">
                        <p>For inquiries regarding this Privacy Policy, the exercise of your data protection rights, or requests to access, correct, or delete personal information or withdraw consent, please contact us through the following official channels:</p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                            <div class="p-4 rounded-xl bg-gray-50 border border-gray-100">
                                <span class="text-xs font-semibold uppercase tracking-wider text-gray-400 block mb-1">Platform</span>
                                <span class="font-bold text-gray-800">Wartil</span>
                            </div>
                            <div class="p-4 rounded-xl bg-gray-50 border border-gray-100">
                                <span class="text-xs font-semibold uppercase tracking-wider text-gray-400 block mb-1">Address</span>
                                <span class="font-bold text-gray-800">10th of Ramadan City, Arab Republic of Egypt.</span>
                            </div>
                            <div class="p-4 rounded-xl bg-gray-50 border border-gray-100">
                                <span class="text-xs font-semibold uppercase tracking-wider text-gray-400 block mb-1">Email</span>
                                <a href="mailto:info@wartil.com" class="font-bold hover:underline" style="color: var(--primary-dark);">info@wartil.com</a>
                            </div>
                            <div class="p-4 rounded-xl bg-gray-50 border border-gray-100">
                                <span class="text-xs font-semibold uppercase tracking-wider text-gray-400 block mb-1">Website</span>
                                <a href="https://www.wartil.com/" target="_blank" rel="noopener noreferrer" class="font-bold hover:underline" style="color: var(--primary-dark);">https://www.wartil.com/</a>
                            </div>
                        </div>
                        <p>We process privacy-related requests and inquiries in accordance with applicable legal requirements, procedures, and timeframes.</p>
                    </div>
                </section>

                <div class="text-center text-sm font-semibold text-gray-500 pt-2">
                    © 2026 Wartil. All rights reserved.
                </div>

            </div>

            <aside class="lg:col-span-4">
                <div class="sticky top-[105px] space-y-6">

                    <div class="bg-white p-6 rounded-2xl border-t-4 shadow-[0_4px_20px_-4px_rgba(0,0,0,0.05)]" style="border-color: var(--primary-dark);">
                        <h3 class="text-lg font-bold text-gray-900 mb-5 border-b border-gray-100 pb-3">Official Contact Details</h3>

                        <div class="space-y-5">
                            <div class="flex items-start">
                                <div class="p-3 rounded-xl mr-3.5 shrink-0" style="background-color: var(--primary-light); color: var(--primary-dark);">
                                    <i class="fa-solid fa-envelope text-lg"></i>
                                </div>
                                <div>
                                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-400 mb-0.5">Email</p>
                                    <a href="mailto:info@wartil.com" class="text-base font-bold hover:underline" style="color: var(--text-main);">info@wartil.com</a>
                                </div>
                            </div>

                            <div class="flex items-start">
                                <div class="p-3 rounded-xl mr-3.5 shrink-0" style="background-color: var(--primary-light); color: var(--primary-dark);">
                                    <i class="fa-solid fa-globe text-lg"></i>
                                </div>
                                <div>
                                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-400 mb-0.5">Website</p>
                                    <a href="https://www.wartil.com/" target="_blank" rel="noopener noreferrer" class="text-base font-bold hover:underline" style="color: var(--text-main);">https://www.wartil.com/</a>
                                </div>
                            </div>

                            <div class="flex items-start">
                                <div class="p-3 rounded-xl mr-3.5 shrink-0" style="background-color: var(--primary-light); color: var(--primary-dark);">
                                    <i class="fa-solid fa-location-dot text-lg"></i>
                                </div>
                                <div>
                                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-400 mb-0.5">Address</p>
                                    <p class="text-base font-bold leading-snug mb-0" style="color: var(--text-main);">10th of Ramadan City, Arab Republic of Egypt.</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white p-6 rounded-2xl border border-gray-100 shadow-[0_4px_20px_-4px_rgba(0,0,0,0.04)] hidden lg:block">
                        <h3 class="text-base font-bold text-gray-900 mb-3 border-b border-gray-100 pb-3">Table of Contents</h3>
                        <nav class="space-y-1 max-h-[340px] overflow-y-auto pr-1" aria-label="Privacy Policy Sections">
                            <a href="#section-1" class="toc-link"><span class="font-bold text-[var(--primary-dark)]">1.</span> Introduction and Scope</a>
                            <a href="#section-2" class="toc-link"><span class="font-bold text-[var(--primary-dark)]">2.</span> Information We Collect</a>
                            <a href="#section-3" class="toc-link"><span class="font-bold text-[var(--primary-dark)]">3.</span> How We Collect Information</a>
                            <a href="#section-4" class="toc-link"><span class="font-bold text-[var(--primary-dark)]">4.</span> How We Use Information</a>
                            <a href="#section-5" class="toc-link"><span class="font-bold text-[var(--primary-dark)]">5.</span> Camera, Microphone, and Live Sessions</a>
                            <a href="#section-6" class="toc-link"><span class="font-bold text-[var(--primary-dark)]">6.</span> Device Permissions</a>
                            <a href="#section-7" class="toc-link"><span class="font-bold text-[var(--primary-dark)]">7.</span> Information Sharing and Third-Party Services</a>
                            <a href="#section-8" class="toc-link"><span class="font-bold text-[var(--primary-dark)]">8.</span> Children's Privacy</a>
                            <a href="#section-9" class="toc-link"><span class="font-bold text-[var(--primary-dark)]">9.</span> Data Security</a>
                            <a href="#section-10" class="toc-link"><span class="font-bold text-[var(--primary-dark)]">10.</span> Data Retention</a>
                            <a href="#section-11" class="toc-link"><span class="font-bold text-[var(--primary-dark)]">11.</span> Account and Personal Data Deletion</a>
                            <a href="#section-12" class="toc-link"><span class="font-bold text-[var(--primary-dark)]">12.</span> User Rights and Privacy Choices</a>
                            <a href="#section-13" class="toc-link"><span class="font-bold text-[var(--primary-dark)]">13.</span> Legal Basis for Processing</a>
                            <a href="#section-14" class="toc-link"><span class="font-bold text-[var(--primary-dark)]">14.</span> International Data Transfers</a>
                            <a href="#section-15" class="toc-link"><span class="font-bold text-[var(--primary-dark)]">15.</span> Tracking and Advertising</a>
                            <a href="#section-16" class="toc-link"><span class="font-bold text-[var(--primary-dark)]">16.</span> External Services and Cookies</a>
                            <a href="#section-17" class="toc-link"><span class="font-bold text-[var(--primary-dark)]">17.</span> Changes to This Privacy Policy</a>
                            <a href="#section-18" class="toc-link"><span class="font-bold text-[var(--primary-dark)]">18.</span> Contact Us</a>
                        </nav>
                    </div>

                </div>
            </aside>

        </div>
    </main>

    <footer>
        <div class="container">
            <div class="row gy-5">
                <div class="col-lg-4 col-md-6">
                    <img src="{{ asset('images/mainlogo.png') }}" alt="Wartil" class="footer-logo">
                    <p class="footer-desc">Wartil is an online educational platform dedicated to Quran learning, guided recitation, memorization, Tajweed, and live one-to-one instruction.</p>
                    <div class="social-icons">
                        <a href="https://www.facebook.com/share/1HZASt1L9h/?mibextid=wwXIfr" target="_blank" rel="noopener noreferrer"><i class="fa-brands fa-facebook-f"></i></a>
                        <a href="https://www.instagram.com/wartil20?igsh=MWxidnk0cjl4YXpwNw==" target="_blank" rel="noopener noreferrer"><i class="fa-brands fa-instagram"></i></a>
                    </div>
                </div>

                <div class="col-lg-3 col-md-6">
                    <h5 class="footer-title">Site Map</h5>
                    <ul class="footer-links">
                        <li><a href="{{ route('welcome') }}"><i class="fa-solid fa-chevron-right text-xs"></i> Home</a></li>
                        <li><a href="{{ route('welcome') }}#about"><i class="fa-solid fa-chevron-right text-xs"></i> About Wartil</a></li>
                        <li><a href="{{ route('welcome') }}#packages"><i class="fa-solid fa-chevron-right text-xs"></i> Packages</a></li>
                        <li><a href="{{ route('teacher.index') }}"><i class="fa-solid fa-chevron-right text-xs"></i> Join as a Teacher</a></li>
                    </ul>
                </div>

                <div class="col-lg-2 col-md-6">
                    <h5 class="footer-title">Legal</h5>
                    <ul class="footer-links">
                        <li><a href="{{ route('policies') }}"><i class="fa-solid fa-chevron-right text-xs"></i> Privacy Policy</a></li>
                    </ul>
                </div>

                <div class="col-lg-3 col-md-6">
                    <h5 class="footer-title">Contact</h5>
                    <ul class="footer-links">
                        <li><a href="mailto:info@wartil.com"><i class="fa-solid fa-envelope text-xs"></i> info@wartil.com</a></li>
                        <li><a href="https://www.wartil.com/" target="_blank" rel="noopener noreferrer"><i class="fa-solid fa-globe text-xs"></i> https://www.wartil.com/</a></li>
                    </ul>
                </div>
            </div>

            <div class="copyright">
                <div class="row align-items-center">
                    <div class="col-md-6 text-center text-md-start">
                        © 2026 Wartil. All rights reserved.
                    </div>
                    <div class="col-md-6 text-center text-md-end mt-2 mt-md-0">
                        10th of Ramadan City, Arab Republic of Egypt.
                    </div>
                </div>
            </div>
        </div>
    </footer>

</body>
</html>
