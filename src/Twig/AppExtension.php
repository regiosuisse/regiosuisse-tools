<?php

namespace App\Twig;

use App\Util\PvTrans;
use Twig\Attribute\AsTwigFunction;

class AppExtension
{
    #[AsTwigFunction(name: 'pv_trans')]
    public function translate($object, string $field, string $locale = 'de')
    {
        return PvTrans::translate($object, $field, $locale);
    }
}