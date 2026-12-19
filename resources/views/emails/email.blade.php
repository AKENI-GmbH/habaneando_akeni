{{-- Grundgerüst aller Mails. Knöpfe über emails._button, Kleingedrucktes mit class="klein". --}}
<!DOCTYPE html>
<html lang="de">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light dark">
    <meta name="supported-color-schemes" content="light dark">
    <title>Salsa Tanzschule Habaneando</title>
    <style>
        :root {
            color-scheme: light dark;
            supported-color-schemes: light dark;
        }

        body {
            font-family: 'Helvetica Neue', Arial, sans-serif;
            margin: 0;
            padding: 0;
            background-color: #f4f4f4;
        }

        .container {
            max-width: 600px;
            margin: 20px auto;
            background-color: #ffffff;
            border-radius: 8px;
            box-shadow: 0 2px 15px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }

        .header {
            padding: 32px;
            text-align: center;
            background-color: #ffffff;
            border-bottom: 4px solid #c3c3c3;
        }

        .header h1 {
            margin: 0;
            font-size: 24px;
            font-weight: 600;
            color: #333333;
        }

        .content {
            padding: 30px;
            font-size: 16px;
            line-height: 1.6;
            color: #555555;
        }

        .content a {
            color: #991b1b;
        }

        .content .klein {
            font-size: 13px;
            color: #737373;
        }

        .footer {
            padding: 28px 24px;
            text-align: center;
            font-size: 14px;
            line-height: 1.6;
            color: #525252;
            background-color: #fafafa;
            border-top: 4px solid #991b1b;
        }

        .footer p {
            margin: 0;
        }

        .footer .name {
            margin-top: 10px;
            font-weight: 600;
            color: #171717;
        }

        .footer .kontakt {
            margin: 12px 0;
        }

        .footer .kontakt a {
            color: #991b1b;
            font-weight: 600;
            text-decoration: none;
        }

        .footer .recht,
        .footer .recht a {
            font-size: 12px;
            color: #737373;
        }

        /* Eigene dunkle Version (z. B. Apple Mail). Andere Programme dunkeln selbst ab oder lassen die Mail hell. */
        @media (prefers-color-scheme: dark) {
            body {
                background-color: #121212 !important;
            }

            .container,
            .header {
                background-color: #1f1f1f !important;
            }

            .header {
                border-bottom-color: #525252 !important;
            }

            .header h1,
            .footer .name {
                color: #f5f5f5 !important;
            }

            .content,
            .footer {
                color: #d4d4d4 !important;
            }

            .footer {
                background-color: #262626 !important;
            }

            .content a,
            .footer .kontakt a {
                color: #f87171 !important;
            }

            .content a.button {
                color: #ffffff !important;
            }

            .content .klein,
            .footer .recht,
            .footer .recht a {
                color: #a3a3a3 !important;
            }
        }
    </style>
</head>

<body>
    <div class="container">
        <div class="header">
            <h1>Salsa Tanzschule Habaneando</h1>
        </div>
        <div class="content">
            @yield('content')
        </div>
        <div class="footer">
            <img src="{{ asset('images/logo-mail.png') }}" width="84" height="84" alt="Habaneando">
            <p class="name">Salsa Tanzschule Habaneando</p>
            <p>Brunckstraße 8, 67346 Speyer</p>
            <p class="kontakt">
                <a href="https://wa.me/4917682201935">WhatsApp</a> &nbsp;·&nbsp;
                <a href="mailto:info@habaneando.com">info@habaneando.com</a> &nbsp;·&nbsp;
                <a href="https://www.instagram.com/salsa.tanzschule/">Instagram</a>
            </p>
            <p class="recht">
                <a href="{{ route('frontend.page', 'impressum') }}">Impressum</a> &nbsp;·&nbsp;
                <a href="{{ route('frontend.page', 'datenschutz') }}">Datenschutz</a> &nbsp;·&nbsp;
                <a href="{{ route('frontend.page', 'agb') }}">AGB</a>
            </p>
        </div>
    </div>
</body>

</html>
