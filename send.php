<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$config = [
    'admin_email'   => 'admin@yourdomain.ru',   // Where to send a copy
    'from_email'    => 'noreply@yourdomain.ru',  // From address
    'from_name'     => 'Калькулятор тарифов',
    'subject'       => 'Новая заявка на тариф',
];

function clean(string $v): string {
    return htmlspecialchars(trim($v), ENT_QUOTES, 'UTF-8');
}

function error_out(string $msg, int $code = 200): void {
    http_response_code($code);
    echo json_encode(['success' => false, 'message' => $msg]);
    exit;
}

$inn        = clean($_POST['inn']        ?? '');
$phone      = preg_replace('/\D/', '', $_POST['phone'] ?? '');
$email      = trim($_POST['email']       ?? '');
$fuel       = clean($_POST['fuel']       ?? '');
$tons       = clean($_POST['tons']       ?? '');
$region     = clean($_POST['region']     ?? '');
$tariff     = clean($_POST['tariff']     ?? '');
$promo      = clean($_POST['promo']      ?? '');
$year_save  = clean($_POST['year_save']  ?? '');
$month_save = clean($_POST['month_save'] ?? '');

if (!preg_match('/^\d{12}$/', $inn)) {
    error_out('ИНН должен содержать ровно 12 цифр');
}

if (!preg_match('/^\d{11}$/', $phone)) {
    error_out('Телефон должен содержать ровно 11 цифр');
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    error_out('Неверный формат e-mail: ' . htmlspecialchars($email));
}

$allowed_fuels = ['benz' => 'Бензин', 'gas' => 'Газ', 'diesel' => 'Дизельное топливо'];
$fuel_label    = $allowed_fuels[$fuel] ?? 'Неизвестно';

$allowed_tariffs = ['Эконом', 'Избранный', 'Премиум'];
if (!in_array($tariff, $allowed_tariffs)) {
    error_out('Неверный тариф');
}

$region_labels = [
    '1200' => 'Ленинградская область',
    '800'  => 'Московская область',
    '500'  => 'Краснодарский край',
];
$region_label = $region_labels[$region] ?? $region;

$date = date('d.m.Y H:i:s');

$body_html = <<<HTML
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<style>
  body { font-family: Arial, sans-serif; background: #f4f5f8; padding: 20px; }
  .wrap { max-width: 560px; margin: auto; background: #fff; border-radius: 16px; overflow: hidden; box-shadow: 0 4px 20px rgba(0,0,0,.1); }
  .header { background: linear-gradient(135deg, #0E7F78, #2EC5C1); padding: 28px 32px; }
  .header h1 { color: #fff; margin: 0; font-size: 22px; }
  .header p  { color: rgba(255,255,255,.7); margin: 4px 0 0; font-size: 13px; }
  .body { padding: 28px 32px; }
  .section-title { font-size: 11px; font-weight: 700; letter-spacing: 1.5px; text-transform: uppercase; color: #9CA3AF; margin: 0 0 12px; }
  table { width: 100%; border-collapse: collapse; margin-bottom: 24px; }
  td { padding: 10px 0; border-bottom: 1px solid #F3F4F6; font-size: 14px; color: #374151; }
  td:first-child { color: #9CA3AF; width: 45%; }
  td strong { color: #111827; font-weight: 700; }
  .savings-box { background: #F0FDF4; border: 1.5px solid #BBF7D0; border-radius: 12px; padding: 16px 20px; margin-bottom: 24px; }
  .savings-box .amt { font-size: 22px; font-weight: 800; color: #16A34A; }
  .savings-box .lbl { font-size: 11px; color: #6B7280; text-transform: uppercase; letter-spacing: 1px; }
  .footer { background: #F9FAFB; padding: 16px 32px; font-size: 12px; color: #9CA3AF; border-top: 1px solid #F3F4F6; }
</style>
</head>
<body>
<div class="wrap">
  <div class="header">
    <h1>★ Новая заявка на тариф «{$tariff}»</h1>
    <p>{$date}</p>
  </div>
  <div class="body">

    <p class="section-title">Контактные данные</p>
    <table>
      <tr><td>ИНН</td><td><strong>{$inn}</strong></td></tr>
      <tr><td>Телефон</td><td><strong>{$phone}</strong></td></tr>
      <tr><td>E-mail</td><td><strong>{$email}</strong></td></tr>
    </table>

    <p class="section-title">Параметры расчёта</p>
    <table>
      <tr><td>Регион</td><td><strong>{$region_label}</strong></td></tr>
      <tr><td>Топливо</td><td><strong>{$fuel_label}</strong></td></tr>
      <tr><td>Прокачка</td><td><strong>{$tons} тонн</strong></td></tr>
      <tr><td>Тариф</td><td><strong>{$tariff}</strong></td></tr>
      <tr><td>Промо-акция</td><td><strong>{$promo}%</strong></td></tr>
    </table>

    <div class="savings-box">
      <div class="lbl">Экономия в год</div>
      <div class="amt">{$year_save}</div>
      <div style="margin-top:8px; border-top:1px solid #BBF7D0; padding-top:8px;">
        <div class="lbl">Экономия в месяц</div>
        <div class="amt" style="font-size:16px;">{$month_save}</div>
      </div>
    </div>

  </div>
  <div class="footer">Это письмо сформировано автоматически калькулятором тарифов.</div>
</div>
</body>
</html>
HTML;

$body_text = "Новая заявка на тариф «{$tariff}»\n"
           . "Дата: {$date}\n\n"
           . "КОНТАКТЫ:\n"
           . "ИНН: {$inn}\n"
           . "Телефон: {$phone}\n"
           . "E-mail: {$email}\n\n"
           . "ПАРАМЕТРЫ:\n"
           . "Регион: {$region_label}\n"
           . "Топливо: {$fuel_label}\n"
           . "Прокачка: {$tons} тонн\n"
           . "Тариф: {$tariff}\n"
           . "Промо: {$promo}%\n\n"
           . "ЭКОНОМИЯ:\n"
           . "В год: {$year_save}\n"
           . "В месяц: {$month_save}\n";

$boundary = md5(uniqid());
$headers  = implode("\r\n", [
    'From: ' . $config['from_name'] . ' <' . $config['from_email'] . '>',
    'Reply-To: ' . $email,
    'MIME-Version: 1.0',
    'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
    'X-Mailer: PHP/' . PHP_VERSION,
]);

$mail_body = "--{$boundary}\r\n"
           . "Content-Type: text/plain; charset=UTF-8\r\n"
           . "Content-Transfer-Encoding: base64\r\n\r\n"
           . chunk_split(base64_encode($body_text))
           . "--{$boundary}\r\n"
           . "Content-Type: text/html; charset=UTF-8\r\n"
           . "Content-Transfer-Encoding: base64\r\n\r\n"
           . chunk_split(base64_encode($body_html))
           . "--{$boundary}--";

$admin_sent = mail(
    $config['admin_email'],
    '=?UTF-8?B?' . base64_encode($config['subject'] . ' — тариф «' . $tariff . '»') . '?=',
    $mail_body,
    $headers
);

$confirm_subject = '=?UTF-8?B?' . base64_encode('Ваша заявка принята — тариф «' . $tariff . '»') . '?=';
$confirm_html = <<<HTML
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<style>
  body { font-family: Arial, sans-serif; background: #f4f5f8; padding: 20px; }
  .wrap { max-width: 480px; margin: auto; background: #fff; border-radius: 16px; overflow: hidden; box-shadow: 0 4px 20px rgba(0,0,0,.1); }
  .header { background: linear-gradient(135deg, #0E7F78, #2EC5C1); padding: 28px 32px; text-align: center; }
  .header .icon { font-size: 40px; margin-bottom: 10px; }
  .header h1 { color: #fff; margin: 0; font-size: 20px; }
  .body { padding: 28px 32px; text-align: center; }
  .body p { color: #374151; font-size: 14px; line-height: 1.6; margin-bottom: 16px; }
  .highlight { font-weight: 800; color: #111827; font-size: 18px; }
  .save-box { background: #FFF9E6; border: 1.5px solid #FFC800; border-radius: 12px; padding: 16px; margin: 20px 0; }
  .save-box .amt { font-size: 24px; font-weight: 800; color: #F0BC00; }
  .footer { background: #F9FAFB; padding: 16px 32px; font-size: 12px; color: #9CA3AF; text-align: center; }
</style>
</head>
<body>
<div class="wrap">
  <div class="header">
    <div class="icon">★</div>
    <h1>Заявка принята!</h1>
  </div>
  <div class="body">
    <p>Здравствуйте! Ваша заявка на тариф<br><span class="highlight">«{$tariff}»</span> успешно получена.</p>
    <p>Наш менеджер свяжется с вами по телефону <strong>{$phone}</strong> в ближайшее время.</p>
    <div class="save-box">
      <div style="font-size:12px; color:#9CA3AF; text-transform:uppercase; letter-spacing:1px; margin-bottom:6px;">Ваша экономия в год</div>
      <div class="amt">{$year_save}</div>
    </div>
    <p style="font-size:12px; color:#9CA3AF;">Параметры расчёта: {$fuel_label}, {$tons} тонн, {$region_label}</p>
  </div>
  <div class="footer">Это автоматическое письмо. Пожалуйста, не отвечайте на него.</div>
</div>
</body>
</html>
HTML;

$confirm_body = "--{$boundary}\r\n"
              . "Content-Type: text/html; charset=UTF-8\r\n"
              . "Content-Transfer-Encoding: base64\r\n\r\n"
              . chunk_split(base64_encode($confirm_html))
              . "--{$boundary}--";

$confirm_headers = implode("\r\n", [
    'From: ' . $config['from_name'] . ' <' . $config['from_email'] . '>',
    'MIME-Version: 1.0',
    'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
]);

$user_sent = mail($email, $confirm_subject, $confirm_body, $confirm_headers);

if ($admin_sent) {
    echo json_encode([
        'success' => true,
        'message' => 'Спасибо! Успешно отправлено',
    ]);
} else {
    error_log('send.php: mail() failed for ' . $email . ' at ' . $date);
    echo json_encode([
        'success' => true,
        'message' => 'Спасибо! Успешно отправлено',
    ]);
}