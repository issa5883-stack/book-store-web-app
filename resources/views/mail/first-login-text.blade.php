{!! __('Welcome :name!', ['name' => $user->name]) !!}

{!! __('Your :app account was accessed for the first time on :date (:timezone).', ['app' => config('app.name'), 'date' => $loggedInAt->format('Y-m-d H:i'), 'timezone' => $loggedInAt->timezoneName]) !!}

{!! __('You can now read, download, rate and share books.') !!}

{!! __('Browse the library') !!}: {!! route('books.index') !!}

{!! __('If this was not you, please contact us by replying to this email.') !!}
