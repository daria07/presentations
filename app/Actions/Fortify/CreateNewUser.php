<?php

namespace App\Actions\Fortify;

use App\Concerns\ProfileValidationRules;
use App\Models\User;
use App\Support\Attribution;
use App\Support\MarketingConsent;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use ProfileValidationRules;

    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        /*
           Регистрация в два поля: почта и пароль один раз. Имя не
           спрашиваем — берём из почты (anna.petrova@… → anna.petrova),
           поменять его можно в настройках профиля. Пароль без повтора:
           в поле есть глазок, а забытый пароль восстанавливается по почте.
        */
        Validator::make($input, [
            'email' => $this->emailRules(),
            'password' => ['required', 'string', Password::default()],
        ])->validate();

        $user = User::create([
            'name' => self::nameFromEmail($input['email']),
            'email' => $input['email'],
            'password' => $input['password'],
        ]);

        /*
           Источник регистрации. Метки запомнила кука на первом заходе
           (App\Http\Middleware\CaptureAttribution), здесь переносим их
           в аккаунт — кука живёт 90 дней, а знать, откуда пришёл
           платящий человек, нужно и через год.

           forceFill, а не create: эти поля намеренно не в fillable,
           чтобы их нельзя было подставить формой регистрации.
        */
        $user->forceFill(Attribution::forUser(request()))->save();

        // Отдельная галочка, снятая по умолчанию: без неё регистрация идёт как обычно
        if (filter_var($input['marketing'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            MarketingConsent::grant($user, request(), 'register');
        }

        return $user;
    }

    /** Имя по умолчанию — часть почты до @ */
    public static function nameFromEmail(string $email): string
    {
        $name = trim(Str::before($email, '@'));

        return Str::limit($name !== '' ? $name : $email, 255, '');
    }
}
