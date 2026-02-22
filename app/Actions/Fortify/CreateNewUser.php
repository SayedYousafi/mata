<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        Validator::make($input, [
            ...$this->profileRules(),
            'password' => $this->passwordRules(),
        ])->validate();

        $newUser = User::create([
            'name' => $input['name'],
            'email' => $input['email'],
            'password' => $input['password'],
            'role' => 'user',

        ]);

        $subject = "به سیتسم همانگی شورا مردمی متاه خوش آمدید";
        $body = "محترم " . $input['name'] . ",\n\n از ثبت نام شما در پلتفرم شورا مردمی متاه متشکریم. از حضور شما در این جمع خوشحالیم\n\nبااحترام,\nاز طرف تیم شورا مردمی متاه";
        Mail::raw($body, function ($message) use ($input, $subject) {
            $message->to($input['email'])->subject($subject);
        });
        $msg = "New user created: " . $input['email'];
        Log::info($msg);

        return $newUser;
    }
}
