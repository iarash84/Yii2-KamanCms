<?php

declare(strict_types=1);

namespace Kaman\Yii3\Content;

use Yiisoft\FormModel\FormModel;
use Yiisoft\Validator\Rule\In;
use Yiisoft\Validator\Rule\Length;
use Yiisoft\Validator\Rule\Required;
use Yiisoft\Validator\Rule\StringValue;

final class PageEditForm extends FormModel
{
    #[Required]
    #[Length(max: 255)]
    public string $title = '';

    #[Required]
    #[Length(max: 180)]
    public string $slug = '';

    #[StringValue]
    public string $summary = '';

    #[StringValue]
    public string $content = '';

    #[Required]
    #[In(['draft', 'published', 'scheduled'])]
    public string $status = 'draft';

    #[StringValue]
    public string $publishAt = '';

    #[StringValue]
    public string $unpublishAt = '';

    #[Length(max: 255)]
    public string $enTitle = '';

    #[Length(max: 180)]
    public string $enSlug = '';

    #[StringValue]
    public string $enSummary = '';

    #[StringValue]
    public string $enContent = '';
}
