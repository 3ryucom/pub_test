<?php
declare(strict_types=1);

session_start();

if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$errors = [];
$successMessage = '';

function sanitize(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postedToken = $_POST['csrf_token'] ?? '';
    if (!$postedToken || !hash_equals($_SESSION['csrf_token'], $postedToken)) {
        $errors[] = 'フォームの有効期限が切れました。ページを更新して再度お試しください。';
    }

    if (!empty($_POST['company_website'])) {
        $errors[] = '不正なリクエストが検知されました。';
    }

    $name = trim((string)($_POST['name'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $subject = trim((string)($_POST['subject'] ?? ''));
    $message = trim((string)($_POST['message'] ?? ''));

    if (!$errors) {
        $lastSubmission = $_SESSION['last_submission'] ?? 0;
        if ($lastSubmission && (time() - (int)$lastSubmission) < 30) {
            $errors[] = '短時間に複数回送信されています。時間を空けて再度お試しください。';
        }
    }

    if (!$errors) {
        if ($name === '' || mb_strlen($name) > 80) {
            $errors[] = '氏名を正しく入力してください。';
        } elseif (preg_match('/[\r\n]/u', $name)) {
            $errors[] = '氏名に改行コードを含めることはできません。';
        }

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 120) {
            $errors[] = 'メールアドレスを正しく入力してください。';
        }

        if ($subject === '' || mb_strlen($subject) > 100) {
            $errors[] = '件名を正しく入力してください。';
        }

        if ($message === '' || mb_strlen($message) > 1000) {
            $errors[] = 'お問い合わせ内容を1000文字以内で入力してください。';
        }
    }

    if (!$errors) {
        $to = 'contact@example.com';
        $mailSubject = "【Midberry Corp.】お問い合わせ: {$subject}";

        $body = "以下の内容でお問い合わせがありました。\n" .
            "----------------------------------------\n" .
            "氏名: {$name}\n" .
            "メールアドレス: {$email}\n" .
            "件名: {$subject}\n" .
            "----------------------------------------\n" .
            "内容:\n{$message}\n";

        if (function_exists('mb_language')) {
            mb_language('Japanese');
        }
        if (function_exists('mb_internal_encoding')) {
            mb_internal_encoding('UTF-8');
        }

        $headers = 'From: Midberry Corp. <no-reply@midberry.co.jp>' . "\r\n";
        $headers .= 'Reply-To: ' . $email . "\r\n";
        $headers .= 'X-Mailer: PHP/' . phpversion();

        if (@mail($to, $mailSubject, $body, $headers)) {
            $successMessage = 'お問い合わせを受け付けました。担当者よりご連絡いたします。';
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            $_SESSION['last_submission'] = time();
            $_POST = [];
        } else {
            $errors[] = '送信中にエラーが発生しました。しばらく時間をおいてから再度お試しください。';
        }
    }
}

$nameValue = sanitize((string)($_POST['name'] ?? ''));
$emailValue = sanitize((string)($_POST['email'] ?? ''));
$subjectValue = sanitize((string)($_POST['subject'] ?? ''));
$messageValue = sanitize((string)($_POST['message'] ?? ''));
$csrfToken = sanitize($_SESSION['csrf_token']);
?>
<!DOCTYPE html>
<html lang="ja">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>お問い合わせ | Midberry Corp.</title>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="assets/css/style.css" />
  </head>
  <body>
    <header>
      <div class="navbar">
        <a class="brand" href="index.html">Midberry Corp.</a>
        <button class="mobile-toggle" aria-label="メニューを開く" aria-expanded="false" aria-controls="mobile-nav">☰</button>
        <nav>
          <ul>
            <li><a href="index.html">トップ</a></li>
            <li><a href="business.html">事業内容</a></li>
            <li><a href="company.html">会社概要</a></li>
            <li><a href="contact.php">お問い合わせ</a></li>
          </ul>
        </nav>
        <div class="mobile-nav" id="mobile-nav" role="menu" aria-hidden="true">
          <a href="index.html">トップ</a>
          <a href="business.html">事業内容</a>
          <a href="company.html">会社概要</a>
          <a href="contact.php">お問い合わせ</a>
        </div>
      </div>
    </header>

    <main>
      <section class="section">
        <div class="section-container">
          <div>
            <h1 class="section-title">お問い合わせ</h1>
            <p class="section-subtitle">
              Midberry Corp.へのご相談・ご質問は以下のフォームよりお気軽にお寄せください。内容を確認の上、担当者からご連絡いたします。
            </p>
          </div>

          <?php if ($successMessage) : ?>
            <div class="alert success" role="status"><?php echo sanitize($successMessage); ?></div>
          <?php endif; ?>

          <?php if ($errors) : ?>
            <div class="alert error" role="alert">
              <ul>
                <?php foreach ($errors as $error) : ?>
                  <li><?php echo sanitize($error); ?></li>
                <?php endforeach; ?>
              </ul>
            </div>
          <?php endif; ?>

          <form method="post" action="contact.php" autocomplete="off" novalidate>
            <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>" />
            <label for="name">氏名<span style="color: #ff7f50;">*</span></label>
            <input type="text" id="name" name="name" required maxlength="80" value="<?php echo $nameValue; ?>" />

            <label for="email">メールアドレス<span style="color: #ff7f50;">*</span></label>
            <input type="email" id="email" name="email" required maxlength="120" value="<?php echo $emailValue; ?>" />

            <label for="subject">件名<span style="color: #ff7f50;">*</span></label>
            <input type="text" id="subject" name="subject" required maxlength="100" value="<?php echo $subjectValue; ?>" />

            <label for="message">お問い合わせ内容<span style="color: #ff7f50;">*</span></label>
            <textarea id="message" name="message" required maxlength="1000"><?php echo $messageValue; ?></textarea>

            <div style="display: none;">
              <label for="company_website">会社ウェブサイト</label>
              <input type="text" id="company_website" name="company_website" tabindex="-1" autocomplete="off" />
            </div>

            <button class="button" type="submit">送信する</button>
          </form>
        </div>
      </section>
    </main>

    <footer>
      <small>© <span id="year"></span> Midberry Corp. All rights reserved.</small>
      <div class="social-links">
        <a href="#">LinkedIn</a>
        <a href="#">Twitter</a>
        <a href="#">Qiita</a>
      </div>
    </footer>
    <script src="assets/js/main.js"></script>
    <script>
      document.getElementById('year').textContent = new Date().getFullYear();
    </script>
  </body>
</html>
