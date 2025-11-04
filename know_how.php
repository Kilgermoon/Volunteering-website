<?php
// know_how.php
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Wema Empowerment Volunteer Project</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Georgia', serif;
            background-color: #f9fafb;
            color: #1f2937;
        }
        .section-header {
            font-size: 2.25rem;
            font-weight: bold;
            color: #1e40af;
            border-bottom: 2px solid #3b82f6;
            padding-bottom: 0.5rem;
            margin-bottom: 1.5rem;
        }
        .card {
            background-color: #ffffff;
            border-radius: 0.5rem;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            padding: 2rem;
            margin-bottom: 2rem;
        }
        .highlight {
            color: #3b82f6;
            font-weight: 600;
        }
        .list-item {
            margin-bottom: 0.75rem;
            position: relative;
            padding-left: 1.5rem;
        }
        .list-item::before {
            content: '•';
            position: absolute;
            left: 0;
            color: #3b82f6;
            font-size: 1.5rem;
        }
        .container {
            max-width: 1200px;
            margin-left: auto;
            margin-right: auto;
            padding: 2rem;
        }
        .hero {
            background-image: linear-gradient(to right, #1e40af, #3b82f6);
            color: white;
            padding: 4rem 2rem;
            text-align: center;
            border-radius: 0.5rem;
            margin-bottom: 2rem;
        }
        .btn {
            background-color: #3b82f6;
            color: white;
            padding: 0.75rem 1.5rem;
            border-radius: 0.375rem;
            text-decoration: none;
            display: inline-block;
            transition: background-color 0.3s;
        }
        .btn:hover {
            background-color: #1e40af;
        }
    </style>
</head>
<body>
    <div class="hero">
        <h1 class="text-4xl font-bold mb-4">Microfinance Volunteer Project with Wema Empowerment Organization</h1>
        <p class="text-lg">Nakuru, Kenya | Hosted by Joyce & Francis' Family</p>
    </div>

    <div class="container">
        <!-- Project Overview -->
        <div class="card">
            <h2 class="section-header">Project Overview</h2>
            <p>Wema Empowerment Organization is a grassroots community-based organization in <span class="highlight">Nakuru, Kenya</span>, working to support women and vulnerable groups through microfinance initiatives. The organization provides small loans, training, and mentorship to women entrepreneurs in rural and peri-urban areas, helping them build sustainable income-generating activities.</p>
            <p class="mt-4">As a volunteer, you will play an important role in supporting both the field operations and administrative work of Wema, while learning firsthand how grassroots microfinance functions in Kenya.</p>
        </div>

        <!-- Volunteer Roles and Activities -->
        <div class="card">
            <h2 class="section-header">Volunteer Roles and Activities</h2>
            <h3 class="text-xl font-semibold text-gray-800 mb-2">1. Field Group Support</h3>
            <ul class="mb-6">
                <li class="list-item">Attend and observe weekly or bi-weekly women’s microfinance group meetings.</li>
                <li class="list-item">Assist in facilitating financial literacy sessions with the group (with guidance from Wema staff).</li>
                <li class="list-item">Help in record-keeping, taking meeting notes, and tracking loan repayments.</li>
                <li class="list-item">Interview members to gather impact stories and testimonials.</li>
            </ul>
            <h3 class="text-xl font-semibold text-gray-800 mb-2">2. Back Office & Administration</h3>
            <ul>
                <li class="list-item">Support Wema’s team with data entry, loan tracking, and updating records.</li>
                <li class="list-item">Assist in preparing reports, presentation materials, and fundraising proposals.</li>
                <li class="list-item">Contribute to Wema's digital presence through blog writing, social media content, or documentation.</li>
            </ul>
        </div>

        <!-- Host Family -->
        <div class="card">
            <h2 class="section-header">Host Family: Joyce & Francis’ Home</h2>
            <p>You will stay with the warm and welcoming family of <span class="highlight">Joyce and Francis</span>, located in a safe neighborhood in Nakuru. Joyce is deeply involved with Wema, and her husband Francis is very supportive of community initiatives. Their household includes their three children, who are friendly and curious, making your stay lively and enriching.</p>
            <p class="mt-4">Your accommodation includes:</p>
            <ul>
                <li class="list-item">A private bedroom</li>
                <li class="list-item">Daily home-cooked meals (with local Kenyan dishes)</li>
                <li class="list-item">Opportunities to engage in family and community life</li>
            </ul>
        </div>

        <!-- What You’ll Gain -->
        <div class="card">
            <h2 class="section-header">What You’ll Gain</h2>
            <ul>
                <li class="list-item">Hands-on experience in microfinance and women’s empowerment.</li>
                <li class="list-item">Insight into the challenges and successes of grassroots development work.</li>
                <li class="list-item">Cross-cultural exchange and immersion in everyday Kenyan life.</li>
                <li class="list-item">Deep connections with both your host family and the women you work with.</li>
            </ul>
        </div>

        <!-- Requirements -->
        <div class="card">
            <h2 class="section-header">Requirements</h2>
            <ul>
                <li class="list-item">Age: 18+</li>
                <li class="list-item">Interest in social entrepreneurship, finance, or community development.</li>
                <li class="list-item">Open-mindedness, flexibility, and respect for local cultures.</li>
                <li class="list-item">Swahili is not required but learning basic phrases is encouraged.</li>
            </ul>
        </div>

        <!-- Call to Action -->
        <div class="text-center">
            <a href="#" class="btn">Join the Wema Volunteer Project Today!</a>
        </div>
    </div>
</body>
</html>