<?php

use Illuminate\Filesystem\Filesystem;

return (new Filesystem)->json(base_path('resources/js/lib/aiPlans.json'), JSON_THROW_ON_ERROR);
