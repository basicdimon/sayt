<?php
// Настройки безопасности
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Проверяем метод запроса
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Метод не разрешен']);
    exit;
}

// Получаем данные из POST запроса
$input = json_decode(file_get_contents('php://input'), true);

// Проверяем наличие обязательных полей
if (empty($input['name']) || empty($input['phone'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Пожалуйста, заполните обязательные поля']);
    exit;
}

// Очищаем и валидируем данные
$name = htmlspecialchars(trim($input['name']));
$phone = htmlspecialchars(trim($input['phone']));
$email = !empty($input['email']) ? filter_var(trim($input['email']), FILTER_VALIDATE_EMAIL) : '';
$service = htmlspecialchars(trim($input['service'] ?? ''));
$message = htmlspecialchars(trim($input['message'] ?? ''));

// Настройки email
$to = '1@jdima.ru';
$subject = 'Новая заявка с сайта Crimea Polive';

// Формируем тело письма
$emailBody = "Новая заявка с сайта Crimea Polive\n\n";
$emailBody .= "Имя: " . $name . "\n";
$emailBody .= "Телефон: " . $phone . "\n";

if ($email) {
    $emailBody .= "Email: " . $email . "\n";
}

if ($service) {
    $emailBody .= "Услуга: " . $service . "\n";
}

if ($message) {
    $emailBody .= "Сообщение: " . $message . "\n";
}

$emailBody .= "\nДата отправки: " . date('d.m.Y H:i:s') . "\n";
$emailBody .= "IP адрес: " . $_SERVER['REMOTE_ADDR'] . "\n";

// Заголовки письма
$headers = "From: noreply@crimeapoliv.ru\r\n";
$headers .= "Reply-To: " . ($email ?: 'noreply@crimeapoliv.ru') . "\r\n";
$headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
$headers .= "X-Mailer: PHP/" . phpversion();

// Отправляем email
if (mail($to, $subject, $emailBody, $headers)) {
    // Логируем успешную отправку
    error_log("Email sent successfully to $to from $name ($phone)");
    
    echo json_encode([
        'success' => true, 
        'message' => 'Спасибо! Ваша заявка отправлена. Мы свяжемся с вами в ближайшее время.'
    ]);
} else {
    // Логируем ошибку
    error_log("Failed to send email to $to from $name ($phone)");
    
    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'message' => 'Произошла ошибка при отправке заявки. Попробуйте позже или свяжитесь с нами по телефону.'
    ]);
}
?>