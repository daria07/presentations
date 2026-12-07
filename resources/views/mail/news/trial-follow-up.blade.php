{{--
   Письмо-напоминание: человек сделал пробную презентацию, зарегистрировался,
   но не заплатил. Ссылка на его презентацию и скидка. Это реклама — уходит
   только давшим согласие (App\Jobs\SendTrialFollowUp). Вёрстка — как у
   остальных писем в mail/news.
--}}
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="color-scheme" content="light">
  <meta name="supported-color-schemes" content="light">
  <title>Ваша презентация ждёт вас</title>
</head>
<body style="margin:0; padding:0; background-color:#f4f1eb; font-family:Arial,Helvetica,sans-serif; color:#15161a;">

  <!-- Прехедер: строка рядом с темой в списке писем -->
  <div style="display:none; font-size:1px; color:#f4f1eb; line-height:1px; max-height:0; max-width:0; opacity:0; overflow:hidden;">
    Мы сохранили вашу презентацию — уберите водяной знак и скачайте PDF.
  </div>

  <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:#f4f1eb;">
    <tr>
      <td align="center" style="padding:32px 12px;">

        <table role="presentation" width="600" cellspacing="0" cellpadding="0" border="0"
          style="width:100%; max-width:600px; background-color:#ffffff; border-radius:20px; overflow:hidden;">

          <!-- Логотип -->
          <tr>
            <td align="center" style="padding:30px 24px 10px;">
              <div style="font-size:24px; line-height:32px; font-weight:700; color:#15161a;">
                <span style="color:#b65229;">&#10022;</span> Слайдуша
              </div>
            </td>
          </tr>

          <!-- Заголовок -->
          <tr>
            <td align="center" style="padding:18px 32px 8px;">
              <div style="display:inline-block; padding:6px 13px; background-color:#faf0eb; border-radius:20px; color:#903e1d; font-size:12px; font-weight:700; letter-spacing:0.5px;">
                ВАША ПРЕЗЕНТАЦИЯ
              </div>
              <h1 style="margin:20px 0 12px; font-size:30px; line-height:38px; font-weight:700; color:#15161a;">
                «{{ $title }}» ждёт вас
              </h1>
              <p style="margin:0; font-size:17px; line-height:27px; color:#6f6b62;">
                Мы сохранили её в&nbsp;вашем аккаунте.
              </p>
            </td>
          </tr>

          <tr>
            <td style="padding:24px 32px 8px;">
              <p style="margin:0 0 14px; font-size:15px; line-height:25px; color:#3d3a34;">
                Здравствуйте!
              </p>
              <p style="margin:0; font-size:15px; line-height:25px; color:#3d3a34;">
                Пробная версия&nbsp;— с&nbsp;водяным знаком. Откройте полную: без водяного знака, с&nbsp;PDF, ссылкой для показа и&nbsp;речью докладчика. Презентация откроется сразу после оплаты.
              </p>
            </td>
          </tr>

          @if ($percent)
          <!-- Скидка -->
          <tr>
            <td style="padding:18px 32px 0;">
              <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:#faf0eb; border-radius:14px;">
                <tr>
                  <td align="center" style="padding:20px 22px;">
                    <div style="font-size:26px; line-height:32px; font-weight:700; color:#b65229;">
                      &minus;{{ $percent }}%
                    </div>
                    <div style="padding-top:6px; font-size:15px; line-height:22px; color:#3d3a34;">
                      на&nbsp;первую покупку
                      @if ($until)
                        — до&nbsp;{{ $until }}&nbsp;(МСК)
                      @endif
                    </div>
                  </td>
                </tr>
              </table>
            </td>
          </tr>
          @endif

          <!-- Кнопка -->
          <tr>
            <td align="center" style="padding:30px 24px 10px;">
              <table role="presentation" cellspacing="0" cellpadding="0" border="0">
                <tr>
                  <td align="center" bgcolor="#15161a" style="border-radius:11px;">
                    <a href="{{ $url }}" target="_blank"
                      style="display:inline-block; padding:15px 30px; font-size:15px; line-height:20px; font-weight:700; color:#ffffff; text-decoration:none; border-radius:11px;">
                      Открыть полную версию
                    </a>
                  </td>
                </tr>
              </table>
            </td>
          </tr>

          <!-- Прощание -->
          <tr>
            <td align="center" style="padding:22px 32px 32px;">
              <p style="margin:0 0 8px; font-size:15px; line-height:24px; color:#3d3a34;">
                Спасибо, что выбрали Слайдушу.
              </p>
              <p style="margin:0; font-size:14px; line-height:23px; color:#6f6b62;">
                Вопросы&nbsp;— в&nbsp;чат в&nbsp;правом нижнем углу личного кабинета.
              </p>
              <p style="margin:18px 0 0; font-size:14px; line-height:22px; font-weight:700; color:#b65229;">
                Команда Слайдуши
              </p>
            </td>
          </tr>
        </table>

        <!-- Подвал -->
        <table role="presentation" width="600" cellspacing="0" cellpadding="0" border="0" style="width:100%; max-width:600px;">
          <tr>
            <td align="center" style="padding:22px 20px 6px; font-size:11px; line-height:18px; color:#8a857a;">
              Вы получили это письмо, потому что согласились получать письма о&nbsp;скидках и&nbsp;новостях {{ $site }}.<br>
              {{ $legalName }}, ИНН {{ $legalInn }}.
            </td>
          </tr>
          <tr>
            <td align="center" style="padding:0 20px 20px; font-size:11px; line-height:18px;">
              <a href="{{ $unsubscribeUrl }}" style="color:#6f6b62; text-decoration:underline;">Не получать такие письма</a>
            </td>
          </tr>
        </table>

      </td>
    </tr>
  </table>

</body>
</html>
