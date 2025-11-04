<?php
session_start(); // Optional: for future session-based features

// Database connection
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "volunteerhub";

try {
    $pdo = new PDO("mysql:host=$servername;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

    // Fetch programs for dropdown
    $stmt = $pdo->prepare("SELECT id, title FROM programs ORDER BY title ASC");
    $stmt->execute();
    $programs = $stmt->fetchAll();
} catch (PDOException $e) {
    echo "<div class='text-center p-6 bg-white rounded-lg shadow-md max-w-md mx-auto'>
            <h2 class='text-2xl font-bold text-red-600 mb-4'>Error</h2>
            <p class='text-gray-600 mb-4'>Failed to connect to database: " . htmlspecialchars($e->getMessage()) . "</p>
            <a href='index.php' class='btn-primary text-white px-6 py-2 rounded-full font-semibold'>Return to Home</a>
          </div>";
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Placement Questionnaire - VolunteerHub</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(to bottom, #f8fafc, #e5e7eb);
        }
        .section {
            transition: all 0.3s ease;
        }
        .section:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.1);
        }
        textarea:focus, select:focus, input:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }
        .btn-primary {
            background: linear-gradient(90deg, #1d4ed8, #3b82f6);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center px-4 py-12">
    <div class="max-w-3xl w-full">
        <h1 class="text-3xl md:text-4xl font-bold text-center text-gray-800 mb-10">Student Placement Questionnaire</h1>
        <form action="submit_questionnaire.php" method="post" class="space-y-8">
            <!-- Personal Information Section -->
            <div class="section bg-white p-6 rounded-xl shadow-md">
                <h2 class="text-xl md:text-2xl font-semibold text-gray-700 mb-6">Personal Information</h2>
                <div class="space-y-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-600">Email Address <span class="text-red-500">*</span></label>
                        <input type="email" name="email" required class="mt-1 w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500" placeholder="Enter your email">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-600">Program <span class="text-red-500">*</span></label>
                        <select name="program_name" required class="mt-1 w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                            <option value="">-- Select a Program --</option>
                            <?php foreach ($programs as $program): ?>
                                <option value="<?php echo htmlspecialchars($program['title']); ?>"><?php echo htmlspecialchars($program['title']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>
            <!-- Placement Questions Section -->
            <div class="section bg-white p-6 rounded-xl shadow-md">
                <h2 class="text-xl md:text-2xl font-semibold text-gray-700 mb-6">Placement Questions</h2>
                <div class="space-y-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-600">1. What type of project would you like to do?</label>
                        <textarea name="project_type" class="mt-1 w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500" rows="4" placeholder="Describe your preferred project type"></textarea>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-600">2. What is your motivation for doing this project?</label>
                        <textarea name="motivation" class="mt-1 w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500" rows="4" placeholder="Explain your motivation"></textarea>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-600">3. What are your goals for the program?</label>
                        <textarea name="goals" class="mt-1 w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500" rows="4" placeholder="List your goals"></textarea>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-600">4. What are your expectations from the program?</label>
                        <textarea name="expectations" class="mt-1 w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500" rows="4" placeholder="Describe your expectations"></textarea>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-600">5. What is your background and experience related to this project?</label>
                        <textarea name="background_experience" class="mt-1 w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500" rows="4" placeholder="Share your relevant background"></textarea>
                    </div>
                </div>
            </div>
            <!-- General Questions Section -->
            <div class="section bg-white p-6 rounded-xl shadow-md">
                <h2 class="text-xl md:text-2xl font-semibold text-gray-700 mb-6">General Questions</h2>
                <div class="space-y-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-600">1. What qualities do you have that will help you adjust to a new environment?</label>
                        <textarea name="adjustment_qualities" class="mt-1 w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500" rows="4" placeholder="Describe your qualities"></textarea>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-600">2. What does culture shock mean to you?</label>
                        <textarea name="culture_shock" class="mt-1 w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500" rows="4" placeholder="Explain your understanding"></textarea>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-600">3. Have you traveled outside your home country before? If so, where and for how long?</label>
                        <textarea name="travel_experience" class="mt-1 w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500" rows="4" placeholder="Detail your travel experience"></textarea>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-600">4. What languages do you speak and at what level (fluent, conversational, basic)?</label>
                        <textarea name="languages_spoken" class="mt-1 w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500" rows="4" placeholder="List languages and proficiency"></textarea>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-600">5. Do you have any health conditions that may affect your placement?</label>
                        <textarea name="health_conditions" class="mt-1 w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500" rows="4" placeholder="Describe any health conditions"></textarea>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-600">6. Do you take any medications or have ongoing medical treatment?</label>
                        <textarea name="medical_treatment" class="mt-1 w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500" rows="4" placeholder="Detail any medications or treatments"></textarea>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-600">7. Do you have any allergies that might affect your housing situation?</label>
                        <select name="allergies" class="mt-1 w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                            <option value="">-- Select --</option>
                            <option value="Yes">Yes</option>
                            <option value="No">No</option>
                        </select>
                        <textarea name="allergy_details" class="mt-2 w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500" rows="3" placeholder="If yes, please explain"></textarea>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-600">8. Do you have any food/meal restrictions?</label>
                        <select name="food_restrictions" class="mt-1 w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                            <option value="">-- Select --</option>
                            <option value="Yes">Yes</option>
                            <option value="No">No</option>
                        </select>
                        <textarea name="food_details" class="mt-2 w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500" rows="3" placeholder="If yes, please explain"></textarea>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-600">9. Do you have any pet issues (allergies or preferences)?</label>
                        <select name="pet_issues" class="mt-1 w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                            <option value="">-- Select --</option>
                            <option value="Yes">Yes</option>
                            <option value="No">No</option>
                        </select>
                        <textarea name="pet_details" class="mt-2 w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500" rows="3" placeholder="If yes, please explain"></textarea>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-600">10. Do you prefer a smoking or non-smoking environment?</label>
                        <select name="smoking_preference" class="mt-1 w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                            <option value="">-- Select --</option>
                            <option value="Non-smoking">Non-smoking</option>
                            <option value="Smoking">Smoking</option>
                            <option value="No preference">No preference</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-600">11. How would you describe yourself?</label>
                        <textarea name="self_description" class="mt-1 w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500" rows="4" placeholder="Describe yourself"></textarea>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-600">12. What are your interests and hobbies?</label>
                        <textarea name="interests_hobbies" class="mt-1 w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500" rows="4" placeholder="List your interests and hobbies"></textarea>
                    </div>
                </div>
            </div>
            <div class="text-center">
                <button type="submit" class="btn-primary text-white px-6 py-3 rounded-full font-semibold text-sm md:text-base">Submit Questionnaire</button>
            </div>
        </form>
        <div class="text-center mt-6">
            <a href="index.php" class="text-blue-600 underline text-sm md:text-base">Back to Home</a>
        </div>
    </div>
</body>
</html>