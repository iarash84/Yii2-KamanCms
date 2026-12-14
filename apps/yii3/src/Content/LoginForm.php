<?php

declare(strict_types=1);

namespace Kaman\Yii3\Content;

use Yiisoft\FormModel\FormModel;
use Yiisoft\Validator\Rule\Length;
use Yiisoft\Validator\Rule\Required;

final class LoginForm extends FormModel
{
    #[Required]
    #[Length(max: 255)]
    public string $username = '';

    #[Required]
    #[Length(max: 4096)]
    public string $password = '';
}
