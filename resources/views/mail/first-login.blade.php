<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ config('app.supported_locales.'.app()->getLocale().'.dir', 'ltr') }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>
<body style="margin: 0; padding: 24px; background: #f8f8f8; color: #0a0a0a; font-family: Arial, sans-serif; line-height: 1.6;">
    <div style="max-width: 560px; margin: 0 auto; padding: 32px; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px;">
        <h1 style="margin: 0 0 16px; font-size: 22px;">{{ __('Welcome :name!', ['name' => $user->name]) }}</h1>
        <p>{{ __('Your :app account was accessed for the first time on :date (:timezone).', ['app' => config('app.name'), 'date' => $loggedInAt->format('Y-m-d H:i'), 'timezone' => $loggedInAt->timezoneName]) }}</p>
        <p>{{ __('You can now read, download, rate and share books.') }}</p>
        <p><a href="{{ route('books.index') }}" style="display: inline-block; padding: 12px 20px; background: #1f6b3a; color: #ffffff; text-decoration: none; border-radius: 10px;">{{ __('Browse the library') }}</a></p>
        <p style="color: #5e5e5e; font-size: 14px;">{{ __('If this was not you, please contact us by replying to this email.') }}</p>
    </div>
</body>
</html>
