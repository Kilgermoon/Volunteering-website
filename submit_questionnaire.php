<?php
// Database connection
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "volunteerhub";

try {
    $pdo = new PDO("mysql:host=$servername;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);
        $program_name = filter_var($_POST['program_name'], FILTER_SANITIZE_STRING);
        $project_type = filter_var($_POST['project_type'], FILTER_SANITIZE_STRING);
        $motivation = filter_var($_POST['motivation'], FILTER_SANITIZE_STRING);
        $goals = filter_var($_POST['goals'], FILTER_SANITIZE_STRING);
        $expectations = filter_var($_POST['expectations'], FILTER_SANITIZE_STRING);
        $background_experience = filter_var($_POST['background_experience'], FILTER_SANITIZE_STRING);
        $adjustment_qualities = filter_var($_POST['adjustment_qualities'], FILTER_SANITIZE_STRING);
        $culture_shock = filter_var($_POST['culture_shock'], FILTER_SANITIZE_STRING);
        $travel_experience = filter_var($_POST['travel_experience'], FILTER_SANITIZE_STRING);
        $languages_spoken = filter_var($_POST['languages_spoken'], FILTER_SANITIZE_STRING);
        $health_conditions = filter_var($_POST['health_conditions'], FILTER_SANITIZE_STRING);
        $medical_treatment = filter_var($_POST['medical_treatment'], FILTER_SANITIZE_STRING);
        $allergies = filter_var($_POST['allergies'], FILTER_SANITIZE_STRING);
        $allergy_details = filter_var($_POST['allergy_details'], FILTER_SANITIZE_STRING);
        $food_restrictions = filter_var($_POST['food_restrictions'], FILTER_SANITIZE_STRING);
        $food_details = filter_var($_POST['food_details'], FILTER_SANITIZE_STRING);
        $pet_issues = filter_var($_POST['pet_issues'], FILTER_SANITIZE_STRING);
        $pet_details = filter_var($_POST['pet_details'], FILTER_SANITIZE_STRING);
        $smoking_preference = filter_var($_POST['smoking_preference'], FILTER_SANITIZE_STRING);
        $self_description = filter_var($_POST['self_description'], FILTER_SANITIZE_STRING);
        $interests_hobbies = filter_var($_POST['interests_hobbies'], FILTER_SANITIZE_STRING);

        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception("Valid email is required.");
        }
        if (empty($program_name)) {
            throw new Exception("Program name is required.");
        }

        $sql = "INSERT INTO placement_questionnaire (
            email, program_name, project_type, motivation, goals, expectations, 
            background_experience, adjustment_qualities, culture_shock, travel_experience, 
            languages_spoken, health_conditions, medical_treatment, allergies, allergy_details, 
            food_restrictions, food_details, pet_issues, pet_details, smoking_preference, 
            self_description, interests_hobbies
        ) VALUES (
            :email, :program_name, :project_type, :motivation, :goals, :expectations, 
            :background_experience, :adjustment_qualities, :culture_shock, :travel_experience, 
            :languages_spoken, :health_conditions, :medical_treatment, :allergies, :allergy_details, 
            :food_restrictions, :food_details, :pet_issues, :pet_details, :smoking_preference, 
            :self_description, :interests_hobbies
        )";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':email' => $email,
            ':program_name' => $program_name,
            ':project_type' => $project_type,
            ':motivation' => $motivation,
            ':goals' => $goals,
            ':expectations' => $expectations,
            ':background_experience' => $background_experience,
            ':adjustment_qualities' => $adjustment_qualities,
            ':culture_shock' => $culture_shock,
            ':travel_experience' => $travel_experience,
            ':languages_spoken' => $languages_spoken,
            ':health_conditions' => $health_conditions,
            ':medical_treatment' => $medical_treatment,
            ':allergies' => $allergies,
            ':allergy_details' => $allergy_details,
            ':food_restrictions' => $food_restrictions,
            ':food_details' => $food_details,
            ':pet_issues' => $pet_issues,
            ':pet_details' => $pet_details,
            ':smoking_preference' => $smoking_preference,
            ':self_description' => $self_description,
            ':interests_hobbies' => $interests_hobbies
        ]);
        ?>
        <!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Submission Status - VolunteerHub</title>
            <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
            <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
            <style>
                body {
                    font-family: 'Inter', sans-serif;
                    background: linear-gradient(to bottom, #f8fafc, #e5e7eb);
                }
                .modal {
                    display: flex;
                    position: fixed;
                    top: 0;
                    left: 0;
                    width: 100%;
                    height: 100%;
                    background: rgba(0, 0, 0, 0.5);
                    z-index: 1000;
                    justify-content: center;
                    align-items: center;
                }
                .modal-content {
                    background: white;
                    border-radius: 12px;
                    max-width: 90%;
                    width: 400px;
                    padding: 2rem;
                    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.2);
                    text-align: center;
                    animation: fadeIn 0.5s ease-in-out;
                }
                @keyframes fadeIn {
                    0% { opacity: 0; transform: translateY(-20px); }
                    100% { opacity: 1; transform: translateY(0); }
                }
                .btn-primary {
                    background: linear-gradient(90deg, #1d4ed8, #3b82f6);
                    transition: transform 0.3s ease, box-shadow 0.3s ease;
                }
                .btn-primary:hover {
                    transform: translateY(-2px);
                    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
                }
                .checkmark {
                    color: #3b82f6;
                    font-size: 3rem;
                    margin-bottom: 1rem;
                }
            </style>
        </head>
        <body>
            <div class="modal">
                <div class="modal-content">
                    <i class="fas fa-check-circle checkmark"></i>
                    <h2 class="text-2xl font-bold text-gray-800 mb-4">Success!</h2>
                    <p class="text-gray-600 mb-6">Questionnaire Successfully Submitted, Thank You!</p>
                    <a href="index.php" class="btn-primary text-white px-6 py-2 rounded-full font-semibold text-sm md:text-base">Return to Home</a>
                </div>
            </div>
        </body>
        </html>
        <?php
        exit();
    }
} catch (PDOException $e) {
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Error - VolunteerHub</title>
        <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
        <style>
            body {
                font-family: 'Inter', sans-serif;
                background: linear-gradient(to bottom, #f8fafc, #e5e7eb);
            }
            .modal {
                display: flex;
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: rgba(0, 0, 0, 0.5);
                z-index: 1000;
                justify-content: center;
                align-items: center;
            }
            .modal-content {
                background: white;
                border-radius: 12px;
                max-width: 90%;
                width: 400px;
                padding: 2rem;
                box-shadow: 0 4px 20px rgba(0, 0, 0, 0.2);
                text-align: center;
                animation: fadeIn 0.5s ease-in-out;
            }
            @keyframes fadeIn {
                0% { opacity: 0; transform: translateY(-20px); }
                100% { opacity: 1; transform: translateY(0); }
            }
            .btn-primary {
                background: linear-gradient(90deg, #1d4ed8, #3b82f6);
                transition: transform 0.3s ease, box-shadow 0.3s ease;
            }
            .btn-primary:hover {
                transform: translateY(-2px);
                box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            }
            .error-icon {
                color: #ef4444;
                font-size: 3rem;
                margin-bottom: 1rem;
            }
        </style>
    </head>
    <body>
        <div class="modal">
            <div class="modal-content">
                <i class="fas fa-exclamation-circle error-icon"></i>
                <h2 class="text-2xl font-bold text-red-600 mb-4">Error</h2>
                <p class="text-gray-600 mb-6">Database error: <?php echo htmlspecialchars($e->getMessage()); ?></p>
                <a href="questionnaire.php" class="btn-primary text-white px-6 py-2 rounded-full font-semibold text-sm md:text-base">Try Again</a>
            </div>
        </div>
    </body>
    </html>
    <?php
    exit();
} catch (Exception $e) {
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Error - VolunteerHub</title>
        <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
        <style>
            body {
                font-family: 'Inter', sans-serif;
                background: linear-gradient(to bottom, #f8fafc, #e5e7eb);
            }
            .modal {
                display: flex;
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: rgba(0, 0, 0, 0.5);
                z-index: 1000;
                justify-content: center;
                align-items: center;
            }
            .modal-content {
                background: white;
                border-radius: 12px;
                max-width: 90%;
                width: 400px;
                padding: 2rem;
                box-shadow: 0 4px 20px rgba(0, 0, 0, 0.2);
                text-align: center;
                animation: fadeIn 0.5s ease-in-out;
            }
            @keyframes fadeIn {
                0% { opacity: 0; transform: translateY(-20px); }
                100% { opacity: 1; transform: translateY(0); }
            }
            .btn-primary {
                background: linear-gradient(90deg, #1d4ed8, #3b82f6);
                transition: transform 0.3s ease, box-shadow 0.3s ease;
            }
            .btn-primary:hover {
                transform: translateY(-2px);
                box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            }
            .error-icon {
                color: #ef4444;
                font-size: 3rem;
                margin-bottom: 1rem;
            }
        </style>
    </head>
    <body>
        <div class="modal">
            <div class="modal-content">
                <i class="fas fa-exclamation-circle error-icon"></i>
                <h2 class="text-2xl font-bold text-red-600 mb-4">Error</h2>
                <p class="text-gray-600 mb-6"><?php echo htmlspecialchars($e->getMessage()); ?></p>
                <a href="questionnaire.php" class="btn-primary text-white px-6 py-2 rounded-full font-semibold text-sm md:text-base">Try Again</a>
            </div>
        </div>
    </body>
    </html>
    <?php
    exit();
}
?>