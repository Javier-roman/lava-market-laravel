<?php
namespace App\Rules;

use Illuminate\Contracts\Validation\Rule;

class NotCommonPassword implements Rule
{
    protected array $common = [
        'password','password1','123456','12345678','qwerty','abc123',
        'letmein','monkey','dragon','iloveyou','admin','welcome','login',
        'pass','master','1234','sunshine','princess','football','shadow',
        'superman','batman','trustno1','hello','charlie','donald','123123',
        'passw0rd','111111','696969','mustang','access','987654321',
        '654321','michael','jessica','hunter','ranger','daniel','harley',
        'jordan','buster','thomas','robert','tigger','soccer',
        'fuckyou','hockey','killer','george','zxcvbn','azerty',
        'password123','test','test123',
    ];

    public function passes($attribute, $value): bool
    {
        return !in_array(strtolower($value), $this->common, true);
    }

    public function message(): string
    {
        return 'PASSWORD_TOO_COMMON';
    }
}
