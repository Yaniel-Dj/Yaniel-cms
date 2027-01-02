<?php
declare(strict_types=1);

namespace Yaniel\Services;

/**
 * Responsive, table-based HTML templates for automated YanielCMS mail.
 * Uses inline styles because mailbox and email clients do not load local CSS files.
 */
final class EmailTemplateService
{
    public static function render(
        string $title,
        string $contentHtml,
        ?string $actionUrl = null,
        string $actionLabel = 'Abrir YanielCMS',
        string $notice = '',
        string $footer = 'Este mensaje fue enviado automáticamente por YanielCMS. No respondas a este correo.'
    ): string {
        $safeTitle = self::escape($title);
        $safeFooter = self::escape($footer);
        $safeNotice = self::escape($notice);
        $action = '';

        if ($actionUrl !== null && self::isHttpUrl($actionUrl)) {
            $safeUrl = self::escape($actionUrl);
            $safeLabel = self::escape($actionLabel);
            $action = '
                <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="width:100%;margin:28px 0 22px">
                    <tr><td style="text-align:center">
                        <a href="' . $safeUrl . '" style="display:inline-block;padding:15px 27px;background-color:#d7b66d;border:1px solid #c49d4f;border-radius:10px;color:#182338;text-decoration:none;font-family:Arial,sans-serif;font-size:15px;font-weight:700;line-height:1.3">' . $safeLabel . '</a>
                    </td></tr>
                </table>
                <p style="margin:0 0 8px;color:#718096;font-family:Arial,sans-serif;font-size:12px;line-height:1.6">¿El botón no se abre? Copia esta dirección en tu navegador:</p>
                <p style="margin:0;color:#46618a;font-family:Arial,sans-serif;font-size:12px;line-height:1.6;overflow-wrap:anywhere;word-break:break-all"><a href="' . $safeUrl . '" style="color:#46618a;text-decoration:underline;overflow-wrap:anywhere;word-break:break-all">' . $safeUrl . '</a></p>
            ';
        }

        $noticeBlock = '';
        if ($notice !== '') {
            $noticeBlock = '
                <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="width:100%;margin:24px 0 0;background-color:#f7f8fb;border:1px solid #e4e9f0;border-left:4px solid #d7b66d;border-radius:8px">
                    <tr><td style="padding:14px 16px;color:#526176;font-family:Arial,sans-serif;font-size:13px;line-height:1.65">' . $safeNotice . '</td></tr>
                </table>
            ';
        }

        return '<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head>'
            . '<body style="margin:0;padding:0;background-color:#eef2f7">'
            . '<table role="presentation" cellpadding="0" cellspacing="0" border="0" style="width:100%;padding:30px 12px;background-color:#eef2f7">'
            . '<tr><td style="text-align:center">'
            . '<table role="presentation" cellpadding="0" cellspacing="0" border="0" style="width:100%;max-width:610px;margin:0 auto;background-color:#ffffff;border:1px solid #dce3ed;border-radius:16px">'
            . '<tr><td style="padding:26px 30px;background-color:#142238;border-radius:16px 16px 0 0">'
            . '<table role="presentation" cellpadding="0" cellspacing="0" border="0" style="width:100%"><tr>'
            . '<td style="width:46px;padding-right:13px;vertical-align:middle">'
            . '<div style="width:42px;height:42px;text-align:center;line-height:42px;border-radius:11px;background-color:#d7b66d;color:#172238;font-family:Arial,sans-serif;font-size:23px;font-weight:700">Y</div>'
            . '</td><td style="vertical-align:middle;text-align:left">'
            . '<div style="color:#f4e6c4;font-family:Arial,sans-serif;font-size:13px;font-weight:700;letter-spacing:2px">YANIEL CMS</div>'
            . '<div style="margin-top:5px;color:#aab9cd;font-family:Arial,sans-serif;font-size:10px;letter-spacing:1.3px">MENSAJERÍA AUTOMÁTICA DEL REINO</div>'
            . '</td></tr></table></td></tr>'
            . '<tr><td style="padding:32px 34px 30px;text-align:left">'
            . '<p style="margin:0 0 10px;color:#a17b36;font-family:Arial,sans-serif;font-size:11px;font-weight:700;letter-spacing:1.5px">NOTIFICACIÓN DE CUENTA</p>'
            . '<h1 style="margin:0 0 20px;color:#172338;font-family:Arial,sans-serif;font-size:26px;line-height:1.25;font-weight:700">' . $safeTitle . '</h1>'
            . '<div style="color:#46556b;font-family:Arial,sans-serif;font-size:15px;line-height:1.75">' . $contentHtml . '</div>'
            . $action . $noticeBlock
            . '</td></tr>'
            . '<tr><td style="padding:18px 30px;background-color:#f7f8fa;border-top:1px solid #e7ebf1;border-radius:0 0 16px 16px;text-align:center">'
            . '<p style="margin:0;color:#8290a2;font-family:Arial,sans-serif;font-size:11px;line-height:1.6">' . $safeFooter . '</p>'
            . '<p style="margin:8px 0 0;color:#a4afbd;font-family:Arial,sans-serif;font-size:10px">YanielCMS · World of Warcraft 3.3.5a</p>'
            . '</td></tr></table>'
            . '</td></tr></table></body></html>';
    }

    private static function isHttpUrl(string $url): bool
    {
        $parts = parse_url($url);
        return is_array($parts)
            && in_array(strtolower((string) ($parts['scheme'] ?? '')), ['http', 'https'], true)
            && !empty($parts['host'])
            && !isset($parts['user'])
            && !isset($parts['pass']);
    }

    private static function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
