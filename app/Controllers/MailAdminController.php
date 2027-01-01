<?php
declare(strict_types=1);

namespace Yaniel\Controllers;

use Throwable;
use Yaniel\Core\{Flash, Guard, Http, View};
use Yaniel\Services\MailService;

final class MailAdminController
{
    public function handle(): void
    {
        Guard::admin();

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            Guard::post();
            $this->sendTest();
            return;
        }

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
            http_response_code(405);
            header('Allow: GET, POST');
            exit('Método no permitido.');
        }

        $mail = new MailService();
        View::render('admin/mailpit', [
            'pageTitle' => 'Yaniel Mail',
            'pageStylesheets' => ['/assets/css/admin-panel.css'],
            'flash' => Flash::take(),
            'mailSettings' => $mail->configurationSummary(),
        ]);
    }

    private function sendTest(): void
    {
        $recipient = strtolower(trim((string) ($_POST['test_recipient'] ?? '')));
        if (!filter_var($recipient, FILTER_VALIDATE_EMAIL) || strlen($recipient) > 254
            || !str_ends_with($recipient, '@yaniel.mail')) {
            Flash::set('error', 'Escribe una dirección válida de Yaniel Mail.');
            Http::redirect('/admin-correo.php');
            return;
        }

        $lastSent = (int) ($_SESSION['_yaniel_mail_test_last_at'] ?? 0);
        if ($lastSent > 0 && time() - $lastSent < 5) {
            Flash::set('error', 'Espera unos segundos antes de enviar otra prueba.');
            Http::redirect('/admin-correo.php');
            return;
        }

        try {
            (new MailService())->sendTest($recipient);
            $_SESSION['_yaniel_mail_test_last_at'] = time();
            Flash::set('success', 'Mensaje de prueba enviado al buzón de Yaniel Mail.');
        } catch (Throwable $error) {
            error_log('[mail:test] ' . $error->getMessage());
            Flash::set('error', 'No se pudo enviar el mensaje de prueba. Revisa la configuración de Yaniel Mail y el registro storage/logs/app.log.');
        }

        Http::redirect('/admin-correo.php');
    }
}
