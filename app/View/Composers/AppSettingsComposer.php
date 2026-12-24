<?php

namespace App\View\Composers;

use App\Services\Settings\AppSettings;
use Illuminate\View\View;

class AppSettingsComposer
{
    public function __construct(
        private readonly AppSettings $settings,
    ) {}

    public function compose(View $view): void
    {
        $view->with('appSettings', $this->settings->all());
    }
}
